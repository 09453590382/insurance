<?php
// get-policies.php
include('db.php');

// Get category id from query string
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;

$policies = [];

if ($category_id > 0) {
    // First, get the category name
    $stmt = $conn->prepare("SELECT name FROM category WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $category_name = $row['name'];

        // Now fetch policies with that category name
        $stmt2 = $conn->prepare("SELECT id, policy_name, sum_assured FROM policy WHERE category = ?");
        $stmt2->bind_param("s", $category_name);
        $stmt2->execute();
        $result2 = $stmt2->get_result();
        
        while ($policy = $result2->fetch_assoc()) {
            $policies[] = [
                'id' => $policy['id'],
                'name' => $policy['policy_name'],
                'sum_assured' => $policy['sum_assured']
            ];
        }
    }
}

$conn->close();

// Output as JSON
header('Content-Type: application/json');
echo json_encode($policies);
?>
