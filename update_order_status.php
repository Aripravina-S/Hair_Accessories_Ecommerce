<?php
include('db.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'message' => 'Not logged in']));
}

$user_id = $_SESSION['user_id'];

// Enhanced function to update order status based on time elapsed
function updateOrderStatus($conn, $user_id) {
    // Get all orders for this user that aren't delivered or cancelled
    $sql = "SELECT order_id, order_date, tracking_status, last_status_update 
            FROM orders 
            WHERE user_id = ? AND tracking_status != 'Delivered' AND tracking_status != 'Cancelled'
            GROUP BY order_id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $updated = false;
    
    while ($order = $result->fetch_assoc()) {
        $order_date = new DateTime($order['order_date']);
        $current_date = new DateTime();
        $days_since_order = $current_date->diff($order_date)->days;
        
        $new_status = $order['tracking_status'];
        
        // Determine new status based on days passed
        if ($days_since_order >= 5) {
            $new_status = 'Delivered';
        } elseif ($days_since_order >= 4) {
            $new_status = 'Out for Delivery';
        } elseif ($days_since_order >= 2) {
            $new_status = 'Shipped';
        } elseif ($days_since_order >= 1) {
            $new_status = 'Processing';
        }
        
        // For orders older than 5 days, force update to Delivered regardless of last update time
        if ($days_since_order >= 5 && $new_status != $order['tracking_status']) {
            $update_sql = "UPDATE orders 
                          SET tracking_status = ?, last_status_update = NOW() 
                          WHERE order_id = ? AND user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sii", $new_status, $order['order_id'], $user_id);
            $update_stmt->execute();
            $updated = true;
            continue;
        }
        
        // For newer orders, only update if status changed and it's been at least 12 hours since last update
        if ($new_status != $order['tracking_status']) {
            $last_update = new DateTime($order['last_status_update']);
            $hours_since_update = $current_date->diff($last_update)->h;
            
            if ($hours_since_update >= 12) {
                $update_sql = "UPDATE orders 
                              SET tracking_status = ?, last_status_update = NOW() 
                              WHERE order_id = ? AND user_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("sii", $new_status, $order['order_id'], $user_id);
                $update_stmt->execute();
                $updated = true;
            }
        }
    }
    
    return $updated;
}

$updated = updateOrderStatus($conn, $user_id);

echo json_encode([
    'success' => true,
    'updated' => $updated,
    'message' => $updated ? 'Order statuses updated' : 'No updates needed'
]);
?>