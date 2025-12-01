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

include('db.php');

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM category WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: category-admin.php");
    exit();
}

// Handle update action
if (isset($_POST['update_category'])) {
  $id = intval($_POST['id']);
  $name = $_POST['name'];

  // Prepare the query to update the category name and the date_created field
  $stmt = $conn->prepare("UPDATE category SET name = ?, datecreated = NOW() WHERE id = ?");
  $stmt->bind_param("si", $name, $id);
  $stmt->execute();

  // Redirect to the category admin page after updating
  header("Location: category-admin.php");
  exit();
}

// Handle add action
if (isset($_POST['add_category'])) {
    $name = $_POST['name'];
    $date_created = date('Y-m-d H:i:s'); // Get current date and time

    $stmt = $conn->prepare("INSERT INTO category (name, datecreated) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $date_created);
    $stmt->execute();
    header("Location: category-admin.php");
    exit();
}

// Fetch all categories
$result = $conn->query("SELECT * FROM category");
$categories = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Categories</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
body {
  margin: 0;
  font-family: Arial, sans-serif;
  background-color: #f4f4f4;
}

/* Navbar */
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

/* Sidebar */
.sidebar {
  position: fixed;
  top: 50px;
  left: 0;
  width: 220px;
  height: 100%;
  background-color: #333;
  color: white;
  padding-top: 20px;
  overflow-y: auto;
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

/* Main Content */
.main {
  margin-left: 240px;
  padding: 20px;
}

/* Table Styling */
table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 30px;
  background-color: #fff;
}

table th, table td {
  padding: 12px;
  text-align: left;
  border-bottom: 1px solid #ddd;
}

table th {
  background-color: #f4f4f4;
}

.button {
  background-color: #00b389;
  color: white;
  padding: 5px 10px;
  text-decoration: none;
  border-radius: 4px;
  display: inline-block;
}

.button.delete {
  background-color: #dc3545;
}

.button.edit {
  background-color: #f0ad4e;
}

/* Modal Styling */
.modal {
  display: none;
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background-color: rgba(0,0,0,0.5);
  justify-content: center;
  align-items: center;
  z-index: 9999;
  animation: fadeIn 0.3s;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.modal-content {
  background-color: #fff;
  padding: 20px;
  width: 400px;
  border-radius: 8px;
  position: relative;
  animation: popIn 0.3s;
}

@keyframes popIn {
  from { transform: scale(0.8); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

.close-button {
  position: absolute;
  right: 10px;
  top: 5px;
  font-size: 20px;
  cursor: pointer;
  color: #333;
}

/* Modal Inputs Styling */
.modal-content input, .modal-content select {
  width: 100%;
  padding: 10px;
  margin-top: 5px;
  margin-bottom: 15px;
  border: 1px solid #ccc;
  border-radius: 4px;
  box-sizing: border-box;
}

.modal-content button {
  width: 100%;
  padding: 10px;
  background-color: #00b389;
  color: white;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-size: 16px;
}

.modal-content button:hover {
  background-color: #009e79;
}
</style>
</head>
<body>

<div class="navbar">
  <h1>INSURANCE PROCESSING</h1>
  <a href="logout.php" class="logout">Logout</a>
</div>

<?php include __DIR__ . '/partials/admin_sidebar.php'; ?>


<div class="main">
  <h2>Manage Categories</h2>

  <button class="button" style="margin-bottom: 20px;" onclick="openAddModal()">Add Category</button>

  <!-- Add/Edit Modal -->
  <div id="categoryModal" class="modal">
    <div class="modal-content">
      <span class="close-button" onclick="closeModal()">×</span>
      <h3 id="modalTitle">Add Category</h3>
      <form method="POST" action="category-admin.php">
          <input type="hidden" name="id" id="category_id">
          <p>
              <label>Category Name:</label>
              <input type="text" name="name" id="category_name" required>
          </p>
          <button type="submit" name="add_category" id="submitButton">Add</button>
      </form>
    </div>
  </div>

  <!-- Categories Table -->
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Category Name</th>
        <th>Date Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($categories as $category): ?>
      <tr>
        <td><?php echo htmlspecialchars($category['id']); ?></td>
        <td><?php echo htmlspecialchars($category['name']); ?></td>
        <td><?php echo htmlspecialchars($category['datecreated']); ?></td>
        <td>
          <a href="javascript:void(0);" class="button edit"
             onclick="openEditModal(
                '<?php echo $category['id']; ?>',
                '<?php echo htmlspecialchars($category['name'], ENT_QUOTES); ?>'
              )">
            Edit
          </a>
          <a href="category-admin.php?delete=<?php echo $category['id']; ?>" class="button delete" onclick="return confirm('Are you sure?')">Delete</a>
        </td>
      </tr> 
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
// Modal functions
function openAddModal() {
    document.getElementById('categoryModal').style.display = 'flex';
    document.getElementById('modalTitle').innerText = 'Add Category';
    document.getElementById('submitButton').name = 'add_category';
    document.getElementById('submitButton').innerText = 'Add';
    document.getElementById('category_id').value = '';
    document.getElementById('category_name').value = '';
}

function openEditModal(id, name) {
    document.getElementById('categoryModal').style.display = 'flex';
    document.getElementById('modalTitle').innerText = 'Edit Category';
    document.getElementById('submitButton').name = 'update_category';
    document.getElementById('submitButton').innerText = 'Update';
    document.getElementById('category_id').value = id;
    document.getElementById('category_name').value = name;
}

function closeModal() {
    document.getElementById('categoryModal').style.display = 'none';
}

window.onclick = function(event) {
    var modal = document.getElementById('categoryModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

</body>
</html>
