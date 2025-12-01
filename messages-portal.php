<?php
session_start();
include 'db.php'; // your mysqli-based DB connection

$logged_in_user_id = $_SESSION['user_id'] ?? 1;

$sql_user = "SELECT id, firstname, lastname, role FROM user WHERE id = ?";
$stmt = $conn->prepare($sql_user);
$stmt->bind_param("i", $logged_in_user_id);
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

$receiver_id = isset($_GET['receiver_id']) ? intval($_GET['receiver_id']) : 0;

// Handle message sending with file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $receiver_id) {
    $message = trim($_POST['message'] ?? '');

    if ($message !== '' || !empty($_FILES['attachments']['name'][0])) {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $logged_in_user_id, $receiver_id, $message);
        $stmt->execute();
        $message_id = $stmt->insert_id;
        $stmt->close();

        // Upload files
        if (!empty($_FILES['attachments']['name'][0])) {
            $upload_dir = "uploads/";
            foreach ($_FILES['attachments']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                    $original_name = basename($_FILES['attachments']['name'][$key]);
                    $unique_name = time() . "_" . uniqid() . "_" . $original_name;
                    $target_path = $upload_dir . $unique_name;

                    if (move_uploaded_file($tmp_name, $target_path)) {
                        $stmt = $conn->prepare("INSERT INTO message_attachments (message_id, file_path) VALUES (?, ?)");
                        $stmt->bind_param("is", $message_id, $target_path);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
    }

    header("Location: messages-portal.php?receiver_id=$receiver_id");
    exit;
}

// Get receiver details
$receiver = null;
if ($receiver_id) {
    $stmt = $conn->prepare("SELECT * FROM user WHERE id = ?");
    $stmt->bind_param("i", $receiver_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $receiver = $result->fetch_assoc();
    $stmt->close();
}

// Get chat history
$messages = [];
if ($receiver_id) {
    $stmt = $conn->prepare("
        SELECT m.*, u.firstname, u.lastname 
        FROM messages m 
        JOIN user u ON u.id = m.sender_id 
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.timestamp ASC
    ");
    $stmt->bind_param("iiii", $logged_in_user_id, $receiver_id, $receiver_id, $logged_in_user_id);
    $stmt->execute();
    $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Get user list
$users = [];
$stmt = $conn->prepare("SELECT id, firstname, lastname, role FROM user WHERE id != ?");
$stmt->bind_param("i", $logged_in_user_id);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Messages Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
        }

        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1030;
            background-color: #222;
            color: white;
            padding: 10px 20px;
        }

        .main-container {
            display: flex;
            margin-top: 60px; /* space for navbar */
            height: calc(100vh - 60px);
        }

        .sidebar {
            width: 220px;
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

        .sidebar a {
            display: block;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
        }

        .sidebar a:hover {
            background-color: #444;
        }

        .chat-container {
            flex: 1;
            display: flex;
            height: 100%;
        }

        .user-sidebar {
            width: 300px;
            border-right: 1px solid #ccc;
            overflow-y: auto;
            background-color: #f9f9f9;
        }

        .chat-box {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }

        .message {
            margin-bottom: 15px;
        }

        .sent {
            text-align: right;
        }

        .received {
            text-align: left;
        }

        .message-form {
            padding: 20px;
            border-top: 1px solid #ccc;
        }

        .user-list-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }

        .user-list-item:hover {
            background-color: #f1f1f1;
        }

        .chat-header {
            background-color: #007bff;
            color: white;
            padding: 15px;
        }
    </style>
</head>
<body>

<div class="navbar d-flex justify-content-between align-items-center">
    <h1 class="h5 mb-0">Messages Portal</h1>
    <a href="logout.php" class="logout btn btn-sm btn-info">Logout</a>
</div>

<div class="main-container">
    <!-- Left Sidebar -->
    <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

    <!-- Chat Area -->
    <div class="chat-container">
        <!-- User list -->
        <div class="user-sidebar">
            <h5 class="p-3">Users</h5>
            <?php foreach ($users as $user): ?>
                <div class="user-list-item">
                    <a href="?receiver_id=<?= $user['id'] ?>" class="text-decoration-none text-dark">
                        <?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?>
                        <small class="text-muted">(<?= $user['role'] ?>)</small>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Chat Box -->
        <div class="chat-box">
            <div class="chat-header">
                <strong>
                    <?= $receiver ? htmlspecialchars($receiver['firstname'] . ' ' . $receiver['lastname']) : 'Select a user to start chatting' ?>
                </strong>
            </div>

            <div class="messages">
                <?php foreach ($messages as $msg): ?>
                    <div class="message <?= $msg['sender_id'] == $logged_in_user_id ? 'sent' : 'received' ?>">
                        <div class="bg-light p-2 d-inline-block rounded">
                            <strong><?= htmlspecialchars($msg['firstname']) ?>:</strong><br>
                            <?= nl2br(htmlspecialchars($msg['message'])) ?><br>
                            <small class="text-muted"><?= $msg['timestamp'] ?></small>

                            <?php
                            $stmt = $conn->prepare("SELECT file_path FROM message_attachments WHERE message_id = ?");
                            $stmt->bind_param("i", $msg['id']);
                            $stmt->execute();
                            $attachments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                            $stmt->close();
                            ?>

                            <?php foreach ($attachments as $att): ?>
                                <br><a href="<?= htmlspecialchars($att['file_path']) ?>" target="_blank">📎 <?= basename($att['file_path']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($receiver): ?>
                <form method="post" enctype="multipart/form-data" class="message-form">
                    <div class="input-group">
                        <input type="text" name="message" class="form-control" placeholder="Type your message...">
                        <button class="btn btn-primary">Send</button>
                    </div>
                    <div class="mt-2">
                        <input type="file" name="attachments[]" multiple class="form-control">
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>
