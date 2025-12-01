<?php
session_start();
include('db.php');
$userId = $_SESSION['user_id'];

// Fetch notifications
$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

// Mark all as read
$conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $userId");
?>
<!DOCTYPE html>
<html>
<head>
  <title>Your Notifications</title>
</head>
<body>
  <h2>Notifications</h2>
  <?php while ($row = $result->fetch_assoc()): ?>
    <div style="margin-bottom:20px; padding:10px; border:1px solid #ccc;">
      <p><strong><?php echo htmlspecialchars($row['message']); ?></strong></p>
      <form action="upload-supporting-doc.php" method="POST" enctype="multipart/form-data">
        <label>Upload Document:</label>
        <input type="file" name="document" required>
        <input type="hidden" name="notification_id" value="<?php echo $row['id']; ?>">
        <button type="submit">Submit</button>
      </form>
    </div>
  <?php endwhile; ?>
</body>
</html>
