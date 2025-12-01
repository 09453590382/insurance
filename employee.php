<?php
require 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Make sure Composer installed PHPMailer

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = $_POST['gender'];
    $role = 'Agent';

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[\W_]/', $password)) {
        $errors[] = "Password must be at least 8 characters, include one uppercase letter and one special character.";
    }

    // Check if email already exists
    $check_email_stmt = $conn->prepare("SELECT id FROM user WHERE email = ?");
    $check_email_stmt->bind_param("s", $email);
    $check_email_stmt->execute();
    $check_email_stmt->store_result();

    if ($check_email_stmt->num_rows > 0) {
        $errors[] = "The email address is already registered.";
    }
    $check_email_stmt->close();

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // ✅ Updated insert query (no username, no birthdate)
        $stmt = $conn->prepare("INSERT INTO user (firstname, lastname, email, password, gender, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $firstname, $lastname, $email, $hashedPassword, $gender, $role);

        if ($stmt->execute()) {
            // Send email with PHPMailer
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'paragesawrich211@gmail.com';
                $mail->Password   = 'ayvh tkzn ebfk ewij'; // Use App Password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;

                $mail->setFrom('paragesawrich211@gmail.com', 'Be Verified');
                $mail->addAddress($email, $firstname . ' ' . $lastname);

                $mail->isHTML(true);
                $mail->Subject = 'New User Registration Insurance - Be Verified';
                $mail->Body    = "
                    <h3>New Registration Details</h3>
                    <p><strong>First Name:</strong> $firstname</p>
                    <p><strong>Last Name:</strong> $lastname</p>
                    <p><strong>Password:</strong> $password</p>
                    <p><strong>Email:</strong> $email</p>
                    <p><strong>Gender:</strong> $gender</p>
                    <p><strong>Role:</strong> $role</p>
                ";
                $mail->send();
            } catch (Exception $e) {
                // don’t block registration on email failure
            }

            // ✅ Redirect after successful registration
            header("Location: employee.php");
            exit();
        } else {
            $errors[] = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!-- HTML FORM START -->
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
    .error ul {
      color: red;
      list-style-type: square;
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

    function checkExistence(type, value) {
      if (!value) return;

      fetch('check_exist.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `${type}=${encodeURIComponent(value)}`
      })
      .then(response => response.json())
      .then(data => {
        const messageSpan = document.getElementById(`${type}-error`);
        if (data.exists) {
          messageSpan.textContent = `${type.charAt(0).toUpperCase() + type.slice(1)} already exists.`;
          messageSpan.style.color = 'red';
        } else {
          messageSpan.textContent = '';
        }
      });
    }

    function evaluatePasswordStrength(password) {
      const strengthText = document.getElementById('password-strength');
      let strength = 0;
      const suggestions = [];

      const hasLength = password.length >= 8;
      const hasUpper = /[A-Z]/.test(password);
      const hasSpecial = /[\W_]/.test(password);

      if (hasLength) strength++; else suggestions.push("at least 8 characters");
      if (hasUpper) strength++; else suggestions.push("an uppercase letter");
      if (hasSpecial) strength++; else suggestions.push("a special character");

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
      <p>Register Account in Insurance.</p>
    </div>
    <div class="right">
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
        <input type="text" name="email" id="email" required onblur="checkExistence('email', this.value)">
        <span id="email-error" style="font-size: 0.9em;"></span>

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
    </div>
  </div>
</body>
</html>
