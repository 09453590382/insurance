<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

$userId = $_SESSION['user_id'];
include('db.php');

// Fetch user details
$sql_user = "SELECT firstname, lastname, role FROM user WHERE id = ?";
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
    $userFirstName = 'Unknown';
    $userLastName = 'User';
    $userRole = 'Unknown';
}

// Fetch pending and approved claims
$stmt = $conn->prepare("SELECT id, category, policy_name, claim_amount, description, status, created_at, approved_by, approved_at FROM claims WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$pendingClaims = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $pendingClaims[] = $row;
    }
}

// Fetch rejected claims with reason
$stmt = $conn->prepare("SELECT id, category, policy_name, claim_amount, description, status, created_at, reason FROM rejected_claims WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result_rejected = $stmt->get_result();

$rejectedClaims = [];
if ($result_rejected->num_rows > 0) {
    while ($row = $result_rejected->fetch_assoc()) {
        $rejectedClaims[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Claims</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
body { margin: 0; font-family: Arial, sans-serif; background-color: #f4f4f4; }

/* Navbar */
.navbar { display: flex; justify-content: space-between; align-items: center; background-color: #222; color: white; padding: 10px 20px; }
.navbar h1 { margin: 0; font-size: 20px; }
.navbar .logout { background-color: #00c0ef; color: white; padding: 8px 16px; border: none; border-radius: 5px; text-decoration: none; }

/* Sidebar */
.sidebar { position: fixed; top: 50px; left: 0; width: 220px; height: 100%; background-color: #333; color: white; padding-top: 20px; overflow-y: auto; }
.sidebar .profile { text-align: center; margin-bottom: 20px; }
.profile-logo {
  width: 60px; height: 60px; background-color: #00c0ef; color: white;
  border-radius: 50%; display: flex; align-items: center; justify-content: center;
  font-size: 24px; margin: 0 auto 10px; font-weight: bold;
}
.sidebar .profile p { margin: 10px 0 0; font-weight: bold; }
.sidebar .profile small { display: block; font-size: 12px; color: #ccc; margin-top: 5px; }
.sidebar a { display: block; color: white; padding: 10px 20px; text-decoration: none; transition: background 0.3s; }
.sidebar a:hover { background-color: #444; }
.sidebar i { margin-right: 10px; }

/* Main Content */
.main { margin-left: 240px; padding: 20px; }

/* Table Styling */
table { width: 100%; border-collapse: collapse; margin-top: 30px; background-color: #fff; }
table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
table th { background-color: #f4f4f4; }

/* Status Colors */
.status-approved { color: green; font-weight: bold; }
.status-rejected { color: red; font-weight: bold; }
.status-pending { color: orange; font-weight: bold; }
</style>
</head>
<body>

<div class="navbar">
  <h1>INSURANCE PROCESSING</h1>
  <a href="logout.php" class="logout">Logout</a>
</div>

<div class="sidebar">
  <div class="profile">
    <div class="profile-logo">
      <?php echo strtoupper(substr($userFirstName, 0, 1)); ?>
    </div>
    <p><?php echo htmlspecialchars($userFirstName . ' ' . $userLastName); ?></p>
    <small>ID: <?php echo htmlspecialchars($userId); ?></small>
    <p><?php echo htmlspecialchars($userRole); ?></p>
  </div>
  <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
  <a href="claims-dashboard.php"><i class="fas fa-file-medical"></i> Submit Claim</a>
  <a href="view-policy.php"><i class="fas fa-clipboard-list"></i> View Policies</a>
  <a href="#"><i class="fas fa-hourglass-half"></i> Claims History</a>
  <a href="#"><i class="fas fa-envelope"></i> Contact Support</a>
</div>

<div class="main">
  <h2>My Claims</h2>

  <!-- Pending/Approved Claims Table -->
  <h3>Pending / Approved Claims</h3>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Category</th>
        <th>Policy Name</th>
        <th>Claim Amount</th>
        <th>Description</th>
        <th>Status</th>
        <th>Created At</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($pendingClaims)): ?>
        <tr><td colspan="7" style="text-align: center;">No pending or approved claims found.</td></tr>
      <?php else: ?>
        <?php foreach ($pendingClaims as $claim): ?>
        <tr>
          <td><?php echo htmlspecialchars($claim['id']); ?></td>
          <td><?php echo htmlspecialchars($claim['category']); ?></td>
          <td><?php echo htmlspecialchars($claim['policy_name']); ?></td>
          <td><?php echo htmlspecialchars(number_format($claim['claim_amount'], 2)); ?></td>
          <td><?php echo htmlspecialchars($claim['description']); ?></td>
          <td class="<?php
              if ($claim['status'] == 'Rejected') echo 'status-rejected';
              elseif ($claim['status'] == 'Approved') echo 'status-approved';
              else echo 'status-pending';
          ?>">
            <?php 
              echo htmlspecialchars($claim['status']);
              if ($claim['status'] === 'Approved') {
                $invUrl = 'claim-invoice.php?id=' . urlencode($claim['id']);
                echo ' • <a href="' . $invUrl . '" target="_blank">View Invoice</a>';
              }
            ?>
          </td>
          <td><?php echo htmlspecialchars($claim['created_at']); ?></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- Rejected Claims Table -->
  <h3 style="margin-top: 50px;">Rejected Claims</h3>
<table>
  <thead>
    <tr>
      <th>ID</th>
      <th>Category</th>
      <th>Policy Name</th>
      <th>Claim Amount</th>
      <th>Description</th>
      <th>Reason</th>
      <th>Status</th>
      <th>Created At</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($rejectedClaims)): ?>
      <tr><td colspan="8" style="text-align: center;">No rejected claims found.</td></tr>
    <?php else: ?>
      <?php foreach ($rejectedClaims as $index => $claim): ?>
      <tr>
        <td><?php echo htmlspecialchars($claim['id']); ?></td>
        <td><?php echo htmlspecialchars($claim['category']); ?></td>
        <td><?php echo htmlspecialchars($claim['policy_name']); ?></td>
        <td><?php echo htmlspecialchars(number_format($claim['claim_amount'], 2)); ?></td>
        <td><?php echo htmlspecialchars($claim['description']); ?></td>
        <td>
        <a href="javascript:void(0);" onclick="showReasonModal(`<?php echo htmlspecialchars(addslashes($claim['reason'] ?? 'N/A')); ?>`)">View Reason</a>
          <div id="reason-<?php echo   $index; ?>" style="display: none; margin-top: 5px; color: #555;">
            <?php echo nl2br(htmlspecialchars($claim['reason'] ?? 'N/A')); ?>
          </div>
        </td>
        <td class="status-rejected"><?php echo htmlspecialchars($claim['status']); ?></td>
        <td><?php echo htmlspecialchars($claim['created_at']); ?></td>
      </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>
</div>
<div id="reasonModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background-color:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
  <div style="background:#fff; padding:20px; max-width:500px; width:90%; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.3); position:relative;">
    <h3>Rejection Reason</h3>
    <p id="reasonText" style="white-space:pre-wrap; margin-top:10px;"></p>
    <button onclick="closeReasonModal()" style="margin-top:15px; padding:8px 16px; background-color:#00c0ef; border:none; color:white; border-radius:5px; cursor:pointer;">Close</button>
  </div>
</div>
<script>
function toggleReason(id) {
    var el = document.getElementById(id);
    if (el.style.display === "none") {
        el.style.display = "block";
    } else {
        el.style.display = "none";
    }
}
function showReasonModal(reason) {
    document.getElementById('reasonText').innerText = reason;
    document.getElementById('reasonModal').style.display = 'flex';
}

function closeReasonModal() {
    document.getElementById('reasonModal').style.display = 'none';
}

</script>

</body>
</html>
