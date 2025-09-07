<?php
session_start();
include 'db.php';
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;

if (!$is_logged_in) {
    header('Location: login.php');
    exit();
}

// Mark all price notifications as read
if (isset($_GET['mark_read'])) {
    $update_price_query = $conn->prepare("UPDATE price_drop_notifications SET is_read = 1 WHERE user_id = ?");
    $update_price_query->bind_param("i", $user_id);
    $update_price_query->execute();
    header('Location: notifications.php');
    exit();
}

// Delete a notification
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $type = $_GET['type'] ?? '';
    
    if ($type === 'price') {
        // First get the product_id from the notification to delete the corresponding price alert
        $get_product_query = $conn->prepare("SELECT product_id FROM price_drop_notifications WHERE id = ? AND user_id = ?");
        $get_product_query->bind_param("ii", $delete_id, $user_id);
        $get_product_query->execute();
        $product_result = $get_product_query->get_result();
        
        if ($product_result->num_rows > 0) {
            $product_data = $product_result->fetch_assoc();
            $product_id = $product_data['product_id'];
            
            // Delete the price alert for this product and user
            $delete_alert_query = $conn->prepare("DELETE FROM price_alerts WHERE user_id = ? AND product_id = ?");
            $delete_alert_query->bind_param("is", $user_id, $product_id);
            $delete_alert_query->execute();
        }
        
        // Then delete the notification
        $delete_query = $conn->prepare("DELETE FROM price_drop_notifications WHERE id = ? AND user_id = ?");
    } else {
        $delete_query = $conn->prepare("DELETE FROM product_notifications WHERE id = ? AND user_id = ?");
    }
    
    $delete_query->bind_param("ii", $delete_id, $user_id);
    $delete_query->execute();
    header('Location: notifications.php');
    exit();
}

include 'navbar.php';

// Get price drop notifications
$price_notifications_query = $conn->prepare("SELECT n.*, p.product_name, p.image 
                                      FROM price_drop_notifications n
                                      JOIN add_product p ON n.product_id = p.product_id
                                      WHERE n.user_id = ?
                                      ORDER BY n.created_at DESC");
$price_notifications_query->bind_param("i", $user_id);
$price_notifications_query->execute();
$price_notifications = $price_notifications_query->get_result();

// Get stock notifications
$stock_notifications_query = $conn->prepare("SELECT n.*, p.product_name, p.image, i.quantity
                                      FROM product_notifications n  
                                      JOIN add_product p ON n.product_id = p.product_id 
                                      JOIN inventory i ON p.product_id = i.product_id  
                                      WHERE n.user_id = ? AND i.quantity > 0 
                                      ORDER BY n.created_at DESC");
$stock_notifications_query->bind_param("i", $user_id);
$stock_notifications_query->execute();
$stock_notifications = $stock_notifications_query->get_result();

// Count unread notifications
$unread_price_query = $conn->prepare("SELECT COUNT(*) as unread_count FROM price_drop_notifications WHERE user_id = ? AND is_read = 0");
$unread_price_query->bind_param("i", $user_id);
$unread_price_query->execute();
$unread_price_result = $unread_price_query->get_result();
$unread_price_count = $unread_price_result->fetch_assoc()['unread_count'];

$unread_stock_query = $conn->prepare("SELECT COUNT(*) as unread_count FROM product_notifications WHERE user_id = ? AND notified = 1");
$unread_stock_query->bind_param("i", $user_id);
$unread_stock_query->execute();
$unread_stock_result = $unread_stock_query->get_result();
$unread_stock_count = $unread_stock_result->fetch_assoc()['unread_count'];

$total_unread = $unread_price_count + $unread_stock_count;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications | Hair Accessories</title>
    <link rel="stylesheet" href="notifications.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="notifications-header">
            <a href="index.php" class="back-btn"><i class="fas fa-chevron-left"></i></a>
            <h1>Your Notifications</h1>
            <?php if ($total_unread > 0): ?>
                <a href="notifications.php?mark_read=1" class="mark-read-btn">
                    <i class="fas fa-check-double"></i> Mark All as Read
                </a>
            <?php endif; ?>
        </div>

        <?php if ($price_notifications->num_rows > 0 || $stock_notifications->num_rows > 0): ?>
            <div class="notifications-list">
                <!-- Price Drop Notifications -->
                <?php while ($notification = $price_notifications->fetch_assoc()): ?>
                    <div class="notification-item <?= $notification['is_read'] ? 'read' : 'unread' ?>">
                        <div class="notification-image">
                            <img src="<?= htmlspecialchars($notification['image']) ?>" alt="<?= htmlspecialchars($notification['product_name']) ?>">
                        </div>
                        <div class="notification-content">
                            <h3>Price Drop: <?= htmlspecialchars($notification['product_name']) ?></h3>
                            <div class="price-comparison">
                                <span class="old-price">₹<?= number_format($notification['original_price'], 2) ?></span>
                                <i class="fas fa-arrow-right"></i>
                                <span class="new-price">₹<?= number_format($notification['new_price'], 2) ?></span>
                                <span class="discount-badge">
                                    <?= round(($notification['original_price'] - $notification['new_price']) / $notification['original_price'] * 100) ?>% OFF
                                </span>
                            </div>
                            <div class="notification-time">
                                <i class="far fa-clock"></i> <?= date('M d, Y h:i A', strtotime($notification['created_at'])) ?>
                            </div>
                        </div>
                        <div class="notification-actions">
                            <a href="product-details.php?product_id=<?= $notification['product_id'] ?>" class="view-product-btn">
                                <i class="fas fa-eye"></i> View Product
                            </a>
                            <a href="notifications.php?delete_id=<?= $notification['id'] ?>&type=price" class="delete-btn" onclick="return confirm('Are you sure you want to delete this notification? This will also remove your price alert for this product.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>

                <!-- Stock Notifications -->
                <?php while ($notification = $stock_notifications->fetch_assoc()): ?>
                    <div class="notification-item unread">
                        <div class="notification-image">
                            <img src="<?= htmlspecialchars($notification['image']) ?>" alt="<?= htmlspecialchars($notification['product_name']) ?>">
                        </div>
                        <div class="notification-content">
                            <h3>Back in Stock: <?= htmlspecialchars($notification['product_name']) ?></h3>
                            <div class="stock-info">
                                <span class="stock-status">Now available: <?= $notification['quantity'] ?> in stock</span>
                            </div>
                            <div class="notification-time">
                                <i class="far fa-clock"></i> <?= date('M d, Y h:i A', strtotime($notification['created_at'])) ?>
                            </div>
                        </div>
                        <div class="notification-actions">
                            <a href="product-details.php?product_id=<?= $notification['product_id'] ?>" class="view-product-btn">
                                <i class="fas fa-eye"></i> View Product
                            </a>
                            <a href="notifications.php?delete_id=<?= $notification['id'] ?>&type=stock" class="delete-btn" onclick="return confirm('Are you sure you want to delete this notification?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
                <?php 
                // Mark stock notifications as read after displaying them
                if ($stock_notifications->num_rows > 0) {
                    $mark_read_query = $conn->prepare("UPDATE product_notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
                    $mark_read_query->bind_param("i", $user_id);
                    $mark_read_query->execute();
                }
                ?>
            </div>
        <?php else: ?>
            <div class="empty-notifications">
                <div class="empty-icon">
                    <i class="far fa-bell-slash"></i>
                </div>
                <h2>No Notifications</h2>
                <p>You don't have any notifications yet. Browse our products and set alerts for items you love.</p>
                <a href="index.php" class="shop-now-btn">
                    <i class="fas fa-shopping-bag"></i> Browse Products
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Update the notification counter in the navbar
        fetch('update_notification_count.php')
            .then(response => response.json())
            .then(data => {
                const notificationCount = document.querySelector('.notification-count');
                const mobileNotificationCount = document.querySelector('.mobile-notification-count');
                
                if (data.total_unread > 0) {
                    if (notificationCount) {
                        notificationCount.textContent = data.total_unread;
                        notificationCount.style.display = 'inline-block';
                    }
                    if (mobileNotificationCount) {
                        mobileNotificationCount.textContent = data.total_unread;
                        mobileNotificationCount.style.display = 'inline-block';
                    }
                } else {
                    if (notificationCount) notificationCount.style.display = 'none';
                    if (mobileNotificationCount) mobileNotificationCount.style.display = 'none';
                }
            });
    });
    </script>
</body>
</html>