<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['total_unread' => 0]);
    exit();
}

$user_id = $_SESSION['user_id'];

// Count unread price notifications
$unread_price_query = $conn->prepare("SELECT COUNT(*) as unread_count FROM price_drop_notifications WHERE user_id = ? AND is_read = 0");
$unread_price_query->bind_param("i", $user_id);
$unread_price_query->execute();
$unread_price_result = $unread_price_query->get_result();
$unread_price_count = $unread_price_result->fetch_assoc()['unread_count'];

// Count unread stock notifications
$unread_stock_query = $conn->prepare("SELECT COUNT(*) as unread_count FROM product_notifications WHERE user_id = ? AND is_read = 0");
$unread_stock_query->bind_param("i", $user_id);
$unread_stock_query->execute();
$unread_stock_result = $unread_stock_query->get_result();
$unread_stock_count = $unread_stock_result->fetch_assoc()['unread_count'];

$total_unread = $unread_price_count + $unread_stock_count;

echo json_encode(['total_unread' => $total_unread]);
?>