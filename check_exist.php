<?php
require 'db.php';

header('Content-Type: application/json');

$response = ['exists' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['username'])) {
        $username = $_POST['username'];
        $stmt = $conn->prepare("SELECT id FROM user WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        $response['exists'] = $stmt->num_rows > 0;
        $stmt->close();
    } elseif (!empty($_POST['email'])) {
        $email = $_POST['email'];
        $stmt = $conn->prepare("SELECT id FROM user WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        $response['exists'] = $stmt->num_rows > 0;
        $stmt->close();
    }
}

echo json_encode($response);
?>
