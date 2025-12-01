<?php
require 'vendor/autoload.php';
require 'db.php';
session_start();

$conn = new mysqli('localhost', 'root', '', 'insurrance');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// If user is already logged in
if (isset($_SESSION['user_id'])) {
    if (strcasecmp($_SESSION['role'], 'admin') === 0 || strcasecmp($_SESSION['role'], 'agent') === 0) {
        header("Location: admindb.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}

// Google OAuth setup
$client = new Client();
$client->setClientId('GOOGLE_CLIENT_ID');
$client->setClientSecret('GOOGLE_CLIENT_SECRET');
$client->setRedirectUri('http://localhost/testgit/insurance/callback.php');
$client->addScope('email');
$client->addScope('profile');
$googleLoginUrl = $client->createAuthUrl();

// Function to log to audit_logs
function log_audit($conn, $identifier, $action, $status, $role = null) {
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_identifier, action, status, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $identifier, $action, $status, $role);
    $stmt->execute();
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $identifier = $_POST['identifier']; // email only
    $password = $_POST['password'];

    // ✅ Master Admin login
    if (($identifier === 'paragesawrich211@gmail.com') && $password === 'P@rages211') {
        $_SESSION['user_id'] = '1';
        $_SESSION['role'] = 'Admin';
        log_audit($conn, $identifier, 'Login', 'Success', 'Admin');
        header("Location: admindb.php");
        exit();
    }

    // ✅ Only check email now
    $stmt = $conn->prepare("SELECT id, password, role FROM user WHERE email = ?");
    $stmt->bind_param("s", $identifier);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($userId, $hashedPassword, $role);
        $stmt->fetch();

        $role = trim($role); // remove spaces
        error_log("User role on login: [$role]"); // optional debug

        if (password_verify($password, $hashedPassword)) {
            $_SESSION['user_id'] = $userId;
            $_SESSION['role'] = $role;
            log_audit($conn, $identifier, 'Login', 'Success', $role);

            // ✅ Case-insensitive role handling
            if (strcasecmp($role, 'PolicyHolder') === 0) {
                header("Location: dashboard.php");
            } elseif (strcasecmp($role, 'Admin') === 0 || strcasecmp($role, 'Agent') === 0) {
                header("Location: admindb.php");
            } else {
                $_SESSION['error'] = "Unknown user role.";
                log_audit($conn, $identifier, 'Login', 'Failed', $role);
                header("Location: landing.php");
            }
            exit();
        } else {
            $_SESSION['error'] = "Incorrect password.";
            log_audit($conn, $identifier, 'Login', 'Failed', $role);
            header("Location: landing.php");
            exit();
        }
    } else {
        $_SESSION['error'] = "User not found.";
        log_audit($conn, $identifier, 'Login', 'Failed');
        header("Location: landing.php");
        exit();
    }

    $stmt->close();
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insurance System - Smart Insurance for your better life</title>
    <style>
        /* Styling (same as before) */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Arial', sans-serif; }
        body { background-color: #00b389; color: white; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 20px 10%; background-color: white; }
        .logo { font-weight: bold; font-size: 24px; color: #333; display: flex; align-items: center; }
        .logo-icon { font-size: 28px; margin-right: 5px; }
        .nav-links { display: flex; gap: 30px; }
        .nav-links a { text-decoration: none; color: #333; font-weight: 500; text-transform: uppercase; font-size: 14px; }
        .login-btn { background-color: #00b389; color: white; border: none; border-radius: 25px; padding: 10px 30px; font-weight: bold; cursor: pointer; }
        .hero { display: flex; padding: 60px 10%; align-items: center; min-height: calc(100vh - 80px); }
        .hero-text { flex: 1; }
        .hero-text h1 { font-size: 46px; margin-bottom: 20px; line-height: 1.2; }
        .hero-text p { font-size: 16px; margin-bottom: 30px; line-height: 1.5; }
        .cta-btn { background-color: #ffb74d; color: #333; border: none; border-radius: 25px; padding: 15px 30px; font-weight: bold; font-size: 16px; cursor: pointer; text-transform: uppercase; }
        .hero-images { flex: 1; position: relative; height: 500px; }
        .circle-img { border-radius: 50%; overflow: hidden; position: absolute; border: 5px solid white; background-color: #f5f5f5; }
        .circle-img img { width: 100%; height: 100%; object-fit: cover; }
        .circle-1 { width: 150px; height: 150px; top: 10; right: 30%; }
        .circle-2 { width: 120px; height: 120px; top: 20%; right: 10%; }
        .circle-3 { width: 130px; height: 130px; bottom: 20%; left: 20%; }
        .circle-4 { width: 200px; height: 200px; bottom: 0; right: 20%; }
        .login-form-container { flex: 1; position: relative; min-height: 550px; background-color: rgba(255, 255, 255, 0.1); border-radius: 15px; padding: 40px 30px; backdrop-filter: blur(10px); box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1); display: flex; align-items: center; }
        .login-form { max-width: 350px; margin: 0 auto; width: 100%; display: flex; flex-direction: column; gap: 20px; }
        .login-form h2 { text-align: center; margin-bottom: 10px; color: white; font-size: 28px; }
        .form-group { margin-bottom: 30px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input { width: 100%; padding: 12px 15px; border-radius: 25px; border: none; background-color: rgba(255, 255, 255, 0.9); color: #333; font-size: 18px; }
        .password-wrapper { display: flex; align-items: center; position: relative; }
        .password-wrapper .toggle-password { position: absolute; right: 15px; cursor: pointer; font-size: 18px; color: #666; }
        .password-wrapper input { padding-left: 40px; }
        .form-button { width: 100%; padding: 12px; border-radius: 25px; border: none; background-color: #ffb74d; color: #333; font-weight: bold; font-size: 16px; cursor: pointer; }
        .or { text-align: center; margin: 10px 0; font-weight: bold; }
        .google-btn { display: flex; align-items: center; justify-content: center; background-color: white; color: #333; border: none; border-radius: 25px; padding: 12px 20px; font-size: 16px; font-weight: bold; cursor: pointer; width: 100%; transition: background-color 0.3s; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .google-btn:hover { background-color: #f1f1f1; }
        .google-btn img { width: 20px; margin-right: 10px; }
        .form-links { text-align: center; }
        .form-links a { color: white; text-decoration: none; font-size: 14px; display: block; margin-top: 8px; }
        .back-btn { position: absolute; top: 15px; right: 15px; background: rgba(255, 255, 255, 0.2); border: none; color: white; width: 32px; height: 32px; border-radius: 50%; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="logo"><span class="logo-icon">⚖️</span>INSURANCE SYSTEM</div>
    <div class="nav-links">
        <a href="landing.php">HOME</a>
        <a href="#">ABOUT</a>      
    </div>
    <button id="login-btn" class="login-btn">LOGIN</button>
</nav>

<div class="hero">
    <div class="hero-text">
        <h1>Smart Insurance<br>for your<br>better life</h1>
        <p>Sign up to get any insurance for you,<br>your family and your business.</p>
        <button class="cta-btn">GET A QUOTE</button>
    </div>

    <div id="hero-images" class="hero-images">
        <div class="circle-img circle-1"><img src="images/images (2).jpg" alt="Health insurance"></div>
        <div class="circle-img circle-2"><img src="images/auto.jpg" alt="Travel insurance"></div>
        <div class="circle-img circle-3"><img src="images/home(2).jpg" alt="Auto insurance"></div>
        <div class="circle-img circle-4"><img src="images/insurrance1.jpg" alt="Home insurance"></div>
    </div>

    <div id="login-form-container" class="login-form-container" style="display: none;">
        <button id="back-btn" class="back-btn">✕</button>
        <div class="login-form">
            <h2>Login to Your Account</h2>

            <?php if (isset($_SESSION['error'])): ?>
                <div style="color: #ffdddd; background: #ff4444; padding: 10px 15px; border-radius: 8px; font-weight: bold; text-align: center;">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                </div>
            <?php endif; ?>

            <form action="landing.php" method="post">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="identifier" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <span class="toggle-password" onclick="togglePassword()">👁️</span>
                        <input type="password" id="password" name="password" required>
                    </div>
                </div>
                <button type="submit" class="form-button">LOGIN</button>
                <div class="or">or</div>
                <a href="<?= htmlspecialchars($googleLoginUrl) ?>" style="text-decoration: none;">
                    <button type="button" class="google-btn">
                        <img src="images/google.png" alt="Google Logo">
                        Sign in with Google
                    </button>
                </a>
            </form>
            <p class="signup">Don’t have an account? <a href="register.php">Sign up</a></p>
            <p class="signup">Forget Password? <a href="request-password-reset.php">Click Here!!</a></p>
        </div>
    </div>
</div>

<script>
    document.getElementById('login-btn').addEventListener('click', function () {
        document.getElementById('hero-images').style.display = 'none';
        document.getElementById('login-form-container').style.display = 'flex';
    });

    document.getElementById('back-btn').addEventListener('click', function () {
        document.getElementById('login-form-container').style.display = 'none';
        document.getElementById('hero-images').style.display = 'block';
    });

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

<?php if (isset($_SESSION['error'])): ?>
    <script>
        document.getElementById('hero-images').style.display = 'none';
        document.getElementById('login-form-container').style.display = 'flex';
        alert("<?= addslashes($_SESSION['error']) ?>");
    </script>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

</body>
</html>
