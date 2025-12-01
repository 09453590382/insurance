<?php
session_start();
require 'db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOtp($email, $name, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'paragesawrich211@gmail.com';
        $mail->Password = 'ayvh tkzn ebfk ewij';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('no-reply@beverified.com', 'Be Verified');
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Code';
        $mail->Body = "<p>Hi <strong>$name</strong>,</p><p>Your OTP code is <strong>$otp</strong>.</p>";

        $mail->send();
    } catch (Exception $e) {
        // Log error or handle appropriately
    }
}

// Ensure pending user session exists
if (!isset($_SESSION['pending_user'])) {
    header("Location: register.php");
    exit;
}

$user = $_SESSION['pending_user'];
$_SESSION['email'] = $user['email'];
$_SESSION['name'] = $user['firstname'];

// First time or resend OTP
if (!isset($_SESSION['otp']) || isset($_POST['resend'])) {
    $otp = rand(100000, 999999);
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_expiry'] = time() + 180;
    sendOtp($_SESSION['email'], $_SESSION['name'], $otp);
}

// OTP submission
$error = '';
$otpSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp_submit'])) {
    if (time() > $_SESSION['otp_expiry']) {
        $error = "OTP expired. Please click 'Resend OTP'.";
    } else {
        if ($_POST['otp'] == $_SESSION['otp']) {
            // Register user
      $stmt = $conn->prepare("INSERT INTO user (firstname, lastname, email, password, birthdate, age, gender, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
      $stmt->bind_param("sssssiss",
        $user['firstname'],
        $user['lastname'],
        $user['email'],
        $user['password'],
        $user['birthdate'],
        $user['age'],
        $user['gender'],
        $user['role']
      );

            if ($stmt->execute()) {
                $_SESSION['registration_success'] = true;
                unset($_SESSION['pending_user'], $_SESSION['otp'], $_SESSION['otp_expiry']);
                $otpSuccess = true;
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Incorrect OTP. Please try again.";
        }
    }
}

// Countdown timer
$timeLeft = isset($_SESSION['otp_expiry']) ? max(0, $_SESSION['otp_expiry'] - time()) : 0;
?>

<!DOCTYPE html>
<html>
<head>
  <title>OTP Verification</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f4f6f9;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      margin: 0;
    }
    .container {
      background-color: #fff;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      text-align: center;
      max-width: 400px;
      width: 100%;
    }
    h2 {
      color: #333;
    }
    p {
      color: #555;
      font-size: 14px;
    }
    .error {
      color: #d9534f;
      background: #f8d7da;
      padding: 10px;
      border-radius: 6px;
      margin-bottom: 15px;
    }
    input[type="text"] {
      width: 100%;
      padding: 10px;
      margin: 10px 0 15px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-size: 16px;
    }
    button {
      background-color: #007bff;
      color: white;
      padding: 10px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      width: 100%;
      font-size: 16px;
    }
    button:hover {
      background-color: #0056b3;
    }
    .btn-resend {
      background-color: #6c757d;
      margin-top: 10px;
    }
    .btn-resend:hover {
      background-color: #5a6268;
    }
    .checkmark {
      font-size: 60px;
      color: #2ecc71;
      background: #eafaf1;
      width: 100px;
      height: 100px;
      margin: 0 auto 20px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .info {
      font-size: 14px;
      color: #28a745;
      margin-top: 10px;
    }
  </style>
</head>
<body>
<div class="container">
  <?php if ($otpSuccess): ?>
    <div class="checkmark">✔</div>
    <h2>Registration Successful</h2>
    <p>Your account has been verified successfully!</p>
    <form action="landing.php" method="get">
      <button type="submit">Go to HomePage</button>
    </form>
  <?php else: ?>
    <h2>Email Verification</h2>
    <p>We've sent an OTP to: <strong><?= htmlspecialchars($_SESSION['email']) ?></strong></p>
    <?php if ($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST">
      <input type="text" name="otp" placeholder="Enter OTP" required>
      <button type="submit" name="otp_submit">Verify</button>
    </form>

    <form method="POST">
      <button class="btn-resend" type="submit" name="resend">Resend OTP</button>
    </form>

    <p class="info">OTP expires in: <span id="countdown"><?= $timeLeft ?></span> seconds</p>

    <script>
      let countdown = <?= $timeLeft ?>;
      const countdownEl = document.getElementById('countdown');
      const interval = setInterval(() => {
        countdown--;
        countdownEl.textContent = countdown > 0 ? countdown : 'Expired';
        if (countdown <= 0) clearInterval(interval);
      }, 1000);
    </script>
  <?php endif; ?>
</div>
</body>
</html>
