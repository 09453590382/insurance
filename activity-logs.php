<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

$userId = $_SESSION['user_id'];
include('db.php');

// Fetch user info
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

// Fetch audit logs
$sql_audit = "SELECT user_identifier, action, status, role, timestamp FROM audit_logs ORDER BY timestamp DESC LIMIT 50";
$result_audit = $conn->query($sql_audit);

// Unread messages
$sql_unread = "SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = 0";
$stmt_unread = $conn->prepare($sql_unread);
$stmt_unread->bind_param("i", $userId);
$stmt_unread->execute();
$result_unread = $stmt_unread->get_result();
$unreadData = $result_unread->fetch_assoc();
$msgCount = (int)$unreadData['unread_count'];

$messageLink = "messages-portal.php"; // define it if not already
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Insurance Management Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #f4f4f4;
    }

    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background-color: #222;
      color: white;
      padding: 10px 20px;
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

    .content-wrapper {
      margin-left: 240px;
      padding: 20px;
    }

    .audit-logs {
      background: white;
      border-radius: 8px;
      padding: 15px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      overflow-y: auto;
      max-height: 600px;
      font-size: 14px;
      margin-bottom: 20px;
    }

    .audit-logs h2 {
      margin-top: 0;
      font-size: 18px;
      color: #333;
    }

    .audit-logs table {
      width: 100%;
      border-collapse: collapse;
    }

    .audit-logs th, .audit-logs td {
      text-align: left;
      padding: 6px 8px;
      border-bottom: 1px solid #ddd;
    }

    .audit-logs th {
      background-color: #4a56e2;
      color: white;
    }

    .audit-logs tbody tr:hover {
      background-color: #f1f1f1;
    }

    .toggle-buttons {
      display: flex;
      gap: 10px;
      margin-left: 240px;
      padding: 20px 20px 0;
    }

    .toggle-buttons button {
      padding: 8px 16px;
      border: none;
      border-radius: 5px;
      color: white;
      cursor: pointer;
    }

    .toggle-buttons button:first-child {
      background-color: #4a56e2;
    }

    .toggle-buttons button:last-child {
      background-color: #00c0ef;
    }



    .no-attachment {
      color: #999;
      font-style: italic;
    }

    .attachment-info {
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .attachment-expired {
      color: #dc3545;
      font-style: italic;
    }

    .attachment-encrypted {
      color: #ffc107;
      font-size: 12px;
    }


  </style>
</head>
<body>
  <div class="navbar">
    <h1>INSURANCE PROCESSING</h1>
    <a href="logout.php" class="logout">Logout</a>
  </div>

  <?php include __DIR__ . '/partials/admin_sidebar.php'; ?>


  <div class="toggle-buttons">
    <button onclick="toggleSection('audit')">View Audit Logs</button>
    <button onclick="toggleSection('messages')">View Message Logs</button>
  </div>

  <div class="content-wrapper">
    <div class="audit-logs" id="audit-logs">
      <h2>Audit Logs</h2>
      <table>
        <thead>
          <tr>
            <th>User</th>
            <th>Action</th>
            <th>Status</th>
            <th>Role</th>
            <th>Timestamp</th>
          </tr>
        </thead>
        <tbody>
          <?php
          if ($result_audit && $result_audit->num_rows > 0) {
            while ($log = $result_audit->fetch_assoc()) {
              echo '<tr>';
              echo '<td>' . htmlspecialchars($log['user_identifier']) . '</td>';
              echo '<td>' . htmlspecialchars($log['action']) . '</td>';
              echo '<td>' . htmlspecialchars($log['status']) . '</td>';
              echo '<td>' . htmlspecialchars($log['role']) . '</td>';
              echo '<td>' . htmlspecialchars($log['timestamp']) . '</td>';
              echo '</tr>';
            }
          } else {
            echo '<tr><td colspan="5">No logs found.</td></tr>';
          }
          ?>
        </tbody>
      </table>
    </div>

    <div class="audit-logs" id="message-logs" style="display: none;">
      <h2>Message Logs</h2>
      <table>
        <thead>
          <tr>
            <th>Sender ID</th>
            <th>Receiver ID</th>
            <th>Message</th>
            <th>Attachment</th>
            <th>Timestamp</th>
          </tr>
        </thead>
        <tbody>
          <?php
          // Updated query to include attachment information
          $sql_messages = "
            SELECT 
              m.id,
              m.sender_id, 
              m.receiver_id, 
              m.message, 
              m.encrypted_message, 
              m.timestamp, 
              m.is_encrypted,
              ma.id as attachment_id,
              ma.mime_type,
              ma.expires_at,
              ma.is_encrypted as attachment_encrypted
            FROM messages m
            LEFT JOIN message_attachments ma ON m.id = ma.message_id
            ORDER BY m.timestamp DESC 
            LIMIT 50
          ";
          $result_messages = $conn->query($sql_messages);

          if ($result_messages && $result_messages->num_rows > 0) {
            while ($msg = $result_messages->fetch_assoc()) {
              echo '<tr>';
              echo '<td>' . htmlspecialchars($msg['sender_id']) . '</td>';
              echo '<td>' . htmlspecialchars($msg['receiver_id']) . '</td>';
              
              // Message content
              if ($msg['is_encrypted']) {
                echo '<td><em>Encrypted Message</em></td>';
              } else {
                echo '<td>' . htmlspecialchars($msg['message']) . '</td>';
              }
              
              // Attachment information
              echo '<td>';
              if ($msg['attachment_id']) {
                // Check if attachment is expired
                $isExpired = false;
                if ($msg['expires_at']) {
                  $expiry = new DateTime($msg['expires_at']);
                  $now = new DateTime();
                  $isExpired = $now > $expiry;
                }
                
                if ($isExpired) {
                  echo '<span class="attachment-expired"><i class="fas fa-exclamation-triangle"></i> Expired</span>';
                } else {
                  echo '<div class="attachment-info">';
                  echo '<i class="fas fa-paperclip"></i> ' . htmlspecialchars($msg['mime_type']);
                  if ($msg['attachment_encrypted']) {
                    echo ' <span class="attachment-encrypted"><i class="fas fa-lock"></i></span>';
                  }
                  echo '</div>';
                }
              } else {
                echo '<span class="no-attachment">No attachment</span>';
              }
              echo '</td>';
              
              echo '<td>' . htmlspecialchars($msg['timestamp']) . '</td>';
              echo '</tr>';
            }
          } else {
            echo '<tr><td colspan="5">No messages found.</td></tr>';
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>



  <script>
    function toggleSection(section) {
      document.getElementById('audit-logs').style.display = section === 'audit' ? 'block' : 'none';
      document.getElementById('message-logs').style.display = section === 'messages' ? 'block' : 'none';
    }
  </script>
</body>
</html>