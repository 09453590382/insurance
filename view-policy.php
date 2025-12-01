<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}
// Prevent caching so status updates reflect immediately
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$userId = $_SESSION['user_id'];
include('db.php');

// Fetch user details
$sql_user = "SELECT firstname, lastname, role FROM user WHERE id = ?";
$stmt = $conn->prepare($sql_user);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result_user = $stmt->get_result();
$user = $result_user->fetch_assoc();
$userFirstName = $user['firstname'];
$userLastName = $user['lastname']; 
$userRole = $user['role'];

// Handle verification submission with applicant details and ID photo
if (isset($_POST['submit_verification'])) {
    $policy_id = intval($_POST['policy_id']);
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $id_type = trim($_POST['id_type'] ?? '');

    // Prevent duplicate pending applications for same policy
    $stmt = $conn->prepare("SELECT id, status FROM policy_applications WHERE user_id = ? AND policy_id = ?");
    $stmt->bind_param("ii", $userId, $policy_id);
    $stmt->execute();
    $existing = $stmt->get_result();
    if ($existing->num_rows > 0) {
        $row = $existing->fetch_assoc();
        $_SESSION['error'] = "You already have an application (" . htmlspecialchars($row['status']) . ") for this policy.";
        header("Location: view-policy.php");
        exit();
    }

    // Create base application as Pending
    $stmt = $conn->prepare("INSERT INTO policy_applications (user_id, policy_id, status, input_amount, difference_amount) VALUES (?, ?, 'Pending', 0, 0)");
    $stmt->bind_param("ii", $userId, $policy_id);
    $stmt->execute();
    $application_id = $stmt->insert_id;

    // Ensure uploads directory exists
    $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'id_verifications' . DIRECTORY_SEPARATOR;
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $storedPathRel = '';
    if (isset($_FILES['id_photo']) && is_uploaded_file($_FILES['id_photo']['tmp_name'])) {
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        $name = $_FILES['id_photo']['name'];
        $size = $_FILES['id_photo']['size'];
        $tmp = $_FILES['id_photo']['tmp_name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed) || $size > $maxSize) {
            $_SESSION['error'] = 'Invalid ID image. Allowed: jpg, jpeg, png, gif, webp up to 5MB.';
            header("Location: view-policy.php");
            exit();
        }
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($name, PATHINFO_FILENAME));
        $newName = 'uid' . $userId . '_app' . $application_id . '_' . $safeBase . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = $uploadDir . $newName;
        if (move_uploaded_file($tmp, $dest)) {
            // store relative path for retrieval
            $storedPathRel = 'uploads/id_verifications/' . $newName;
        }
    }

    // Create verification table if not exists, then insert
    $conn->query("CREATE TABLE IF NOT EXISTS policy_application_verifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        first_name VARCHAR(255) NOT NULL,
        last_name VARCHAR(255) NOT NULL,
        address TEXT,
        contact_number VARCHAR(100),
        email VARCHAR(255),
        id_type VARCHAR(50),
        id_photo_path VARCHAR(512),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $conn->prepare("INSERT INTO policy_application_verifications (application_id, first_name, last_name, address, contact_number, email, id_type, id_photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssss", $application_id, $first_name, $last_name, $address, $contact_number, $email, $id_type, $storedPathRel);
    $stmt->execute();

    $_SESSION['message'] = "Application submitted with verification. Please wait for review.";
    header("Location: view-policy.php");
    exit();
}

// Handle initial policy application (no amount needed)
if (isset($_POST['apply_policy'])) {
    $policy_id = intval($_POST['policy_id']);

    // Check if user already has an application for this policy
    $stmt = $conn->prepare("SELECT status FROM policy_applications WHERE user_id = ? AND policy_id = ?");
    $stmt->bind_param("ii", $userId, $policy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $alreadyApplied = false;
    $applicationStatus = "";
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $applicationStatus = $row['status'];
        $alreadyApplied = true;
    }

    if (!$alreadyApplied) {
        // Insert application with status 'Pending' (no amount or difference yet)
        $stmt = $conn->prepare("INSERT INTO policy_applications (user_id, policy_id, status, input_amount, difference_amount) VALUES (?, ?, 'Pending', 0, 0)");
        $stmt->bind_param("ii", $userId, $policy_id);
        $stmt->execute();
        $_SESSION['message'] = "Application submitted successfully! Please wait for verification.";
    } else {
        if ($applicationStatus == 'Pending') {
            $_SESSION['error'] = "You already have a pending application for this policy. Please wait for verification.";
        } else if ($applicationStatus == 'Verified') {
            $_SESSION['error'] = "Your application is under review. Please wait for the agent's decision.";
        } else if ($applicationStatus == 'Approved') {
            $_SESSION['error'] = "You already have an approved policy of this type.";
        }
    }

    header("Location: view-policy.php");
    exit();
}

// Handle payment submission
if (isset($_POST['make_payment'])) {
    $policy_id = intval($_POST['policy_id']);
    $input_amount = floatval($_POST['amount']);

    if ($input_amount <= 0) {
        $_SESSION['error'] = "Payment amount must be greater than 0.";
        header("Location: view-policy.php");
        exit();
    }

    // Get premium for calculation
    $stmt = $conn->prepare("SELECT premium FROM policy WHERE id = ?");
    $stmt->bind_param("i", $policy_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $premium = 0;
    if ($result->num_rows > 0) {
        $premium = floatval($result->fetch_assoc()['premium']);
    }

    // Get current totals for this approved application
    $cur_total = 0.0;
    $stmtCur = $conn->prepare("SELECT input_amount FROM policy_applications WHERE user_id = ? AND policy_id = ? AND status = 'Approved' LIMIT 1");
    $stmtCur->bind_param("ii", $userId, $policy_id);
    $stmtCur->execute();
    $resCur = $stmtCur->get_result();
    if ($resCur && $rowCur = $resCur->fetch_assoc()) {
        $cur_total = floatval($rowCur['input_amount']);
    }
    $new_total = $cur_total + $input_amount;
    $difference = $new_total - $premium;

    // Update the application with payment details (only when already approved by agent)
    $stmt = $conn->prepare("UPDATE policy_applications SET input_amount = ?, difference_amount = ? WHERE user_id = ? AND policy_id = ? AND status = 'Approved'");
    $stmt->bind_param("ddii", $new_total, $difference, $userId, $policy_id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Ensure payment_history table exists
        $conn->query("CREATE TABLE IF NOT EXISTS payment_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            policy_id INT NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            difference DECIMAL(15,2) NOT NULL,
            receipt_path VARCHAR(512) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Prepare receipt directory
        $receiptDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'receipts' . DIRECTORY_SEPARATOR;
        if (!is_dir($receiptDir)) { @mkdir($receiptDir, 0755, true); }

        // Fetch policy details and approving agent for invoice
        $pname = '';
        $pSumAssured = 0.0;
        $pPrem = 0.0;
        $agentFirst = '';
        $agentLast = '';
        $pstmt = $conn->prepare("SELECT p.policy_name, p.sum_assured, p.premium, u.firstname, u.lastname
                                  FROM policy_applications pa
                                  JOIN policy p ON p.id = pa.policy_id
                                  LEFT JOIN user u ON u.id = pa.approved_by
                                  WHERE pa.user_id = ? AND pa.policy_id = ? AND pa.status = 'Approved'");
        $pstmt->bind_param("ii", $userId, $policy_id);
        $pstmt->execute();
        $pstmt->bind_result($pname, $pSumAssured, $pPrem, $agentFirst, $agentLast);
        $pstmt->fetch();
        $pstmt->close();

        // Generate professional Invoice (HTML) without tax line, description includes policy details
        $rcptNo = 'INV-' . $userId . '-' . $policy_id . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
        $receiptFile = $receiptDir . $rcptNo . '.html';
        $receiptRel = 'uploads/receipts/' . $rcptNo . '.html';
        $billTo = htmlspecialchars($userFirstName . ' ' . $userLastName);
        $agentName = trim($agentFirst . ' ' . $agentLast);
        $agentDisplay = htmlspecialchars($agentName ?: '—');
        $now = date('Y-m-d H:i:s');
        $due = date('Y-m-d', strtotime('+30 days'));
        $amountFmt = '₱' . number_format($input_amount, 2);
        $sumFmt = '₱' . number_format((float)$pSumAssured, 2);
        $premFmt = '₱' . number_format((float)$pPrem, 2);
        $html = "<!doctype html><html><head><meta charset='utf-8'><title>Invoice $rcptNo</title>"
              . "<style>body{font-family:Arial,Helvetica,sans-serif;color:#333;margin:40px;} .header{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #e5e7eb;padding-bottom:12px;margin-bottom:20px;} .brand{font-size:22px;font-weight:bold;color:#2c3e50;} .meta{font-size:12px;color:#444;text-align:right;line-height:1.6} .company{font-size:12px;color:#111;margin-bottom:8px;} .section{margin-bottom:18px;} .label{color:#6b7280;font-size:12px;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;} .box{border:1px solid #e5e7eb;border-radius:6px;padding:12px;} table{width:100%;border-collapse:collapse;margin-top:10px;} th,td{padding:10px;border-bottom:1px solid #f3f4f6;text-align:left;} th{background:#f9fafb;color:#374151;font-weight:600;} .right{text-align:right;} .tot{font-weight:700;} .footer{margin-top:22px;font-size:12px;color:#6b7280;} .muted{color:#6b7280;font-size:12px;margin-top:6px;} .divider{height:2px;background:#4f46e5;margin:16px 0;opacity:.8}</style></head><body>"
              . "<div class='header'><div class='brand'>INSURANCE INVOICE</div><div class='meta'>"
              . "<div class='company'>Phillipines ,Cebu<br>09453590382</div>"
              . "<div><strong>Date Issued:</strong> $now</div>"
              . "<div><strong>Invoice Number:</strong> $rcptNo</div>"
              . "<div><strong>Due Date:</strong> $due</div>"
              . "<div><strong>Amount Due:</strong> $amountFmt</div>"
              . "</div></div>"
              . "<div class='section'><div class='label'>Billed To</div><div class='box'>"
              . "$billTo<br>Policyholder (ID: " . intval($userId) . ")"
              . "</div></div>"
              . "<div class='section'><div class='label'>Policy Details</div><div class='box'>"
              . "<strong>Policy:</strong> " . htmlspecialchars($pname) . " (ID: " . intval($policy_id) . ")<br>"
              . "<strong>Sum Assured:</strong> $sumFmt<br>"
              . "<strong>Premium:</strong> $premFmt<br>"
              . "<strong>Approving Agent:</strong> $agentDisplay"
              . "</div></div>"
              . "<div class='divider'></div>"
              . "<div class='section'>"
              . "<table>"
              . "<thead><tr><th>Description</th><th class='right'>Rate</th><th class='right'>Qty</th><th class='right'>Amount</th></tr></thead>"
              . "<tbody>"
              . "<tr>"
              . "<td>Insurance premium payment<div class='muted'>No tax. Policy: " . htmlspecialchars($pname) . ", Sum Assured: $sumFmt, Premium: $premFmt</div></td>"
              . "<td class='right'>$amountFmt</td>"
              . "<td class='right'>1</td>"
              . "<td class='right'>$amountFmt</td>"
              . "</tr>"
              . "<tr><td colspan='3' class='right tot'>Total</td><td class='right tot'>$amountFmt</td></tr>"
              . "</tbody></table>"
              . "</div>"
              . "<div class='section'><div class='label'>Notes</div><div class='box'>Thank you for your business!</div></div>"
              . "<div class='footer'>This is a system-generated invoice.</div>"
              . "</body></html>";
        file_put_contents($receiptFile, $html);

        // Insert payment record
        $ph = $conn->prepare("INSERT INTO payment_history (user_id, policy_id, amount, difference, receipt_path) VALUES (?, ?, ?, ?, ?)");
        $ph->bind_param("iidds", $userId, $policy_id, $input_amount, $difference, $receiptRel);
        $ph->execute();

        $_SESSION['message'] = "Payment successful! Your policy is now active.";
    } else {
        $_SESSION['error'] = "Payment failed. Please try again.";
    }

    header("Location: view-policy.php");
    exit();
}

// Fetch all available policies
$result = $conn->query("SELECT id, policy_name, description, category AS category_name, sum_assured, premium, tenure, date_created FROM policy");

$policies = $result->fetch_all(MYSQLI_ASSOC);

// Fetch user's policy applications with remaining years for approved policies
$stmt = $conn->prepare("SELECT p.policy_name, pa.status, pa.date_applied, pa.input_amount, pa.difference_amount,
                        p.tenure, pa.date_approved, pa.policy_id, p.premium
                        FROM policy_applications pa
                        JOIN policy p ON pa.policy_id = p.id
                        WHERE pa.user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$applications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Load payment history for this user keyed by policy_id
$paymentsByPolicy = [];
$resPay = $conn->prepare("SELECT policy_id, amount, difference, receipt_path, created_at FROM payment_history WHERE user_id = ? ORDER BY created_at DESC");
$resPay->bind_param("i", $userId);
$resPay->execute();
$rp = $resPay->get_result();
while ($row = $rp->fetch_assoc()) {
    $pid = (int)$row['policy_id'];
    if (!isset($paymentsByPolicy[$pid])) { $paymentsByPolicy[$pid] = []; }
    $paymentsByPolicy[$pid][] = $row;
}
unset($row);

// Calculate remaining years for approved policies
$current_date = new DateTime();
foreach ($applications as &$app) {
    $app['remaining_years'] = '';
    if ($app['status'] == 'Approved' && $app['date_approved']) {
        $approval_date = new DateTime($app['date_approved']);
        $tenure_years = intval($app['tenure']);
        $expiry_date = clone $approval_date;
        $expiry_date->modify("+{$tenure_years} years");
        
        $interval = $current_date->diff($expiry_date);
        $remaining_years = $interval->y;
        $remaining_months = $interval->m;
        $remaining_days = $interval->d;
        $remaining_hours = $interval->h;
        
        if ($expiry_date < $current_date) {
            $app['remaining_years'] = 'Expired';
        } else {
            $app['remaining_years'] = "$remaining_years years, $remaining_months months, $remaining_days days, $remaining_hours hours";
        }
    }
}
unset($app);
?>
<head>
<meta charset="UTF-8">
<title>Apply for Policy</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
body { margin: 0; font-family: Inter, Arial, sans-serif; background-color: #f6f7fb; color: #1f2937; }
.navbar { display: flex; justify-content: space-between; align-items: center; background: linear-gradient(90deg,#1f2937,#111827); color: #fff; padding: 12px 20px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
.navbar h1 { margin: 0; font-size: 18px; letter-spacing: .4px; }
.navbar .logout { background-color: #0ea5e9; color: white; padding: 8px 14px; border: none; border-radius: 8px; text-decoration: none; font-weight: 600; transition: background .2s ease; }
.navbar .logout:hover { background-color: #0284c7; }
.sidebar { position: fixed; top: 50px; left: 0; width: 220px; height: 100%; background-color: #111827; color: white; padding-top: 20px; overflow-y: auto; box-shadow: 2px 0 8px rgba(0,0,0,.08); }
.sidebar .profile {
  text-align: center;
  margin-bottom: 20px;
}
.profile-logo {
  width: 60px;
  height: 60px;
  background-color: #0ea5e9;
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
  margin: 10px 0 0;
  font-weight: bold;
}
.sidebar .profile small {
  display: block;
  font-size: 12px;
  color: #ccc;
  margin-top: 5px;
}
.sidebar a { display: block; color: #e5e7eb; padding: 10px 20px; text-decoration: none; transition: background .2s ease, color .2s ease; border-left: 3px solid transparent; }
.sidebar a:hover { background-color: #1f2937; color: #fff; border-left-color: #0ea5e9; }
.sidebar i { margin-right: 10px; }
.main { margin-left: 240px; padding: 24px; }
table { width: 100%; border-collapse: separate; border-spacing: 0; margin-top: 24px; background-color: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 6px 14px rgba(0,0,0,.06); }
table th, table td { padding: 14px 12px; text-align: left; border-bottom: 1px solid #eef2f7; font-size: 14px; }
table th { background-color: #f9fafb; color: #374151; font-weight: 700; letter-spacing: .02em; }
tbody tr:hover { background: #fbfdff; }
.button { background-color: #10b981; color: white; padding: 8px 12px; text-decoration: none; border-radius: 8px; display: inline-block; border: none; cursor: pointer; font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,.06); transition: transform .05s ease, background .2s ease; }
.button:hover { background-color: #0ea371; }
.button:active { transform: translateY(1px); }
.button.disabled { background-color: #cbd5e1; cursor: not-allowed; }
.button.payment { background-color: #f59e0b; }
.button.payment:hover { background-color: #d97706; }

/* Status styling */
.status-pending { color: #d97706; font-weight: 700; background: #fff7ed; padding: 4px 8px; border-radius: 999px; }
.status-verified { color: #2563eb; font-weight: 700; background: #eff6ff; padding: 4px 8px; border-radius: 999px; }
.status-approved { color: #16a34a; font-weight: 700; background: #ecfdf5; padding: 4px 8px; border-radius: 999px; }

/* Alerts */
.alert {
  padding: 10px;
  margin-bottom: 15px;
  border-radius: 4px;
}
.alert-success {
  background-color: #d4edda;
  color: #155724;
  border: 1px solid #c3e6cb;
}
.alert-danger {
  background-color: #f8d7da;
  color: #721c24;
  border: 1px solid #f5c6cb;
}

/* Modal styling */
.modal {
  display: none;
  position: fixed; top: 0; left: 0; width: 100%; height: 100%;
  background: rgba(0,0,0,0.5);
  justify-content: center;
  align-items: center;
  z-index: 1000;
}
.modal .modal-content {
  background: #fff; padding: 24px; border-radius: 12px; width: 520px; position: relative; max-height: 90vh; overflow-y: auto; box-shadow: 0 12px 30px rgba(0,0,0,.18); animation: pop .12s ease-out;
}
.modal .close-btn {
  position: absolute;
  right: 12px;
  top: 8px;
  font-size: 22px;
  cursor: pointer;
  color: #999;
}
.modal h3 { margin: 0 0 14px; font-size: 18px; color: #111827; }
.form-group { margin-bottom: 12px; }
.form-label { display: block; margin-bottom: 6px; font-size: 13px; color: #374151; font-weight: 600; }
.form-control { width: 100%; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 10px; background: #fff; font-size: 14px; outline: none; transition: box-shadow .15s ease, border-color .15s ease; }
.form-control:focus { border-color: #93c5fd; box-shadow: 0 0 0 4px #eff6ff; }
.btn { display: inline-flex; align-items: center; gap:8px; border: none; border-radius: 10px; padding: 10px 14px; font-weight: 700; cursor: pointer; transition: transform .05s ease, background .2s ease, opacity .2s ease; }
.btn:active { transform: translateY(1px); }
.btn-primary { background: #10b981; color: #fff; }
.btn-primary:hover { background: #0ea371; }
.btn-secondary { background: #e5e7eb; color: #111827; }
.btn-secondary:hover { background: #d1d5db; }
.btn-warning { background: #f59e0b; color: #111827; }
.btn-warning:hover { background: #d97706; color: #111827; }
@keyframes pop { from { transform: scale(.98); opacity: .9; } to { transform: scale(1); opacity: 1; } }

/* Remove number input spinner arrows */
input[type=number]::-webkit-outer-spin-button,
input[type=number]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type=number] {
    -moz-appearance: textfield;
}
</style>

</head>

<body>

<div class="navbar">
  <h1>INSURANCE PORTAL</h1>
  <a href="logout.php" class="logout">Logout</a>
</div>

<div class="sidebar">
  <div class="profile">
    <div class="profile-logo"><?php echo strtoupper(substr($userFirstName, 0, 1)); ?></div>
    <p><?php echo htmlspecialchars($userFirstName . ' ' . $userLastName); ?></p>
    <small>ID: <?php echo htmlspecialchars($userId); ?></small>
    <p><?php echo htmlspecialchars($userRole); ?></p>
  </div>
  <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
  <a href="claims-dashboard.php"><i class="fas fa-file-medical"></i> Submit Claim</a>
  <a href="view-policy.php"><i class="fas fa-clipboard-list"></i> View Policies</a>
  <a href="claim-history.php"><i class="fas fa-hourglass-half"></i> Track Claims</a>
  <a href="#"><i class="fas fa-envelope"></i> Contact Support</a>
</div>

<div class="main">
  <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success">
        <?php 
        echo $_SESSION['message']; 
        unset($_SESSION['message']); 
        ?>
    </div>
  <?php endif; ?>
  
  <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <?php 
        echo $_SESSION['error']; 
        unset($_SESSION['error']); 
        ?>
    </div>
  <?php endif; ?>

  <h2>Available Policies</h2>
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Policy Name</th>
        <th>Category</th>
        <th>Description</th>
        <th>Sum Assured</th>
        <th>Premium</th>
        <th>Tenure</th>
        <th>Date Created</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($policies as $policy): 
        // Check if user already applied for this policy
        $alreadyApplied = false;
        $applicationStatus = "";
        
        foreach ($applications as $app) {
            if ($app['policy_id'] == $policy['id']) {
                $alreadyApplied = true;
                $applicationStatus = $app['status'];
                break;
            }
        }
      ?>
      <tr>
        <td><?php echo htmlspecialchars($policy['id']); ?></td>
        <td><?php echo htmlspecialchars($policy['policy_name']); ?></td>
        <td><?php echo htmlspecialchars($policy['category_name']); ?></td>
        <td><?php echo htmlspecialchars(mb_strimwidth((string)($policy['description'] ?? ''), 0, 80, '...')); ?></td>
        <td><?php echo htmlspecialchars($policy['sum_assured']); ?></td>
        <td><?php echo htmlspecialchars($policy['premium']); ?></td>
        <td><?php echo htmlspecialchars($policy['tenure']); ?></td>
        <td><?php echo htmlspecialchars($policy['date_created']); ?></td>
        <td>
          <?php if (!$alreadyApplied): ?>
            <button class="button" type="button" onclick="openVerificationModal(<?php echo $policy['id']; ?>)">Apply</button>
          <?php elseif ($applicationStatus == 'Approved'): ?>
            <button class="button payment" type="button" onclick="openPaymentModal(<?php echo $policy['id']; ?>, <?php echo $policy['premium']; ?>)">
              Proceed to Payment
            </button>
          <?php else: ?>
            <?php $displayStatus = ($applicationStatus === 'Verified') ? 'Under Review' : $applicationStatus; ?>
            <span class="status-<?php echo strtolower($applicationStatus); ?>">
              <?php echo htmlspecialchars($displayStatus); ?>
            </span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if (!empty($applications)): ?>
  <h2>My Policy Applications</h2>
  <table>
    <thead>
      <tr>
        <th>Policy Name</th>
        <th>Status</th>
        <th>Date Applied</th>
        <th>Amount</th>
        <th>Remaining Time</th>
        <th>Payments</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($applications as $app): ?>
      <tr>
        <td><?php echo htmlspecialchars($app['policy_name']); ?></td>
        <td>
          <?php $disp = ($app['status'] === 'Verified') ? 'Under Review' : $app['status']; ?>
          <span class="status-<?php echo strtolower($app['status']); ?>">
            <?php echo htmlspecialchars($disp); ?>
          </span>
        </td>
        <td><?php echo htmlspecialchars($app['date_applied']); ?></td>
        <td><?php echo $app['status'] == 'Approved' ? htmlspecialchars($app['input_amount']) : 'N/A'; ?></td>
        <td><?php echo htmlspecialchars($app['remaining_years'] ? $app['remaining_years'] : 'N/A'); ?></td>
        <td>
          <button class="button" type="button" onclick="openPaymentsModal(<?php echo (int)$app['policy_id']; ?>, '<?php echo htmlspecialchars(addslashes($app['policy_name'])); ?>')">History / Receipts</button>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<!-- Verification Modal -->
<div id="verificationModal" class="modal">
  <div class="modal-content">
    <span class="close-btn" onclick="document.getElementById('verificationModal').style.display='none'">&times;</span>
    <h3>Apply - Verification</h3>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="policy_id" id="verify_policy_id">

      <div class="form-group">
        <label class="form-label">First Name</label>
        <input class="form-control" type="text" name="first_name" value="<?php echo htmlspecialchars($userFirstName); ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Last Name</label>
        <input class="form-control" type="text" name="last_name" value="<?php echo htmlspecialchars($userLastName); ?>" required>
      </div>

      <div class="form-group">
        <label class="form-label">Address</label>
        <input class="form-control" type="text" name="address" placeholder="Enter address" required>
      </div>

      <div class="form-group">
        <label class="form-label">Contact Number</label>
        <input class="form-control" type="text" name="contact_number" placeholder="Enter contact number" required>
      </div>

      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input class="form-control" type="email" name="email" placeholder="Enter email" required>
      </div>

      <div class="form-group">
        <label class="form-label">ID Type</label>
        <select class="form-control" name="id_type" required>
          <option value="Passport">Passport</option>
          <option value="Driver's License">Driver's License</option>
          <option value="National ID">National ID</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Upload ID Photo</label>
        <input class="form-control" type="file" name="id_photo" accept="image/*" required>
      </div>

      <div style="display:flex; gap:10px; margin-top: 6px;">
        <button class="btn btn-primary" type="submit" name="submit_verification"><i class="fa fa-check"></i>Submit Application</button>
        <button class="btn btn-secondary" type="button" onclick="document.getElementById('verificationModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
 </div>

<!-- Payment Modal -->
<div id="paymentModal" class="modal">
  <div class="modal-content">
    <span class="close-btn" onclick="document.getElementById('paymentModal').style.display='none'">&times;</span>
    <h3>Make Payment</h3>
    <form method="POST">
      <input type="hidden" name="policy_id" id="payment_policy_id">
      <p style="margin:0 0 6px">Premium Required: <strong>₱<span id="payment_premium"></span></strong></p>

      <div class="form-group">
        <label class="form-label" for="payment_amount">Your Payment Amount</label>
        <input class="form-control" type="number" name="amount" id="payment_amount" required min="0" step="0.01" placeholder="Enter amount">
      </div>
      <div style="display:flex; gap:10px;">
        <button class="btn btn-warning" type="submit" name="make_payment"><i class="fa fa-credit-card"></i>Confirm Payment</button>
        <button class="btn btn-secondary" type="button" onclick="document.getElementById('paymentModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Payments History Modal -->
<div id="paymentsModal" class="modal">
  <div class="modal-content" style="width:520px;">
    <span class="close-btn" onclick="document.getElementById('paymentsModal').style.display='none'">&times;</span>
    <h3 id="paymentsTitle">Payment History</h3>
    <div id="paymentsBody">
      <!-- dynamically filled -->
    </div>
  </div>
 </div>

<script>
function openPaymentModal(policyId, premium) {
  document.getElementById('payment_policy_id').value = policyId;
  document.getElementById('payment_premium').innerText = premium;
  document.getElementById('payment_amount').value = '';
  document.getElementById('paymentModal').style.display = 'flex';
}

function openVerificationModal(policyId) {
  document.getElementById('verify_policy_id').value = policyId;
  document.getElementById('verificationModal').style.display = 'flex';
}

// Preload payments data from PHP
const paymentsData = <?php echo json_encode($paymentsByPolicy, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

function openPaymentsModal(policyId, policyName) {
  const modal = document.getElementById('paymentsModal');
  const title = document.getElementById('paymentsTitle');
  const body = document.getElementById('paymentsBody');
  title.textContent = 'Payment History - ' + policyName;

  const items = paymentsData[String(policyId)] || paymentsData[policyId] || [];
  if (!items.length) {
    body.innerHTML = '<p>No payments recorded yet.</p>';
  } else {
    let html = '<table style="width:100%; border-collapse:collapse;">'
             + '<thead><tr><th style="text-align:left; padding:6px; border-bottom:1px solid #ddd;">Date</th>'
             + '<th style="text-align:right; padding:6px; border-bottom:1px solid #ddd;">Amount</th>'
             + '<th style="text-align:left; padding:6px; border-bottom:1px solid #ddd;">Invoice</th></tr></thead><tbody>';
    for (const it of items) {
      const date = it.created_at;
      const amt = parseFloat(it.amount).toFixed(2);
      const link = it.receipt_path ? `<a href="${it.receipt_path}" target="_blank" download>Download</a>` : '—';
      html += `<tr><td style="padding:6px; border-bottom:1px solid #eee;">${date}</td>`
           + `<td style="padding:6px; text-align:right; border-bottom:1px solid #eee;">₱${amt}</td>`
           + `<td style="padding:6px; border-bottom:1px solid #eee;">${link}</td></tr>`;
    }
    html += '</tbody></table>';
    body.innerHTML = html;
  }
  modal.style.display = 'flex';
}

document.querySelector('#paymentModal form').addEventListener('submit', function(e) {
    const amount = parseFloat(document.getElementById('payment_amount').value);
    if (!(amount > 0)) {
        alert("Payment amount must be greater than 0.");
        e.preventDefault();
    }
});

// Close modal when clicking outside
window.onclick = function(event) {
    const paymentModal = document.getElementById('paymentModal');
    const verificationModal = document.getElementById('verificationModal');
    const paymentsModal = document.getElementById('paymentsModal');
    if (event.target == paymentModal) {
        paymentModal.style.display = "none";
    }
    if (event.target == verificationModal) {
        verificationModal.style.display = "none";
    }
    if (event.target == paymentsModal) {
        paymentsModal.style.display = "none";
    }
}
</script>

</body>
</html>