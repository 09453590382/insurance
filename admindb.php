<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

// Get user ID from session
$userId = $_SESSION['user_id'];

// Connect to the database
include('db.php');

// Query to get user details based on the logged-in user ID
$sql_user = "SELECT id, firstname, lastname, role FROM user WHERE id = ?";
$stmt = $conn->prepare($sql_user);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result_user = $stmt->get_result();

if ($result_user->num_rows > 0) {
    $user = $result_user->fetch_assoc();
    $userFirstName = $user['firstname'];
    $userLastName = $user['lastname'];
    $userRole = $user['role'];
} else {
    // Handle case where user does not exist
    $userFirstName = 'Unknown';
    $userLastName = 'User';
    $userRole = 'Unknown';
}

// Combine first and last name
$userFullName = $userFirstName . ' ' . $userLastName;
$messageLink = ($userRole === 'Admin') ? 'messages-portal.php' : 'agent-messages.php';
// Query to count the total registered users
$sql = "SELECT COUNT(*) AS total_users FROM user";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $totalUsers = $row['total_users'];
} else {
    $totalUsers = 0;
}

// Query to count the total categories
$sql_categories = "SELECT COUNT(*) AS total_categories FROM category";
$result_categories = $conn->query($sql_categories);

if ($result_categories->num_rows > 0) {
    $row_categories = $result_categories->fetch_assoc();
    $totalCategories = $row_categories['total_categories'];
} else {
    $totalCategories = 0;
}

$sql_policy = "SELECT COUNT(*) AS total_policy FROM policy";
$result_policy = $conn->query($sql_policy);
if ($result_policy->num_rows > 0) {
  $row_policy = $result_policy->fetch_assoc();
  $totalPolicy = $row_policy['total_policy'];
} else {
  $totalPolicy = 0;
}

// Claim counts by status
$sql_pending_claim = "SELECT COUNT(*) AS total_pending FROM claims WHERE status = 'Pending'";
$result_pending_claim = $conn->query($sql_pending_claim);
if ($result_pending_claim && $result_pending_claim->num_rows > 0) {
  $row_pending = $result_pending_claim->fetch_assoc();
  $totalPendingClaim = (int)$row_pending['total_pending'];
} else {
  $totalPendingClaim = 0;
}

$sql_approved_claim = "SELECT COUNT(*) AS total_approved FROM claims WHERE status = 'Approved'";
$result_approved_claim = $conn->query($sql_approved_claim);
if ($result_approved_claim && $result_approved_claim->num_rows > 0) {
  $row_approved = $result_approved_claim->fetch_assoc();
  $totalApprovedClaim = (int)$row_approved['total_approved'];
} else {
  $totalApprovedClaim = 0;
}

$sql_reject_claim = "SELECT COUNT(*) AS total_reject_claim FROM rejected_claims";
$result_reject_claim = $conn->query($sql_reject_claim);
if ($result_reject_claim->num_rows > 0) {
  $row_reject_claim = $result_reject_claim->fetch_assoc();
  $totalRejectClaim = $row_reject_claim['total_reject_claim'];
} else {
  $totalRejectClaim = 0;
}

$sql_unread = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = 0";
$stmt_unread = $conn->prepare($sql_unread);
$stmt_unread->bind_param("i", $userId);
$stmt_unread->execute();
$result_unread = $stmt_unread->get_result();
$unreadData = $result_unread->fetch_assoc();
$msgCount = (int)$unreadData['unread_count'];

// Handle filter for claims list
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$show = isset($_GET['show']) ? $_GET['show'] : '';
$claimsList = [];
if ($statusFilter === 'Pending' || $statusFilter === 'Approved') {
    $stmt_list = $conn->prepare("SELECT c.id, c.user_id, c.user_full_name, c.category,
                                        c.policy_name, p.policy_name AS policy_title,
                                        c.claim_amount, c.description, c.document_paths,
                                        c.status, c.created_at
                                 FROM claims c
                                 LEFT JOIN policy p ON p.id = c.policy_name
                                 WHERE c.status = ?
                                 ORDER BY c.created_at DESC LIMIT 100");
    $stmt_list->bind_param("s", $statusFilter);
    $stmt_list->execute();
    $result_list = $stmt_list->get_result();
    while ($row = $result_list->fetch_assoc()) { $claimsList[] = $row; }
    $stmt_list->close();
} elseif ($statusFilter === 'Rejected') {
    $result_list = $conn->query("SELECT r.id, r.user_id, r.user_full_name, r.category,
                                        r.policy_name, p.policy_name AS policy_title,
                                        r.claim_amount, r.description, r.document_paths,
                                        r.status, r.created_at
                                 FROM rejected_claims r
                                 LEFT JOIN policy p ON p.id = r.policy_name
                                 ORDER BY r.created_at DESC LIMIT 100");
    if ($result_list) { while ($row = $result_list->fetch_assoc()) { $claimsList[] = $row; } }
}

// Close the connection
// Analytics datasets
// Monthly Revenue (current month)
$monthlyRevenue = 0.0;
$resRev = $conn->query("SELECT COALESCE(SUM(amount),0) AS total FROM payment_history WHERE DATE_FORMAT(created_at,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')");
if ($resRev && $row = $resRev->fetch_assoc()) { $monthlyRevenue = (float)$row['total']; }

// User growth last 12 months
$userGrowthLabels = [];
$userGrowthData = [];
$resUG = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') AS ym, COUNT(*) cnt FROM user GROUP BY ym ORDER BY ym DESC LIMIT 12");
$tmp = [];
if ($resUG) { while ($r = $resUG->fetch_assoc()) { $tmp[$r['ym']] = (int)$r['cnt']; } }
// Build chronological last 12 months
for ($i = 11; $i >= 0; $i--) {
  $ym = date('Y-m', strtotime("-{$i} months"));
  $userGrowthLabels[] = $ym;
  $userGrowthData[] = isset($tmp[$ym]) ? $tmp[$ym] : 0;
}

// Claims status (Approved, Pending, Rejected)
$claimsApproved = 0; $claimsPending = 0; $claimsRejected = 0;
$resCS = $conn->query("SELECT status, COUNT(*) cnt FROM claims GROUP BY status");
if ($resCS) { while ($r = $resCS->fetch_assoc()) { if ($r['status']==='Approved') $claimsApproved=(int)$r['cnt']; elseif ($r['status']==='Pending') $claimsPending=(int)$r['cnt']; elseif ($r['status']==='Rejected') $claimsRejected+=(int)$r['cnt']; } }
$resRJ = $conn->query("SELECT COUNT(*) cnt FROM rejected_claims");
if ($resRJ && $rj=$resRJ->fetch_assoc()) { $claimsRejected += (int)$rj['cnt']; }

// Policy subscription distribution (Approved applications per policy)
$policyDistLabels = [];$policyDistData=[];
$resPD = $conn->query("SELECT p.policy_name AS name, COUNT(*) cnt FROM policy_applications pa JOIN policy p ON p.id=pa.policy_id WHERE pa.status='Approved' GROUP BY pa.policy_id ORDER BY cnt DESC LIMIT 10");
if ($resPD) { while ($r=$resPD->fetch_assoc()) { $policyDistLabels[] = $r['name']; $policyDistData[] = (int)$r['cnt']; } }

// Revenue per month (last 12 months)
$revenueLabels = [];$revenueData=[];
$resRM = $conn->query("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, SUM(amount) total FROM payment_history GROUP BY ym ORDER BY ym DESC LIMIT 12");
$tmpR = [];
if ($resRM) { while ($r=$resRM->fetch_assoc()) { $tmpR[$r['ym']] = (float)$r['total']; } }
for ($i=11;$i>=0;$i--) {
  $ym = date('Y-m', strtotime("-{$i} months"));
  $revenueLabels[] = $ym;
  $revenueData[] = isset($tmpR[$ym]) ? $tmpR[$ym] : 0;
}

// Recent transactions
$recentTx = [];
$resTX = $conn->query("SELECT ph.created_at, ph.amount, ph.receipt_path, u.firstname, u.lastname, p.policy_name FROM payment_history ph JOIN user u ON u.id = ph.user_id JOIN policy p ON p.id = ph.policy_id ORDER BY ph.created_at DESC LIMIT 10");
if ($resTX) { while($r=$resTX->fetch_assoc()) { $recentTx[] = $r; } }

// Keep connection open until end (used below for rendering if needed)
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Insurance Management Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #f4f4f4;
    }

    /* Top Navbar */
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background-color: #222;
      color: white;
      padding: 10px 20px;
    }

    .navbar h1 {
      margin: 0;
      font-size: 20px;
    }

    .navbar .logout {
      background-color: #00c0ef;
      color: white;
      padding: 8px 16px;
      border: none;
      border-radius: 5px;
      text-decoration: none;
    }

    /* Sidebar */
    .sidebar {
      position: fixed;
      top: 50px;
      left: 0;
      width: 220px;
      height: 100%;
      background-color: #333;
      color: white;
      padding-top: 20px;
    }

    .sidebar .profile {
      text-align: center;
      margin-bottom: 20px;
    }

    .profile-logo {
      width: 60px;
      height: 60px;
      background-color: #00c0ef;
      color: white;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      margin: 0 auto 10px;
      font-weight: bold;
    }

    .sidebar .profile p {
      margin: 5px 0 0;
      font-weight: bold;
    }

    .sidebar .profile small {
      display: block;
      font-size: 12px;
      color: #ccc;
      margin-top: 5px;
    }

    .sidebar a {
      display: block;
      color: white;
      padding: 10px 20px;
      text-decoration: none;
      transition: background 0.3s;
    }

    .sidebar a:hover {
      background-color: #444;
    }

    .sidebar i {
      margin-right: 10px;
    }

    /* Main Content */
    .main {
      margin-left: 240px;
      padding: 20px;
    }

    .cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 20px;
      margin-top: 20px;
    }

    .card {
      background-color: #4a56e2;
      color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
      display: flex;
      flex-direction: column;
      align-items: flex-start;
    }

    .card i {
      font-size: 24px;
      margin-bottom: 10px;
    }

    .card .label {
      font-size: 14px;
      margin-bottom: 5px;
    }

    .card .value {
      font-size: 20px;
      font-weight: bold;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 30px;
      background-color: #fff;
    }
    table th, table td {
      padding: 12px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    table th {
      background-color: #f4f4f4;
    }
    .filter-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 24px;
    }
    .filter-header a { color: #4a56e2; text-decoration: none; }
  </style>
</head>
<body>

  <div class="navbar">
    <h1>INSURANCE PROCESSING</h1>
    <a href="logout.php" class="logout">Logout</a>
  </div>

  <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>


  <div class="main">
    <div class="cards">
      <a href="admindb.php?show=users" style="text-decoration:none; color:inherit;">
        <div class="card">
          <i class="fas fa-users"></i>
          <div class="label">Total Registered User</div>
          <div class="value"><?php echo $totalUsers; ?></div>
        </div>
      </a>
      <a href="admindb.php?show=policies" style="text-decoration:none; color:inherit;">
        <div class="card">
          <i class="fas fa-briefcase"></i>
          <div class="label">Listed Policies</div>
          <div class="value"><?php echo $totalPolicy; ?></div>
        </div>
      </a>
      <div class="card" title="Sum of payments this month">
        <i class="fas fa-dollar-sign"></i>
        <div class="label">Monthly Revenue</div>
        <div class="value">₱<?php echo number_format($monthlyRevenue, 2); ?></div>
      </div>
      <a href="admindb.php?show=categories" style="text-decoration:none; color:inherit;">
        <div class="card">
          <i class="fas fa-list"></i>
          <div class="label">Listed Categories</div>
          <div class="value"><?php echo $totalCategories; ?></div>
        </div>
      </a>
      <a href="admindb.php?status=Pending" style="text-decoration:none;">
        <div class="card">
          <i class="fas fa-user-cog"></i>
          <div class="label">Pending Claim</div>
          <div class="value"><?php echo $totalPendingClaim; ?></div>
        </div>
      </a>
      <a href="admindb.php?status=Approved" style="text-decoration:none;">
        <div class="card">
          <i class="fas fa-user-check"></i>
          <div class="label">Approved Claim</div>
          <div class="value"><?php echo $totalApprovedClaim; ?></div>
        </div>
      </a>
      <a href="admindb.php?status=Rejected" style="text-decoration:none;">
        <div class="card">
          <i class="fas fa-user-times"></i>
          <div class="label">Rejected Claim</div>
          <div class="value"><?php echo $totalRejectClaim; ?></div>
        </div>
      </a>
    </div>

    <!-- Analytics Section -->
    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:20px; margin-top:24px;">
      <div style="background:#fff; border-radius:8px; padding:16px; box-shadow:0 1px 3px rgba(0,0,0,.08); height:260px;">
        <h3 style="margin:0 0 10px; font-size:16px;">Monthly User Growth</h3>
        <div style="height:200px;"><canvas id="chartUsers" style="width:100%; height:100%;"></canvas></div>
      </div>
      <div style="background:#fff; border-radius:8px; padding:16px; box-shadow:0 1px 3px rgba(0,0,0,.08); height:260px;">
        <h3 style="margin:0 0 10px; font-size:16px;">Claims Status</h3>
        <div style="height:200px;"><canvas id="chartClaims" style="width:100%; height:100%;"></canvas></div>
      </div>
      <div style="background:#fff; border-radius:8px; padding:16px; box-shadow:0 1px 3px rgba(0,0,0,.08); height:260px;">
        <h3 style="margin:0 0 10px; font-size:16px;">Policy Subscriptions</h3>
        <div style="height:200px;"><canvas id="chartPolicies" style="width:100%; height:100%;"></canvas></div>
      </div>
      <div style="background:#fff; border-radius:8px; padding:16px; box-shadow:0 1px 3px rgba(0,0,0,.08); height:260px;">
        <h3 style="margin:0 0 10px; font-size:16px;">Revenue per Month</h3>
        <div style="height:200px;"><canvas id="chartRevenue" style="width:100%; height:100%;"></canvas></div>
      </div>
    </div>

    <!-- Recent Transactions -->
    <div style="margin-top:28px;">
      <h3 style="margin:0 0 10px;">Recent Transactions</h3>
      <table>
        <thead>
          <tr>
            <th>User</th>
            <th>Policy</th>
            <th>Amount Paid</th>
            <th>Date</th>
            <th>Receipt</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentTx)): ?>
            <tr><td colspan="5">No recent transactions.</td></tr>
          <?php else: ?>
            <?php foreach ($recentTx as $t): ?>
              <tr>
                <td><?php echo htmlspecialchars($t['firstname'] . ' ' . $t['lastname']); ?></td>
                <td><?php echo htmlspecialchars($t['policy_name']); ?></td>
                <td>₱<?php echo htmlspecialchars(number_format((float)$t['amount'], 2)); ?></td>
                <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                <td>
                  <?php if (!empty($t['receipt_path'])): ?>
                    <a href="<?php echo htmlspecialchars($t['receipt_path']); ?>" target="_blank" download>Download</a>
                  <?php else: ?>—<?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if (!empty($show)): ?>
      <div class="filter-header">
        <h3>
          <?php if ($show === 'users'): ?>Registered Users<?php elseif ($show === 'policies'): ?>Policies<?php else: ?>Categories<?php endif; ?>
        </h3>
        <a href="admindb.php">Clear filter</a>
      </div>
      <?php if ($show === 'users'): ?>
        <?php if (empty($usersList)): ?>
          <p style="background:#fff; padding: 15px; border-radius: 8px;">No users found.</p>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usersList as $u): ?>
              <tr>
                <td><?php echo htmlspecialchars($u['id']); ?></td>
                <td><?php echo htmlspecialchars($u['firstname'] . ' ' . $u['lastname']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <td><?php echo htmlspecialchars($u['role']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      <?php elseif ($show === 'policies'): ?>
        <?php if (empty($policiesList)): ?>
          <p style="background:#fff; padding: 15px; border-radius: 8px;">No policies found.</p>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Policy Name</th>
                <th>Category</th>
                <th>Sum Assured</th>
                <th>Premium</th>
                <th>Tenure</th>
                <th>Created</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($policiesList as $p): ?>
              <tr>
                <td><?php echo htmlspecialchars($p['id']); ?></td>
                <td><?php echo htmlspecialchars($p['policy_name']); ?></td>
                <td><?php echo htmlspecialchars($p['category']); ?></td>
                <td><?php echo htmlspecialchars($p['sum_assured']); ?></td>
                <td><?php echo htmlspecialchars($p['premium']); ?></td>
                <td><?php echo htmlspecialchars($p['tenure']); ?></td>
                <td><?php echo htmlspecialchars($p['date_created']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      <?php elseif ($show === 'categories'): ?>
        <?php if (empty($categoriesList)): ?>
          <p style="background:#fff; padding: 15px; border-radius: 8px;">No categories found.</p>
        <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Category Name</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categoriesList as $cat): ?>
              <tr>
                <td><?php echo htmlspecialchars($cat['id']); ?></td>
                <td><?php echo htmlspecialchars($cat['name']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      <?php endif; ?>
    <?php elseif (!empty($statusFilter)): ?>
      <div class="filter-header">
        <h3>Claims - <?php echo htmlspecialchars($statusFilter); ?></h3>
        <a href="admindb.php">Clear filter</a>
      </div>
      <?php if (empty($claimsList)): ?>
        <p style="background:#fff; padding: 15px; border-radius: 8px;">No claims found.</p>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>User</th>
              <th>Category</th>
              <th>Policy Name</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Created</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($claimsList as $c): ?>
            <tr>
              <td><?php echo htmlspecialchars($c['id']); ?></td>
              <td><?php echo htmlspecialchars($c['user_full_name']); ?> (<?php echo htmlspecialchars($c['user_id']); ?>)</td>
              <td><?php echo htmlspecialchars($c['category']); ?></td>
              <td><?php echo htmlspecialchars(!empty($c['policy_title']) ? $c['policy_title'] : $c['policy_name']); ?></td>
              <td><?php echo htmlspecialchars(number_format((float)$c['claim_amount'], 2)); ?></td>
              <td><?php echo htmlspecialchars($c['status']); ?></td>
              <td><?php echo htmlspecialchars($c['created_at']); ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
    const userLabels = <?php echo json_encode($userGrowthLabels); ?>;
    const userData = <?php echo json_encode($userGrowthData); ?>;
    const claimsData = {
      approved: <?php echo (int)$claimsApproved; ?>,
      pending: <?php echo (int)$claimsPending; ?>,
      rejected: <?php echo (int)$claimsRejected; ?>
    };
    const policyLabels = <?php echo json_encode($policyDistLabels); ?>;
    const policyData = <?php echo json_encode($policyDistData); ?>;
    const revenueLabels = <?php echo json_encode($revenueLabels); ?>;
    const revenueData = <?php echo json_encode($revenueData); ?>;

    const moneyFmt = (v) => '₱' + Number(v).toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});

    new Chart(document.getElementById('chartUsers'), {
      type: 'line',
      data: { labels: userLabels, datasets: [{ label: 'Users', data: userData, borderColor: '#4a56e2', backgroundColor: 'rgba(74,86,226,.15)', tension: .3, fill: true }] },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('chartClaims'), {
      type: 'bar',
      data: { labels: ['Approved','Pending','Rejected'], datasets: [{ label: 'Claims', data: [claimsData.approved, claimsData.pending, claimsData.rejected], backgroundColor: ['#10b981','#f59e0b','#ef4444'] }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('chartPolicies'), {
      type: 'doughnut',
      data: { labels: policyLabels, datasets: [{ data: policyData, backgroundColor: ['#6366f1','#22c55e','#f97316','#06b6d4','#a78bfa','#f43f5e','#84cc16','#f59e0b','#14b8a6','#eab308'] }] },
      options: { responsive: true, maintainAspectRatio: false }
    });

    new Chart(document.getElementById('chartRevenue'), {
      type: 'line',
      data: { labels: revenueLabels, datasets: [{ label: 'Revenue', data: revenueData, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.15)', tension: .3, fill: true }] },
      options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { callback: (v)=> moneyFmt(v) } } }, plugins: { tooltip: { callbacks: { label: (ctx)=> moneyFmt(ctx.parsed.y) } } } }
    });
  </script>

<?php $conn->close(); ?>
</body>
</html>
