<?php
session_start();
include('db.php');  // Include your database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the user ID from the session
    if (!isset($_SESSION['user_id'])) {
        header("Location: landing.php");
        exit();
    }

    $userId = $_SESSION['user_id'];

    // Get the form inputs
    $category = $_POST['category'];
    $policyName = $_POST['policy_name'];
    $claimAmount = $_POST['claim_amount'];
    $description = $_POST['description'];

    // Encryption parameters
    $encryptionKey = 'ihatedrugs'; // Ideally store securely in env config
    $cipher = 'AES-256-CBC';

    // Directory for storing encrypted files
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $uploadedFiles = [];

    if (isset($_FILES['documents']) && count($_FILES['documents']['name']) > 0) {
        foreach ($_FILES['documents']['name'] as $key => $fileName) {
            $tmpName = $_FILES['documents']['tmp_name'][$key];
            $originalExtension = pathinfo($fileName, PATHINFO_EXTENSION);
            $encryptedFileName = uniqid('enc_', true) . '.' . $originalExtension;
            $filePath = $uploadDir . $encryptedFileName;

            // Encrypt file content
            $fileContent = file_get_contents($tmpName);
            $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($cipher));
            $encryptedData = openssl_encrypt($fileContent, $cipher, $encryptionKey, 0, $iv);

            if ($encryptedData !== false) {
                // Save IV + encrypted data together (base64-encoded)
                $finalData = base64_encode($iv . $encryptedData);
                file_put_contents($filePath, $finalData);
                $uploadedFiles[] = $filePath;
            }
        }
    }

    // Convert paths to comma-separated string
    $documentPaths = implode(',', $uploadedFiles);

    // Insert the claim into the database
    $stmt = $conn->prepare("INSERT INTO claims (user_id, category, policy_name, claim_amount, description, document_paths, status) VALUES (?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->bind_param("issdss", $userId, $category, $policyName, $claimAmount, $description, $documentPaths);

    if ($stmt->execute()) {
        echo "Claim submitted successfully!";
    } else {
        echo "Error submitting claim: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
} else {
    // Redirect if not POST
    header("Location: landing.php");
    exit();
}
?>
