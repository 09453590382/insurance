<?php
include 'db.php';
$file_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT file_path, expiry_date FROM message_attachments WHERE id = ?");
$stmt->bind_param("i", $file_id);
$stmt->execute();
$result = $stmt->get_result();
$file = $result->fetch_assoc();

if (!$file) {
    die("File not found.");
}

if (strtotime($file['expiry_date']) < time()) {
    die("File has expired.");
}

$filepath = $file['file_path'];
if (file_exists($filepath)) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
    readfile($filepath);
    exit;
} else {
    die("File missing on server.");
}
?>
