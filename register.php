<?php
session_start();
require 'db.php';
require 'vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$registration_success = isset($_SESSION['registration_success']) && $_SESSION['registration_success'];
if ($registration_success) {
    unset($_SESSION['registration_success']);
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = $_POST['gender'];
    $role = 'PolicyHolder';

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[\W_]/', $password)) {
        $errors[] = "Password must be at least 8 characters, include one uppercase letter and one special character.";
    }

    $check_email_stmt = $conn->prepare("SELECT id FROM user WHERE email = ?");
    $check_email_stmt->bind_param("s", $email);
    $check_email_stmt->execute();
    $check_email_stmt->store_result();

    if ($check_email_stmt->num_rows > 0) {
        $errors[] = "The email address is already registered.";
    }
    $check_email_stmt->close();

    if (empty($errors)) {
        $otp = rand(100000, 999999);

        $_SESSION['pending_user'] = [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'gender' => $gender,
            'role' => $role,
            'otp' => $otp
        ];
        header("Location: verify.php");
        exit;
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register | Be Verified</title>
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
    .success-card {
      max-width: 400px;
      margin: 80px auto;
      padding: 30px;
      border-radius: 12px;
      background-color: #fff;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      text-align: center;
    }
    .success-card h2 {
      color: #28a745;
      margin-bottom: 20px;
    }
    .success-card button {
      margin-top: 20px;
      padding: 10px 20px;
      background-color: #00b389;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
    }
    #password-strength {
      font-weight: bold;
      transition: color 0.3s ease;
    }
  </style>
  <script>
    function validateForm() {
      const form = document.forms["registerForm"];
      const password = form["password"].value;
      const confirmPassword = form["confirm_password"].value;

      if (password.length < 8) {
        alert("Password must be at least 8 characters.");
        return false;
      }

      if (!/[A-Z]/.test(password)) {
        alert("Password must include at least one uppercase letter.");
        return false;
      }

      if (!/[\W_]/.test(password)) {
        alert("Password must include at least one special character.");
        return false;
      }

      if (password !== confirmPassword) {
        alert("Passwords do not match.");
        return false;
      }

      return true;
    }

    function togglePassword(id) {
      const passwordInput = document.getElementById(id);
      const icon = document.querySelector(`#${id}Icon`);
      if (passwordInput.type === "password") {
        passwordInput.type = "text";
        icon.textContent = "🙈";
      } else {
        passwordInput.type = "password";
        icon.textContent = "👁️";
      }
    }

    function redirectToLogin() {
      window.location.href = "login.php";
    }

    function evaluatePasswordStrength(password) {
      const strengthText = document.getElementById('password-strength');
      let strength = 0;
      const suggestions = [];

      const hasLength = password.length >= 8;
      const hasUpper = /[A-Z]/.test(password);
      const hasSpecial = /[\W_]/.test(password);

      if (hasLength) strength++;
      else suggestions.push("at least 8 characters");

      if (hasUpper) strength++;
      else suggestions.push("an uppercase letter");

      if (hasSpecial) strength++;
      else suggestions.push("a special character");

      if (!password) {
        strengthText.textContent = "";
      } else if (strength === 3) {
        strengthText.textContent = "✅ Strong password";
        strengthText.style.color = "green";
      } else {
        strengthText.textContent = `❌ Weak password. Add ${suggestions.join(", ")}.`;
        strengthText.style.color = "orange";
      }
    }

    function checkPasswordMatch() {
      const password = document.getElementById("password").value;
      const confirmPassword = document.getElementById("confirm_password").value;
      const matchMessage = document.getElementById("confirm-password-match");

      if (!confirmPassword) {
        matchMessage.textContent = "";
        return;
      }

      if (password === confirmPassword) {
        matchMessage.textContent = "✅ Passwords match";
        matchMessage.style.color = "green";
      } else {
        matchMessage.textContent = "❌ Passwords do not match";
        matchMessage.style.color = "red";
      }
    }
  </script>
</head>
<body>
  <div class="container">
    <div class="left">
      <h1>Be Verified</h1>
      <p>Join experienced designers on this platform.</p>
    </div>
    <div class="right">
      <?php if ($registration_success): ?>
        <div class="success-card">
          <h2>🎉 Registration Successful!</h2>
          <p>You're now part of the Be Verified platform.</p>
          <p>You can now <a href="login.php" style="color: #007bff; text-decoration: none;">log in here</a>.</p>
          <button onclick="redirectToLogin()">Go to Login</button>
        </div>
      <?php else: ?>
        <h2>Create Account</h2>
        <p>We are happy to have you onboard.</p>
        <?php if (!empty($errors)): ?>
          <div class="error">
            <ul>
              <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form name="registerForm" method="POST" onsubmit="return validateForm();">
          <label>First Name</label>
          <input type="text" name="firstname" required>

          <label>Last Name</label>
          <input type="text" name="lastname" required>

          <label>Email</label>
          <input type="text" name="email" id="email" required>

          <label>Password</label>
          <div class="password-wrapper">
            <input type="password" name="password" id="password" required oninput="evaluatePasswordStrength(this.value)">
            <span class="toggle-password" id="passwordIcon" onclick="togglePassword('password')">👁️</span>
          </div>
          <span id="password-strength" style="font-size: 0.9em; margin-top: 5px; display: block;"></span>

          <label>Confirm Password</label>
          <div class="password-wrapper">
            <input type="password" name="confirm_password" id="confirm_password" required oninput="checkPasswordMatch()">
            <span class="toggle-password" id="confirm_passwordIcon" onclick="togglePassword('confirm_password')">👁️</span>
          </div>
          <span id="confirm-password-match" style="font-size: 0.9em; display: block; margin-top: 5px;"></span>

          <label>Gender</label>
          <div style="display: flex; align-items: center; gap: 30px; margin-top: 5px; margin-bottom: 15px;">
            <label style="margin-right: 10px;"><input type="radio" name="gender" value="Male" required> Male</label>
            <label><input type="radio" name="gender" value="Female"> Female</label>
          </div>

          <button type="submit">Sign Up</button>
          <p class="signup">Already have an account? <a href="landing.php">Log in</a></p>
        </form>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
