<?php
// view-encrypted-file.php
session_start();
include 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.0 403 Forbidden');
    echo "Access denied";
    exit;
}

// Encryption key and method configuration - must match the ones in user-messages.php
define('ENCRYPTION_KEY', 'YOUR_STRONG_ENCRYPTION_KEY_HERE');
define('ENCRYPTION_METHOD', 'aes-256-cbc');

/**
 * Decrypts data using OpenSSL
 * @param string $data Encrypted data (base64 encoded)
 * @return string|false Decrypted data or false on failure
 */
function decryptData($data) {
    $data = base64_decode($data);
    if ($data === false) return false;
    
    $ivlen = openssl_cipher_iv_length(ENCRYPTION_METHOD);
    $iv = substr($data, 0, $ivlen);
    $encrypted = substr($data, $ivlen);
    
    return openssl_decrypt($encrypted, ENCRYPTION_METHOD, ENCRYPTION_KEY, 0, $iv);
}

// Get attachment ID from request
$attachment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$attachment_id) {
    header('HTTP/1.0 400 Bad Request');
    echo "Invalid request";
    exit;
}

// Fetch attachment info
$stmt = $conn->prepare("
    SELECT ma.*, m.sender_id, m.receiver_id
    FROM message_attachments ma
    JOIN messages m ON ma.message_id = m.id
    WHERE ma.id = ?
");
$stmt->bind_param("i", $attachment_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('HTTP/1.0 404 Not Found');
    echo "File not found";
    exit;
}

$attachment = $result->fetch_assoc();

// Security check: ensure the user has access to this attachment
// Users can only view attachments from conversations they're part of
$logged_in_user_id = $_SESSION['user_id'];
if ($attachment['sender_id'] != $logged_in_user_id && $attachment['receiver_id'] != $logged_in_user_id) {
    header('HTTP/1.0 403 Forbidden');
    echo "Access denied";
    exit;
}

// Get file path and check if file exists
$file_path = $attachment['file_path'];
if (!file_exists($file_path)) {
    header('HTTP/1.0 404 Not Found');
    echo "File not found";
    exit;
}

// Read encrypted file content
$encrypted_content = file_get_contents($file_path);

// Decrypt the file
$decrypted_content = decryptData($encrypted_content);
if ($decrypted_content === false) {
    header('HTTP/1.0 500 Internal Server Error');
    echo "Decryption failed";
    exit;
}

// Get MIME type based on original filename
$original_filename = $attachment['original_filename'] ?? basename($file_path);
$file_ext = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));

// Common MIME types
$mime_types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'txt' => 'text/plain',
    // Add more as needed
];

$mime_type = $mime_types[$file_ext] ?? 'application/octet-stream';

// Output headers
header('Content-Type: ' . $mime_type);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

// For images, we want to display them inline
if (strpos($mime_type, 'image/') === 0) {
    header('Content-Disposition: inline; filename="' . $original_filename . '"');
} else {
    // For other files, we want to force download
    header('Content-Disposition: attachment; filename="' . $original_filename . '"');
}

// Output decrypted content
echo $decrypted_content;
exit;
?>