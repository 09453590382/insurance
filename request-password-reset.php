<?php
session_start();
require 'vendor/autoload.php';
require 'db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['email'])) {
        $email = $_POST['email'];

        $stmt = $conn->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows == 1) {
            $code = rand(100000, 999999);
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_code'] = $code;

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'paragesawrich211@gmail.com';
                $mail->Password = 'ayvh tkzn ebfk ewij'; // App password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->setFrom('paragesawrich211@gmail.com', 'Support');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Password Reset Verification Code';
                $mail->Body = "Your password reset code is: <b>$code</b>";

                $mail->send();
                $message = "Verification code sent to your email.";
                $_SESSION['step'] = 2;
            } catch (Exception $e) {
                $message = "Mailer Error: " . $mail->ErrorInfo;
            }
        } else {
            $message = "Email not found.";
        }
    }

    if (isset($_POST['otp'], $_POST['new_password'])) {
        if ($_POST['otp'] == $_SESSION['reset_code']) {
            $email = $_SESSION['reset_email'];
            $hashed = password_hash($_POST['new_password'], PASSWORD_BCRYPT);

            $stmt = $conn->prepare("UPDATE user SET password = ? WHERE email = ?");
            $stmt->bind_param("ss", $hashed, $email);
            $stmt->execute();

            session_unset();
            session_destroy();
            $message = "Password reset successful! Redirecting to login...";
            echo "<script>setTimeout(() => redirectToLogin(), 3000);</script>";
        } else {
            $message = "Invalid verification code.";
            $_SESSION['step'] = 2;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f7f7;
            display: flex;
            justify-content: center;
            padding-top: 50px;
        }
        .container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        h3 {
            text-align: center;
        }
        input[type="email"],
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .password-wrapper {
            position: relative;
        }
        .toggle-icon {
            position: absolute;
            right: 10px;
            top: 14px;
            cursor: pointer;
        }
        button {
            width: 100%;
            background: #007bff;
            color: white;
            padding: 12px;
            margin-top: 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .message {
            color: green;
            text-align: center;
            margin-bottom: 15px;
        }
        .feedback {
            font-size: 0.9em;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<div class="container">
    <?php if ($message): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>

    <?php if (!isset($_SESSION['step'])): ?>
    <form method="post">
        <h3>Forgot Password</h3>
        <input type="email" name="email" placeholder="Enter your email" required>
        <button type="submit">Send Verification Code</button>
    </form>
    <?php endif; ?>

    <?php if (isset($_SESSION['step']) && $_SESSION['step'] == 2): ?>
    <form name="registerForm" method="post" onsubmit="return validateForm()">
        <h3>Reset Your Password</h3>
        <input type="text" name="otp" placeholder="Enter verification code" required>

        <div class="password-wrapper">
            <input type="password" id="new_password" name="new_password" placeholder="New password"
                   oninput="evaluatePasswordStrength(this.value); checkPasswordMatch();" required>
            <span id="new_passwordIcon" class="toggle-icon" onclick="togglePassword('new_password')">👁️</span>
        </div>
        <div id="password-strength" class="feedback"></div>

        <div class="password-wrapper">
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Confirm password" oninput="checkPasswordMatch();" required>
            <span id="confirm_passwordIcon" class="toggle-icon" onclick="togglePassword('confirm_password')">👁️</span>
        </div>
        <div id="confirm-password-match" class="feedback"></div>

        <button type="submit">Reset Password</button>
    </form>
    <?php endif; ?>
</div>

<script>
function validateForm() {
    const password = document.getElementById("new_password").value;
    const confirmPassword = document.getElementById("confirm_password").value;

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
    const input = document.getElementById(id);
    const icon = document.querySelector(`#${id}Icon`);
    if (input.type === "password") {
        input.type = "text";
        icon.textContent = "🙈";
    } else {
        input.type = "password";
        icon.textContent = "👁️";
    }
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
    const password = document.getElementById("new_password").value;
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

function redirectToLogin() {
    window.location.href = "landing.php";
}
</script>

</body>
</html>
