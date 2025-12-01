<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

$userId = $_SESSION['user_id'];

include('db.php');

// Fetch user details
$sql_user = "SELECT firstname, lastname, role FROM user WHERE id = ?";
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

// Fetch categories
$categories = [];
$result = $conn->query("SELECT id, name FROM category");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and get form data
    $categoryId = $_POST['category'];
    $policyName = $_POST['policy_number'];
    $claimAmount = $_POST['claim_amount'];
    $description = $_POST['description'];

    // Get category name
    $categoryName = '';
    foreach ($categories as $category) {
        if ($category['id'] == $categoryId) {
            $categoryName = $category['name'];
            break;
        }
    }

    // Check qualification
    $sql_check = "SELECT COUNT(*) as cnt FROM policy_applications WHERE user_id = ? AND policy_id = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("ii", $userId, $policyName);
    $stmt->execute();
    $result_check = $stmt->get_result();
    $row = $result_check->fetch_assoc();

    if ($row['cnt'] == 0) {
        echo "<script>window.onload = function() {
            document.getElementById('errorModal').style.display = 'block'; 
        };</script>";
    } else {
        // Handle file uploads
        $documentPaths = [];
        if (isset($_FILES['documents']) && !empty($_FILES['documents']['name'][0])) {
            $uploadDir = 'uploads/';
            foreach ($_FILES['documents']['name'] as $key => $fileName) {
                $fileTmpName = $_FILES['documents']['tmp_name'][$key];
                $filePath = $uploadDir . basename($fileName);
                if (move_uploaded_file($fileTmpName, $filePath)) {
                    $documentPaths[] = $filePath;
                }
            }
        }

        $documentPathsStr = !empty($documentPaths) ? implode(',', $documentPaths) : null;

        // Insert claim
        $sql_insert = "INSERT INTO claims (user_id, user_full_name, category, policy_name, claim_amount, description, document_paths, status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param("issdsss", $userId, $userFullName, $categoryName, $policyName, $claimAmount, $description, $documentPathsStr);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo "<script>window.onload = function() {
                document.getElementById('successModal').style.display = 'block';
                setTimeout(function() { window.location.href = 'claims-dashboard.php?status=success'; }, 3000);
            };</script>";
        } else {
            $error = "Error submitting the claim.";
        }
    }
}



$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Submit Insurance Claim</title>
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
      margin: 10px 0 0;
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
    .main {
      margin-left: 240px;
      padding: 20px;
    }
    .form-container {
      background-color: white;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
      max-width: 700px;
      margin: auto;
    }
    .form-container h2 {
      margin-top: 0;
      color: #4a56e2;
    }
    .form-group {
      margin-bottom: 20px;
    }
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: bold;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 5px;
    }
    .form-group textarea {
      resize: vertical;
      height: 100px;
    }
    .submit-btn {
      background-color: #4a56e2;
      color: white;
      padding: 12px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      width: 100%;
      font-size: 16px;
    }
    .submit-btn:hover {
      background-color: #3a45c2;
    }

    .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
            padding-top: 60px;
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 400px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
  </style>

</head>
<body>

  <div class="navbar">
    <h1>SUBMIT INSURANCE CLAIM</h1>
    <a href="logout.php" class="logout">Logout</a>
  </div>

  <div class="sidebar">
    <div class="profile">
      <div class="profile-logo">
        <?php echo strtoupper(substr($userFirstName, 0, 1)); ?>
      </div>
      <p><?php echo htmlspecialchars($userFirstName . ' ' . $userLastName); ?></p>
      <small>ID: <?php echo htmlspecialchars($userId); ?></small>
      </div>
    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="claims-dashboard.php"><i class="fas fa-file-medical"></i> Submit Claim</a>
    <a href="view-policy.php"><i class="fas fa-clipboard-list"></i>View Policies</a>
    <a href="claim-history.php"><i class="fas fa-hourglass-half"></i>Track Claims</a>
    <a href="#"><i class="fas fa-envelope"></i> Contact Support</a>
  </div>

  <div class="main">
    <div class="form-container">
      <h2>Insurance Claim Application</h2>
      <form action="" method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label for="category">Insurance Category</label>
          <select id="category" name="category" required>
            <option value="">Select Category</option>
            <?php foreach($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="policy_number">Policy Name</label>
          <select id="policy_number" name="policy_number" required>
            <option value="">Select Policy</option>
          </select>
        </div>

        <div class="form-group">
          <label for="claim_amount">Sum Assured (₱)</label>
          <input type="number" id="claim_amount" name="claim_amount" required readonly>
        </div>

        <div class="form-group">
          <label for="description">Claim Description</label>
          <textarea id="description" name="description" placeholder="Explain what happened..." required></textarea>
        </div>

        <div class="form-group">
          <label for="documents">Upload Supporting Documents</label>
          <input type="file" id="documents" name="documents[]" multiple required>
          <small>You can upload multiple files (images, PDFs, etc.)</small>
        </div>

        <button type="submit" class="submit-btn">Submit Claim</button>
      </form>

      <?php if (isset($error)): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div id="successModal" class="modal">
    <div class="modal-content">
      <span class="close">&times;</span>
      <h2>Claim Submitted Successfully</h2>
      <p>Your claim has been successfully submitted. You will be notified once it's processed.</p>
    </div>
  </div>

  <!-- Error Modal -->
  <div id="errorModal" class="modal">
    <div class="modal-content">
      <span class="close">&times;</span>
      <h2>Error</h2>
      <p>You are not qualified to claim this policy because you have not applied for it.</p>
    </div>
  </div>

  <script>
document.addEventListener('DOMContentLoaded', function() {
    const categorySelect = document.getElementById('category');
    const policySelect = document.getElementById('policy_number');
    const claimAmountInput = document.getElementById('claim_amount');

    categorySelect.addEventListener('change', function() {
        const categoryId = this.value;
        policySelect.innerHTML = '<option value="">Loading...</option>';
        fetch('get-policies.php?category=' + categoryId)
            .then(response => response.json())
            .then(data => {
                policySelect.innerHTML = '<option value="">Select Policy</option>';
                data.forEach(function(policy) {
                    const option = document.createElement('option');
                    option.value = policy.id;
                    option.textContent = policy.name;
                    option.dataset.sumAssured = policy.sum_assured;
                    policySelect.appendChild(option);
                });
            });
    });

    policySelect.addEventListener('change', function() {
        const selectedOption = policySelect.options[policySelect.selectedIndex];
        const sumAssured = selectedOption.dataset.sumAssured || 0;
        claimAmountInput.value = sumAssured;
    });

    // Modal controls
    var successModal = document.getElementById("successModal");
    var errorModal = document.getElementById("errorModal");
    var closeButtons = document.getElementsByClassName("close");

    for (let i = 0; i < closeButtons.length; i++) {
        closeButtons[i].onclick = function() {
            successModal.style.display = "none";
            errorModal.style.display = "none";
        }
    }

    window.onclick = function(event) {
        if (event.target == successModal || event.target == errorModal) {
            successModal.style.display = "none";
            errorModal.style.display = "none";
        }
    };
});
</script>


</body>
</html>
