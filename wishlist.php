<?php
include 'db.php';
include 'navbar.php';
$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? $_SESSION['user_id'] : null;
if (!$is_logged_in) {
    header('Location: login.php');
    exit();
}
// Process sorting options
$sort_option = isset($_GET['sort']) ? $_GET['sort'] : 'default';
$sort_clause = '';
switch ($sort_option) {
    case 'name_asc':
        $sort_clause = 'ORDER BY b.product_name ASC';
        break;
    case 'name_desc':
        $sort_clause = 'ORDER BY b.product_name DESC';
        break;
    case 'price_asc':
        $sort_clause = 'ORDER BY b.price_mrp ASC';
        break;
    case 'price_desc':
        $sort_clause = 'ORDER BY b.price_mrp DESC';
        break;
    case 'newest':
        $sort_clause = 'ORDER BY w.added_at DESC';
        break;
    case 'priority':
        $sort_clause = 'ORDER BY FIELD(w.priority, "high", "medium", "low"), w.added_at DESC';
        break;
    default:
        $sort_clause = 'ORDER BY w.added_at DESC';
}
// Process display options
$display_option = isset($_GET['display']) ? $_GET['display'] : 'category';
// Process priority filter
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : 'all';
// Add priority filter to SQL if needed
$priority_where = '';
if ($priority_filter !== 'all') {
    $priority_where = "AND w.priority = '$priority_filter'";
}
$sql = "SELECT w.id, w.added_at, b.product_name, b.image, b.image_hover, b.price_mrp, b.product_id, b.category, 
        w.priority, w.reminder_date, w.notes,
        COALESCE(i.dis_type, 'none') as dis_type, 
        COALESCE(i.price_dis, 0) as price_dis, 
        COALESCE(i.quantity, 0) as quantity 
        FROM wishlist w 
        JOIN add_product b ON w.product_id = b.product_id 
        LEFT JOIN inventory i ON b.product_id = i.product_id 
        WHERE w.user_id = ? $priority_where $sort_clause";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$wishlist_items = [];
$categories = [];
$priority_counts = ['high' => 0, 'medium' => 0, 'low' => 0];
$total_value = 0;
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Get average rating for each product
        $rating_sql = "SELECT AVG(rating) as avg_rating FROM product_reviews WHERE product_id = ?";
        $rating_stmt = $conn->prepare($rating_sql);
        $rating_stmt->bind_param("s", $row['product_id']);
        $rating_stmt->execute();
        $rating_result = $rating_stmt->get_result();
        $rating_data = $rating_result->fetch_assoc();
        $row['avg_rating'] = $rating_data['avg_rating'] ?? 0;
        // Get review count
        $count_sql = "SELECT COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
        $count_stmt = $conn->prepare($count_sql);
        $count_stmt->bind_param("s", $row['product_id']);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $count_data = $count_result->fetch_assoc();
        $row['review_count'] = $count_data['review_count'] ?? 0;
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
            $row['show_move_button'] = false;
        } elseif ($row['quantity'] <= 10) {
            $row['stock_status'] = 'Only ' . $row['quantity'] . ' left';
            $row['stock_status_class'] = 'low-stock';
            $row['show_move_button'] = true;
        } else {
            $row['stock_status'] = 'In stock';
            $row['stock_status_class'] = 'in-stock';
            $row['show_move_button'] = true;
        }
        // Format added date
        $row['added_date'] = date('M d, Y', strtotime($row['added_at']));
        // Format reminder date if exists
        if ($row['reminder_date']) {
            $row['reminder_display'] = date('M d, Y', strtotime($row['reminder_date']));
            $row['reminder_soon'] = (strtotime($row['reminder_date']) - time() < 7 * 24 * 60 * 60);
        } else {
            $row['reminder_display'] = null;
            $row['reminder_soon'] = false;
        }
        // Count priorities
        $priority_counts[$row['priority']]++;
        // Add to categories array for grouping
        if (!isset($categories[$row['category']])) {
            $categories[$row['category']] = [];
        }
        $categories[$row['category']][] = $row;
        $wishlist_items[] = $row;
    }}
// Check if the user has any price drop alerts
$price_alerts_sql = "SELECT * FROM product_notifications WHERE user_id = ? AND notified = 0";
$price_alerts_stmt = $conn->prepare($price_alerts_sql);
$price_alerts_stmt->bind_param("s", $user_id);
$price_alerts_stmt->execute();
$price_alerts_result = $price_alerts_stmt->get_result();
$has_price_alerts = $price_alerts_result->num_rows > 0;
// Handle price drop alert subscription
if (isset($_POST['price_alert']) && isset($_POST['product_id'])) {
    $product_id = $_POST['product_id'];
    // Check if alert already exists
    $check_alert_sql = "SELECT * FROM product_notifications WHERE user_id = ? AND product_id = ?";
    $check_alert_stmt = $conn->prepare($check_alert_sql);
    $check_alert_stmt->bind_param("ss", $user_id, $product_id);
    $check_alert_stmt->execute();
    $alert_exists = $check_alert_stmt->get_result()->num_rows > 0;
    if (!$alert_exists) {
        $insert_alert_sql = "INSERT INTO product_notifications (user_id, product_id, created_at) VALUES (?, ?, NOW())";
        $insert_alert_stmt = $conn->prepare($insert_alert_sql);
        $insert_alert_stmt->bind_param("ss", $user_id, $product_id);
        $insert_alert_stmt->execute();
    }}
// Handle priority update
if (isset($_POST['update_priority'])) {
    $wishlist_id = $_POST['wishlist_id'];
    $priority = $_POST['priority'];
    $update_sql = "UPDATE wishlist SET priority = ? WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $priority, $wishlist_id, $user_id);
    $update_stmt->execute();
    if ($update_stmt->affected_rows > 0) {
        $success_message = "Priority updated successfully!";
    }}
// Handle reminder update
if (isset($_POST['update_reminder'])) {
    $wishlist_id = $_POST['wishlist_id'];
    $reminder_date = $_POST['reminder_date'] ? $_POST['reminder_date'] : null;
    $update_sql = "UPDATE wishlist SET reminder_date = ? WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $reminder_date, $wishlist_id, $user_id);
    $update_stmt->execute();
    if ($update_stmt->affected_rows > 0) {
        $success_message = "Reminder updated successfully!";
    }}
// Handle notes update
if (isset($_POST['update_notes'])) {
    $wishlist_id = $_POST['wishlist_id'];
    $notes = $_POST['notes'];
    $update_sql = "UPDATE wishlist SET notes = ? WHERE id = ? AND user_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("sii", $notes, $wishlist_id, $user_id);
    $update_stmt->execute();

    if ($update_stmt->affected_rows > 0) {
        $success_message = "Notes updated successfully!";
    }}
// Additional code to check if the user can add all items to cart
$total_available_items = 0;
foreach ($wishlist_items as $item) {
    if ($item['quantity'] > 0) {
        $total_available_items++;
    }}?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist | Hair Accessories</title>
    <link rel="stylesheet" href="wishlists.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
</head>
<style>
/* Category section */
.category-section {
  margin-bottom: 30px;
}

.category-title {
  font-size: 1.5rem;
  color: #333 !important;
  margin-bottom: 15px;
  padding-bottom: 8px;
  border-bottom: 2px solid #e0e0e0;
  position: relative;
}
    </style>
<body>
    <div class="container">
        <div class="wishlist-header">
            <a href="index.php" class="back-btn"><i class="fas fa-chevron-left"></i></a>
            <h1>Your Wishlist</h1>
            <div class="display-sorting-container">
                <!-- Display options -->
                <div class="display-options">
                    <a href="?display=category<?php echo isset($_GET['sort']) ? '&sort=' . $_GET['sort'] : ''; ?><?php echo isset($_GET['priority']) ? '&priority=' . $_GET['priority'] : ''; ?>"
                        class="display-option <?php echo $display_option == 'category' ? 'active' : ''; ?>">
                        <i class="fas fa-th-large"></i> By Category </a>
                    <a href="?display=all<?php echo isset($_GET['sort']) ? '&sort=' . $_GET['sort'] : ''; ?><?php echo isset($_GET['priority']) ? '&priority=' . $_GET['priority'] : ''; ?>"
                        class="display-option <?php echo $display_option == 'all' ? 'active' : ''; ?>">
                        <i class="fas fa-list"></i> All Items </a> </div>
                <!-- Sorting options -->
                <div class="sorting-container">
                    <select id="sort-select"
                        onchange="sortWishlist(this.value, '<?php echo $display_option; ?>', '<?php echo $priority_filter; ?>')">
                        <option value="default" <?php echo $sort_option == 'default' ? 'selected' : ''; ?>>Sort by:
                            Default</option>
                        <option value="name_asc" <?php echo $sort_option == 'name_asc' ? 'selected' : ''; ?>>Name (A-Z)
                        </option>
                        <option value="name_desc" <?php echo $sort_option == 'name_desc' ? 'selected' : ''; ?>>Name (Z-A)
                        </option>
                        <option value="price_asc" <?php echo $sort_option == 'price_asc' ? 'selected' : ''; ?>>Price (Low
                            to High)</option>
                        <option value="price_desc" <?php echo $sort_option == 'price_desc' ? 'selected' : ''; ?>>Price
                            (High to Low)</option>
                        <option value="newest" <?php echo $sort_option == 'newest' ? 'selected' : ''; ?>>Date Added
                            (Newest)</option>
                        <option value="priority" <?php echo $sort_option == 'priority' ? 'selected' : ''; ?>>Priority
                        </option></select></div></div>
            <?php if ($total_available_items > 0): ?>
                <button id="add-all-to-cart" class="add-all-btn"><i class="fas fa-shopping-cart"></i> Add All to
                    Cart</button>
            <?php endif; ?>
            <button id="share-wishlist-btn" class="add-all-btn" style="background-color: #4caf50;"><i
                    class="fas fa-share-alt"></i> Share Wishlist</button></div>
        <!-- Priority Filter -->
        <div class="priority-filter">
            <button class="priority-filter-btn <?php echo $priority_filter == 'all' ? 'active' : ''; ?>"
                onclick="filterByPriority('all')">All Items</button>
            <button class="priority-filter-btn <?php echo $priority_filter == 'high' ? 'active' : ''; ?>"
                onclick="filterByPriority('high')">High Priority</button>
            <button class="priority-filter-btn <?php echo $priority_filter == 'medium' ? 'active' : ''; ?>"
                onclick="filterByPriority('medium')">Medium Priority</button>
            <button class="priority-filter-btn <?php echo $priority_filter == 'low' ? 'active' : ''; ?>"
                onclick="filterByPriority('low')">Low Priority</button> </div>
        <!-- Wishlist Stats -->
        <div class="wishlist-stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo count($wishlist_items); ?></div>
                <div class="stat-label">Total Items</div> </div>
            <div class="stat-card">
                <div class="stat-value">₹<?php echo number_format($total_value, 0); ?></div>
                <div class="stat-label">Total Value</div>  </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $priority_counts['high']; ?></div>
                <div class="stat-label">High Priority</div></div>
            <div class="stat-card">
                <div class="stat-value"><?php echo count($categories); ?></div>
                <div class="stat-label">Categories</div></div></div>
        <?php if (!empty($wishlist_items)): ?>
            <!-- Stats section -->
            <div class="wishlist-stats"> </div>
            <?php if ($display_option == 'category'): ?>
                <!-- By category display -->
                <?php foreach ($categories as $category_name => $category_items): ?>
                    <div class="category-section">
                        <h2 class="category-title"><?php echo ucwords($category_name); ?></h2>
                        <div class="wishlist-list">
                            <?php foreach ($category_items as $item): ?>
                                <div class="wishlist-item <?php echo $item['quantity'] <= 0 ? 'product-out-of-stock' : ''; ?>"
                                    data-id="<?= $item['id'] ?>" data-product-id="<?= $item['product_id'] ?>"
                                    data-price="<?= $item['after_discount'] ?>">
                                    <div class="product-image-container">
                                        <a href="product-details.php?product_id=<?= $item['product_id'] ?>" class="product-image-link">
                                            <img src="<?= htmlspecialchars($item['image']) ?>" class="primary-image"
                                                alt="<?= htmlspecialchars($item['product_name']) ?>">
                                            <?php if (!empty($item['image_hover'])): ?>
                                                <img src="<?= htmlspecialchars($item['image_hover']) ?>" class="hover-image"
                                                    alt="<?= htmlspecialchars($item['product_name']) ?> hover">
                                            <?php endif; ?>
                                            <?php if ($item['quantity'] <= 0): ?>
                                                <div class="out-of-stock-overlay">OUT OF STOCK</div>
                                            <?php endif; ?></a>
                                        <!-- Previous code remains exactly the same until the product-actions section -->
                                        <div class="product-actions">
                                            <button class="action-btn share-btn"
                                                onclick="shareProduct('<?= htmlspecialchars($item['product_name']) ?>', '<?= $item['product_id'] ?>')">
                                                <i class="fas fa-share-alt"></i>
                                            </button>
                                            <button class="action-btn remove-btn"
                                                onclick="removeFromWishlist(<?= $item['id'] ?>, this)">
                                                <i class="fas fa-trash-alt"></i></button>
                                            <!-- Only this dropdown section is modified -->
                                            <div class="dropdown-actions">
                                                <button class="dropdown-toggle" onclick="toggleDropdown(this)">
                                                    <i class="fas fa-ellipsis-h"></i> </button>
                                                <div class="dropdown-menu">
                                                    <button onclick="showPriorityModal(<?= $item['id'] ?>, '<?= $item['priority'] ?>')">
                                                        <i class="fas fa-flag"></i> Set Priority </button>
                                                    <button
                                                        onclick="showReminderModal(<?= $item['id'] ?>, '<?= $item['reminder_date'] ?>')">
                                                        <i class="far fa-bell"></i> Set Reminder
                                                    </button></div> </div></div></div>
                                    <div class="product-info">
                                        <div class="product-meta">
                                            <div class="added-date">Added <?= $item['added_date'] ?></div>
                                            <div class="category-tag"><?= ucwords($item['category']) ?></div>
                                            <span
                                                class="priority-tag priority-<?= $item['priority'] ?>"><?= ucfirst($item['priority']) ?></span>
                                            <?php if ($item['reminder_display']): ?>
                                                <span class="reminder-tag <?= $item['reminder_soon'] ? 'reminder-soon' : '' ?>">
                                                    <i class="far fa-bell"></i> <?= $item['reminder_display'] ?>
                                                </span> <?php endif; ?> </div>
                                        <a href="product-details.php?product_id=<?= $item['product_id'] ?>" class="product-link">
                                            <h3 class="product-name"><?= htmlspecialchars($item['product_name']) ?></h3>
                                        </a>
                                        <!-- Price display section -->
                                        <div class="price-container">
                                            <?php if ($item['price_dis'] > 0): ?>
                                                <span class="original-price">₹<?= htmlspecialchars($item['price_mrp']) ?></span>
                                                <span class="current-price">₹<?= number_format($item['after_discount'], 0) ?></span>
                                                <div class="discount-tag">-<?= $item['discount_percentage'] ?>%</div>
                                            <?php else: ?>
                                                <span class="current-price">₹<?= htmlspecialchars($item['price_mrp']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <!-- Stock status with color coding -->
                                        <div class="stock-status-container">
                                            <span class="stock-status <?= $item['stock_status_class'] ?>">
                                                <?= htmlspecialchars($item['stock_status']) ?>
                                            </span></div>
                                         <!-- Star Rating -->
                                         <?php if ($item['avg_rating'] > 0): ?>
                                            <div class="product-rating">
                                                <div class="stars">
                                                    <?php
                                                    $full_stars = floor($item['avg_rating']);
                                                    $half_star = ($item['avg_rating'] - $full_stars) >= 0.5;
                                                    $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);

                                                    for ($i = 0; $i < $full_stars; $i++) {
                                                        echo '<i class="fas fa-star"></i>';
                                                    }
                                                    if ($half_star) {
                                                        echo '<i class="fas fa-star-half-alt"></i>';
                                                    }
                                                    for ($i = 0; $i < $empty_stars; $i++) {
                                                        echo '<i class="far fa-star"></i>';
                                                    }
                                                    ?></div>
                                                <span class="rating-count">(<?= $item['review_count'] ?>)</span>
                                            </div><?php endif; ?>
                                        <?php if ($item['notes']): ?>
                                            <div class="notes-container">
                                                <?= htmlspecialchars($item['notes']) ?>
                                                <button class="edit-notes-btn"
                                                    onclick="showEditNotesModal(<?= $item['id'] ?>, '<?= htmlspecialchars($item['notes']) ?>')">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button></div><?php endif; ?>
                                        <!-- Action buttons -->
                                        <div class="wishlist-buttons">
                                            <?php if ($item['quantity'] > 0): ?>
                                                <button class="move-to-cart-btn" onclick="moveToCart(<?= $item['id'] ?>, this)">
                                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                                </button>
                                                <?php if ($item['price_dis'] == 0): ?>
                                                    <button class="price-alert-btn" onclick="setPriceAlert('<?= $item['product_id'] ?>', this)">
                                                        <i class="fas fa-bell"></i> Price Alert </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <button class="notify-btn"
                                                    onclick="notifyMe('<?= $item['product_id'] ?>', '<?= htmlspecialchars($item['product_name']) ?>')">
                                                    <i class="fas fa-bell"></i> Notify Me
                                                </button>   <?php endif; ?></div> </div> </div> <?php endforeach; ?> </div> </div>     <?php endforeach; ?>
            <?php else: ?>
                <!-- All items display (unified list) -->
                <div class="all-items-section">
                    <div class="wishlist-list">
                        <?php foreach ($wishlist_items as $item): ?>
                            <div class="wishlist-item <?php echo $item['quantity'] <= 0 ? 'product-out-of-stock' : ''; ?>"
                                data-id="<?= $item['id'] ?>" data-product-id="<?= $item['product_id'] ?>"
                                data-price="<?= $item['after_discount'] ?>">
                                <div class="product-image-container">
                                    <a href="product-details.php?product_id=<?= $item['product_id'] ?>" class="product-image-link">
                                        <img src="<?= htmlspecialchars($item['image']) ?>" class="primary-image"
                                            alt="<?= htmlspecialchars($item['product_name']) ?>">
                                        <?php if (!empty($item['image_hover'])): ?>
                                            <img src="<?= htmlspecialchars($item['image_hover']) ?>" class="hover-image"
                                                alt="<?= htmlspecialchars($item['product_name']) ?> hover">
                                        <?php endif; ?>
                                        <?php if ($item['quantity'] <= 0): ?>
                                            <div class="out-of-stock-overlay">OUT OF STOCK</div>
                                        <?php endif; ?>
                                    </a>
                                    <div class="product-actions">
                                        <button class="action-btn share-btn"
                                            onclick="shareProduct('<?= htmlspecialchars($item['product_name']) ?>', '<?= $item['product_id'] ?>')">
                                            <i class="fas fa-share-alt"></i></button>
                                        <button class="action-btn remove-btn"
                                            onclick="removeFromWishlist(<?= $item['id'] ?>, this)">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <!-- Only this dropdown section is modified -->
                                        <div class="dropdown-actions">
                                            <button class="dropdown-toggle" onclick="toggleDropdown(this)">
                                                <i class="fas fa-ellipsis-h"></i>
                                            </button>
                                            <div class="dropdown-menu">
                                                <button onclick="showPriorityModal(<?= $item['id'] ?>, '<?= $item['priority'] ?>')">
                                                    <i class="fas fa-flag"></i> Set Priority </button>
                                                <button
                                                    onclick="showReminderModal(<?= $item['id'] ?>, '<?= $item['reminder_date'] ?>')">
                                                    <i class="far fa-bell"></i> Set Reminder
                                                </button> </div> </div> </div> </div>
                                <div class="product-info">
                                    <div class="product-meta">
                                        <div class="added-date">Added <?= $item['added_date'] ?></div>
                                        <div class="category-tag" style="color: #6a1b9a !important;"><?= ucwords($item['category']) ?></div>
                                        <span
                                            class="priority-tag priority-<?= $item['priority'] ?>"><?= ucfirst($item['priority']) ?></span>
                                        <?php if ($item['reminder_display']): ?>
                                            <span class="reminder-tag <?= $item['reminder_soon'] ? 'reminder-soon' : '' ?>">
                                                <i class="far fa-bell"></i> <?= $item['reminder_display'] ?>
                                            </span><?php endif; ?></div>
                                    <a href="product-details.php?product_id=<?= $item['product_id'] ?>" class="product-link">
                                        <h3 class="product-name"><?= htmlspecialchars($item['product_name']) ?></h3>
                                    </a>
                                    <!-- Price display section -->
                                    <div class="price-container">
                                        <?php if ($item['price_dis'] > 0): ?>
                                            <span class="original-price">₹<?= htmlspecialchars($item['price_mrp']) ?></span>
                                            <span class="current-price">₹<?= number_format($item['after_discount'], 0) ?></span>
                                            <div class="discount-tag">-<?= $item['discount_percentage'] ?>%</div>
                                        <?php else: ?>
                                            <span class="current-price">₹<?= htmlspecialchars($item['price_mrp']) ?></span>
                                        <?php endif; ?> </div>
                                    <!-- Stock status with color coding -->
                                    <div class="stock-status-container">
                                        <span class="stock-status <?= $item['stock_status_class'] ?>">
                                            <?= htmlspecialchars($item['stock_status']) ?>
                                        </span></div>
                                     <!-- Star Rating -->
                                     <?php if ($item['avg_rating'] > 0): ?>
                                        <div class="product-rating">
                                            <div class="stars">
                                                <?php
                                                $full_stars = floor($item['avg_rating']);
                                                $half_star = ($item['avg_rating'] - $full_stars) >= 0.5;
                                                $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);

                                                for ($i = 0; $i < $full_stars; $i++) {
                                                    echo '<i class="fas fa-star"></i>';
                                                }
                                                if ($half_star) {
                                                    echo '<i class="fas fa-star-half-alt"></i>';
                                                }
                                                for ($i = 0; $i < $empty_stars; $i++) {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                                ?>
                                            </div>
                                            <span class="rating-count">(<?= $item['review_count'] ?>)</span></div><?php endif; ?>
                                    <?php if ($item['notes']): ?>
                                        <div class="notes-container">
                                            <?= htmlspecialchars($item['notes']) ?>
                                            <button class="edit-notes-btn"
                                                onclick="showEditNotesModal(<?= $item['id'] ?>, '<?= htmlspecialchars($item['notes']) ?>')">
                                                <i class="fas fa-edit"></i> Edit
                                            </button> </div><?php endif; ?>
                                    <!-- Action buttons -->
                                    <div class="wishlist-buttons">
                                        <?php if ($item['quantity'] > 0): ?>
                                            <button class="move-to-cart-btn" onclick="moveToCart(<?= $item['id'] ?>, this)">
                                                <i class="fas fa-shopping-cart"></i> Add to Cart
                                            </button>
                                            <?php if ($item['price_dis'] == 0): ?>
                                                <button class="price-alert-btn" onclick="setPriceAlert('<?= $item['product_id'] ?>', this)">
                                                    <i class="fas fa-bell"></i> Price Alert </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <button class="notify-btn"
                                                onclick="notifyMe('<?= $item['product_id'] ?>', '<?= htmlspecialchars($item['product_name']) ?>')">
                                                <i class="fas fa-bell"></i> Notify Me
                                            </button> <?php endif; ?> </div></div></div>
                        <?php endforeach; ?></div></div> <?php endif; ?>
        <?php else: ?>
            <div class="empty-wishlist">
                <div class="empty-wishlist-icon">
                    <i class="fas fa-heart-broken"></i></div>
                <h2>Your wishlist is empty</h2>
                <p>Add items you like to your wishlist and they will show up here</p>
                <a href="index.php" class="shop-now-btn">Shop Now</a>
            </div> <?php endif; ?></div>
    <!-- Share Modal -->
    <div id="shareModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Share this product</h2>
            <p id="share-product-name" class="share-product-title"></p>
            <div class="share-options">
                <button class="share-option whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</button>
                <button class="share-option facebook"><i class="fab fa-facebook"></i> Facebook</button>
                <button class="share-option twitter"><i class="fab fa-twitter"></i> Twitter</button>
                <button class="share-option email"><i class="fas fa-envelope"></i> Email</button>
                <button class="share-option copy-link"><i class="fas fa-link"></i> Copy Link</button>
            </div> </div> </div>
    <!-- Share Wishlist Modal -->
    <div id="shareWishlistModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Share Your Wishlist</h2>
            <p>Generate a link to share your entire wishlist with others:</p>
            <div class="share-options">
                <button class="share-option whatsapp" onclick="shareWishlist('whatsapp')">
                    <i class="fab fa-whatsapp"></i> WhatsApp </button>
                <button class="share-option facebook" onclick="shareWishlist('facebook')">
                    <i class="fab fa-facebook"></i> Facebook</button>
                <button class="share-option email" onclick="shareWishlist('email')">
                    <i class="fas fa-envelope"></i> Email</button>
                <button class="share-option copy-link" onclick="copyWishlistLink()">
                    <i class="fas fa-link"></i> Copy Link</button></div>
            <div class="share-link-container" style="margin-top: 20px;">
                <input type="text" id="wishlist-link" class="form-control" readonly>
                <button onclick="copyWishlistLink()" class="copy-btn">
                    <i class="fas fa-copy"></i> Copy
                </button></div></div></div>
    <!-- Priority Modal -->
    <div id="priorityModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Set Priority</h2>
            <form id="priorityForm" method="post">
                <input type="hidden" name="wishlist_id" id="priority-wishlist-id">
                <input type="hidden" name="update_priority" value="1">
                <div class="priority-options">
                    <label class="priority-option">
                        <input type="radio" name="priority" value="high">
                        <span class="priority-tag priority-high">High</span></label>
                    <label class="priority-option">
                        <input type="radio" name="priority" value="medium">
                        <span class="priority-tag priority-medium">Medium</span></label>
                    <label class="priority-option">
                        <input type="radio" name="priority" value="low">
                        <span class="priority-tag priority-low">Low</span></label></div>
                <button type="submit" class="save-btn">Save Priority</button></form></div> </div>
    <!-- Reminder Modal -->
    <div id="reminderModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Set Reminder</h2>
            <form id="reminderForm" method="post">
                <input type="hidden" name="wishlist_id" id="reminder-wishlist-id">
                <input type="hidden" name="update_reminder" value="1">
                <div class="form-group">
                    <label for="reminder-date">Reminder Date:</label>
                    <input type="text" id="reminder-date" name="reminder_date" class="form-control"
                        placeholder="Select a date"></div>
                <div class="form-group">
                    <button type="button" class="clear-btn" onclick="clearReminder()">Clear Reminder</button>
                    <button type="submit" class="save-btn">Save Reminder</button>
                </div> </form> </div> </div>
    <!-- Notes Modal -->
    <div id="notesModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Edit Notes</h2>
            <form id="notesForm" method="post">
                <input type="hidden" name="wishlist_id" id="notes-wishlist-id">
                <input type="hidden" name="update_notes" value="1">
                <div class="form-group">
                    <textarea id="notes-text" name="notes" class="form-control" rows="4"
                        placeholder="Add your notes here..."></textarea></div>
                <button type="submit" class="save-btn">Save Notes</button>
            </form></div></div>
    <!-- Success message container -->
    <div id="success-message" class="success-message"></div>
    <script>
        // Initialize date picker
        document.addEventListener('DOMContentLoaded', function () {
            flatpickr("#reminder-date", {
                minDate: "today",
                dateFormat: "Y-m-d",
                allowInput: true
            });});
        function sortWishlist(value, display, priority) {
            window.location.href = 'wishlist.php?sort=' + value + '&display=' + display + '&priority=' + priority;
        }
        function filterByPriority(priority) {
            const currentSort = '<?php echo $sort_option; ?>';
            const currentDisplay = '<?php echo $display_option; ?>';
            window.location.href = `wishlist.php?priority=${priority}&sort=${currentSort}&display=${currentDisplay}`;
        }
        // Toggle dropdown menu
        function toggleDropdown(button) {
            const dropdown = button.nextElementSibling;
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
            // Close other dropdowns
            document.querySelectorAll('.dropdown-menu').forEach(menu => {
                if (menu !== dropdown) {
                    menu.style.display = 'none';
                }});}
        // Close dropdowns when clicking outside
        document.addEventListener('click', function (event) {
            if (!event.target.matches('.dropdown-toggle') && !event.target.closest('.dropdown-menu')) {
                document.querySelectorAll('.dropdown-menu').forEach(menu => {
                    menu.style.display = 'none';
                }); }});
        // Show priority modal
        function showPriorityModal(wishlistId, currentPriority) {
            const modal = document.getElementById('priorityModal');
            document.getElementById('priority-wishlist-id').value = wishlistId;
            // Set current priority
            const radioButtons = document.querySelectorAll('input[name="priority"]');
            radioButtons.forEach(radio => {
                if (radio.value === currentPriority) {
                    radio.checked = true;
                }});
            modal.style.display = 'block';
            // Close modal when clicking X
            modal.querySelector('.close').onclick = function () {
                modal.style.display = 'none';
            };
            // Close modal when clicking outside
            window.onclick = function (event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }};}
        // Show reminder modal
        function showReminderModal(wishlistId, currentDate) {
            const modal = document.getElementById('reminderModal');
            document.getElementById('reminder-wishlist-id').value = wishlistId;
            // Set current date if exists
            if (currentDate) {
                document.getElementById('reminder-date').value = currentDate;
            } else {
                document.getElementById('reminder-date').value = '';
            }
            modal.style.display = 'block';
            // Close modal when clicking X
            modal.querySelector('.close').onclick = function () {
                modal.style.display = 'none';
            };
            // Close modal when clicking outside
            window.onclick = function (event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }};}
        // Clear reminder
        function clearReminder() {
            document.getElementById('reminder-date').value = '';
            document.getElementById('reminderForm').submit();
        }
        // Show notes modal
        function showEditNotesModal(wishlistId, currentNotes) {
            const modal = document.getElementById('notesModal');
            document.getElementById('notes-wishlist-id').value = wishlistId;
            document.getElementById('notes-text').value = currentNotes || '';
            modal.style.display = 'block';
            // Close modal when clicking X
            modal.querySelector('.close').onclick = function () {
                modal.style.display = 'none';
            };
            // Close modal when clicking outside
            window.onclick = function (event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }};}
        // Share wishlist modal
        document.getElementById('share-wishlist-btn').addEventListener('click', function () {
            const modal = document.getElementById('shareWishlistModal');
            modal.style.display = 'block';
            // Generate wishlist link
            const wishlistLink = window.location.origin + '/shared_wishlist.php?user_id=<?= $user_id ?>';
            document.getElementById('wishlist-link').value = wishlistLink;
            // Close modal when clicking X
            modal.querySelector('.close').onclick = function () {
                modal.style.display = 'none';
            };
            // Close modal when clicking outside
            window.onclick = function (event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                } }; });
        // Share wishlist via platform
        function shareWishlist(platform) {
            const wishlistLink = document.getElementById('wishlist-link').value;
            const shareText = 'Check out my wishlist: ' + wishlistLink;
            const encodedText = encodeURIComponent(shareText);
            const encodedUrl = encodeURIComponent(wishlistLink);
            let url;
            switch (platform) {
                case 'whatsapp':
                    url = 'https://wa.me/?text=' + encodedText + ' ' + encodedUrl;
                    break;
                case 'facebook':
                    url = 'https://www.facebook.com/sharer/sharer.php?u=' + encodedUrl;
                    break;
                case 'email':
                    url = 'mailto:?subject=My%20Wishlist&body=' + encodedText + ' ' + wishlistLink;
                    break;
            }
            if (url) {
                window.open(url, '_blank');
            }
            document.getElementById('shareWishlistModal').style.display = 'none';
            showSuccessMessage('Wishlist shared via ' + platform.charAt(0).toUpperCase() + platform.slice(1));
        }
        // Copy wishlist link
        function copyWishlistLink() {
            const linkInput = document.getElementById('wishlist-link');
            linkInput.select();
            document.execCommand('copy');
            showSuccessMessage('Wishlist link copied to clipboard');
            document.getElementById('shareWishlistModal').style.display = 'none';
        }
        // Remove from wishlist
        function removeFromWishlist(wishlistId, element) {
            const item = element.closest('.wishlist-item');
            item.classList.add('item-removing');
            fetch('remove_from_wishlist.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `wishlist_id=${wishlistId}`
            })
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === 'Product removed from wishlist!') {
                        setTimeout(() => {
                            item.remove();
                            showSuccessMessage('Item removed from wishlist');
                            // Check if category is now empty
                            const category = item.closest('.category-section');
                            if (category && category.querySelectorAll('.wishlist-item').length === 0) {
                                category.remove();
                            }
                            // Update counts
                            updateWishlistStats();
                        }, 300);
                    } else {
                        item.classList.remove('item-removing');
                        showSuccessMessage('Failed to remove item from wishlist', 'error');
                    } })
                .catch(error => {
                    item.classList.remove('item-removing');
                    showSuccessMessage('Error occurred', 'error');
                });}
        // Move to cart
        function moveToCart(wishlistId, element) {
            const item = element.closest('.wishlist-item');
            item.classList.add('item-moving');
            fetch('move_to_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `wishlist_id=${wishlistId}`
            })
                .then(response => response.text())
                .then(data => {
                    if (data.trim() === 'Product moved to cart!') {
                        setTimeout(() => {
                            item.remove();
                            showSuccessMessage('Item moved to cart');
                            // Check if category is now empty
                            const category = item.closest('.category-section');
                            if (category && category.querySelectorAll('.wishlist-item').length === 0) {
                                category.remove();
                            }
                            // Update counts
                            updateWishlistStats();
                            // Update cart count in navbar if function exists
                            if (typeof updateCartCount === 'function') {
                                updateCartCount();
                            }
                        }, 300);
                    } else {
                        item.classList.remove('item-moving');
                        showSuccessMessage('Failed to move item to cart', 'error');
                    }})
                .catch(error => {
                    item.classList.remove('item-moving');
                    showSuccessMessage('Error occurred', 'error');
                });}
        // Notify me when back in stock
        function notifyMe(productId, productName) {
            fetch('notify_me.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `product_id=${productId}&product_name=${encodeURIComponent(productName)}`
            })
                .then(response => response.text())
                .then(data => {
                    showSuccessMessage('You will be notified when ' + productName + ' is back in stock!');
                })
                .catch(error => {
                    showSuccessMessage('Error occurred', 'error');
                }); }
        // Set price alert
      // Set price alert
function setPriceAlert(productId, element) {
    fetch('price_alert.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            element.classList.add('active');
            element.innerHTML = '<i class="fas fa-bell"></i> Alert Set';
            showSuccessMessage(data.message);
        } else {
            showSuccessMessage(data.message, 'error');
        }
    })
    .catch(error => {
        showSuccessMessage('Error setting price alert', 'error');
    });
}
        // Add all items to cart
        document.getElementById('add-all-to-cart')?.addEventListener('click', function () {
            const availableItems = document.querySelectorAll('.wishlist-item:not(.product-out-of-stock)');
            let moved = 0;
            let total = availableItems.length;
            availableItems.forEach((item, index) => {
                const wishlistId = item.dataset.id;
                setTimeout(() => {
                    item.classList.add('item-moving');
                    fetch('move_to_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `wishlist_id=${wishlistId}`
                    })
                        .then(response => response.text())
                        .then(data => {
                            if (data.trim() === 'Product moved to cart!') {
                                moved++;
                                setTimeout(() => {
                                    item.remove();
                                    // Check if category is now empty
                                    const category = item.closest('.category-section');
                                    if (category && category.querySelectorAll('.wishlist-item').length === 0) {
                                        category.remove();
                                    }
                                    // If this was the last item, show success message
                                    if (moved === total) {
                                        showSuccessMessage('All items moved to cart');
                                        updateWishlistStats();
                                        // Update cart count in navbar if function exists
                                        if (typeof updateCartCount === 'function') {
                                            updateCartCount();
                                        } }
                                }, 300);
                            } else {
                                item.classList.remove('item-moving');
                            } })
                        .catch(error => {
                            item.classList.remove('item-moving');
                        });
                }, index * 100); // Stagger the requests
            }); });
        // Share product
        function shareProduct(productName, productId) {
            const modal = document.getElementById('shareModal');
            modal.style.display = 'block';
            // Generate the product URL
            const productUrl = window.location.origin + '/product.php?id=' + productId;
            const shareText = 'Check out this product: ' + productName;
            const encodedText = encodeURIComponent(shareText);
            const encodedUrl = encodeURIComponent(productUrl);
            // Set up share links
            const whatsappUrl = 'https://wa.me/?text=' + encodedText + ' ' + encodedUrl;
            const facebookUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodedUrl;
            const twitterUrl = 'https://twitter.com/intent/tweet?text=' + encodedText + '&url=' + encodedUrl;
            const emailUrl = 'mailto:?subject=' + encodedText + '&body=' + encodedText + ' ' + productUrl;
            // Update modal content with product name
            document.getElementById('share-product-name').textContent = productName;
            // Set up click events
            document.querySelector('.share-option.whatsapp').onclick = function () {
                window.open(whatsappUrl, '_blank');
                modal.style.display = 'none';
                showSuccessMessage('Sharing via WhatsApp');
            };
            document.querySelector('.share-option.facebook').onclick = function () {
                window.open(facebookUrl, '_blank');
                modal.style.display = 'none';
                showSuccessMessage('Sharing via Facebook');
            };
            document.querySelector('.share-option.twitter').onclick = function () {
                window.open(twitterUrl, '_blank');
                modal.style.display = 'none';
                showSuccessMessage('Sharing via Twitter');
            };
            document.querySelector('.share-option.email').onclick = function () {
                window.location.href = emailUrl;
                modal.style.display = 'none';
                showSuccessMessage('Sharing via Email');
            };
            // Handle copy link
            document.querySelector('.share-option.copy-link').onclick = function () {
                navigator.clipboard.writeText(productUrl)
                    .then(() => {
                        showSuccessMessage('Link copied to clipboard');
                        modal.style.display = 'none'; })
                    .catch(() => {
                        showSuccessMessage('Failed to copy link', 'error');
                    });};
            // Close modal when clicking X
            document.querySelector('.close').onclick = function () {
                modal.style.display = 'none';
            };
            // Close modal when clicking outside
            window.onclick = function (event) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }};}
        // Show success message
        function showSuccessMessage(message, type = 'success') {
            const successMessage = document.getElementById('success-message');
            successMessage.textContent = message;
            successMessage.className = 'success-message ' + type + ' show';

            setTimeout(function () {
                successMessage.classList.remove('show');
            }, 3000);
        }
        // Update wishlist stats when items are removed
        function updateWishlistStats() {
            const itemCount = document.querySelectorAll('.wishlist-item').length;
            const categoryCount = document.querySelectorAll('.category-section').length;
            const currentDisplay = '<?php echo $display_option; ?>';
            const currentSort = '<?php echo $sort_option; ?>';

            const statsElements = document.querySelectorAll('.stat-item span');
            if (statsElements.length >= 2) {
                statsElements[0].textContent = itemCount;
                statsElements[1].textContent = categoryCount;
            }
            // If no items left, show empty wishlist message
            if (itemCount === 0) {
                const container = document.querySelector('.container');
                container.innerHTML = `
            <div class="wishlist-header">
             <div id="success-message" class="success-message"></div>
                <a href="index.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i></a>
                <h1>Your Wishlist</h1> </div>
            <div class="empty-wishlist">
                <div class="empty-wishlist-icon">
                    <i class="fas fa-heart-broken"></i>
                </div>
                <h2>Your wishlist is empty</h2>
                <p>Add items you like to your wishlist and they will show up here</p>
                <a href="index.php" class="shop-now-btn">Shop Now</a>
            </div>`;
            } }
        // Add animation class when page loads
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.wishlist-item').forEach((item, index) => {
                setTimeout(() => {
                    item.classList.add('item-visible');
                }, index * 100);
            });});
        function slideRecommendations(direction) {
            const slider = document.getElementById('recommendationsSlider');
            const scrollAmount = slider.clientWidth * 0.8; // Scroll 80% of container width
            if (direction === -1) {
                slider.scrollBy({
                    left: -scrollAmount,
                    behavior: 'smooth' });
            } else {
                slider.scrollBy({
                    left: scrollAmount,
                    behavior: 'smooth' });}}
        function addToCart(product_id) {
            showSuccessMessage('Adding product to cart...');
            const formData = new FormData();
            formData.append('product_id', product_id);
            formData.append('quantity', 1); // Add default quantity of 1
            fetch('add_to_cart.php', {
                method: 'POST',
                body: formData })
                .then(response => response.json())
                .then(result => {
                    showSuccessMessage(result.message || 'Product added to cart!');
                    if (typeof updateCartCount === 'function') {
                        updateCartCount();  }})
                .catch(error => {
                    console.error("Error:", error);
                    showSuccessMessage('Error adding to cart', 'error');
                });return false; }</script><br><br>
    <?php if (!empty($wishlist_items)): ?>
        <div class="recommendations-slider-container">
            <div class="recommendations-slider">
                <h2>You Might Also Like</h2>
                <div class="slider-arrow left" onclick="slideRecommendations(-1)"><i class="fas fa-chevron-left"></i></div>
                <div class="slider-arrow right" onclick="slideRecommendations(1)"><i class="fas fa-chevron-right"></i></div>
                <div class="recommendations-slider-content" id="recommendationsSlider">
                    <?php
                    $recommend_sql = "SELECT p.*, p.image_hover, i.dis_type, i.price_dis, i.quantity 
                FROM add_product p
                LEFT JOIN inventory i ON p.product_id = i.product_id
                WHERE p.category IN ( SELECT DISTINCT category FROM add_product WHERE product_id IN (  SELECT product_id FROM wishlist WHERE user_id = $user_id) ) AND p.product_id NOT IN ( SELECT product_id FROM wishlist WHERE user_id = $user_id ) LIMIT 12";
                    $recommend_result = $conn->query($recommend_sql);
                    if ($recommend_result->num_rows > 0) {
                        while ($recommend_item = $recommend_result->fetch_assoc()) {
                            $price_mrp = $recommend_item['price_mrp'];
                            $dis_type = $recommend_item['dis_type'];
                            $price_dis = $recommend_item['price_dis'];
                            $quantity_in_stock = $recommend_item['quantity'] ?? 0;
                            $rating_sql = "SELECT AVG(rating) as avg_rating FROM product_reviews WHERE product_id = ?";
                            $rating_stmt = $conn->prepare($rating_sql);
                            $rating_stmt->bind_param("s", $recommend_item['product_id']);
                            $rating_stmt->execute();
                            $rating_result = $rating_stmt->get_result();
                            $rating_data = $rating_result->fetch_assoc();
                            $avg_rating = $rating_data['avg_rating'] ?? 0;
                            $count_sql = "SELECT COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
                            $count_stmt = $conn->prepare($count_sql);
                            $count_stmt->bind_param("s", $recommend_item['product_id']);
                            $count_stmt->execute();
                            $count_result = $count_stmt->get_result();
                            $count_data = $count_result->fetch_assoc();
                            $review_count = $count_data['review_count'] ?? 0;
                            if ($dis_type === 'percentage') {
                                $after_discount = $price_mrp - ($price_mrp * $price_dis / 100);
                            } elseif ($dis_type === 'fixed') {
                                $after_discount = $price_mrp - $price_dis;
                            } else {
                                $after_discount = $price_mrp;}
                            if ($quantity_in_stock == 0) {
                                $stock_message = "Out of Stock";
                                $stock_class = "out-of-stock";
                                $disabled = "disabled";
                            } elseif ($quantity_in_stock <= 10) {
                                $stock_message = "Only $quantity_in_stock left";
                                $stock_class = "low-stock";
                                $disabled = "";
                            } else {
                                $stock_message = "In Stock";
                                $stock_class = "in-stock";
                                $disabled = "";}
                            echo '<div class="recommendations-slider-item">';
                            echo '<div class="recommendation-item">';
                            echo '<div class="recommendation-item-img-container">';
                            echo '<a href="product-details.php?product_id=' . $recommend_item['product_id'] . '">';
                            echo '<img src="' . htmlspecialchars($recommend_item['image']) . '" class="primary-image" alt="' . htmlspecialchars($recommend_item['product_name']) . '">';
                            if (!empty($recommend_item['image_hover'])) {
                                echo '<img src="' . htmlspecialchars($recommend_item['image_hover']) . '" class="hover-image" alt="' . htmlspecialchars($recommend_item['product_name']) . ' hover">';}
                            echo '</a>';
                            echo '</div>';
                            echo '<div class="recommendation-item-content">';
                            echo '<h3><a href="product-details.php?product_id=' . $recommend_item["product_id"] . '" class="recommendation-title-link">' . htmlspecialchars($recommend_item['product_name']) . '</a></h3>';
                            // Price display
                            echo '<div class="rprice-container">';
                            if ($price_dis > 0) {
                                echo '<span class="original-price">₹' . number_format($price_mrp, 2) . '</span>';
                                echo '<span class="discounted-price">₹' . number_format($after_discount, 2) . '</span>';
                                echo '<span class="discount-info">' . ($dis_type === 'percentage' ? $price_dis . '% OFF' : '₹' . number_format($price_dis, 2) . ' OFF') . '</span>';
                            } else {
                                echo '<span class="current-price">₹' . number_format($price_mrp, 2) . '</span>';}
                            echo '</div>';
                            echo '<div class="stock-status-container">';
                            echo '<span class="stock-status ' . $stock_class . '">' . $stock_message . '</span>';
                            echo '</div>';
                            if ($avg_rating > 0) {
                                echo '<div class="product-rating">';
                                echo '<div class="stars">';
                                $full_stars = floor($avg_rating);
                                $half_star = ($avg_rating - $full_stars) >= 0.5;
                                $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                for ($i = 0; $i < $full_stars; $i++) {
                                    echo '<i class="fas fa-star"></i>';
                                }
                                if ($half_star) {
                                    echo '<i class="fas fa-star-half-alt"></i>';}
                                for ($i = 0; $i < $empty_stars; $i++) {
                                    echo '<i class="far fa-star"></i>';}
                                echo '</div>';
                                echo '<span class="rating-count">(' . $review_count . ')</span>';
                                echo '</div>';}
                            echo '<button onclick="addToCart(\'' . $recommend_item['product_id'] . '\'); return false;" class="add-to-cart" ' . $disabled . '><i class="fas fa-shopping-cart"></i> ' . ($quantity_in_stock == 0 ? 'Notify Me' : 'Add to Cart') . '</button>';       
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';}}
                    ?></div></div></div>
    <?php endif; ?>
    <?php include 'footer.php'; ?>
</body>
</html>