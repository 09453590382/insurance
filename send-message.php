<?php
session_start();
include('db.php');

$senderId = $_SESSION['user_id'];
$receiverId = intval($_POST['receiver_id']);
$message = trim($_POST['message']);

$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, timestamp) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("iis", $senderId, $receiverId, $message);
$stmt->execute();

header("Location: messages-portal.php?receiver_id=$receiverId&receiver_name=" . urlencode($_POST['receiver_name']));
exit;
?>
