<?php
include 'db.php';

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id <= 0) {
    header('Location: index.php');
    exit();
}

// Get user's wishlist items
$sql = "SELECT w.id, w.added_at, b.product_name, b.image, b.price_mrp, b.product_id, b.category, 
        w.priority, w.reminder_date, w.notes,
        COALESCE(i.dis_type, 'none') as dis_type, 
        COALESCE(i.price_dis, 0) as price_dis, 
        COALESCE(i.quantity, 0) as quantity 
        FROM wishlist w 
        JOIN add_product b ON w.product_id = b.product_id 
        LEFT JOIN inventory i ON b.product_id = i.product_id 
        WHERE w.user_id = ? 
        ORDER BY FIELD(w.priority, 'high', 'medium', 'low'), w.added_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$wishlist_items = [];
$total_value = 0;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Calculate after_discount price based on dis_type
        $after_discount = $row['price_mrp'];
        if ($row['dis_type'] === 'percentage') {
            $after_discount -= ($row['price_mrp'] * $row['price_dis']) / 100;
        } elseif ($row['dis_type'] === 'fixed') {
            $after_discount -= $row['price_dis'];
        }
        $row['after_discount'] = max($after_discount, 0);
        $total_value += $row['after_discount'];

        // Calculate discount percentage for display
        if ($row['price_mrp'] > 0 && $row['after_discount'] < $row['price_mrp']) {
            $row['discount_percentage'] = round(($row['price_mrp'] - $row['after_discount']) / $row['price_mrp'] * 100);
        } else {
            $row['discount_percentage'] = 0;
        }

        // Handle stock status and add color classes
        if ($row['quantity'] == 0) {
            $row['stock_status'] = 'Out of stock';
            $row['stock_status_class'] = 'out-of-stock';
        } elseif ($row['quantity'] <= 10) {
            $row['stock_status'] = 'Only ' . $row['quantity'] . ' left';
            $row['stock_status_class'] = 'low-stock';
        } else {
            $row['stock_status'] = 'In stock';
            $row['stock_status_class'] = 'in-stock';
        }

        // Format added date
        $row['added_date'] = date('M d, Y', strtotime($row['added_at']));
        
        // Format reminder date if exists
        if ($row['reminder_date']) {
            $row['reminder_display'] = date('M d, Y', strtotime($row['reminder_date']));
        } else {
            $row['reminder_display'] = null;
        }

        $wishlist_items[] = $row;
    }
}

// Get user's name for the wishlist title
$user_sql = "SELECT username FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user_name = $user_result->fetch_assoc()['username'] ?? 'Someone';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($user_name) ?>'s Wishlist</title>
    <link rel="stylesheet" href="wish.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <div class="wishlist-header">
            <h1><?= htmlspecialchars($user_name) ?>'s Wishlist</h1>
        </div>
        
        <div class="wishlist-stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?= count($wishlist_items) ?></div>
                <div class="stat-label">Total Items</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">₹<?= number_format($total_value, 0) ?></div>
                <div class="stat-label">Total Value</div>
            </div>
        </div>

        <?php if (!empty($wishlist_items)): ?>
            <div class="all-items-section">
                <div class="wishlist-list">
                    <?php foreach ($wishlist_items as $item): ?>
                        <div class="wishlist-item <?= $item['quantity'] <= 0 ? 'product-out-of-stock' : '' ?>">
                            <div class="product-image-container">
                                <img src="<?= htmlspecialchars($item['image']) ?>"
                                    alt="<?= htmlspecialchars($item['product_name']) ?>">

                                <?php if ($item['quantity'] <= 0): ?>
                                    <div class="out-of-stock-overlay">OUT OF STOCK</div>
                                <?php endif; ?>

                                <?php if ($item['discount_percentage'] > 0): ?>
                                    <div class="discount-tag">-<?= $item['discount_percentage'] ?>%</div>
                                <?php endif; ?>
                            </div>

                            <div class="product-info">
                                <div class="product-meta">
                                    <div class="added-date">Added <?= $item['added_date'] ?></div>
                                    <div class="category-tag"><?= ucwords($item['category']) ?></div>
                                    <span class="priority-tag priority-<?= $item['priority'] ?>"><?= ucfirst($item['priority']) ?></span>
                                    <?php if ($item['reminder_display']): ?>
                                        <span class="reminder-tag">
                                            <i class="far fa-bell"></i> <?= $item['reminder_display'] ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="product-name"><?= htmlspecialchars($item['product_name']) ?></h3>

                                <!-- Price display section -->
                                <div class="price-container">
                                    <?php if ($item['price_dis'] > 0): ?>
                                        <span class="original-price">₹<?= htmlspecialchars($item['price_mrp']) ?></span>
                                        <span class="current-price">₹<?= number_format($item['after_discount'], 0) ?></span>
                                    <?php else: ?>
                                        <span class="current-price">₹<?= htmlspecialchars($item['price_mrp']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <!-- Stock status with color coding -->
                                <div class="stock-status-container">
                                    <span class="stock-status <?= $item['stock_status_class'] ?>">
                                        <?= htmlspecialchars($item['stock_status']) ?>
                                    </span>
                                </div>
                                
                                <?php if ($item['notes']): ?>
                                    <div class="notes-container">
                                        <?= htmlspecialchars($item['notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-wishlist">
                <div class="empty-wishlist-icon">
                    <i class="fas fa-heart-broken"></i>
                </div>
                <h2>This wishlist is empty</h2>
                <p>The user hasn't added any items to their wishlist yet</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>