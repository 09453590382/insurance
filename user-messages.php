<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

// Get user ID from session
$userId = $_SESSION['user_id'];

include 'db.php';

if (!function_exists('isImage')) {
    function isImage($filename) {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
        return in_array($ext, $image_extensions);
    }
}

if (!function_exists('encryptFile')) {
    function encryptFile($data, $key = 'your_secret_key_here') {
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }
}

if (!function_exists('decryptFile')) {
    function decryptFile($encryptedData, $key = 'your_secret_key_here') {
        $data = base64_decode($encryptedData);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
}

if (!function_exists('encryptMessage')) {
    function encryptMessage($message, $key = 'your_secret_key_here') {
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($message, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }
}

if (!function_exists('decryptMessage')) {
    function decryptMessage($encryptedData, $key = 'your_secret_key_here') {
        if (empty($encryptedData)) return '';
        $data = base64_decode($encryptedData);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }
}

// Function to generate expired image placeholder
if (!function_exists('generateExpiredImagePlaceholder')) {
    function generateExpiredImagePlaceholder() {
        // Create a simple PNG image with "EXPIRED" text
        $width = 200;
        $height = 150;
        $image = imagecreate($width, $height);
        
        // Colors
        $bg_color = imagecolorallocate($image, 220, 220, 220); // Light gray background
        $text_color = imagecolorallocate($image, 128, 128, 128); // Dark gray text
        $border_color = imagecolorallocate($image, 180, 180, 180); // Border color
        
        // Fill background
        imagefill($image, 0, 0, $bg_color);
        
        // Add border
        imagerectangle($image, 0, 0, $width-1, $height-1, $border_color);
        
        // Add text
        $font_size = 5;
        $text = "IMAGE EXPIRED";
        $text_width = imagefontwidth($font_size) * strlen($text);
        $text_height = imagefontheight($font_size);
        
        $x = ($width - $text_width) / 2;
        $y = ($height - $text_height) / 2;
        
        imagestring($image, $font_size, $x, $y, $text, $text_color);
        
        // Output image
        ob_start();
        imagepng($image);
        $image_data = ob_get_contents();
        ob_end_clean();
        imagedestroy($image);
        
        return $image_data;
    }
}

$logged_in_user_id = $_SESSION['user_id'] ?? 0;
if (!$logged_in_user_id) {
    die("You must be logged in to view messages.");
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'Agent' && $_SESSION['role'] != 'PolicyHolder')) {
    die('You are not authorized to access this page.');
}

$receiver_id = isset($_GET['receiver_id']) ? intval($_GET['receiver_id']) : 0;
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

// Handle file serving - FIXED VERSION
if (isset($_GET['file_id'])) {
    $file_id = intval($_GET['file_id']);
    $stmt = $conn->prepare("SELECT file_blob, mime_type, expires_at FROM message_attachments WHERE id = ?");
    $stmt->bind_param("i", $file_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($file = $result->fetch_assoc()) {
        $current_time = new DateTime();
        
        // Handle case where expires_at might be NULL
        if ($file['expires_at'] === null) {
            // If no expiration date set, treat as expired for security
            $is_expired = true;
        } else {
            $expires_at = new DateTime($file['expires_at']);
            $is_expired = $current_time > $expires_at;
        }
        
        if ($is_expired) {
            // File has expired, show placeholder for everyone
            if (strpos($file['mime_type'], 'image/') === 0) {
                header('Content-Type: image/png');
                header('Content-Disposition: inline');
                header('Cache-Control: no-cache, no-store, must-revalidate');
                header('Pragma: no-cache');
                header('Expires: 0');
                echo generateExpiredImagePlaceholder();
            } else {
                // For non-images, show a text message
                header('Content-Type: text/plain');
                header('Cache-Control: no-cache, no-store, must-revalidate');
                echo "This file has expired and is no longer available.";
            }
        } else {
            // File is still valid, decrypt and serve
            $decrypted_data = decryptFile($file['file_blob']);
            header('Content-Type: ' . $file['mime_type']);
            header('Content-Disposition: inline');
            echo $decrypted_data;
        }
        exit;
    } else {
        // File not found
        header('HTTP/1.0 404 Not Found');
        echo "File not found.";
        exit;
    }
    $stmt->close();
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $receiver_id) {
    $message = $_POST['message'] ?? '';
    if ($message !== '' || !empty($_FILES['attachments']['name'][0])) {
        // Encrypt the message before storing
        $encryptedMessage = $message ? encryptMessage($message) : '';
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $logged_in_user_id, $receiver_id, $encryptedMessage);
        $stmt->execute();
        $message_id = $stmt->insert_id;
        $stmt->close();

        // Handle file attachments with proper expiration date
        if (!empty($_FILES['attachments']['name'][0])) {
            foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_data = file_get_contents($tmp_name);
                    $encrypted_blob = encryptFile($file_data);
                    $mime_type = $_FILES['attachments']['type'][$key];
                    
                    // Set expiration date - YOU CAN ADJUST THIS VALUE
                    // Current setting: 30 days from now
                    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
                    
                    // For testing expired files, uncomment the line below:
                    // $expires_at = date('Y-m-d H:i:s', strtotime('-1 day')); // Already expired
                    
                    $stmt = $conn->prepare("INSERT INTO message_attachments (message_id, file_blob, mime_type, is_encrypted, expires_at) VALUES (?, ?, ?, 1, ?)");
                    $stmt->bind_param("isss", $message_id, $encrypted_blob, $mime_type, $expires_at);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }
    }
    header("Location: user-messages.php?receiver_id=$receiver_id");
    exit;
}

// Load chat partners
$partners = [];
$stmt = $conn->prepare("
    SELECT DISTINCT u.id, u.firstname
    FROM user u
    JOIN messages m ON (u.id = m.sender_id OR u.id = m.receiver_id)
    WHERE (m.sender_id = ? OR m.receiver_id = ?) AND u.id != ?
");
$stmt->bind_param("iii", $logged_in_user_id, $logged_in_user_id, $logged_in_user_id);
$stmt->execute();
$partners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get receiver info
$receiver = null;
if ($receiver_id) {
    $stmt = $conn->prepare("SELECT * FROM user WHERE id = ?");
    $stmt->bind_param("i", $receiver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $receiver = $result->fetch_assoc();
    $stmt->close();
}

// Load encrypted messages from DB (ciphertexts)
$messages = [];
if ($receiver_id) {
    $stmt = $conn->prepare("
        SELECT m.*, u.firstname
        FROM messages m
        JOIN user u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?)
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.timestamp ASC
    ");
    $stmt->bind_param("iiii", $logged_in_user_id, $receiver_id, $receiver_id, $logged_in_user_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $sql_update = "UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0 AND sender_id = ?";
    $stmt = $conn->prepare($sql_update);
    $stmt->bind_param("ii", $logged_in_user_id, $receiver_id);
    $stmt->execute();

    $sql_unread = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = 0";
    $stmt_unread = $conn->prepare($sql_unread);
    $stmt_unread->bind_param("i", $logged_in_user_id);
    $stmt_unread->execute();
    $result_unread = $stmt_unread->get_result();
    $unreadData = $result_unread->fetch_assoc();
    $msgCount = (int)$unreadData['unread_count'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Messages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #222;
            color: white;
            padding: 10px 20px;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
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
            margin-top: 60px;
            margin-left: 240px;
            padding: 20px;
        }

        .chat-container {
            display: flex;
            height: 600px;
            border: 1px solid #ccc;
        }

        .chat-sidebar {
            width: 250px;
            background: #f0f0f0;
            overflow-y: auto;
        }

        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background: #007bff;
            color: white;
            padding: 15px;
        }

        .chat-messages {
            padding: 15px;
            background: #fff;
            flex: 1;
            overflow-y: scroll;
        }

        .chat-input {
            padding: 15px;
            border-top: 1px solid #ccc;
            background: #f9f9f9;
        }

        .message {
            margin-bottom: 10px;
        }

        .sent {
            text-align: right;
        }

        .received {
            text-align: left;
        }

        .contact-link {
            display: block;
            padding: 10px 15px;
            border-bottom: 1px solid #ddd;
            color: #000;
            text-decoration: none;
        }

        .contact-link:hover {
            background: #e6e6e6;
        }

        .active-contact {
            background: #d0d0d0;
        }

        .attachment {
            font-size: 14px;
            margin-top: 5px;
            display: block;
        }

        .expired-image {
            opacity: 0.5;
            filter: grayscale(100%);
            border: 2px dashed #ccc;
            cursor: default !important;
        }

        .clickable-image {
            cursor: pointer;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.9);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            margin: 0;
            padding: 0;
            max-width: 100%;
            max-height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #modalImage {
            max-width: none;
            max-height: none;
            width: auto;
            height: 90vh;
            border: 5px solid white;
            box-shadow: 0 0 20px #000;
        }
        
        .close {
            position: fixed;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            z-index: 10000;
        }

        .expired-text {
            color: #dc3545;
            font-weight: bold;
            font-size: 12px;
            margin-top: 2px;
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
    <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
    <a href="user-messages.php" style="display: flex; justify-content: space-between; align-items: center;">
        <span><i class="fas fa-comments"></i> Messages</span>
        <?php if (!empty($msgCount)): ?>
            <span style="background: #00c0ef; color: white; padding: 2px 8px; border-radius: 50%; font-size: 12px;">
                <?= ($msgCount > 20) ? '20+' : $msgCount ?>
            </span>
        <?php endif; ?>
    </a>
    <a href="contact-support.php"><i class="fas fa-envelope"></i> Contact Support</a>
</div>

<div class="main">
    <div class="chat-container">
    <div class="chat-sidebar">
    <h5 class="text-center mt-3">Your Chats</h5>
    <?php foreach ($partners as $partner): ?>
        <?php
        // Check for unread messages from this partner
        $stmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND sender_id = ? AND is_read = 0");
        $stmt->bind_param("ii", $logged_in_user_id, $partner['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        $unreadMessages = $result->fetch_assoc();
        $unreadCount = $unreadMessages['unread_count'];
        $stmt->close();
        ?>
        <a class="contact-link <?= $partner['id'] == $receiver_id ? 'active-contact' : '' ?>"
           href="?receiver_id=<?= $partner['id'] ?>" 
           style="font-weight: <?= $unreadCount > 0 ? 'bold' : 'normal' ?>;">
            <?= htmlspecialchars($partner['firstname']) ?>
            <?php if ($unreadCount > 0): ?>
                <span style="background: #00c0ef; color: white; padding: 2px 8px; border-radius: 50%; font-size: 12px;">
                    <?= ($unreadCount > 20) ? '20+' : $unreadCount ?>
                </span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="chat-main">
    <div class="chat-header">
        <?php if ($receiver): ?>
            <?php
            if ($receiver['role'] == 'Agent') {
                // Display "Insurance Agent" if the receiver is an agent
                echo "Insurance Agent - " . htmlspecialchars($receiver['firstname']);
            } else {
                // Display just the name if the receiver is not an agent (i.e., PolicyHolder)
                echo htmlspecialchars($receiver['firstname']);
            }
            ?>
        <?php else: ?>
            Select a conversation
        <?php endif; ?>
    </div>

    <div class="chat-messages">
        <?php foreach ($messages as $msg): ?>
            <div class="message <?= $msg['sender_id'] == $logged_in_user_id ? 'sent' : 'received' ?>">
                <div class="bg-light d-inline-block p-2 rounded">
                    <strong><?= htmlspecialchars($msg['firstname']) ?>:</strong><br>
                    <?= nl2br(htmlspecialchars(decryptMessage($msg['message']))) ?><br>
                    <small class="text-muted"><?= $msg['timestamp'] ?></small>
                    <?php
                    $stmt = $conn->prepare("SELECT id, mime_type, expires_at FROM message_attachments WHERE message_id = ?");
                    $stmt->bind_param("i", $msg['id']);
                    $stmt->execute();
                    $attachments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt->close();
                    ?>
                    <?php foreach ($attachments as $att): ?>
                        <?php 
                        $current_time = new DateTime();
                        if ($att['expires_at'] === null) {
                            $is_expired = true; // Treat as expired if no expiration date
                        } else {
                            $expires_at = new DateTime($att['expires_at']);
                            $is_expired = $current_time > $expires_at;
                        }
                        ?>
                        <?php if (strpos($att['mime_type'], 'image/') === 0): ?>
                            <img src="?file_id=<?= $att['id'] ?>" 
                                 alt="<?= $is_expired ? 'Expired Image' : 'Attachment Image' ?>" 
                                 class="<?= $is_expired ? 'expired-image' : 'clickable-image' ?>" 
                                 style="max-width: 200px; max-height: 150px; display: block; margin-top: 5px; border-radius: 5px;">
                            <?php if ($is_expired): ?>
                                <div class="expired-text">This image has expired</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php if ($is_expired): ?>
                                <span class="attachment text-muted">📎 File (Expired)</span>
                            <?php else: ?>
                                <a href="?file_id=<?= $att['id'] ?>" target="_blank" class="attachment">📎 File</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

            <?php if ($receiver): ?>
                <form method="post" class="chat-input" enctype="multipart/form-data" id="chatForm">
                    <div class="input-group mb-2">
                        <input type="text" name="message" id="messageInput" class="form-control" placeholder="Type a message...">
                        <button class="btn btn-primary" type="submit">Send</button>
                    </div>
                    <input type="file" name="attachments[]" id="fileInput" multiple class="form-control mb-2">
                    <div id="filePreview" class="mb-2"></div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

 <div id="imageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; 
        background: rgba(0,0,0,0.8); justify-content:center; align-items:center; z-index:1000;">
    <span id="closeModal" 
            style="position:absolute; top:20px; right:30px; font-size:40px; color:white; cursor:pointer;">&times;</span>
    <img id="modalImage" src="" 
        style="max-width: 98%; max-height: 98%; border: 5px solid white; box-shadow: 0 0 20px #000;">
    </div>

<script>
document.getElementById('fileInput').addEventListener('change', function () {
    const preview = document.getElementById('filePreview');
    preview.innerHTML = '';
    Array.from(this.files).forEach(file => {
        const div = document.createElement('div');
        div.textContent = `📎 File selected: ${file.name}`;
        preview.appendChild(div);
    });
});

document.getElementById('chatForm').addEventListener('submit', function(e) {
    const msg = document.getElementById('messageInput').value.trim();
    const files = document.getElementById('fileInput').files;
    if (msg === '' && files.length === 0) {
        e.preventDefault();
        alert('Please type a message or select files to send.');
    }
});

 document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    const closeBtn = document.getElementById('closeModal');

    // Only allow non-expired images to be clicked
    document.querySelectorAll('.clickable-image').forEach(img => {
        img.addEventListener('click', function() {
        modal.style.display = 'flex';
        modalImg.src = this.src;
        });
    });

    // Prevent expired images from being clicked
    document.querySelectorAll('.expired-image').forEach(img => {
        img.addEventListener('click', function(e) {
            e.preventDefault();
            alert('This image has expired and cannot be viewed.');
        });
    });

    closeBtn.addEventListener('click', function() {
        modal.style.display = 'none';
        modalImg.src = '';
    });

    // Also close if user clicks outside the image
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
        modal.style.display = 'none';
        modalImg.src = '';
        }
    });
    }); 
</script>

</body>
</html>