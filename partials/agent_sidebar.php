<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$userId = $_SESSION['user_id'] ?? null;
require_once __DIR__ . '/../db.php';

// Fallback fetch if host page hasn't set names/role
if (!isset($userFirstName) || !isset($userLastName) || !isset($userRole)) {
  if ($userId) {
    $stmtU = $conn->prepare("SELECT firstname, lastname, role FROM user WHERE id = ?");
    $stmtU->bind_param("i", $userId);
    $stmtU->execute();
    $resU = $stmtU->get_result();
    if ($resU && $rowU = $resU->fetch_assoc()) {
      $userFirstName = $rowU['firstname'];
      $userLastName = $rowU['lastname'];
      $userRole = $rowU['role'];
    }
    $stmtU->close();
  }
}

// Messages link for agents
$messageLink = 'agent-messages.php';

// Unread count
$msgCount = 0;
if ($userId) {
  $stmtUnread = $conn->prepare("SELECT COUNT(*) AS unread_count FROM messages WHERE receiver_id = ? AND is_read = 0");
  $stmtUnread->bind_param("i", $userId);
  $stmtUnread->execute();
  $resUnread = $stmtUnread->get_result();
  if ($resUnread && $r = $resUnread->fetch_assoc()) { $msgCount = (int)$r['unread_count']; }
  $stmtUnread->close();
}
?>
<div class="sidebar">
  <div class="profile">
    <div class="profile-logo"><?php echo strtoupper(substr($userFirstName ?? 'U', 0, 1)); ?></div>
    <p><?php echo htmlspecialchars(($userFirstName ?? '') . ' ' . ($userLastName ?? '')); ?></p>
    <small>ID: <?php echo htmlspecialchars($userId ?? ''); ?></small>
    <p><?php echo htmlspecialchars($userRole ?? ''); ?></p>
  </div>
  <a href="admindb.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
  <a href="view-claims-dashboard.php"><i class="fas fa-clipboard-list"></i> Claims</a>
  <a href="<?php echo $messageLink; ?>" style="position: relative; display: inline-block;">
    <i class="fas fa-comments"></i> Messages
    <?php if ($msgCount > 0): ?>
      <span style="position: absolute; top: -8px; right: -10px; background: #00c0ef; color: white; padding: 2px 6px; border-radius: 50%; font-size: 10px;">
        <?php echo ($msgCount > 20) ? '20+' : $msgCount; ?>
      </span>
    <?php endif; ?>
  </a>
  <a href="view-apply-dashboard.php"><i class="fas fa-comments"></i> Policy Apply</a>
  <a href="#"><i class="fas fa-cog"></i> Settings</a>
</div>
