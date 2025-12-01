<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

$userId = $_SESSION['user_id'];

include('db.php');

// Fetch user details based on user_id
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

// Handle form submission
if (isset($_POST['send_message'])) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $stmt = $conn->prepare("INSERT INTO support_messages (user_id, message, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $userId, $message);
        $stmt->execute();
        $success = "Your message has been sent to support.";
    } else {
        $error = "Please enter a message.";
    }
}

// Fetch previous messages from this user (optional)
$stmt = $conn->prepare("SELECT message, created_at FROM support_messages WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result_messages = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Contact Support</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
/* Same styling as your existing page with minor tweaks for message area */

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
  background-color: #fff;
  min-height: 90vh;
  border-radius: 8px;
}

h2 {
  margin-top: 0;
}

form textarea {
  width: 100%;
  height: 120px;
  padding: 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
  resize: vertical;
  font-size: 16px;
  margin-bottom: 10px;
  box-sizing: border-box;
}

form button {
  background-color: #00b389;
  color: white;
  padding: 10px 15px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 16px;
}

form button:hover {
  background-color: #009e79;
}

.message-list {
  margin-top: 30px;
  max-height: 300px;
  overflow-y: auto;
  border: 1px solid #ddd;
  padding: 10px;
  border-radius: 6px;
  background: #fafafa;
}

.message-item {
  border-bottom: 1px solid #ddd;
  padding: 8px 0;
}

.message-item:last-child {
  border-bottom: none;
}

.message-timestamp {
  font-size: 12px;
  color: #888;
}

.success {
  color: green;
  margin-bottom: 10px;
}

.error {
  color: red;
  margin-bottom: 10px;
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
  <a href="category-admin.php"><i class="fas fa-list"></i> Category</a>
  <a href="policy-admin.php"><i class="fas fa-briefcase"></i> Policy</a>
  <?php if ($role === 'Admin'): ?>
    <a href="manage-user.php"><i class="fas fa-user-cog"></i> Manage User</a>
    <a href="employee.php"><i class="fas fa-user-plus"></i> Add Staff</a>
  <?php endif; ?>
  <a href="view-claims-dashboard.php"><i class="fas fa-clipboard-list"></i> View Claim</a>
  <a href="view-apply-dashboard.php"><i class="fas fa-comments"></i>Policy Apply</a>
  <a href="contact-support.php" style="background-color: #00b389;"> <i class="fas fa-headset"></i> Contact Support</a>
</div>

<div class="main">
  <h2>Contact Support</h2>

  <?php if (isset($success)): ?>
    <p class="success"><?php echo htmlspecialchars($success); ?></p>
  <?php elseif (isset($error)): ?>
    <p class="error"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <form method="POST" action="contact-support.php">
    <textarea name="message" placeholder="Write your message to support here..." required></textarea>
    <button type="submit" name="send_message">Send Message</button>
  </form>

  <div class="message-list">
    <h3>Your Previous Messages</h3>
    <?php if ($result_messages->num_rows > 0): ?>
      <?php while ($row = $result_messages->fetch_assoc()): ?>
        <div class="message-item">
          <div><?php echo nl2br(htmlspecialchars($row['message'])); ?></div>
          <div class="message-timestamp"><?php echo htmlspecialchars($row['created_at']); ?></div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>No previous messages.</p>
    <?php endif; ?>
  </div>

</div>

</body>
</html>
