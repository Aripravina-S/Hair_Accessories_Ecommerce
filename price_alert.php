<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to set price alerts']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'];

// Get current product price
$product_query = $conn->prepare("SELECT p.price_mrp, i.dis_type, i.price_dis 
                                FROM add_product p 
                                LEFT JOIN inventory i ON p.product_id = i.product_id 
                                WHERE p.product_id = ?");
$product_query->bind_param("s", $product_id);
$product_query->execute();
$product_result = $product_query->get_result();

if ($product_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit();
}

$product = $product_result->fetch_assoc();

// Calculate current price
$current_price = $product['price_mrp'];
if ($product['dis_type'] === 'percentage') {
    $current_price = $product['price_mrp'] * (1 - $product['price_dis'] / 100);
} elseif ($product['dis_type'] === 'fixed') {
    $current_price = $product['price_mrp'] - $product['price_dis'];
}

// Check if alert already exists
$check_alert = $conn->prepare("SELECT id FROM price_alerts WHERE user_id = ? AND product_id = ?");
$check_alert->bind_param("is", $user_id, $product_id);
$check_alert->execute();
$check_alert->store_result();

if ($check_alert->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Price alert already set for this product']);
    exit();
}

// Create new price alert
$insert_alert = $conn->prepare("INSERT INTO price_alerts (user_id, product_id, desired_price, created_at) 
                               VALUES (?, ?, ?, NOW())");
$insert_alert->bind_param("isd", $user_id, $product_id, $current_price);

if ($insert_alert->execute()) {
    echo json_encode(['success' => true, 'message' => 'Price alert set successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to set price alert']);
}