<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}
// Prevent caching so agent sees fresh statuses after actions
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

include('db.php');

$userId = $_SESSION['user_id'];
$sql_user = "SELECT firstname, lastname, role FROM user WHERE id = ?";
$stmt = $conn->prepare($sql_user);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$userFirstName = $user['firstname'];
$userLastName = $user['lastname'];
$role = $_SESSION['role'] ?? '';

// Approve policy application
if (isset($_GET['approve'])) {
    $appId = intval($_GET['approve']);
    // Ensure approved_by column exists
    $conn->query("ALTER TABLE policy_applications ADD COLUMN IF NOT EXISTS approved_by INT NULL AFTER date_approved");
    $stmt = $conn->prepare("UPDATE policy_applications SET status = 'Approved', date_approved = NOW(), approved_by = ? WHERE id = ?");
    $stmt->bind_param("ii", $userId, $appId);
    $stmt->execute();
    header("Location: view-apply-dashboard.php");
    exit();
}
// Reject policy application
if (isset($_GET['reject'])) {
    $appId = intval($_GET['reject']);
    $stmt = $conn->prepare("UPDATE policy_applications SET status = 'Rejected' WHERE id = ?");
    $stmt->bind_param("i", $appId);
    $stmt->execute();
    header("Location: view-apply-dashboard.php");
    exit();
}

if (isset($_GET['Verified'])) {
    $appId = intval($_GET['Verified']);
    $stmt = $conn->prepare("UPDATE policy_applications SET status = 'Verified' WHERE id = ?");
    $stmt->bind_param("i", $appId);
    $stmt->execute();
    header("Location: view-apply-dashboard.php");
    exit();
}

// Fetch applications
$result = $conn->query("SELECT pa.*, u.firstname, u.lastname, p.policy_name AS policy_name,
                               pav.first_name AS v_first_name,
                               pav.last_name AS v_last_name,
                               pav.address AS v_address,
                               pav.contact_number AS v_contact_number,
                               pav.email AS v_email,
                               pav.id_type AS v_id_type,
                               pav.id_photo_path AS v_id_photo
                        FROM policy_applications pa 
                        JOIN user u ON pa.user_id = u.id 
                        JOIN policy p ON pa.policy_id = p.id 
                        LEFT JOIN policy_application_verifications pav ON pav.application_id = pa.id
                        ORDER BY pa.date_applied DESC");
$applications = $result->fetch_all(MYSQLI_ASSOC);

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

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

?>

<!DOCTYPE html>
<html lang="en">
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<head>
    <meta charset="UTF-8">
    <title>Policy Applications</title>
    <style>
       body {
  margin: 0;
  font-family: Arial, sans-serif;
  background-color: #f4f4f4;
}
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
.sidebar {
  position: fixed;
  top: 50px;
  left: 0;
  width: 220px;
  height: 100%;
  background-color: #333;
  color: white;
  padding-top: 20px;
  overflow-y: auto;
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
  margin: 10px 0 0;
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
.main {
  margin-left: 240px;
  padding: 20px;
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
        .approve { background-color: green; }
        .reject { background-color: red; }

        .button {
    padding: 6px 14px;
    border: none;
    border-radius: 4px;
    color: white;
    text-decoration: none;
    font-weight: bold;
    cursor: pointer;
    display: inline-block;
    transition: background-color 0.3s ease;
    font-size: 14px;
    margin-right: 5px;
}

.approve {
    background-color: #28a745; /* bootstrap green */
}

.approve:hover {
    background-color: #218838;
}

.reject {
    background-color: #dc3545; /* bootstrap red */
}

.reject:hover {
    background-color: #c82333;
}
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
      <p><?php echo htmlspecialchars($role); ?></p>
    </div>
  <a href="admindb.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
  <!--<a href="#"><i class="fas fa-users"></i> Customer</a>-->
  <a href="category-admin.php"><i class="fas fa-list"></i> Category</a>
  <a href="policy-admin.php"><i class="fas fa-briefcase"></i> Policy</a>
  <!--<a href="#"><i class="fas fa-question-circle"></i> Questions</a>-->
  <?php if ($role === 'Admin'): ?>
    <a href="manage-user.php"><i class="fas fa-user-cog"></i> Manage User</a>
    <a href="employee.php"><i class="fas fa-user-plus"></i> Add Staff</a>
  <?php endif; ?>
  <a href="view-claims-dashboard.php"><i class="fas fa-clipboard-list"></i> View Claim</a>
    <a href="view-apply-dashboard.php"><i class="fas fa-comments"></i>Policy Apply</a>
</div>

    <div class="main">
        <h2>Policy Applications</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Policy</th>
                    <th>Status</th>
                    <th>Date Applied</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app): ?>
                <tr>
                    <td><?= $app['id'] ?></td>
                    <td><?= htmlspecialchars($app['firstname'] . ' ' . $app['lastname']) ?></td>
                    <td><?= htmlspecialchars($app['policy_name']) ?></td>
                    <td>
                        <?php $statusLabel = ($app['status'] === 'Verified') ? 'Under Review' : $app['status']; ?>
                        <?= htmlspecialchars($statusLabel) ?>
                    </td>
                    <td><?= htmlspecialchars($app['date_applied']) ?></td>
                    <td>
                        <?php if (in_array($app['status'], ['Pending','Verified','Rejected','Approved'])): ?>
                            <button class="button" style="background-color:#007bff;"
                                data-app-id="<?= (int)$app['id'] ?>"
                                data-first="<?= htmlspecialchars($app['v_first_name'] ?? '', ENT_QUOTES) ?>"
                                data-last="<?= htmlspecialchars($app['v_last_name'] ?? '', ENT_QUOTES) ?>"
                                data-address="<?= htmlspecialchars($app['v_address'] ?? '', ENT_QUOTES) ?>"
                                data-contact="<?= htmlspecialchars($app['v_contact_number'] ?? '', ENT_QUOTES) ?>"
                                data-email="<?= htmlspecialchars($app['v_email'] ?? '', ENT_QUOTES) ?>"
                                data-idtype="<?= htmlspecialchars($app['v_id_type'] ?? '', ENT_QUOTES) ?>"
                                data-photo="<?= htmlspecialchars($app['v_id_photo'] ?? '', ENT_QUOTES) ?>"
                                data-status="<?= htmlspecialchars($app['status'] ?? '', ENT_QUOTES) ?>"
                                onclick="openVerificationViewFrom(this)">
                                View Verification
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Verification Preview Modal -->
    <div id="verifyPreviewModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.5); justify-content:center; align-items:center; z-index:2000; overflow:auto;">
      <div class="modal-content" style="background:#fff; padding:20px; border-radius:8px; width:520px; position:relative; max-height:90vh; overflow-y:auto;">
        <span class="close-btn" onclick="document.getElementById('verifyPreviewModal').style.display='none'" style="position:absolute; right:12px; top:8px; font-size:22px; cursor:pointer; color:#999;">&times;</span>
        <h3>Verification Details</h3>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
          <div>
            <label>First Name</label>
            <div id="v_first_name" style="padding:8px; border:1px solid #eee; border-radius:4px; background:#fafafa;"></div>
          </div>
          <div>
            <label>Last Name</label>
            <div id="v_last_name" style="padding:8px; border:1px solid #eee; border-radius:4px; background:#fafafa;"></div>
          </div>
          <div style="grid-column:1 / span 2;">
            <label>Address</label>
            <div id="v_address" style="padding:8px; border:1px solid #eee; border-radius:4px; background:#fafafa;"></div>
          </div>
          <div>
            <label>Contact Number</label>
            <div id="v_contact" style="padding:8px; border:1px solid #eee; border-radius:4px; background:#fafafa;"></div>
          </div>
          <div>
            <label>Email</label>
            <div id="v_email" style="padding:8px; border:1px solid #eee; border-radius:4px; background:#fafafa;"></div>
          </div>
          <div style="grid-column:1 / span 2;">
            <label>ID Type</label>
            <div id="v_idtype" style="padding:8px; border:1px solid #eee; border-radius:4px; background:#fafafa;"></div>
          </div>
          <div style="grid-column:1 / span 2;">
            <label>Uploaded ID</label>
            <div style="border:1px solid #eee; border-radius:4px; padding:8px; background:#fafafa;">
              <img id="v_idphoto" src="" alt="ID Image" style="max-width:100%; max-height:360px; display:none;" />
              <div id="v_nophoto" style="color:#888;">No ID image uploaded.</div>
            </div>
          </div>
        </div>
        <div id="modalActions" style="display:none; margin-top:14px; text-align:right;">
          <a id="modalUnderReview" href="#" class="button" style="background-color:#17a2b8; margin-right:8px;" onclick="return confirm('Mark as Under Review?')">Under Review</a>
          <a id="modalApprove" href="#" class="button approve" style="margin-right:8px;" onclick="return confirm('Approve this application?')">Approve</a>
          <a id="modalReject" href="#" class="button reject" onclick="return confirm('Reject this application?')">Reject</a>
        </div>
      </div>
    </div>

    <script>
    function openVerificationViewFrom(btn){
      const first = btn.getAttribute('data-first') || '';
      const last = btn.getAttribute('data-last') || '';
      const address = btn.getAttribute('data-address') || '';
      const contact = btn.getAttribute('data-contact') || '';
      const email = btn.getAttribute('data-email') || '';
      const idtype = btn.getAttribute('data-idtype') || '';
      const photoPath = btn.getAttribute('data-photo') || '';
      const appId = btn.getAttribute('data-app-id');
      const status = (btn.getAttribute('data-status') || '').toLowerCase();

      document.getElementById('v_first_name').textContent = first;
      document.getElementById('v_last_name').textContent = last;
      document.getElementById('v_address').textContent = address;
      document.getElementById('v_contact').textContent = contact;
      document.getElementById('v_email').textContent = email;
      document.getElementById('v_idtype').textContent = idtype;

      const img = document.getElementById('v_idphoto');
      const nophoto = document.getElementById('v_nophoto');
      if (photoPath) {
        img.src = photoPath;
        img.style.display = 'block';
        nophoto.style.display = 'none';
      } else {
        img.src = '';
        img.style.display = 'none';
        nophoto.style.display = 'block';
      }

      // Wire action links
      const approveA = document.getElementById('modalApprove');
      const rejectA = document.getElementById('modalReject');
      const reviewA = document.getElementById('modalUnderReview');
      if (appId) {
        approveA.href = '?approve=' + encodeURIComponent(appId);
        rejectA.href = '?reject=' + encodeURIComponent(appId);
        // Keep backend param as Verified but label as Under Review
        reviewA.href = '?Verified=' + encodeURIComponent(appId);
      }

      // Always show actions; disable the button corresponding to current status
      const actions = document.getElementById('modalActions');
      actions.style.display = 'block';

      // Reset disabled styles
      [reviewA, approveA, rejectA].forEach(function(a){
        a.style.opacity = '1';
        a.style.pointerEvents = 'auto';
      });
      // Disable current status action
      if (status === 'verified') { // Under Review
        reviewA.style.opacity = '0.6';
        reviewA.style.pointerEvents = 'none';
      } else if (status === 'approved') {
        approveA.style.opacity = '0.6';
        approveA.style.pointerEvents = 'none';
      } else if (status === 'rejected') {
        rejectA.style.opacity = '0.6';
        rejectA.style.pointerEvents = 'none';
      }

      document.getElementById('verifyPreviewModal').style.display = 'flex';
    }

    // Close when clicking overlay
    window.addEventListener('click', function(ev){
      const modal = document.getElementById('verifyPreviewModal');
      if (ev.target === modal) modal.style.display = 'none';
    });
    </script>

</body>
</html>
