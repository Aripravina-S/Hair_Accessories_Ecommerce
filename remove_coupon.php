<?php
// Start with clean output
ob_start();
session_start();
header('Content-Type: application/json'); // Set JSON header

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Remove coupon from session
unset($_SESSION['coupon']);
echo json_encode(['success' => true, 'message' => 'Coupon removed successfully!']);

// Clean and end
ob_end_flush();
exit;
?>