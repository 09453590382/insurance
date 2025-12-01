<?php
session_start();
include('db.php');

$userId = $_SESSION['user_id'] ?? 0;

if ($_GET['action'] === 'fetch') {
    $receiverId = intval($_GET['receiver_id']);
    $stmt = $conn->prepare("SELECT sender_id, receiver_id, message, timestamp FROM messages 
                            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
                            ORDER BY timestamp ASC");
    $stmt->bind_param("iiii", $userId, $receiverId, $receiverId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $messages = [];
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    echo json_encode($messages);
    exit;
}

if ($_GET['action'] === 'send') {
    $data = json_decode(file_get_contents("php://input"), true);
    $receiverId = intval($data['receiver_id']);
    $message = trim($data['message']);

    if ($message !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, timestamp) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $userId, $receiverId, $message);
        $stmt->execute();
    }
    exit;
}
?>
