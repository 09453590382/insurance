<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';
session_start();
require 'db.php';

// Access protection: if user already verified or no email in session, redirect
if (!isset($_SESSION['email']) || (isset($_SESSION['verified']) && $_SESSION['verified'] === true)) {
    header("Location: landing.php");
    exit;
}

// Get role from DB if not set
if (isset($_SESSION['email']) && !isset($_SESSION['role'])) {
    $email = $_SESSION['email'];
    $stmt = $mysqli->prepare("SELECT role, firstname, lastname, id FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($role, $firstname, $lastname, $user_id);
    if ($stmt->fetch()) {
        $_SESSION['role'] = $role;
        $_SESSION['firstname'] = $firstname;
        $_SESSION['lastname'] = $lastname;
        $_SESSION['id'] = $user_id;
        $_SESSION['name'] = trim($firstname . ' ' . $lastname);
    } else {
        die("User not found in the database.");
    }
    $stmt->close();
}

$error = '';
$expired = false;
$otpSuccess = false;

// Handle OTP submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp_submit'])) {
    // Check expiry
    if (!isset($_SESSION['otp_expiry']) || time() > $_SESSION['otp_expiry']) {
        $error = "OTP expired. Please click 'Resend OTP'.";
        $expired = true;
    } else {
        // Check OTP match
        if (isset($_POST['otp']) && $_POST['otp'] == $_SESSION['otp']) {
            // OTP correct: mark verified
            $_SESSION['verified'] = true;

            // Remove OTP from session
            unset($_SESSION['otp'], $_SESSION['otp_expiry']);

            $otpSuccess = true;

            // Redirect based on role
            if ($_SESSION['role'] === 'Agent') {
                header('Location: admindb.php');
                exit;
            } elseif ($_SESSION['role'] === 'PolicyHolder') {
                header('Location: dashboard.php');
                exit;
            } else {
                die("Unknown role: " . htmlspecialchars($_SESSION['role']));
            }
        } else {
            $error = "Incorrect OTP. Please try again.";
        }
    }
}

// Handle resend OTP
if (isset($_POST['resend'])) {
    $otp = rand(100000, 999999);
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_expiry'] = time() + 180;
    sendOtp($_SESSION['email'], $_SESSION['name'], $otp);
}

// Send OTP first time if not set yet
if (!isset($_SESSION['otp'])) {
    $otp = rand(100000, 999999);
    $_SESSION['otp'] = $otp;
    $_SESSION['otp_expiry'] = time() + 180;
    sendOtp($_SESSION['email'], $_SESSION['name'], $otp);
}

// Calculate time left for countdown
if (isset($_SESSION['otp_expiry'])) {
    $timeLeft = max(0, $_SESSION['otp_expiry'] - time());
} else {
    $timeLeft = 0;
}

function sendOtp($email, $name, $otp)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'paragesawrich211@gmail.com';
        $mail->Password = 'ayvh tkzn ebfk ewij'; // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('yourgmail@gmail.com', 'Be Verified');
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Code';
        $mail->Body = "Hi $name,<br><br>Your OTP is: <b>$otp</b><br>This code is valid for 3 minutes.";
        $mail->send();
    } catch (Exception $e) {
        echo "Mailer Error: " . $mail->ErrorInfo;
        exit;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
  <title>OTP Verification</title>
  <style>
    /* Your CSS styles as before */
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f4f6f9;
      margin: 0;
      padding: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
    }

    .container {
      background-color: white;
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      width: 100%;
      max-width: 400px;
      box-sizing: border-box;
      text-align: center;
    }

    h2 {
      margin-top: 0;
      color: #333;
    }

    p {
      font-size: 14px;
      color: #555;
    }

    .error {
      color: #d9534f;
      background-color: #f8d7da;
      padding: 10px;
      margin-bottom: 15px;
      border-radius: 5px;
    }

    .info {
      color: #28a745;
      font-size: 14px;
      margin-top: 15px;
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
      padding: 10px 15px;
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
  </style>
</head>
<body>

<div class="container">

<?php if ($otpSuccess): ?>
    <div class="checkmark">✔</div>
    <h2>Congratulations</h2>
    <p>Welcome 👋 to Home Page</p>
    <p><strong>Thank you!</strong><br>Your OTP verification has been completed successfully.</p>
    <form action="dashboard.php" method="get">
      <button type="submit">OK</button>
    </form>

<?php else: ?>
    <h2>Two-Factor Authentication</h2>
    <p>Verification sent to <strong><?= htmlspecialchars($_SESSION['email']) ?></strong></p>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>Enter OTP:</label>
      <input type="text" name="otp" required>
      <button type="submit" name="otp_submit">Verify</button>
    </form>

    <form method="POST">
      <button class="btn-resend" type="submit" name="resend">Resend OTP</button>
    </form>

    <p class="info">OTP expires in: <span id="countdown"><?= $timeLeft ?></span> seconds</p>

    <script>
      let countdown = <?= $timeLeft ?>;
      const countdownEl = document.getElementById('countdown');

      const timer = setInterval(() => {
        countdown--;
        countdownEl.textContent = countdown;
        if (countdown <= 0) {
          clearInterval(timer);
          countdownEl.textContent = 'Expired';
        }
      }, 1000);
    </script>
<?php endif; ?>

</div>

</body>
</html>
