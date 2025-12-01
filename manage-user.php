<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: landing.php");
    exit();
}

$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

include('db.php');

// Show PHP errors while developing
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM user WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: manage-user.php");
    exit();
}

// Handle update action
if (isset($_POST['update_user'])) {
    $id = intval($_POST['id']);
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $email = $_POST['email'];
    $role_update = $_POST['role'];

    $stmt = $conn->prepare("UPDATE user SET firstname = ?, lastname = ?, email = ?, role = ? WHERE id = ?");
    $stmt->bind_param("ssssi", $firstname, $lastname, $email, $role_update, $id);
    $stmt->execute();
    header("Location: manage-user.php");
    exit();
}

// Fetch all users
$result = $conn->query("SELECT * FROM user");
$users = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Check if the role is not 'Admin'
        if ($row['role'] != 'Admin') {
            $users[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Insurance Management Dashboard</title>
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

.sidebar .profile img {
  width: 60px;
  border-radius: 50%;
}

.sidebar .profile p {
  margin: 10px 0 0;
  font-weight: bold;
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
  <h2>Manage Users</h2>

  <!-- Popup Modal -->
  <div id="editModal" class="modal">
    <div class="modal-content">
      <span class="close-button" onclick="closeModal()">×</span>
      <h3>Edit User</h3>
      <form method="POST" action="manage-user.php">
          <input type="hidden" name="id" id="edit_id">
          <p>
              <label>First Name:</label>
              <input type="text" name="firstname" id="edit_firstname" required>
          </p>
          <p>
              <label>Last Name:</label>
              <input type="text" name="lastname" id="edit_lastname" required>
          </p>
          <p>
              <label>Email:</label>
              <input type="email" name="email" id="edit_email" required>
          </p>
          <p>
              <label>Role:</label>
              <select name="role" id="edit_role" required>
                  <option value="admin">Admin</option>
                  <option value="PolicyHolder">PolicyHolder</option>
                  <option value="Agent">Agent</option>
              </select>
          </p>
          <button type="submit" name="update_user">Update</button>
      </form>
    </div>
  </div>

  <!-- Users Table -->
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>First Name</th>
        <th>Last Name</th>
        <th>Email</th>
        <th>Role</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $user): ?>
      <tr>
        <td><?php echo htmlspecialchars($user['id']); ?></td>
        <td><?php echo htmlspecialchars($user['firstname']); ?></td>
        <td><?php echo htmlspecialchars($user['lastname']); ?></td>
        <td><?php echo htmlspecialchars($user['email']); ?></td>
        <td><?php echo htmlspecialchars($user['role']); ?></td>
        <td>
          <a href="javascript:void(0);" class="button edit"
             onclick="openModal(
                '<?php echo $user['id']; ?>',
                '<?php echo htmlspecialchars($user['firstname'], ENT_QUOTES); ?>',
                '<?php echo htmlspecialchars($user['lastname'], ENT_QUOTES); ?>',
                '<?php echo htmlspecialchars($user['email'], ENT_QUOTES); ?>',
                '<?php echo $user['role']; ?>'
              )">
            Edit
          </a>
          <a href="manage-user.php?delete=<?php echo $user['id']; ?>" class="button delete" onclick="return confirm('Are you sure?')">Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<script>
// Modal functions
function openModal(id, firstname, lastname, email, role) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_firstname').value = firstname;
    document.getElementById('edit_lastname').value = lastname;
    document.getElementById('edit_email').value = email;
    document.getElementById('edit_role').value = role;
    document.getElementById('editModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal if clicked outside
window.onclick = function(event) {
    var modal = document.getElementById('editModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

</body>
</html>
