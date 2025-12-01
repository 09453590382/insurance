<?php
session_start();
require 'vendor/autoload.php';
require 'db.php'; // <-- Make sure this file sets up your $conn database connection

use Google\Client;

// Optional: revoke token locally (but no forced Google logout)
if (isset($_SESSION['access_token'])) {
    $client = new Client();
    $client->setAccessToken($_SESSION['access_token']);
    $client->revokeToken();
}

// Insert audit log before session is destroyed
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    $userIdentifier = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_identifier, action, status, role) VALUES (?, ?, ?, ?)");
    $action = "Logout";
    $status = "Success";
    $stmt->bind_param("ssss", $userIdentifier, $action, $status, $role);
    $stmt->execute();
    $stmt->close();
}

// Destroy local session
session_unset();
session_destroy();

// Redirect to login page only (no Google logout)
header("Location: Landing.php");
exit;
