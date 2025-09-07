<?php
function process_notification_for_product($product_id, $conn) {
    // Get all pending notifications for this specific product
    $query = "
        SELECT pn.id, pn.user_id, pn.product_id, u.email, u.username, p.product_name, i.quantity 
        FROM product_notifications pn
        JOIN users u ON pn.user_id = u.id
        JOIN add_product p ON pn.product_id = p.product_id
        JOIN inventory i ON p.product_id = i.product_id
        WHERE pn.notified = 0 AND i.quantity > 0 AND pn.product_id = ?
    ";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Send email notification
            $to = $row['email'];
            $subject = "Product Back in Stock: " . $row['product_name'];
            
            $message = "
            <html>
            <head>
                <title>Product Back in Stock</title>
            </head>
            <body>
                <h2>Good news, " . htmlspecialchars($row['username']) . "!</h2>
                <p>The product you were interested in is now back in stock:</p>
                <p><strong>" . htmlspecialchars($row['product_name']) . "</strong></p>
                <p>Hurry and get yours before they sell out again!</p>
                <p><a href='https://yourdomain.com/product-details.php?product_id=" . $row['product_id'] . "'>View Product</a></p>
                <p>Thank you for your patience.</p>
                <p>The Team at Your Shop</p>
            </body>
            </html>
            ";
            
            // Headers for HTML email
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: Your Shop <noreply@yourdomain.com>" . "\r\n";
            
            // Send email
            if (mail($to, $subject, $message, $headers)) {
                // Mark notification as sent - removed is_read reference
// In process_specific_notification.php
$update = "UPDATE product_notifications SET notified = 1, is_read = 0, notified_at = NOW() WHERE id = " . $row['id'];
                $conn->query($update);
                
                // Log successful notification
                error_log("Stock notification sent to {$row['email']} for product {$row['product_name']}");
            } else {
                // Log failed notification
                error_log("Failed to send stock notification to {$row['email']} for product {$row['product_name']}");
            }
        }
    }
    
    return $result->num_rows; // Return the number of notifications processed
}
?>