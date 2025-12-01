<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

$userId = $_SESSION['user_id'];  // Get the user ID from the session

include('db.php');

// Fetch user details based on user_id
$sql_user = "SELECT firstname, lastname, role FROM user WHERE id = ?";
$stmt = $conn->prepare($sql_user);
$stmt->bind_param("i", $userId);  // Bind the user_id as an integer
$stmt->execute();
$result_user = $stmt->get_result();

// Check if user data is found
if ($result_user->num_rows > 0) {
    $user = $result_user->fetch_assoc();  // Fetch the user data
    $userFirstName = $user['firstname'];
    $userLastName = $user['lastname'];
    $userRole = $user['role'];
} else {
    // If no user is found, set default values
    $userFirstName = 'Unknown';
    $userLastName = 'User';
    $userRole = 'Unknown';
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// Ensure 'description' column exists on policy table
$checkCol = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'policy' AND COLUMN_NAME = 'description'");
if ($checkCol && ($row = $checkCol->fetch_assoc()) && (int)$row['cnt'] === 0) {
    @$conn->query("ALTER TABLE policy ADD COLUMN description TEXT NULL AFTER policy_name");
}


// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM policy WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: policy-admin.php");
    exit();
}

// Handle add action
if (isset($_POST['add_policy'])) {
  $policy_name = $_POST['policy_name'];
  $category_id = $_POST['category_id'];
  $sum_assured = $_POST['sum_assured'];
  $premium = $_POST['premium'];
  $tenure = $_POST['tenure'];
  $description = $_POST['description'] ?? '';

  // Fetch category name from ID
  $stmt = $conn->prepare("SELECT name FROM category WHERE id = ?");
  $stmt->bind_param("i", $category_id);
  $stmt->execute();
  $stmt->bind_result($category_name);
  $stmt->fetch();
  $stmt->close();

  $stmt = $conn->prepare("INSERT INTO policy (policy_name, description, category, sum_assured, premium, tenure) VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("sssddi", $policy_name, $description, $category_name, $sum_assured, $premium, $tenure);
  $stmt->execute();
  header("Location: policy-admin.php");
  exit();
}


// Handle edit action
if (isset($_POST['edit_policy'])) {
  $id = $_POST['policy_id'];
  $policy_name = $_POST['policy_name'];
  $category_id = $_POST['category_id'];
  $sum_assured = $_POST['sum_assured'];
  $premium = $_POST['premium'];
  $tenure = $_POST['tenure'];
  $description = $_POST['description'] ?? '';

  // Fetch category name from ID
  $stmt = $conn->prepare("SELECT name FROM category WHERE id = ?");
  $stmt->bind_param("i", $category_id);
  $stmt->execute();
  $stmt->bind_result($category_name);
  $stmt->fetch();
  $stmt->close();

  $stmt = $conn->prepare("UPDATE policy SET policy_name = ?, description = ?, category = ?, sum_assured = ?, premium = ?, tenure = ? WHERE id = ?");
  $stmt->bind_param("sssddii", $policy_name, $description, $category_name, $sum_assured, $premium, $tenure, $id);
  $stmt->execute();
  header("Location: policy-admin.php");
  exit();
}


// Fetch all policies
$result = $conn->query("SELECT id, policy_name, description, category AS category_name, sum_assured, premium, tenure, date_created FROM policy");
$policies = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $policies[] = $row;
    }
}

// Fetch all categories for the modal dropdown
$categories_result = $conn->query("SELECT id, name FROM category");
$categories = [];
if ($categories_result->num_rows > 0) {
    while ($category = $categories_result->fetch_assoc()) {
        $categories[] = $category;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Policies</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
body { margin: 0; font-family: Arial, sans-serif; background-color: #f4f4f4; }

/* Navbar */
.navbar { display: flex; justify-content: space-between; align-items: center; background-color: #222; color: white; padding: 10px 20px; }
.navbar h1 { margin: 0; font-size: 20px; }
.navbar .logout { background-color: #00c0ef; color: white; padding: 8px 16px; border: none; border-radius: 5px; text-decoration: none; }

/* Sidebar */
.sidebar { position: fixed; top: 50px; left: 0; width: 220px; height: 100%; background-color: #333; color: white; padding-top: 20px; overflow-y: auto; }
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
.sidebar a { display: block; color: white; padding: 10px 20px; text-decoration: none; transition: background 0.3s; }
.sidebar a:hover { background-color: #444; }
.sidebar i { margin-right: 10px; }

/* Main Content */
.main { margin-left: 240px; padding: 20px; }

/* Table Styling */
table { width: 100%; border-collapse: collapse; margin-top: 30px; background-color: #fff; }
table th, table td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
table th { background-color: #f4f4f4; }

.button { background-color: #00b389; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; display: inline-block; }
.button.delete { background-color: #dc3545; }
.button.edit { background-color: #f0ad4e; }

/* Modal Styling */
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 9999; }
.modal-content { background-color: #fff; padding: 20px; width: 400px; border-radius: 8px; }
.close-button { position: absolute; right: 10px; top: 5px; font-size: 20px; cursor: pointer; color: #333; }

/* Modal Inputs Styling */
.modal-content input, .modal-content select { width: 100%; padding: 10px; margin-top: 5px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.modal-content button { width: 100%; padding: 10px; background-color: #00b389; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
.modal-content button:hover { background-color: #009e79; }
</style>
</head>
<body>

<div class="navbar">
  <h1>INSURANCE PROCESSING</h1>
  <a href="logout.php" class="logout">Logout</a>
</div>

<?php include __DIR__ . '/partials/admin_sidebar.php'; ?>

<div class="main">
  <h2>Manage Policies</h2>

  <button class="button" style="margin-bottom: 20px;" onclick="openAddModal()">Add Policy</button>

  <!-- Add/Edit Modal -->
  <div id="policyModal" class="modal">
    <div class="modal-content">
      <span class="close-button" onclick="closeModal()">×</span>
      <h3 id="modalTitle">Add Policy</h3>
      <form method="POST" action="policy-admin.php">
          <input type="hidden" name="policy_id" id="policy_id">
          <p>
              <label>Policy Name:</label>
              <input type="text" name="policy_name" id="policy_name" required>
          </p>
          <p>
              <label>Description:</label>
              <textarea name="description" id="description" rows="4" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px;"></textarea>
          </p>
          <p>
              <label>Category:</label>
              <select name="category_id" id="category_id" required>
                  <?php foreach ($categories as $category): ?>
                      <option value="<?php echo $category['id']; ?>"><?php echo $category['name']; ?></option>
                  <?php endforeach; ?>
              </select>
          </p>
          <p>
              <label>Sum Assured:</label>
              <input type="text" name="sum_assured" id="sum_assured" required>
          </p>
          <p>
              <label>Premium:</label>
              <input type="text" name="premium" id="premium" required>
          </p>
          <p>
              <label>Tenure (in years):</label>
              <input type="text" name="tenure" id="tenure" required>
          </p>
          <button type="submit" name="add_policy" id="addButton" style="display: none;">Add</button>
<button type="submit" name="edit_policy" id="editButton" style="display: none;">Save Changes</button>

      </form>
    </div>
  </div>

  <!-- Policies Table -->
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
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($policies as $policy): ?>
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
          <a href="javascript:void(0);" onclick="openEditModal(<?php echo htmlspecialchars($policy['id']); ?>, '<?php echo addslashes(htmlspecialchars($policy['policy_name'])); ?>', '<?php echo htmlspecialchars($policy['category_name']); ?>', <?php echo htmlspecialchars($policy['sum_assured']); ?>, <?php echo htmlspecialchars($policy['premium']); ?>, <?php echo htmlspecialchars($policy['tenure']); ?>, '<?php echo addslashes(htmlspecialchars($policy['description'] ?? '')); ?>')" class="button edit">Edit</a>
          <a href="policy-admin.php?delete=<?php echo $policy['id']; ?>" class="button delete" onclick="return confirm('Are you sure?')">Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
// Modal functions
function openAddModal() {
    document.getElementById('policyModal').style.display = 'flex';
    document.getElementById('modalTitle').innerText = 'Add Policy';

    document.getElementById('addButton').style.display = 'block';
    document.getElementById('editButton').style.display = 'none';

    document.getElementById('policy_id').value = '';
    document.getElementById('policy_name').value = '';
    document.getElementById('description').value = '';
    document.getElementById('category_id').value = '';
    document.getElementById('sum_assured').value = '';
    document.getElementById('premium').value = '';
    document.getElementById('tenure').value = '';
}

function openEditModal(id, policyName, categoryName, sumAssured, premium, tenure, description) {
    document.getElementById('policyModal').style.display = 'flex';
    document.getElementById('modalTitle').innerText = 'Edit Policy';

    document.getElementById('addButton').style.display = 'none';
    document.getElementById('editButton').style.display = 'block';

    document.getElementById('policy_id').value = id;
    document.getElementById('policy_name').value = policyName;
    document.getElementById('description').value = description || '';
    
    let categorySelect = document.getElementById('category_id');
    for (let i = 0; i < categorySelect.options.length; i++) {
        if (categorySelect.options[i].text === categoryName) {
            categorySelect.selectedIndex = i;
            break;
        }
    }

    document.getElementById('sum_assured').value = sumAssured;
    document.getElementById('premium').value = premium;
    document.getElementById('tenure').value = tenure;
}

function closeModal() {
    document.getElementById('policyModal').style.display = 'none';
}

window.onclick = function(event) {
    var modal = document.getElementById('policyModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

</body>
</html>
