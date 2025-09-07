<?php
session_start();
include('db.php');  // Include the database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Validate product_id
if (!isset($_POST['product_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Product ID not provided']);
    exit;
}

$product_id = $_POST['product_id'];

// Select only the specific item in the cart
$sql = "UPDATE cart SET is_selected = 1 WHERE user_id = ? AND product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $product_id);
$result = $stmt->execute();

if ($result) {
    echo json_encode(['status' => 'success', 'message' => 'Cart item selected']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to select cart item']);
}
?>