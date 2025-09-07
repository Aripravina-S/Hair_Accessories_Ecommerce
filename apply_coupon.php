<?php
// Start with clean output
ob_start();
session_start();
include('db.php');  // Include only necessary dependencies

header('Content-Type: application/json'); // Set JSON header

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];
$coupon_code = trim($_POST['coupon_code']);
$current_date = date('Y-m-d');

// Check coupon validity
$coupon_sql = "SELECT * FROM coupons WHERE coupon_code = ? AND start_date <= ? AND end_date >= ? AND is_active = 1";
$stmt = $conn->prepare($coupon_sql);
$stmt->bind_param("sss", $coupon_code, $current_date, $current_date);
$stmt->execute();
$coupon_result = $stmt->get_result();

if ($coupon_result->num_rows > 0) {
    $coupon = $coupon_result->fetch_assoc();
    
    // Check if coupon is one-time and has already been used by this user
    if ($coupon['is_one_time'] == 1) {
        $usage_check_sql = "SELECT * FROM coupon_usage WHERE coupon_id = ? AND user_id = ?";
        $stmt_usage = $conn->prepare($usage_check_sql);
        $stmt_usage->bind_param("ii", $coupon['coupon_id'], $user_id);
        $stmt_usage->execute();
        $usage_result = $stmt_usage->get_result();
        
        if ($usage_result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'This coupon can only be used once per customer.']);
            exit;
        }
    }
    
    // Check minimum order value if set
    if (isset($_SESSION['cart_subtotal']) && $coupon['min_order_value'] > 0 && $_SESSION['cart_subtotal'] < $coupon['min_order_value']) {
        echo json_encode(['success' => false, 'message' => 'Minimum order value of ₹' . $coupon['min_order_value'] . ' required for this coupon.']);
        exit;
    }
    
    // If all checks pass, apply the coupon
    $_SESSION['coupon'] = $coupon;
    echo json_encode(['success' => true, 'message' => 'Coupon applied successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
}

// Clean and end
ob_end_flush();
exit;
?>