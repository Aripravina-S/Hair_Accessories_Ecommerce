<?php
include 'db.php';
include 'navbar.php';
$category = isset($_GET['category']) ? $_GET['category'] : null;
if (!$category) {
    // Redirect to home page if no category specified
    header('Location: index.php');
    exit;
}
// Check if search query exists
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
// Get products from this category with optional search
$sql = "SELECT * FROM add_product WHERE category = ?";
$params = ["s", $category];
// Add search condition if query exists
if (!empty($search_query)) {
    $sql .= " AND (product_name LIKE ? OR description LIKE ?)";
    $search_param = "%$search_query%";
    $params[0] .= "ss";
    $params[] = $search_param;
    $params[] = $search_param;
}
$stmt = $conn->prepare($sql);
// Dynamic binding based on whether we have search or not
if (!empty($search_query)) {
    $stmt->bind_param(...$params);
} else {
    $stmt->bind_param($params[0], $params[1]);
}
$stmt->execute();
$result = $stmt->get_result();
$products = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $product_id = $row['product_id'];
        $discount_sql = "SELECT price_dis, dis_type, quantity FROM inventory WHERE product_id = ?";
        $discount_stmt = $conn->prepare($discount_sql);
        $discount_stmt->bind_param("s", $product_id);
        $discount_stmt->execute();
        $discount_result = $discount_stmt->get_result();
        $price_after_discount = $row['price_mrp'];
        $price_dis = 0;
        $dis_type = '';
        $quantity = 0;
        if ($discount_result->num_rows > 0) {
            $discount = $discount_result->fetch_assoc();
            $price_dis = $discount['price_dis'];
            $dis_type = $discount['dis_type'];
            $quantity = $discount['quantity'];
            if ($dis_type == 'fixed') {
                $price_after_discount -= $price_dis;
            } elseif ($dis_type == 'percentage') {
                $price_after_discount -= ($row['price_mrp'] * ($price_dis / 100));
            }}
        $row['price_after_discount'] = $price_after_discount;
        $row['price_dis'] = $price_dis;
        $row['dis_type'] = $dis_type;
        $row['quantity'] = $quantity;
        $sales_sql = "SELECT COALESCE(SUM(quantity), 0) as total_sales FROM sales WHERE product_id = ?";
        $sales_stmt = $conn->prepare($sales_sql);
        $sales_stmt->bind_param("s", $product_id);
        $sales_stmt->execute();
        $sales_result = $sales_stmt->get_result();
        $total_sales = 0;
        if ($sales_result->num_rows > 0) {
            $sales_data = $sales_result->fetch_assoc();
            $total_sales = $sales_data['total_sales'] ? $sales_data['total_sales'] : 0;
        }
        $row['total_sales'] = $total_sales;
        // Get average rating and review count for each product
        $rating_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
        $rating_stmt = $conn->prepare($rating_sql);
        $rating_stmt->bind_param("s", $product_id);
        $rating_stmt->execute();
        $rating_result = $rating_stmt->get_result();
        $rating_data = $rating_result->fetch_assoc();
        $row['avg_rating'] = $rating_data['avg_rating'] ?? 0;
        $row['review_count'] = $rating_data['review_count'] ?? 0;
        $products[] = $row;
    }}
function checkWishlist($product_id, $user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ss", $user_id, $product_id);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}
$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : '';
// Get unique material types for filter
$material_sql = "SELECT DISTINCT material FROM add_product WHERE category = ? AND material IS NOT NULL AND material != ''";
$material_stmt = $conn->prepare($material_sql);
$material_stmt->bind_param("s", $category);
$material_stmt->execute();
$material_result = $material_stmt->get_result();
$materials = [];
while ($row = $material_result->fetch_assoc()) {
    if (!empty($row['material'])) {
        $materials[] = $row['material'];
    }}
// Get min and max price for filter
$price_sql = "SELECT MIN(price_after_discount) as min_price, MAX(price_after_discount) as max_price FROM 
              (SELECT p.product_id, 
                      CASE 
                          WHEN i.dis_type = 'fixed' THEN p.price_mrp - i.price_dis
                          WHEN i.dis_type = 'percentage' THEN p.price_mrp - (p.price_mrp * (i.price_dis / 100))
                          ELSE p.price_mrp
                      END as price_after_discount
               FROM add_product p
               LEFT JOIN inventory i ON p.product_id = i.product_id
               WHERE p.category = ?) as price_data";
$price_stmt = $conn->prepare($price_sql);
$price_stmt->bind_param("s", $category);
$price_stmt->execute();
$price_result = $price_stmt->get_result();
$price_range = $price_result->fetch_assoc();
$min_price = floor($price_range['min_price'] ?? 0);
$max_price = ceil($price_range['max_price'] ?? 1000);
// Get unique colors for filter
$color_sql = "SELECT DISTINCT color FROM add_product WHERE category = ? AND color IS NOT NULL AND color != ''";
$color_stmt = $conn->prepare($color_sql);
$color_stmt->bind_param("s", $category);
$color_stmt->execute();
$color_result = $color_stmt->get_result();
$colors = [];
while ($row = $color_result->fetch_assoc()) {
    if (!empty($row['color'])) {
        $colors[] = $row['color'];
    }}
// Create a color mapping for common color names to CSS color values
$color_mapping = [
    'Pale Blue' => '#ADD8E6','White' => '#ffffff','Black' => '#000000','Gold' => '#ffd700','silver' => '#c0c0c0','Sliver' => '#c0c0c0','Multicolor' => 'linear-gradient(45deg, #ff0000, #ff9900, #ffff00, #33cc33, #3399ff, #cc66ff)',
    'Nude' => '#f3d5b5','Blue' => '#0000ff','Red' => '#ff0000', 'Green' => '#008000', 'Yellow' => '#ffff00', 'Pink' => '#ffc0cb', 'Purple' => '#800080', 'Orange' => '#ffa500','Brown' => '#a52a2a',
    'Gray' => '#808080','Grey' => '#808080','Beige' => '#f5f5dc','Maroon' => '#800000','Teal' => '#008080','Navy' => '#000080','Lavender' => '#e6e6fa','Turquoise' => '#40e0d0','Violet' => '#ee82ee',
    'Indigo' => '#4b0082','Magenta' => '#ff00ff','Cyan' => '#00ffff','Olive' => '#808000','Coral' => '#ff7f50','Salmon' => '#fa8072','Sky Blue' => '#87ceeb','Lime' => '#00ff00','Peach' => '#ffdab9',
    'Mint' => '#98ff98','Rose' => '#ff007f','Amber' => '#ffbf00','Ruby' => '#e0115f','Emerald' => '#50c878','Sapphire' => '#0f52ba','Topaz' => '#ffc87c','Pearl' => '#eae0c8','Bronze' => '#cd7f32','Copper' => '#b87333',
    'Platinum' => '#e5e4e2','Charcoal' => '#36454f','Ivory' => '#fffff0','Cream' => '#fffdd0','Eggshell' => '#f0ead6','Khaki' => '#f0e68c','Denim' => '#1560bd','Champagne' => '#f7e7ce','Burgundy' => '#800020','Mustard' => '#ffdb58',
    'Rust' => '#b7410e','Taupe' => '#483c32','Mauve' => '#e0b0ff','Fuchsia' => '#ff00ff','Aqua' => '#00ffff','Azure' => '#007fff','Cerulean' => '#007ba7','Cobalt' => '#0047ab','Lilac' => '#c8a2c8',
    'Periwinkle' => '#ccccff','Sepia' => '#704214','Slate' => '#708090','Steel' => '#4682b4','Tangerine' => '#f28500','Tomato' => '#ff6347','Ultramarine' => '#3f00ff','Vermilion' => '#e34234','Wheat' => '#f5deb3',
    'Zinnwaldite' => '#ebc2af', 'Gold' => '#FFD700', 'Rose Gold' => '#F4BCBC', 'Blush'=>'#F3D1C8','Pale Pink' => '#fadadd '];?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="in.css">
    <link rel="stylesheet" href="category.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title><?php echo htmlspecialchars($category); ?> - Online Hair Accessories Shop</title>
    <style>
        .search-container {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 20px;
    position: relative;
    height: 40px;
    width: 280px; /* Slightly larger container width */
    overflow: visible;
   justify-self: right;
}
.search-toggle-btn {
    position: absolute;
    right: 19px;
    top: 4px;
    background: #6a1b9a;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 25px;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
    z-index: 2;
}
.search-toggle-btn:hover {
    background: #7b1fa2;
}
.search-form {
    position: absolute;
    right: 0;
    top: 0;
    display: flex;
    align-items: center;
    width: 0;
    overflow: hidden;
    transition: all 0.3s ease;
    z-index: 1;
}
.search-form.active {
    width: 300px; /* Increased width for the form when active */
    right: 60px; /* Move the form to make space for button */
}
.search-input {
    flex: 1;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 25px;
    font-size: 16px;
    box-sizing: border-box;
    transition: all 0.3s ease;
    height: 40px;
    width: 100%; /* Allow input to take full width of form */
}
.search-input:focus {
    outline: none;
    border-color: #6a1b9a;
    box-shadow: 0 0 0 2px rgba(106, 27, 154, 0.2);
}
.search-reset-btn {
    position: absolute;
    right: 10px; /* Adjusted position */
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #999;
    cursor: pointer;
    font-size: 16px;
    opacity: 0;
    transition: opacity 0.2s;
}
.search-form.active .search-reset-btn {
    opacity: 1;
}
.search-reset-btn:hover {
    color: #666;
}
.search-submit-btn {
    display: none; /* Hide the submit button inside the input */
}
/* Animation for search toggle */
.search-toggle-btn.active {
    right: 15px; /* Move the button slightly to the left */
    transform: none;
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
}
/* No results message */
.no-results {
    text-align: center;
    padding: 40px;
    font-size: 18px;
    color: #666;
    display: none;
    background-color: #f9f9f9;
    border-radius: 8px;
    margin: 20px 0;
}
    </style>
</head>
<body>
    <br><br><br>
    <div class="page-wrapper">
        <!-- Filter Container (Left Side) -->
        <div class="filter-container">
            <div class="filter-sidebar">
                <div class="filter-header">
                    <h2><i class="fas fa-sliders-h"></i> Filters</h2>
                    <button class="clear-all-btn" onclick="clearAllFilters()">Clear All</button>
                </div>
                <div class="filter-content active" id="filter-content">
                    <!-- Active Filters Section -->
                    <div class="active-filters" id="active-filters">
                        <!-- Active filters will be displayed here dynamically --></div>
                    <!-- Price Range Filter -->
                    <div class="filter-section">
                        <div class="filter-section-title" onclick="toggleFilterSubSection(this)">
                            <span>Price Range</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="filter-section-content">
                            <div class="price-range">
                                <div class="range-slider">
                                    <div class="price-labels">
                                        <span id="price-min-label">₹<?php echo $min_price; ?></span>
                                        <span id="price-max-label">₹<?php echo $max_price; ?></span>
                                    </div>
                                    <div class="dual-range">
                                        <input type="range" id="price-min-slider" min="<?php echo $min_price; ?>"
                                            max="<?php echo $max_price; ?>" value="<?php echo $min_price; ?>"
                                            class="min-range">
                                        <input type="range" id="price-max-slider" min="<?php echo $min_price; ?>"
                                            max="<?php echo $max_price; ?>" value="<?php echo $max_price; ?>"
                                            class="max-range">
                                        <div class="slider-track"></div>
                                        <div class="slider-range"></div>
                                    </div></div>
                                <div class="price-inputs">
                                    <div class="price-input-group">
                                        <span class="price-symbol">₹</span>
                                        <input type="number" id="min-price" placeholder="Min"
                                            value="<?php echo $min_price; ?>" min="0">
                                    </div>
                                    <div class="price-input-group">
                                        <span class="price-symbol">₹</span>
                                        <input type="number" id="max-price" placeholder="Max"
                                            value="<?php echo $max_price; ?>" min="0">
                                    </div> </div> </div></div></div>
                    <!-- Rating Filter -->
                    <div class="filter-section">
                        <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                            <span>Customer Ratings</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="filter-section-content collapsed">
                            <div class="rating-filter-options">
                                <label class="star-option">
                                    <input type="checkbox" class="rating-filter" value="4">
                                    <span class="stars">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                    </span>
                                    <span class="rating-text">4 & above</span>
                                </label>
                                <label class="star-option">
                                    <input type="checkbox" class="rating-filter" value="3">
                                    <span class="stars">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="far fa-star"></i>
                                    </span>
                                    <span class="rating-text">3 & above</span>
                                </label>
                                <label class="star-option">
                                    <input type="checkbox" class="rating-filter" value="2">
                                    <span class="stars">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="far fa-star"></i>
                                        <i class="far fa-star"></i>
                                    </span>
                                    <span class="rating-text">2 & above</span>
                                </label>
                                <label class="star-option">
                                    <input type="checkbox" class="rating-filter" value="1">
                                    <span class="stars">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="far fa-star"></i>
                                        <i class="far fa-star"></i>
                                        <i class="far fa-star"></i>
                                    </span>
                                    <span class="rating-text">1 & above</span>
                                </label></div></div></div>
                    <!-- Discount Filter -->
                    <div class="filter-section">
                        <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                            <span>Discount</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="filter-section-content collapsed">
                            <div class="discount-options">
                                <label class="custom-checkbox">
                                    <input type="checkbox" class="discount-filter" value="10">
                                    <span class="checkmark"></span>
                                    <span class="discount-label">10% or more</span>
                                    <span class="discount-badge">10%+</span>
                                </label>
                                <label class="custom-checkbox">
                                    <input type="checkbox" class="discount-filter" value="20">
                                    <span class="checkmark"></span>
                                    <span class="discount-label">20% or more</span>
                                    <span class="discount-badge">20%+</span>
                                </label>
                                <label class="custom-checkbox">
                                    <input type="checkbox" class="discount-filter" value="30">
                                    <span class="checkmark"></span>
                                    <span class="discount-label">30% or more</span>
                                    <span class="discount-badge">30%+</span>
                                </label>
                                <label class="custom-checkbox">
                                    <input type="checkbox" class="discount-filter" value="50">
                                    <span class="checkmark"></span>
                                    <span class="discount-label">50% or more</span>
                                    <span class="discount-badge">50%+</span>
                                </label> </div> </div></div>
                    <!-- Availability Filter -->
                    <div class="filter-section stock-filter">
                        <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                            <span>Availability</span>
                            <i class="fas fa-chevron-down"></i></div>
                        <div class="filter-section-content collapsed">
                            <label class="custom-toggle">
                                <input type="checkbox" id="in-stock-only">
                                <span class="toggle-slider"></span>
                                <span class="toggle-label">In Stock Only</span></label>
                            <label class="custom-toggle">
                                <input type="checkbox" id="exclude-low-stock">
                                <span class="toggle-slider"></span>
                                <span class="toggle-label">Exclude Low Stock</span>
                            </label></div></div>
                    <!-- Material Filter -->
                    <?php if (!empty($materials)): ?>
                        <div class="filter-section">
                            <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                                <span>Material</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <div class="filter-section-content collapsed">
                                <div class="search-filter">
                                    <input type="text" placeholder="Search materials..." id="material-search">
                                    <i class="fas fa-search"></i>
                                </div>
                                <div class="filter-options material-options">
                                    <?php foreach ($materials as $material): ?>
                                        <label class="custom-checkbox">
                                            <input type="checkbox" class="material-filter"
                                                value="<?php echo htmlspecialchars($material); ?>">
                                            <span class="checkmark"></span>
                                            <?php echo htmlspecialchars($material); ?></label>
                                    <?php endforeach; ?></div> </div> </div>
                    <?php endif; ?>
                    <!-- Color Filter -->
                    <?php if (!empty($colors)): ?>
                        <div class="filter-section">
                            <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                                <span>Colors</span>
                                <i class="fas fa-chevron-down"></i></div>
                            <div class="filter-section-content collapsed">
                                <div class="color-palette">
                                    <?php foreach ($colors as $color): 
                                        $color_value = isset($color_mapping[$color]) ? $color_mapping[$color] : '#ffffff';
                                        $color_class = strtolower(str_replace(' ', '-', $color));
                                        ?>
                                        <label class="color-option" title="<?php echo htmlspecialchars($color); ?>">
                                            <input type="checkbox" class="color-filter"
                                                value="<?php echo htmlspecialchars($color); ?>"
                                                id="color-<?php echo $color_class; ?>">
                                            <span class="color-swatch" 
                                                style="background: <?php echo $color_value; ?>"></span>
                                            <span class="color-tooltip"><?php echo htmlspecialchars($color); ?></span>
                                        </label><?php endforeach; ?></div> </div> </div>
                    <?php endif; ?>
                    <!-- Special Features -->
                    <div class="filter-section">
                        <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                            <span>Product Type</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="filter-section-content collapsed">
                            <div class="feature-options">
                                <label class="feature-option">
                                    <input type="checkbox" id="new-arrivals">
                                    <span class="feature-icon"><i class="fas fa-tag"></i></span>
                                    <span>New Arrivals</span>  </label>
                                <label class="feature-option">
                                    <input type="checkbox" id="bestsellers">
                                    <span class="feature-icon"><i class="fas fa-fire"></i></span>
                                    <span>Bestsellers</span>
                                </label></div></div> </div>
                    <!-- Apply Filters Button -->
                    <button class="apply-filter-btn" onclick="applyFilters()">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button></div></div></div>
        <!-- Main Content Area (Right Side) -->
        <div class="main-content">
            <div class="container">
                <h1><?php echo htmlspecialchars($category); ?> Products</h1>
                <!-- Search Container -->
                <div class="search-container">
                    <button class="search-toggle-btn" id="search-toggle-btn">
                        <i class="fas fa-search"></i>
                    </button>
                    <form class="search-form" id="search-form" method="GET" action="">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                        <input type="text" class="search-input" id="product-search" name="search" style=" width: 200px !important;"
                               placeholder="Search <?php echo htmlspecialchars($category); ?> products..." 
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <button type="button" class="search-reset-btn" id="search-reset-btn">
                            <i class="fas fa-times"></i>
                        </button>
                        <button type="submit" class="search-submit-btn">
                            <i class="fas fa-search"></i>
                        </button> </form></div>
                <div id="product-list">
                    <div class="control-panel">
                        <div class="control-item">
                            <label for="sort-filter">Sort by:</label>
                            <select id="sort-filter" onchange="sortProducts()">
                                <option value="bestsell">Best Selling</option>
                                <option value="highrate">High to Low Price</option>
                                <option value="lowrate">Low to High Price</option>
                                <option value="newarrivals">New Arrivals</option>
                            </select></div></div>
                    <p id="search-count" style="text-align: center; font-size: 18px; color: darkblue;"></p>
                    <!-- No results message -->
                    <div class="no-results" id="no-results" style="display: <?php echo empty($products) ? 'block' : 'none'; ?>">
                        No products found matching your search.
                    </div>
                    <div class="product-list">
                        <?php
                        if (!empty($products)) {
                            $has_results = false;
                            foreach ($products as $product) {
                                $is_in_wishlist = $is_logged_in ? checkWishlist($product['product_id'], $_SESSION['user_id']) : false;
                                $product_link = 'product-details.php?product_id=' . htmlspecialchars($product['product_id']);
                                $has_hover_image = !empty($product['image_hover']);
                                // Define $isNew for each product
                                $isNew = false;
                                if (!empty($product['date_added'])) {
                                    $addedDate = strtotime($product['date_added']);
                                    $isNew = ($addedDate > strtotime('-10 days')); }
                                // Define $isBestseller for each product
                                $isBestseller = false;
                                if (!empty($product['total_sales'])) {
                                    $isBestseller = ($product['total_sales'] > 10); }
                                // Calculate discount percentage for data attribute
                                $discountPercent = 0;
                                if ($product['price_dis'] > 0 && $product['dis_type'] == 'percentage') {
                                    $discountPercent = $product['price_dis'];
                                } elseif ($product['price_dis'] > 0 && $product['dis_type'] == 'fixed') {
                                    $discountPercent = round(($product['price_dis'] / $product['price_mrp']) * 100); }
                                $has_results = true;
                                ?>
                                <div class="product <?php echo $product['quantity'] <= 0 ? 'product-out-of-stock' : ''; ?>"
                                    data-category="<?php echo htmlspecialchars($product['category']); ?>"
                                    data-price="<?php echo htmlspecialchars($product['price_after_discount']); ?>"
                                    data-bestseller="<?php echo htmlspecialchars($product['total_sales']); ?>"
                                    data-year="<?php echo htmlspecialchars($product['year'] ?? ''); ?>"
                                    data-discount="<?php echo $discountPercent; ?>"
                                    data-color="<?php echo htmlspecialchars($product['color'] ?? ''); ?>"
                                    data-material="<?php echo htmlspecialchars($product['material'] ?? ''); ?>"
                                    data-stock="<?php echo htmlspecialchars($product['quantity']); ?>"
                                    data-new="<?php echo $isNew ? '1' : '0'; ?>"
                                    data-is-bestseller="<?php echo $isBestseller ? '1' : '0'; ?>"
                                    data-rating="<?php echo htmlspecialchars($product['avg_rating'] ?? 0); ?>">
                                    <!-- New Label -->
                                    <?php if ($isNew): ?>
                                        <div class="product-label new-label">New</div>
                                    <?php endif; ?>
                                    <!-- Bestseller Label -->
                                    <?php if ($isBestseller): ?>
                                        <div class="product-label bestseller-label">Bestseller</div>
                                    <?php endif; ?>
                                    <div class="wishlist-icon <?php echo $is_in_wishlist ? 'active' : ''; ?>"
                                        data-product-id="<?php echo $product['product_id']; ?>" onclick="toggleWishlist(this)">
                                        <i class="fas fa-heart"></i>
                                    </div>
                                    <a href="<?php echo $product_link; ?>"
                                        class="product-link <?php echo $has_hover_image ? 'has-hover-image' : 'no-hover-image'; ?>">
                                        <div class="product-image-container">
                                            <img class="product-image main-image"
                                                src="<?php echo htmlspecialchars($product['image'] ?: 'default-image.jpg'); ?>"
                                                alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                            <?php if ($has_hover_image): ?>
                                                <img class="product-image hover-image"
                                                    src="<?php echo htmlspecialchars($product['image_hover']); ?>"
                                                    alt="<?php echo htmlspecialchars($product['product_name']); ?> hover">
                                            <?php endif; ?>
                                            <?php if ($product['quantity'] <= 0): ?>
                                                <div class="out-of-stock-overlay">OUT OF STOCK</div>
                                            <?php endif; ?>
                                        </div>
                                        <h3><?php echo htmlspecialchars($product['product_name']); ?></h3> </a>
                                    <p>
                                        <?php if ($product['price_after_discount'] < $product['price_mrp']) { ?>
                                            <span class="old-price">₹<?php echo htmlspecialchars($product['price_mrp']); ?></span>
                                        <?php } ?>
                                        Price: ₹<span style="color: green;">
                                            <?php echo htmlspecialchars($product['price_after_discount']); ?>
                                        </span>
                                        <?php if ($product['price_dis'] > 0) {
                                            echo $product['dis_type'] == 'fixed' ?
                                                '<span class="discount">₹' . htmlspecialchars($product['price_dis']) . ' OFF</span>' :
                                                '<span class="discount">' . htmlspecialchars($product['price_dis']) . '% OFF</span>';
                                        } ?> </p>                      
                                    <!-- Star Rating -->
                                    <?php if ($product['avg_rating'] > 0): ?>
                                        <div class="product-rating">
                                            <div class="stars">
                                                <?php
                                                $full_stars = floor($product['avg_rating']);
                                                $half_star = ($product['avg_rating'] - $full_stars) >= 0.5;
                                                $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                                for ($i = 0; $i < $full_stars; $i++) {
                                                    echo '<i class="fas fa-star"></i>';}
                                                if ($half_star) {
                                                    echo '<i class="fas fa-star-half-alt"></i>';  }
                                                for ($i = 0; $i < $empty_stars; $i++) {
                                                    echo '<i class="far fa-star"></i>';}
                                                ?>
                                            </div>
                                            <span class="rating-count">(<?php echo $product['review_count']; ?>)</span></div>  <?php endif; ?>     
                                    <p>
                                        <?php if ($product['quantity'] > 10) { ?>
                                            <span class="stock-status" style="color: green; ">In stock</span>
                                        <?php } elseif ($product['quantity'] > 0) { ?>
                                            <span class="stock-status onlyleft" style="color: orangered;">*Only
                                                <?php echo $product['quantity']; ?>
                                                left</span>
                                        <?php } else { ?>
                                            <span class="stock-status out-of-stock" style="color: red">Out of stock</span>  <?php } ?>
                                    </p>
                                    <?php if ($product['quantity'] > 0) { ?>
                                        <div class="buttons-container">
                                            <button class="add-to-cart-btn" 
                                                data-product-id="<?php echo $product['product_id']; ?>"
                                                data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                                data-price="<?php echo $product['price_after_discount']; ?>"
                                                onclick="addToCart(this)">
                                                <i class="fas fa-shopping-cart"></i> Add to Cart</button>
                                            <button class="buy-now-btn" 
                                                data-product-id="<?php echo $product['product_id']; ?>"
                                                data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                                data-price="<?php echo $product['price_after_discount']; ?>"
                                                onclick="buyNow(this)">
                                                <i class="fa-solid fa-bag-shopping"></i> Buy Now
                                            </button>  </div>
                                    <?php } else { ?>
                                        <div class="buttons-container">
                                            <button class="notify-me-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                                onclick="notifyMe(this)">
                                                <i class="fas fa-bell"></i> Notify Me
                                            </button> </div> <?php } ?></div>
                                <?php
                                    }
                            if (!$has_results) {
                                echo '<script>document.getElementById("no-results").style.display = "block";</script>'; }
                        } else {
                            echo '<script>document.getElementById("no-results").style.display = "block";</script>';}
                        ?> </div></div></div></div> </div>
    <div class="success-message" id="success-message"></div>
    <script>
        // Initialize when DOM is loaded
        document.addEventListener('DOMContentLoaded', function () {
            // Initialize dual range slider
            initRangeSlider();
            // Initialize material search 
            const materialSearch = document.getElementById('material-search');
            if (materialSearch) {
                materialSearch.addEventListener('input', function () {
                    const searchValue = this.value.toLowerCase();
                    const materials = document.querySelectorAll('.material-options .custom-checkbox');

                    materials.forEach(material => {
                        const materialText = material.textContent.toLowerCase();
                        if (materialText.includes(searchValue)) {
                            material.style.display = 'flex';
                        } else {
                            material.style.display = 'none';  } });});}
            // Add event listeners to all filter inputs
            document.querySelectorAll('.filter-section input').forEach(input => {
                input.addEventListener('change', updateActiveFilters); });
            // Initialize active filters
            updateActiveFilters();
            filterProducts();
            // Close all filter sections except price range by default
            document.querySelectorAll('.filter-section-content').forEach(section => {
                if (!section.closest('.filter-section').querySelector('.filter-section-title').textContent.includes('Price Range')) {
                    section.classList.add('collapsed');
                    section.closest('.filter-section').querySelector('.filter-section-title').classList.add('collapsed');  }});
            // Search functionality
            const searchContainer = document.querySelector('.search-container');
            const searchToggleBtn = document.getElementById('search-toggle-btn');
            const searchForm = document.getElementById('search-form');
            const searchInput = document.getElementById('product-search');
            const searchResetBtn = document.getElementById('search-reset-btn');
            // Toggle search bar
            searchToggleBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                searchForm.classList.add('active');
                searchToggleBtn.classList.add('active');
                searchInput.focus();});
            // Reset search
            searchResetBtn.addEventListener('click', function() {
                searchInput.value = '';
                searchInput.focus();
                performLiveSearch();});
            // Close search when clicking outside
            document.addEventListener('click', function(e) {
                if (!searchContainer.contains(e.target) && searchForm.classList.contains('active')) {
                    if (searchInput.value === '') {
                        closeSearch();}}});
            // Close search on escape key
            searchInput.addEventListener('keyup', function(e) {
                if (e.key === 'Escape' && searchInput.value === '') {
                    closeSearch();}});
            // Submit form on Enter key
            searchInput.addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    searchForm.submit();} }); 
            // Live search functionality
            searchInput.addEventListener('input', function() {
                performLiveSearch();});
            // Auto-show search if there's a search query
            if (searchInput.value) {
                searchForm.classList.add('active');
                searchToggleBtn.classList.add('active'); } 
            function closeSearch() {
                searchForm.classList.remove('active');
                searchToggleBtn.classList.remove('active'); } 
            function performLiveSearch() {
                const searchValue = searchInput.value.toLowerCase();
                const products = document.querySelectorAll('.product');
                let visibleCount = 0;     
                products.forEach(product => {
                    const productName = product.querySelector('h3').textContent.toLowerCase();
                    if (productName.includes(searchValue)) {
                        product.style.display = 'block';
                        visibleCount++;
                    } else {
                        product.style.display = 'none'; }});
                // Update search count
                document.getElementById('search-count').textContent = 
                    visibleCount === 0 ? 'No products match your search' : `Showing ${visibleCount} products`;
                // Show/hide no results message
                document.getElementById('no-results').style.display = 
                    visibleCount === 0 ? 'block' : 'none'; }});
        // Dual range slider functionality
        function initRangeSlider() {
            const minSlider = document.getElementById('price-min-slider');
            const maxSlider = document.getElementById('price-max-slider');
            const minInput = document.getElementById('min-price');
            const maxInput = document.getElementById('max-price');
            const minLabel = document.getElementById('price-min-label');
            const maxLabel = document.getElementById('price-max-label');
            const range = document.querySelector('.slider-range');
            if (!minSlider || !maxSlider) return;
            const min = parseInt(minSlider.min);
            const max = parseInt(maxSlider.max);
            updateSliderRange();
            // Min slider event
            minSlider.addEventListener('input', function () {
                let minVal = parseInt(minSlider.value);
                let maxVal = parseInt(maxSlider.value);
                if (minVal > maxVal - 10) {
                    minVal = maxVal - 10;
                    minSlider.value = minVal; }
                minInput.value = minVal;
                minLabel.textContent = '₹' + minVal;
                updateSliderRange();
                debounce(filterProducts, 300)();});
            // Max slider event
            maxSlider.addEventListener('input', function () {
                let minVal = parseInt(minSlider.value);
                let maxVal = parseInt(maxSlider.value);
                if (maxVal < minVal + 10) {
                    maxVal = minVal + 10;
                    maxSlider.value = maxVal;  }
                maxInput.value = maxVal;
                maxLabel.textContent = '₹' + maxVal;
                updateSliderRange();
                debounce(filterProducts, 300)();});
            // Min input event
            minInput.addEventListener('input', function () {
                let val = parseInt(this.value);
                if (isNaN(val)) val = min;
                if (val < min) val = min;
                if (val > parseInt(maxInput.value) - 10) val = parseInt(maxInput.value) - 10;
                minSlider.value = val;
                minLabel.textContent = '₹' + val;
                updateSliderRange();
                filterProducts(); });
            // Max input event
            maxInput.addEventListener('input', function () {
                let val = parseInt(this.value);
                if (isNaN(val)) val = max;
                if (val > max) val = max;
                if (val < parseInt(minInput.value) + 10) val = parseInt(minInput.value) + 10;
                maxSlider.value = val;
                maxLabel.textContent = '₹' + val;
                updateSliderRange();
                filterProducts(); });
            // Update the visual range on the slider
            function updateSliderRange() {
                const percent1 = ((minSlider.value - min) / (max - min)) * 100;
                const percent2 = ((maxSlider.value - min) / (max - min)) * 100;
                range.style.left = percent1 + '%';
                range.style.width = (percent2 - percent1) + '%';  } }
        // Toggle filter subsections
        function toggleFilterSubSection(titleElement) {
            const content = titleElement.nextElementSibling;
            titleElement.classList.toggle('collapsed');
            content.classList.toggle('collapsed'); }
        // Update active filters display
        function updateActiveFilters() {
            const activeFiltersContainer = document.getElementById('active-filters');
            if (!activeFiltersContainer) return;
            // Clear current active filters
            activeFiltersContainer.innerHTML = '';
            // Get filter values
            const priceMin = document.getElementById('min-price').value;
            const priceMax = document.getElementById('max-price').value;
            const priceMinDefault = document.getElementById('price-min-slider').min;
            const priceMaxDefault = document.getElementById('price-max-slider').max;
            // Add price filter tag if modified
            if (priceMin > priceMinDefault || priceMax < priceMaxDefault) {
                addFilterTag('Price: ₹' + priceMin + ' - ₹' + priceMax, function () {
                    document.getElementById('min-price').value = priceMinDefault;
                    document.getElementById('max-price').value = priceMaxDefault;
                    document.getElementById('price-min-slider').value = priceMinDefault;
                    document.getElementById('price-max-slider').value = priceMaxDefault;
                    document.getElementById('price-min-label').textContent = '₹' + priceMinDefault;
                    document.getElementById('price-max-label').textContent = '₹' + priceMaxDefault;
                    updateSliderRange();
                    filterProducts(); });  }
            // Add discount filter tags
            document.querySelectorAll('.discount-filter:checked').forEach(checkbox => {
                addFilterTag(checkbox.value + '% Discount or more', function () {
                    checkbox.checked = false;
                    filterProducts();   });});
            // Add rating filter tags
            document.querySelectorAll('.rating-filter:checked').forEach(checkbox => {
                addFilterTag(checkbox.value + ' stars & above', function () {
                    checkbox.checked = false;
                    filterProducts();  });});
            // Add availability filter tags
            if (document.getElementById('in-stock-only').checked) {
                addFilterTag('In Stock Only', function () {
                    document.getElementById('in-stock-only').checked = false;
                    filterProducts();   });}
            if (document.getElementById('exclude-low-stock').checked) {
                addFilterTag('Exclude Low Stock', function () {
                    document.getElementById('exclude-low-stock').checked = false;
                    filterProducts();   });}
            // Add material filter tags
            document.querySelectorAll('.material-filter:checked').forEach(checkbox => {
                addFilterTag('Material: ' + checkbox.value, function () {
                    checkbox.checked = false;
                    filterProducts(); });});
            // Add color filter tags
            document.querySelectorAll('.color-filter:checked').forEach(checkbox => {
                addFilterTag('Color: ' + checkbox.value, function () {
                    checkbox.checked = false;
                    filterProducts(); });});
            // Add special features tags
            if (document.getElementById('new-arrivals').checked) {
                addFilterTag('New Arrivals', function () {
                    document.getElementById('new-arrivals').checked = false;
                    filterProducts();}); }
            if (document.getElementById('bestsellers').checked) {
                addFilterTag('Bestsellers', function () {
                    document.getElementById('bestsellers').checked = false;
                    filterProducts();  });  }
            // Show/hide active filters section
            activeFiltersContainer.style.display =
                activeFiltersContainer.childElementCount > 0 ? 'flex' : 'none';   }
        // Add a filter tag to active filters
        function addFilterTag(text, removeCallback) {
            const activeFiltersContainer = document.getElementById('active-filters');
            const tag = document.createElement('div');
            tag.className = 'filter-tag';
            tag.innerHTML = text + '<i class="fas fa-times"></i>';
            tag.querySelector('i').addEventListener('click', function () {
                tag.remove();
                removeCallback();
                updateActiveFilters(); });
            activeFiltersContainer.appendChild(tag);}
        // Filter products based on selected filters
        function filterProducts() {
            const products = document.querySelectorAll('.product');
            const minPrice = parseFloat(document.getElementById('min-price').value) || 0;
            const maxPrice = parseFloat(document.getElementById('max-price').value) || Infinity;
            const inStockOnly = document.getElementById('in-stock-only').checked;
            const excludeLowStock = document.getElementById('exclude-low-stock').checked;
            const newArrivals = document.getElementById('new-arrivals').checked;
            const bestsellers = document.getElementById('bestsellers').checked;
            const sortBy = document.getElementById('sort-filter').value;
            // Get selected materials
            const selectedMaterials = [];
            document.querySelectorAll('.material-filter:checked').forEach(input => {
                selectedMaterials.push(input.value.toLowerCase());  });
            // Get selected colors
            const selectedColors = [];
            document.querySelectorAll('.color-filter:checked').forEach(input => {
                selectedColors.push(input.value.toLowerCase());   });
            // Get selected discount levels
            const selectedDiscounts = [];
            document.querySelectorAll('.discount-filter:checked').forEach(input => {
                selectedDiscounts.push(parseInt(input.value));  });
            // Get selected rating levels
            const selectedRatings = [];
            document.querySelectorAll('.rating-filter:checked').forEach(input => {
                selectedRatings.push(parseInt(input.value)); });
            let visibleCount = 0;
            products.forEach(product => {
                const productPrice = parseFloat(product.getAttribute('data-price'));
                const productStock = parseInt(product.getAttribute('data-stock'));
                const productMaterial = product.getAttribute('data-material').toLowerCase();
                const productColor = product.getAttribute('data-color').toLowerCase();
                const productDiscount = parseFloat(product.getAttribute('data-discount'));
                const productRating = parseFloat(product.getAttribute('data-rating'));
                const isNew = product.getAttribute('data-new') === '1';
                const isBestseller = product.getAttribute('data-is-bestseller') === '1';
                // Check if product matches all filters
                let isVisible = true;
                // Price filter
                isVisible = isVisible && (productPrice >= minPrice && productPrice <= maxPrice);
                // Stock filters
                if (inStockOnly) {
                    isVisible = isVisible && productStock > 0; }
                if (excludeLowStock) {
                    isVisible = isVisible && productStock > 10;}
                // Material filter
                if (selectedMaterials.length > 0) {
                    isVisible = isVisible && selectedMaterials.includes(productMaterial); }
                // Color filter
                if (selectedColors.length > 0) {
                    isVisible = isVisible && selectedColors.includes(productColor); }
                // Discount filter
                if (selectedDiscounts.length > 0) {
                    isVisible = isVisible && selectedDiscounts.some(discount => productDiscount >= discount); }
                // Rating filter
                if (selectedRatings.length > 0) {
                    isVisible = isVisible && selectedRatings.some(rating => productRating >= rating); }
                // New arrivals filter
                if (newArrivals) {
                    isVisible = isVisible && isNew; }
                // Bestsellers filter
                if (bestsellers) {
                    isVisible = isVisible && isBestseller;}
                // Show/hide product
                if (isVisible) {
                    product.style.display = 'block';
                    visibleCount++;
                } else {
                    product.style.display = 'none'; } });
            // Update search count display
            document.getElementById('search-count').textContent =
                visibleCount === 0 ? 'No products match your filters' : `Showing ${visibleCount} products`;
            // Show/hide no results message
            document.getElementById('no-results').style.display = 
                visibleCount === 0 ? 'block' : 'none';
            // Sorting logic
            const productList = document.querySelector('.product-list');
            const productArray = Array.from(products).filter(product => product.style.display !== 'none');
            switch (sortBy) {
                case 'highrate':
                    productArray.sort((a, b) => {
                        return parseFloat(b.getAttribute('data-price')) - parseFloat(a.getAttribute('data-price'));});
                    break;
                case 'lowrate':
                    productArray.sort((a, b) => {
                        return parseFloat(a.getAttribute('data-price')) - parseFloat(b.getAttribute('data-price'));});
                    break;
                case 'bestsell':
                    productArray.sort((a, b) => {
                        return parseInt(b.getAttribute('data-bestseller')) - parseInt(a.getAttribute('data-bestseller'));});
                    break;
                case 'newarrivals':
                    productArray.sort((a, b) => {
                        return a.getAttribute('data-new') === '1' ? -1 : 1; });
                    break; }
            // Reorder products in the DOM
            productArray.forEach(product => {
                productList.appendChild(product);
            }); }
        function clearAllFilters() {
            // Reset price range
            const priceMinSlider = document.getElementById('price-min-slider');
            const priceMaxSlider = document.getElementById('price-max-slider');
            const priceMinInput = document.getElementById('min-price');
            const priceMaxInput = document.getElementById('max-price');
            const priceMinLabel = document.getElementById('price-min-label');
            const priceMaxLabel = document.getElementById('price-max-label');
            priceMinSlider.value = priceMinSlider.min;
            priceMaxSlider.value = priceMaxSlider.max;
            priceMinInput.value = priceMinSlider.min;
            priceMaxInput.value = priceMaxSlider.max;
            priceMinLabel.textContent = '₹' + priceMinSlider.min;
            priceMaxLabel.textContent = '₹' + priceMaxSlider.max;
            // Uncheck all checkboxes
            document.querySelectorAll('.filter-section input[type="checkbox"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            // Update the slider range
            const min = parseInt(priceMinSlider.min);
            const max = parseInt(priceMaxSlider.max);
            const range = document.querySelector('.slider-range');
            range.style.left = '0%';
            range.style.width = '100%';
            // Update filters and refresh products
            updateActiveFilters();
            filterProducts();}       
        // Apply filters (same as filterProducts but with this alias)
        function applyFilters() {
            filterProducts();}       
        // Sort products
        function sortProducts() {
            filterProducts();}  
        // Debounce function to prevent excessive filtering on slider movement
        function debounce(func, wait) {
            let timeout;
            return function () {
                const context = this;
                const args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    func.apply(context, args);
                }, wait);  };}
        // Wishlist functionality
        function toggleWishlist(element) {
            <?php if (!$is_logged_in) { ?>
                window.location.href = 'login.php';
                return; <?php } ?>
            const productId = element.getAttribute('data-product-id');
            fetch('toggle_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        element.classList.toggle('active');
                        // Show success message
                        const successMessage = document.getElementById('success-message');
                        successMessage.textContent = data.message;
                        successMessage.classList.add('show');
                        // Hide after 3 seconds
                        setTimeout(function () {
                            successMessage.classList.remove('show');
                        }, 3000); }})
                .catch(error => {
                    console.error('Error:', error); }); }
        // Add to cart functionality
        function addToCart(buttonElement) {
            var productId = buttonElement.getAttribute('data-product-id');
            var productName = buttonElement.getAttribute('data-product-name');
            var price = buttonElement.getAttribute('data-price');
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'add_to_cart.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function () {
                if (xhr.status == 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response.status === 'success') {
                        // Show success message
                        const successMessage = document.getElementById('success-message');
                        successMessage.textContent = response.message;
                        successMessage.classList.add('show');
                        // Hide after 3 seconds
                        setTimeout(function () {
                            successMessage.classList.remove('show');
                        }, 3000);}}};
            xhr.send('product_id=' + productId + '&product_name=' + encodeURIComponent(productName) + '&price=' + price); }
        // Buy now functionality
        function buyNow(buttonElement) {
            var productId = buttonElement.getAttribute('data-product-id');
            var productName = buttonElement.getAttribute('data-product-name');
            var price = buttonElement.getAttribute('data-price');
            var xhr = new XMLHttpRequest();
            xhr.open('POST', 'add_to_cart.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function () {
                if (xhr.status == 200) {
                    var response = JSON.parse(xhr.responseText);
                    if (response.status === 'success') {
                        // First deselect all cart items
                        var deselectXhr = new XMLHttpRequest();
                        deselectXhr.open('POST', 'deselect_cart_items.php', true);
                        deselectXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                        deselectXhr.onload = function () {
                            // Then select only the current product
                            var selectXhr = new XMLHttpRequest();
                            selectXhr.open('POST', 'select_cart_item.php', true);
                            selectXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                            selectXhr.onload = function () {
                                // Redirect to checkout page after adding to cart
                                window.location.href = 'checkout.php';  };
                            selectXhr.send('product_id=' + productId);  };
                        deselectXhr.send(); }}};
            xhr.send('product_id=' + productId + '&product_name=' + encodeURIComponent(productName) + '&price=' + price + '&buy_now=1'); }
        // Notify Me functionality
        function notifyMe(buttonElement) {
            var productId = buttonElement.getAttribute('data-product-id');
            // Check if user is logged in via JavaScript
            if (<?php echo $is_logged_in ? 'true' : 'false'; ?>) {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', 'register_notification.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onload = function() {
                    if (xhr.status == 200) {
                        try {
                            var response = JSON.parse(xhr.responseText);
                            if (response.status === 'success') {
                                buttonElement.textContent = 'Notification Set';
                                buttonElement.classList.add('notification-set');
                                buttonElement.onclick = null; // Disable further clicks
                                // Show success message
                                const successMessage = document.getElementById('success-message');
                                successMessage.textContent = response.message;
                                successMessage.classList.add('show');
                                // Hide after 3 seconds
                                setTimeout(function () {
                                    successMessage.classList.remove('show');
                                }, 3000);
                            } else {
                                // Show error message
                                const successMessage = document.getElementById('success-message');
                                successMessage.textContent = response.message || 'Could not set notification.';
                                successMessage.classList.add('show');
                                setTimeout(function () {
                                    successMessage.classList.remove('show');
                                }, 3000); }
                        } catch (e) {
                            // Show error message
                            const successMessage = document.getElementById('success-message');
                            successMessage.textContent = 'Error processing response.';
                            successMessage.classList.add('show');
                            setTimeout(function () {
                                successMessage.classList.remove('show');
                            }, 3000);}
                    } else {
                        // Show error message
                        const successMessage = document.getElementById('success-message');
                        successMessage.textContent = 'Request failed. Please try again.';
                        successMessage.classList.add('show');
                        setTimeout(function () {
                            successMessage.classList.remove('show');
                        }, 3000); } };
                xhr.onerror = function() {
                    // Show error message
                    const successMessage = document.getElementById('success-message');
                    successMessage.textContent = 'Network error. Please try again.';
                    successMessage.classList.add('show');
                    setTimeout(function () {
                        successMessage.classList.remove('show');
                    }, 3000);};
                xhr.send('product_id=' + productId);
            } else {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);} }
    </script>
    <?php include 'footer.php' ?>
</body>
</html>