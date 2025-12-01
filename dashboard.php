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
    $userFirstName = 'Unknown';
    $userLastName = 'User';
    $userRole = 'Unknown';
}

$userFullName = $userFirstName . ' ' . $userLastName;

// Count users
$sql = "SELECT COUNT(*) AS total_users FROM user";
$result = $conn->query($sql);
$totalUsers = ($result->num_rows > 0) ? $result->fetch_assoc()['total_users'] : 0;

// Count categories
$sql_categories = "SELECT COUNT(*) AS total_categories FROM category";
$result_categories = $conn->query($sql_categories);
$totalCategories = ($result_categories->num_rows > 0) ? $result_categories->fetch_assoc()['total_categories'] : 0;

// Count policies
$sql_policy = "SELECT COUNT(*) AS total_policy FROM policy";
$result_policy = $conn->query($sql_policy);
$totalPolicy = ($result_policy->num_rows > 0) ? $result_policy->fetch_assoc()['total_policy'] : 0;

// Fetch verification messages for the logged-in user
$sql_unread = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = 0";
$stmt_unread = $conn->prepare($sql_unread);
$stmt_unread->bind_param("i", $userId);
$stmt_unread->execute();
$result_unread = $stmt_unread->get_result();
$unreadData = $result_unread->fetch_assoc();
$msgCount = (int)$unreadData['unread_count'];

$sql_pending_claims = "SELECT COUNT(*) AS pending_claims FROM claims WHERE user_id = ? AND status = 'Pending'";
$stmt_pending_claims = $conn->prepare($sql_pending_claims);
$stmt_pending_claims->bind_param("i", $userId);
$stmt_pending_claims->execute();
$result_pending_claims = $stmt_pending_claims->get_result();
$pendingClaimsData = $result_pending_claims->fetch_assoc();
$pendingClaims = (int)$pendingClaimsData['pending_claims'];

$conn->close();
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

    /* Verification messages table */
    table {
      width: 100%;
      background: #fff;
      border-collapse: collapse;
      margin-top: 30px;
      border-radius: 8px;
      overflow: hidden;
    }

    th, td {
      padding: 12px;
      text-align: left;
    }

    th {
      background-color: #4a56e2;
      color: white;
    }

    tr:nth-child(even) {
      background-color: #f2f2f2;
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
      <p><?php echo htmlspecialchars($userFullName); ?></p>
      <small>ID: <?php echo htmlspecialchars($userId); ?></small>
      <p><?php echo ucfirst($userRole); ?></p>
    </div>
    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="claims-dashboard.php"><i class="fas fa-file-medical"></i> Submit Claim</a>
    <a href="view-policy.php"><i class="fas fa-clipboard-list"></i> View Policies</a>
    <a href="claim-history.php"><i class="fas fa-hourglass-half"></i> Track Claims</a>
    <a href="user-messages.php" style="display: flex; justify-content: space-between; align-items: center;">
  <span><i class="fas fa-comments"></i> Messages</span>
  <?php if ($msgCount > 0): ?>
    <span style="background: #00c0ef; color: white; padding: 2px 8px; border-radius: 50%; font-size: 12px;">
      <?php echo ($msgCount > 20) ? '20+' : $msgCount; ?>
    </span>
  <?php endif; ?>
</a> 
  </div>

  <div class="main">
    <div class="cards">
      <div class="card">
        <i class="fas fa-users"></i>
        <div class="label">Pending Claim</div>
        <div class="value"><?php echo $pendingClaims; ?></div>
      </div>
      <div class="card">
        <i class="fas fa-briefcase"></i>
        <div class="label">Listed Policies</div>
        <div class="value"><?php echo $totalPolicy ?></div>
      </div>
      <div class="card">
        <i class="fas fa-list"></i>
        <div class="label">Listed Categories</div>
        <div class="value"><?php echo $totalCategories; ?></div>
      </div>
      <div class="card">
        <i class="fas fa-question-circle"></i>
        <div class="label">Total Question</div>
        <div class="value">0</div>
      </div>
    </div>

    <!-- Verification Messages 
    <h2 style="margin-top: 40px;">Verification Messages</h2>
    <?php if (empty($verificationMessages)): ?>
      <p style="background: #fff; padding: 15px; border-radius: 8px;">No verification messages at this time.</p>
    <?php else: ?>
      <table>
  <thead>
    <tr>
      <th>Claim ID</th>
      <th>Message</th>
      <th>Sent By</th>
      <th>Date</th>
      <th>Action</th> New column 
  </thead>
  <tbody>
    <?php foreach ($verificationMessages as $msg): ?>
      <tr>
        <td><?php echo htmlspecialchars($msg['claim_id']); ?></td>
        <td><?php echo nl2br(htmlspecialchars($msg['message'])); ?></td>
        <td><?php echo htmlspecialchars($msg['sent_by']); ?></td>
        <td><?php echo htmlspecialchars($msg['sent_at']); ?></td>
        <td>
          <form action="messages-portal.php" method="GET" style="margin: 0;">
            <input type="hidden" name="claim_id" value="<?php echo htmlspecialchars($msg['claim_id']); ?>">
            <input type="hidden" name="receiver_name" value="<?php echo htmlspecialchars($msg['sent_by']); ?>">
            <button type="submit" style="background: #00c0ef; color: white; padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer;">
              Reply
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

    <?php endif; ?>
  </div>-->

</body>
</html>
