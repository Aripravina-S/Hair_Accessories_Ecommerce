<?php
session_start();
header('Content-Type: application/json');
include('db.php');

error_log("Cancel Order Attempt - User ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET'));


// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Check if order_id is provided
if (!isset($_POST['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID not provided']);
    exit();
}

$order_id = $_POST['order_id'];
$user_id = $_SESSION['user_id'];

// Check if the order belongs to the user and is in a cancellable state
$check_sql = "SELECT tracking_status FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $order_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found or does not belong to you']);
    exit();
}

$order = $check_result->fetch_assoc();

// Only allow cancellation if status is Processing
if ($order['tracking_status'] !== 'Processing') {
    echo json_encode(['success' => false, 'message' => 'Order can only be cancelled while in Processing status']);
    exit();
}

// Update the order status to Cancelled
$update_sql = "UPDATE orders SET tracking_status = 'Cancelled', last_status_update = NOW() WHERE order_id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("i", $order_id);

if ($update_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error cancelling order']);
}

$update_stmt->close();
$conn->close();
?>