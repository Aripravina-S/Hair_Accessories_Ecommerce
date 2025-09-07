<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Please log in to receive notifications'
    ]);
    exit;
}

// Get product ID
$product_id = $_POST['product_id'] ?? '';
$user_id = $_SESSION['user_id'];

if (empty($product_id)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Product ID is required'
    ]);
    exit;
}

// Verify product exists
$product_check = $conn->prepare("SELECT product_id FROM add_product WHERE product_id = ?");
$product_check->bind_param("s", $product_id);
$product_check->execute();
$product_check->store_result();

if ($product_check->num_rows === 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Product not found'
    ]);
    exit;
}

// Check if notification already exists
$check_sql = "SELECT id FROM product_notifications WHERE user_id = ? AND product_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ss", $user_id, $product_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    echo json_encode([
        'status' => 'success',
        'message' => 'You are already registered for notifications for this product'
    ]);
    exit;
}

// Register for notification
$insert_sql = "INSERT INTO product_notifications (user_id, product_id, created_at, notified) VALUES (?, ?, NOW(), 0)";
$insert_stmt = $conn->prepare($insert_sql);
$insert_stmt->bind_param("ss", $user_id, $product_id);

if ($insert_stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'You will be notified when this product is back in stock'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Could not register for notification: ' . $conn->error
    ]);
}

$conn->close();
?>