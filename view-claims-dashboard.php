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

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Approve Claim (Agents only) and record audit
if (isset($_GET['approve'])) {
    $claimId = intval($_GET['approve']);

    // Only agents can approve
    if ($userRole !== 'Agent') {
        header("Location: view-claims-dashboard.php");
        exit();
    }

    // Update claim with approver and timestamp
    $stmt = $conn->prepare("UPDATE claims SET status = 'Approved', approved_by = ?, approved_at = NOW() WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $userId, $claimId);
        $stmt->execute();
        $stmt->close();
    }

    // Insert audit log entry
    $identifier = $userId . ' - ' . $userFirstName . ' ' . $userLastName;
    $action = 'CLAIM_APPROVED';
    $status = 'success';
    $role = 'agent';
    $stmt_audit = $conn->prepare("INSERT INTO audit_logs (user_identifier, action, status, role, timestamp) VALUES (?, ?, ?, ?, NOW())");
    if ($stmt_audit) {
        $stmt_audit->bind_param("ssss", $identifier, $action, $status, $role);
        $stmt_audit->execute();
        $stmt_audit->close();
    }

    header("Location: view-claims-dashboard.php");
    exit();
}

// Reject Claim
if (isset($_GET['reject'])) {
    $claimId = intval($_GET['reject']);

    // First, fetch the rejected claim's data
    $stmt = $conn->prepare("SELECT * FROM claims WHERE id = ?");
    $stmt->bind_param("i", $claimId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $claim = $result->fetch_assoc();
    
        // Set status to 'Rejected' explicitly
        $rejectedStatus = 'Rejected';
    
        // Insert into rejected_claims table with 'Rejected' status
        $stmt_insert = $conn->prepare("INSERT INTO rejected_claims (user_id, user_full_name, category, policy_name, claim_amount, description, document_paths, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_insert->bind_param(
            "isssdssss",
            $claim['user_id'],
            $claim['user_full_name'],
            $claim['category'],
            $claim['policy_name'],
            $claim['claim_amount'],
            $claim['description'],
            $claim['document_paths'],
            $rejectedStatus, // Manually setting status to 'Rejected'
            $claim['created_at']
        );
        $stmt_insert->execute();
    
        // After inserting, delete from claims table
        $stmt_delete = $conn->prepare("DELETE FROM claims WHERE id = ?");
        $stmt_delete->bind_param("i", $claimId);
        $stmt_delete->execute();
    }

    header("Location:view-claims-dashboard.php");
    exit();
}

if (isset($_POST['submit_reject'])) {
  $claimId = intval($_POST['reject_id']);
  $reason = trim($_POST['reason']);

  // Fetch claim
  $stmt = $conn->prepare("SELECT * FROM claims WHERE id = ?");
  $stmt->bind_param("i", $claimId);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows > 0) {
      $claim = $result->fetch_assoc();
      $rejectedStatus = 'Rejected';

      $stmt_insert = $conn->prepare("INSERT INTO rejected_claims (user_id, user_full_name, category, policy_name, claim_amount, description, document_paths, status, created_at,reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
      $stmt_insert->bind_param(
          "isssdsssss",
          $claim['user_id'],
          $claim['user_full_name'],
          $claim['category'],
          $claim['policy_name'],
          $claim['claim_amount'],
          $claim['description'],
          $claim['document_paths'],
          $rejectedStatus,
          $claim['created_at'],
          $reason
      );
      $stmt_insert->execute();

      $stmt_delete = $conn->prepare("DELETE FROM claims WHERE id = ?");
      $stmt_delete->bind_param("i", $claimId);
      $stmt_delete->execute();
  }

  header("Location: view-claims-dashboard.php");
  exit();
}

// Fetch all claims
$result = $conn->query("SELECT * FROM claims ORDER BY created_at DESC");
$claims = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $claims[] = $row;
    }
}

if (isset($_POST['submit_verify'])) {
  $claimId = intval($_POST['verify_claim_id']);
  $userId = intval($_POST['verify_user_id']);
  $userFullName = trim($_POST['verify_user_name']);
  $message = trim($_POST['verify_message']);
  $sentBy = $userFirstName . ' ' . $userLastName; // or use role if preferred

  // Insert verification message into claim_verifications table
  $stmt = $conn->prepare("INSERT INTO claim_verifications (claim_id, user_id, user_full_name, message, sent_by) VALUES (?, ?, ?, ?, ?)");
  if ($stmt === false) {
      die("Prepare failed: " . $conn->error);
  }
  $stmt->bind_param("iisss", $claimId, $userId, $userFullName, $message, $sentBy);
  if (!$stmt->execute()) {
      die("Execute failed: " . $stmt->error);
  }
  $stmt->close();

  // Update claim status to 'Verifying' using prepared statement
  $stmt_update = $conn->prepare("UPDATE claims SET status = 'Verifying' WHERE id = ?");
  if ($stmt_update === false) {
      die("Prepare failed for update: " . $conn->error);
  }
  $stmt_update->bind_param("i", $claimId);
  if (!$stmt_update->execute()) {
      die("Failed to update claim status: " . $stmt_update->error);
  }
  $stmt_update->close();

  header("Location: view-claims-dashboard.php");
  exit();
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Claims</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
/* Same styling you provided — copy your styles here */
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
.button {
  background-color: #00b389;
  color: white;
  padding: 5px 10px;
  text-decoration: none;
  border-radius: 4px;
  display: inline-block;
}
.button.approve {
  background-color: #28a745;
}
.button.reject {
  background-color: #dc3545;
}

.button.verifying {
  background-color: blue;
}
</style>
</head>
<body>

<div class="navbar">
  <h1>INSURANCE PROCESSING</h1>
  <a href="logout.php" class="logout">Logout</a>
</div>

<?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

<div class="main">
  <h2>View Claims</h2>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>User ID</th> <!-- Added this line -->
        <th>Full Name</th>
        <th>Category</th>
        <th>Policy Name</th>
        <th>Claim Amount</th>
        <th>Description</th>
        <th>Document</th>
        <th>Status</th>
        <th>Created At</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($claims as $claim): ?>
      <tr>
        <td><?php echo htmlspecialchars($claim['id']); ?></td>
        <td><?php echo htmlspecialchars($claim['user_id']); ?></td> <!-- Added this line -->
        <td><?php echo htmlspecialchars($claim['user_full_name']); ?></td>
        <td><?php echo htmlspecialchars($claim['category']); ?></td>
        <td><?php echo htmlspecialchars($claim['policy_name']); ?></td>
        <td><?php echo htmlspecialchars(number_format($claim['claim_amount'], 2)); ?></td>
        <td><?php echo htmlspecialchars($claim['description']); ?></td>
        <td>
        <?php if (!empty($claim['document_paths'])): ?>
  <button class="button" onclick="openDocumentModal('<?php echo htmlspecialchars(addslashes($claim['document_paths'])); ?>')">View Documents</button>
<?php else: ?>
  <small>No Document</small>
<?php endif; ?>
        </td>
        <td><?php echo htmlspecialchars($claim['status']); ?></td>
        <td><?php echo htmlspecialchars($claim['created_at']); ?></td>
        <td>
          <?php if ($claim['status'] == 'Pending' && $userRole === 'Agent'): ?>
            <a href="view-claims-dashboard.php?approve=<?php echo $claim['id']; ?>" class="button approve" onclick="return confirm('Approve this claim?')">Approve</a>
            <a href="user-messages.php?receiver_id=<?php echo $claim['user_id']; ?>&receiver_name=<?php echo urlencode($claim['user_full_name']); ?>" class="button" style="background-color:#007bff;">Verifying</a>
            <button class="button reject" onclick="openRejectModal(<?php echo $claim['id']; ?>)">Reject</button>
          <?php else: ?>
            <?php if ($claim['status'] == 'Approved'): ?>
              <a href="claim-invoice.php?id=<?php echo urlencode($claim['id']); ?>" target="_blank" class="button" style="background-color:#111827;">View Invoice</a>
            <?php else: ?>
              <small>No Action</small>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr> 
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Reject Reason Modal -->
<div id="rejectModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999;">
  <div style="background:#fff; padding:20px; width:400px; margin:100px auto; border-radius:8px; position:relative;">
    <button onclick="closeRejectModal()" style="position:absolute; top:10px; right:15px; background:none; border:none; font-size:20px; cursor:pointer;">&times;</button>
    <h3>Reject Claim</h3>
    <form method="post" action="view-claims-dashboard.php">
      <input type="hidden" name="reject_id" id="reject_id">
      <label for="reason">Reason for Rejection:</label><br>
      <textarea name="reason" id="reason" rows="4" style="width:100%;" required></textarea><br><br>
      <button type="submit" name="submit_reject" class="button reject">Submit</button>
    </form>
  </div>
</div>

<div id="verifyModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:999;">
  <div style="background:#fff; padding:20px; width:400px; margin:100px auto; border-radius:8px; position:relative;">
    <button onclick="closeVerifyModal()" style="position:absolute; top:10px; right:15px; background:none; border:none; font-size:20px; cursor:pointer;">&times;</button>
    <h3>Verification Needed</h3>
    <form method="post" action="view-claims-dashboard.php">
      <input type="hidden" name="verify_claim_id" id="verify_claim_id">
      <input type="hidden" name="verify_user_id" id="verify_user_id">
      <input type="hidden" name="verify_user_name" id="verify_user_name">
      <label for="verify_message">What more is needed?</label><br>
      <textarea name="verify_message" id="verify_message" rows="4" style="width:100%;" required></textarea><br><br>
      <button type="submit" name="submit_verify" class="button verifying">Send to User</button>
    </form>
  </div>
</div>

<div id="documentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:1000;">
  <div style="background:#fff; padding:20px; width:80%; max-width:800px; margin:50px auto; border-radius:8px; position:relative; overflow:auto; max-height:90%;">
    <button onclick="closeDocumentModal()" style="position:absolute; top:10px; right:15px; background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
    <h3>Uploaded Documents</h3>
    <div id="documentContainer" style="display:flex; flex-wrap:wrap; gap:10px;"></div>
  </div>
</div>
<script>
function openRejectModal(claimId) {
  document.getElementById('reject_id').value = claimId;
  document.getElementById('rejectModal').style.display = 'block';
}

function closeRejectModal() {
  document.getElementById('rejectModal').style.display = 'none';
}

function openVerifyModal(claimId, userId, userName) {
  document.getElementById('verify_claim_id').value = claimId;
  document.getElementById('verify_user_id').value = userId;
  document.getElementById('verify_user_name').value = userName;
  document.getElementById('verifyModal').style.display = 'block';
}

function closeVerifyModal() {
  document.getElementById('verifyModal').style.display = 'none';
}


function openDocumentModal(paths) {
  const container = document.getElementById('documentContainer');
  container.innerHTML = ''; // Clear old content
  const files = paths.split(',');

  files.forEach(path => {
    const file = path.trim();
    if (file.match(/\.(jpg|jpeg|png|gif)$/i)) {
      const img = document.createElement('img');
      img.src = file;
      img.style.width = '200px';
      img.style.border = '1px solid #ccc';
      container.appendChild(img);
    } else if (file.match(/\.pdf$/i)) {
      const link = document.createElement('a');
      link.href = file;
      link.target = '_blank';
      link.textContent = 'View PDF';
      link.className = 'button';
      container.appendChild(link);
    } else {
      const note = document.createElement('p');
      note.textContent = 'Unsupported file: ' + file;
      container.appendChild(note);
    }
  });

  document.getElementById('documentModal').style.display = 'block';
}

function closeDocumentModal() {
  document.getElementById('documentModal').style.display = 'none';
}
</script>


</body>
</html>
