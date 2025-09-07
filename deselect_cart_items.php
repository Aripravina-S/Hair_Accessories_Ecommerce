<?php
session_start();
include('db.php');  // Include the database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Deselect all items in the cart
$sql = "UPDATE cart SET is_selected = 0 WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$result = $stmt->execute();

if ($result) {
    echo json_encode(['status' => 'success', 'message' => 'All cart items deselected']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to deselect cart items']);
}
?>