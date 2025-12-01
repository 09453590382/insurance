<?php
session_start();
require 'vendor/autoload.php';
require 'db.php'; // your DB connection file

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'staff') {
        header("Location: admindb.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

// Google Client Setup
$client = new Client();
$client->setClientId('GOOGLE_CLIENT_ID');
$client->setClientSecret('GOOGLE_CLIENT_SECRET');
$client->setRedirectUri('http://localhost/testgit/insurance/callback.php');
$client->addScope('email');
$client->addScope('profile');
$googleLoginUrl = $client->createAuthUrl();

$conn = new mysqli('localhost', 'root', '', 'insurrance');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = '';

// ✅ Audit Logging Function
function logAudit($conn, $identifier, $eventType, $role = null) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

    $stmt = $conn->prepare("INSERT INTO audit_logs (user_identifier, event_type, role, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $identifier, $eventType, $role, $ip, $userAgent);
    $stmt->execute();

    if ($stmt->error) {
        error_log("Audit log insert error: " . $stmt->error);
    }

    $stmt->close();
}

// ✅ Login Handling
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifier = $_POST['identifier'];
    $password = $_POST['password'];

    // Hardcoded admin
    if (
        ($identifier === 'awrich' || $identifier === 'paragesawrich211@gmail.com') &&
        $password === 'P@rages211'
    ) {
        $_SESSION['user_id'] = 'admin';
        $_SESSION['role'] = 'admin';
        logAudit($conn, $identifier, 'login_success', 'admin');
        header("Location: admindb.php");
        exit();
    }

    // Database login
    $stmt = $conn->prepare("SELECT id, password, role FROM user WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $identifier, $identifier);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($userId, $hashedPassword, $role);
        $stmt->fetch();

        if (password_verify($password, $hashedPassword)) {
            $_SESSION['user_id'] = $userId;
            $_SESSION['role'] = $role;

            logAudit($conn, $identifier, 'login_success', $role);

            if ($role === 'policyholder') {
                header("Location: dashboard.php");
            } elseif ($role === 'admin' || $role === 'agent') {
                header("Location: admindb.php");
            } else {
                $error = "Unknown user role.";
                logAudit($conn, $identifier, 'login_failure', $role);
            }
            exit();
        } else {
            $error = "Incorrect password.";
            logAudit($conn, $identifier, 'login_failure', $role);
        }
    } else {
        $error = "User not found.";
        logAudit($conn, $identifier, 'login_failure');
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Be Verified</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .password-wrapper {
      position: relative;
    }
    .toggle-password {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      user-select: none;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="left">
      <h1>Be Verified</h1>
      <p>Join experienced designers on this platform.</p>
    </div>
    <div class="right">
      <h2>Hello, Again</h2>
      <p>We are happy to have you back.</p>
      <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST"> <!-- ✅ This is essential -->
        <label>Username or Email</label>
        <input type="text" name="identifier" required>

        <label>Password</label>
        <div class="password-wrapper">
          <input type="password" name="password" id="password" required>
          <span class="toggle-password" onclick="togglePassword()">👁️</span>
        </div>

        <div class="options">
          <label><input type="checkbox" name="remember"> Remember Me</label>
          <a href="#">Forgot Password?</a>
        </div>

        <button type="submit">Login</button>

        <div class="or">or</div>
        <a class="google" href="<?= htmlspecialchars($googleLoginUrl) ?>" style="text-decoration: none;">
          <button type="button">
            <img src="images/google.png" alt="Google Logo" style="width: 20px; margin-right: 10px;">
            Sign in with Google
          </button>
        </a>
      </form>

      <p class="signup">Don’t have an account? <a href="register.php">Sign up</a></p>
    </div>
  </div>

  <script>
    function togglePassword() {
      const passwordInput = document.getElementById("password");
      const icon = document.querySelector(".toggle-password");
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        icon.textContent = "🙈";
      } else {
        passwordInput.type = "password";
        icon.textContent = "👁️";
      }
    }
  </script>
</body>
</html>
