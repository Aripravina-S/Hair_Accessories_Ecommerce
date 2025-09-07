<?php
include 'db.php';
include 'navbar.php';
// Get search query from URL
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
if (empty($search_query)) {
    // Redirect to home page if no search query
    header('Location: index.php');
    exit;
}

// Get products that match the search query
$products = [];
if (!empty($search_query)) {
    $search_param = "%$search_query%";
    // Main query to get products
    $sql = "SELECT p.*, 
            COALESCE(SUM(s.quantity), 0) as total_sales,
            AVG(pr.rating) as avg_rating,
            COUNT(pr.review_id) as review_count,
            i.price_dis, i.dis_type, i.quantity
            FROM add_product p
            LEFT JOIN sales s ON p.product_id = s.product_id
            LEFT JOIN product_reviews pr ON p.product_id = pr.product_id
            LEFT JOIN inventory i ON p.product_id = i.product_id
            WHERE p.product_name LIKE ? OR p.description LIKE ?
            GROUP BY p.product_id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        // Calculate price after discount
        $price_after_discount = $row['price_mrp'];
        if ($row['price_dis'] > 0) {
            if ($row['dis_type'] == 'fixed') {
                $price_after_discount -= $row['price_dis'];
            } elseif ($row['dis_type'] == 'percentage') {
                $price_after_discount -= ($row['price_mrp'] * ($row['price_dis'] / 100));
            }}
        $row['price_after_discount'] = $price_after_discount;
        $products[] = $row;
    }
}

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
$material_sql = "SELECT DISTINCT material FROM add_product 
                WHERE (product_name LIKE ? OR description LIKE ?) 
                AND material IS NOT NULL AND material != ''";
$material_stmt = $conn->prepare($material_sql);
$search_param = "%$search_query%";
$material_stmt->bind_param("ss", $search_param, $search_param);
$material_stmt->execute();
$material_result = $material_stmt->get_result();
$materials = [];
while ($row = $material_result->fetch_assoc()) {
    if (!empty($row['material'])) {
        $materials[] = $row['material'];
    }
}

// Get min and max price for filter
$price_sql = "SELECT MIN(final_price) as min_price, MAX(final_price) as max_price FROM 
              (SELECT 
                  CASE 
                      WHEN i.dis_type = 'fixed' THEN p.price_mrp - i.price_dis
                      WHEN i.dis_type = 'percentage' THEN p.price_mrp - (p.price_mrp * (i.price_dis / 100))
                      ELSE p.price_mrp
                  END as final_price
               FROM add_product p
               LEFT JOIN inventory i ON p.product_id = i.product_id
               WHERE (p.product_name LIKE ? OR p.description LIKE ?)) as price_data";
$price_stmt = $conn->prepare($price_sql);
$price_stmt->bind_param("ss", $search_param, $search_param);
$price_stmt->execute();
$price_result = $price_stmt->get_result();
$price_range = $price_result->fetch_assoc();
$min_price = floor($price_range['min_price'] ?? 0);
$max_price = ceil($price_range['max_price'] ?? 1000);

// Get unique colors for filter
$color_sql = "SELECT DISTINCT color FROM add_product 
             WHERE (product_name LIKE ? OR description LIKE ?) 
             AND color IS NOT NULL AND color != ''";
$color_stmt = $conn->prepare($color_sql);
$color_stmt->bind_param("ss", $search_param, $search_param);
$color_stmt->execute();
$color_result = $color_stmt->get_result();
$colors = [];
while ($row = $color_result->fetch_assoc()) {
    if (!empty($row['color'])) {
        $colors[] = $row['color'];
    }
}

$color_mapping = [
    'Pale Blue' => '#ADD8E6','White' => '#ffffff','Black' => '#000000','Gold' => '#ffd700','silver' => '#c0c0c0','Sliver' => '#c0c0c0','Multicolor' => 'linear-gradient(45deg, #ff0000, #ff9900, #ffff00, #33cc33, #3399ff, #cc66ff)',
    'Nude' => '#f3d5b5','Blue' => '#0000ff','Red' => '#ff0000', 'Green' => '#008000', 'Yellow' => '#ffff00', 'Pink' => '#ffc0cb', 'Purple' => '#800080', 'Orange' => '#ffa500','Brown' => '#a52a2a',
    'Gray' => '#808080','Grey' => '#808080','Beige' => '#f5f5dc','Maroon' => '#800000','Teal' => '#008080','Navy' => '#000080','Lavender' => '#e6e6fa','Turquoise' => '#40e0d0','Violet' => '#ee82ee',
    'Indigo' => '#4b0082','Magenta' => '#ff00ff','Cyan' => '#00ffff','Olive' => '#808000','Coral' => '#ff7f50','Salmon' => '#fa8072','Sky Blue' => '#87ceeb','Lime' => '#00ff00','Peach' => '#ffdab9',
    'Mint' => '#98ff98','Rose' => '#ff007f','Amber' => '#ffbf00','Ruby' => '#e0115f','Emerald' => '#50c878','Sapphire' => '#0f52ba','Topaz' => '#ffc87c','Pearl' => '#eae0c8','Bronze' => '#cd7f32','Copper' => '#b87333',
    'Platinum' => '#e5e4e2','Charcoal' => '#36454f','Ivory' => '#fffff0','Cream' => '#fffdd0','Eggshell' => '#f0ead6','Khaki' => '#f0e68c','Denim' => '#1560bd','Champagne' => '#f7e7ce','Burgundy' => '#800020','Mustard' => '#ffdb58',
    'Rust' => '#b7410e','Taupe' => '#483c32','Mauve' => '#e0b0ff','Fuchsia' => '#ff00ff','Aqua' => '#00ffff','Azure' => '#007fff','Cerulean' => '#007ba7','Cobalt' => '#0047ab','Lilac' => '#c8a2c8',
    'Periwinkle' => '#ccccff','Sepia' => '#704214','Slate' => '#708090','Steel' => '#4682b4','Tangerine' => '#f28500','Tomato' => '#ff6347','Ultramarine' => '#3f00ff','Vermilion' => '#e34234','Wheat' => '#f5deb3',
    'Zinnwaldite' => '#ebc2af', 'Gold' => '#FFD700', 'Rose Gold' => '#F4BCBC', 'Blush'=>'#F3D1C8','Pale Pink' => '#fadadd '
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="in.css">
    <link rel="stylesheet" href="category.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Search Results for "<?php echo htmlspecialchars($search_query); ?>" - Online Hair Accessories Shop</title>
    <style>
        .search-results-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .search-results-header h1 {
            color: #6a1b9a;
            font-size: 2.2rem;
            margin-bottom: 10px;
        }
        .search-results-header p {
            color: #666;
            font-size: 1.1rem;
        }
        .search-results-count {
            font-weight: bold;
            color: #6a1b9a;
        }
        .no-search-results {
            text-align: center;
            padding: 50px;
            font-size: 1.2rem;
            color: #666;
        }
        .no-search-results i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 20px;
            display: block;
        }
        .search-suggestions {
            margin-top: 30px;
            text-align: center;
        }
        .search-suggestions h3 {
            color: #6a1b9a;
            margin-bottom: 15px;
        }
        .suggestion-tags {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }
        .suggestion-tag {
            background-color: #f3e5f5;
            color: #6a1b9a;
            padding: 8px 15px;
            border-radius: 20px;
            text-decoration: none;
            transition: all 0.3s ease;
        }       
        .suggestion-tag:hover {
            background-color: #6a1b9a;
            color: white;
        }
        /* Wishlist icon styles */
        .wishlist-icon {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 20px;
            color: #ccc;
            cursor: pointer;
            z-index: 10;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 50%;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .wishlist-icon:hover {
            color: #ff6b6b;
        }
        .wishlist-icon.active {
            color: #ff6b6b;
        }
        .wishlist-icon i {
            pointer-events: none;
        }
        /* Success message styles */
        .success-message {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #4CAF50;
            color: white;
            border-radius: 50px !important;
            padding: 15px 25px;
            border-radius: 4px;
            z-index: 1000;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            opacity: 0;
            transition: opacity 0.5s ease;
        }
        .success-message.show {
            opacity: 1;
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
                        <!-- Active filters will be displayed here dynamically -->
                    </div> 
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
                                            max="<?php echo $max_price; ?>" value="<?php echo $min_price; ?>" class="min-range">
                                        <input type="range" id="price-max-slider" min="<?php echo $min_price; ?>" 
                                            max="<?php echo $max_price; ?>" value="<?php echo $max_price; ?>" class="max-range">
                                        <div class="slider-track"></div>
                                        <div class="slider-range"></div>
                                    </div> </div>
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
                                    </div></div></div></div></div> 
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
                                </label> </div></div></div>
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
                                </label> </div></div></div>    
                    <!-- Availability Filter -->
                    <div class="filter-section stock-filter">
                        <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                            <span>Availability</span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="filter-section-content collapsed">
                            <label class="custom-toggle">
                                <input type="checkbox" id="in-stock-only">
                                <span class="toggle-slider"></span>
                                <span class="toggle-label">In Stock Only</span>
                            </label>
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
                                            <?php echo htmlspecialchars($material); ?>
                                        </label>
                                    <?php endforeach; ?> </div></div></div> <?php endif; ?>
                    <!-- Color Filter -->
                    <?php if (!empty($colors)): ?>
                        <div class="filter-section">
                            <div class="filter-section-title collapsed" onclick="toggleFilterSubSection(this)">
                                <span>Colors</span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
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
                                        </label>
                                    <?php endforeach; ?></div> </div></div><?php endif; ?>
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
                                    <span>New Arrivals</span>
                                </label>
                                <label class="feature-option">
                                    <input type="checkbox" id="bestsellers">
                                    <span class="feature-icon"><i class="fas fa-fire"></i></span>
                                    <span>Bestsellers</span>
                                </label></div> </div></div> 
                    <!-- Apply Filters Button -->
                    <button class="apply-filter-btn" onclick="applyFilters()">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button></div></div></div>
        <!-- Main Content Area (Right Side) -->
        <div class="main-content">
            <div class="container">
                <div class="search-results-header">
                    <h1>Search Results for "<?php echo htmlspecialchars($search_query); ?>"</h1>
                    <p>Found <span class="search-results-count"><?php echo count($products); ?></span> matching products</p>
                </div>
                <?php if (empty($products)): ?>
                    <div class="no-search-results">
                        <i class="fas fa-search"></i>
                        <h2>No products found for "<?php echo htmlspecialchars($search_query); ?>"</h2>
                        <p>Try adjusting your search or check out these suggestions:</p>
                        <div class="search-suggestions">
                            <h3>Popular Searches</h3>
                            <div class="suggestion-tags">
                                <a href="search-results.php?q=hair+clips" class="suggestion-tag">Hair Clips</a>
                                <a href="search-results.php?q=headbands" class="suggestion-tag">Headbands</a>
                                <a href="search-results.php?q=scrunchies" class="suggestion-tag">Scrunchies</a>
                                <a href="search-results.php?q=barrettes" class="suggestion-tag">Barrettes</a>
                                <a href="search-results.php?q=hair+pins" class="suggestion-tag">Hair Pins</a>
                            </div>  </div>  </div>
                <?php else: ?>
                    <div class="control-panel">
                        <div class="control-item">
                            <label for="sort-filter">Sort by:</label>
                            <select id="sort-filter" onchange="sortProducts()">
                                <option value="bestsell">Best Selling</option>
                                <option value="highrate">High to Low Price</option>
                                <option value="lowrate">Low to High Price</option>
                                <option value="newarrivals">New Arrivals</option>
                            </select></div></div>                 
                    <div class="product-list">
                        <?php foreach ($products as $product): 
                            $is_in_wishlist = $is_logged_in ? checkWishlist($product['product_id'], $_SESSION['user_id']) : false;
                            $product_link = 'product-details.php?product_id=' . htmlspecialchars($product['product_id']);
                            $has_hover_image = !empty($product['image_hover']);
                            
                            // Define if product is new (added within last 10 days)
                            $isNew = false;
                            if (!empty($product['date_added'])) {
                                $addedDate = strtotime($product['date_added']);
                                $isNew = ($addedDate > strtotime('-10 days'));
                            }
                            // Define if product is a bestseller
                            $isBestseller = false;
                            if (!empty($product['total_sales'])) {
                                $isBestseller = ($product['total_sales'] > 10);
                            }
                            // Calculate discount percentage for data attribute
                            $discountPercent = 0;
                            if ($product['price_dis'] > 0 && $product['dis_type'] == 'percentage') {
                                $discountPercent = $product['price_dis'];
                            } elseif ($product['price_dis'] > 0 && $product['dis_type'] == 'fixed') {
                                $discountPercent = round(($product['price_dis'] / $product['price_mrp']) * 100);}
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
                                <!-- Wishlist Icon -->
                                <div class="wishlist-icon <?php echo $is_in_wishlist ? 'active' : ''; ?>"
                                    data-product-id="<?php echo $product['product_id']; ?>" 
                                    onclick="toggleWishlist(this)">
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
                                    <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                                </a>
                                <p>
                                    <?php if ($product['price_after_discount'] < $product['price_mrp']) { ?>
                                        <span class="old-price">₹<?php echo htmlspecialchars($product['price_mrp']); ?></span>
                                    <?php } ?>
                                    Price: ₹<span style="color: green;"><?php echo htmlspecialchars($product['price_after_discount']); ?></span>
                                    <?php if ($product['price_dis'] > 0) {
                                        echo $product['dis_type'] == 'fixed' ?
                                            '<span class="discount">₹' . htmlspecialchars($product['price_dis']) . ' OFF</span>' :
                                            '<span class="discount">' . htmlspecialchars($product['price_dis']) . '% OFF</span>';
                                    } ?></p>  
                                <!-- Star Rating -->
                                <?php if ($product['avg_rating'] > 0): ?>
                                    <div class="product-rating">
                                        <div class="stars">
                                            <?php
                                            $full_stars = floor($product['avg_rating']);
                                            $half_star = ($product['avg_rating'] - $full_stars) >= 0.5;
                                            $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);  
                                            for ($i = 0; $i < $full_stars; $i++) {
                                                echo '<i class="fas fa-star"></i>'; }
                                            if ($half_star) {
                                                echo '<i class="fas fa-star-half-alt"></i>';}
                                            for ($i = 0; $i < $empty_stars; $i++) {
                                                echo '<i class="far fa-star"></i>';}
                                            ?>  </div>
                                        <span class="rating-count">(<?php echo $product['review_count']; ?>)</span></div><?php endif; ?>   
                                <p>
                                    <?php if ($product['quantity'] > 10) { ?>
                                        <span class="stock-status" style="color: green;">In stock</span>
                                    <?php } elseif ($product['quantity'] > 0) { ?>
                                        <span class="stock-status onlyleft" style="color: orangered;">*Only <?php echo $product['quantity']; ?> left</span>
                                    <?php } else { ?>
                                        <span class="stock-status out-of-stock" style="color: red">Out of stock</span>
                                    <?php } ?>
                                </p>
                                <?php if ($product['quantity'] > 0) { ?>
                                    <div class="buttons-container">
                                        <button class="add-to-cart-btn" 
                                            data-product-id="<?php echo $product['product_id']; ?>"
                                            data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                            data-price="<?php echo $product['price_after_discount']; ?>"
                                            onclick="addToCart(this)">
                                            <i class="fas fa-shopping-cart"></i> Add to Cart
                                        </button>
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
                                        </button></div><?php } ?> </div>
                        <?php endforeach; ?> </div>
                <?php endif; ?> </div></div></div>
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
                            material.style.display = 'none';} }); });}
            // Add event listeners to all filter inputs
            document.querySelectorAll('.filter-section input').forEach(input => {
                input.addEventListener('change', updateActiveFilters);
            });      
            // Initialize active filters
            updateActiveFilters();
            filterProducts();   
            // Close all filter sections except price range by default
            document.querySelectorAll('.filter-section-content').forEach(section => {
                if (!section.closest('.filter-section').querySelector('.filter-section-title').textContent.includes('Price Range')) {
                    section.classList.add('collapsed');
                    section.closest('.filter-section').querySelector('.filter-section-title').classList.add('collapsed'); }});});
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
                    minSlider.value = minVal;
                }
                minInput.value = minVal;
                minLabel.textContent = '₹' + minVal;
                updateSliderRange();
                debounce(filterProducts, 300)();
            });
            // Max slider event
            maxSlider.addEventListener('input', function () {
                let minVal = parseInt(minSlider.value);
                let maxVal = parseInt(maxSlider.value);
                
                if (maxVal < minVal + 10) {
                    maxVal = minVal + 10;
                    maxSlider.value = maxVal;
                }
                maxInput.value = maxVal;
                maxLabel.textContent = '₹' + maxVal;
                updateSliderRange();
                debounce(filterProducts, 300)();
            });
            // Min input event
            minInput.addEventListener('input', function () {
                let val = parseInt(this.value);
                if (isNaN(val)) val = min;
                if (val < min) val = min;
                if (val > parseInt(maxInput.value) - 10) val = parseInt(maxInput.value) - 10;
                
                minSlider.value = val;
                minLabel.textContent = '₹' + val;
                updateSliderRange();
                filterProducts();});
            // Max input event
            maxInput.addEventListener('input', function () {
                let val = parseInt(this.value);
                if (isNaN(val)) val = max;
                if (val > max) val = max;
                if (val < parseInt(minInput.value) + 10) val = parseInt(minInput.value) + 10;
                maxSlider.value = val;
                maxLabel.textContent = '₹' + val;
                updateSliderRange();
                filterProducts();});
            // Update the visual range on the slider
            function updateSliderRange() {
                const percent1 = ((minSlider.value - min) / (max - min)) * 100;
                const percent2 = ((maxSlider.value - min) / (max - min)) * 100;
                range.style.left = percent1 + '%';
                range.style.width = (percent2 - percent1) + '%';}}
        // Toggle filter subsections
        function toggleFilterSubSection(titleElement) {
            const content = titleElement.nextElementSibling;
            titleElement.classList.toggle('collapsed');
            content.classList.toggle('collapsed');
        }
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
                    filterProducts(); });}
            // Add discount filter tags
            document.querySelectorAll('.discount-filter:checked').forEach(checkbox => {
                addFilterTag(checkbox.value + '% Discount or more', function () {
                    checkbox.checked = false;
                    filterProducts(); });});
            // Add rating filter tags
            document.querySelectorAll('.rating-filter:checked').forEach(checkbox => {
                addFilterTag(checkbox.value + ' stars & above', function () {
                    checkbox.checked = false;
                    filterProducts(); });});
            // Add availability filter tags
            if (document.getElementById('in-stock-only').checked) {
                addFilterTag('In Stock Only', function () {
                    document.getElementById('in-stock-only').checked = false;
                    filterProducts();});}
            if (document.getElementById('exclude-low-stock').checked) {
                addFilterTag('Exclude Low Stock', function () {
                    document.getElementById('exclude-low-stock').checked = false;
                    filterProducts();});}
            // Add material filter tags
            document.querySelectorAll('.material-filter:checked').forEach(checkbox => {
                addFilterTag('Material: ' + checkbox.value, function () {
                    checkbox.checked = false;
                    filterProducts();}); });
            // Add color filter tags
            document.querySelectorAll('.color-filter:checked').forEach(checkbox => {
                addFilterTag('Color: ' + checkbox.value, function () {
                    checkbox.checked = false;
                    filterProducts(); }); });
            // Add special features tags
            if (document.getElementById('new-arrivals').checked) {
                addFilterTag('New Arrivals', function () {
                    document.getElementById('new-arrivals').checked = false;
                    filterProducts();});}
            if (document.getElementById('bestsellers').checked) {
                addFilterTag('Bestsellers', function () {
                    document.getElementById('bestsellers').checked = false;
                    filterProducts(); });}
            // Show/hide active filters section
            activeFiltersContainer.style.display =
                activeFiltersContainer.childElementCount > 0 ? 'flex' : 'none';}
        // Add a filter tag to active filters
        function addFilterTag(text, removeCallback) {
            const activeFiltersContainer = document.getElementById('active-filters');
            const tag = document.createElement('div');
            tag.className = 'filter-tag';
            tag.innerHTML = text + '<i class="fas fa-times"></i>';
            
            tag.querySelector('i').addEventListener('click', function () {
                tag.remove();
                removeCallback();
                updateActiveFilters();
            });
            activeFiltersContainer.appendChild(tag);
        }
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
                selectedMaterials.push(input.value.toLowerCase());
            });
            // Get selected colors
            const selectedColors = [];
            document.querySelectorAll('.color-filter:checked').forEach(input => {
                selectedColors.push(input.value.toLowerCase());});
            // Get selected discount levels
            const selectedDiscounts = [];
            document.querySelectorAll('.discount-filter:checked').forEach(input => {
                selectedDiscounts.push(parseInt(input.value));});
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
                    isVisible = isVisible && productStock > 0;}
                if (excludeLowStock) {
                    isVisible = isVisible && productStock > 10;}
                // Material filter
                if (selectedMaterials.length > 0) {
                    isVisible = isVisible && selectedMaterials.includes(productMaterial);}
                // Color filter
                if (selectedColors.length > 0) {
                    isVisible = isVisible && selectedColors.includes(productColor);}
                // Discount filter
                if (selectedDiscounts.length > 0) {
                    isVisible = isVisible && selectedDiscounts.some(discount => productDiscount >= discount);}
                // Rating filter
                if (selectedRatings.length > 0) {
                    isVisible = isVisible && selectedRatings.some(rating => productRating >= rating);}
                // New arrivals filter
                if (newArrivals) {
                    isVisible = isVisible && isNew;}
                // Bestsellers filter
                if (bestsellers) {
                    isVisible = isVisible && isBestseller;}
                // Show/hide product
                if (isVisible) {
                    product.style.display = 'block';
                    visibleCount++;
                } else {
                    product.style.display = 'none';} });
            // Update search count display
            document.querySelector('.search-results-count').textContent = visibleCount;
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
                        return a.getAttribute('data-new') === '1' ? -1 : 1;});
                    break;}
            // Reorder products in the DOM
            productArray.forEach(product => {
                productList.appendChild(product);});}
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
            document.querySelectorAll('.filter-section input[type="checkbox"]').forEach(checkbox => {
                checkbox.checked = false;});
            const min = parseInt(priceMinSlider.min);
            const max = parseInt(priceMaxSlider.max);
            const range = document.querySelector('.slider-range');
            range.style.left = '0%';
            range.style.width = '100%';
            updateActiveFilters();
            filterProducts();}       
        function applyFilters() {
            filterProducts();}
        function sortProducts() {
            filterProducts();}
        function debounce(func, wait) {
            let timeout;
            return function () {
                const context = this;
                const args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    func.apply(context, args);
                }, wait);};}
        // Wishlist functionality
        function toggleWishlist(element) {
            <?php if (!$is_logged_in) { ?>
                window.location.href = 'login.php';
                return;
            <?php } ?>
            const productId = element.getAttribute('data-product-id');
            const isActive = element.classList.contains('active');
            
            // Optimistic UI update
            element.classList.toggle('active');
            
            fetch('update_wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&status=${isActive ? 'remove' : 'add'}`
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    // Revert the UI change if the request failed
                    element.classList.toggle('active');
                    
                    const successMessage = document.getElementById('success-message');
                    successMessage.textContent = data.message || 'Error updating wishlist';
                    successMessage.classList.add('show');
                    setTimeout(() => {
                        successMessage.classList.remove('show');
                    }, 3000);
                } else {
                    const successMessage = document.getElementById('success-message');
                    successMessage.textContent = isActive ? 'Removed from wishlist' : 'Added to wishlist';
                    successMessage.classList.add('show');
                    setTimeout(() => {
                        successMessage.classList.remove('show');
                    }, 3000);
                }
            })
            .catch(error => {
                // Revert the UI change if there was an error
                element.classList.toggle('active');
                
                const successMessage = document.getElementById('success-message');
                successMessage.textContent = 'Network error. Please try again.';
                successMessage.classList.add('show');
                setTimeout(() => {
                    successMessage.classList.remove('show');
                }, 3000);
                console.error('Error:', error);
            });
        }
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
                        const successMessage = document.getElementById('success-message');
                        successMessage.textContent = response.message;
                        successMessage.classList.add('show');
                        setTimeout(function () {
                            successMessage.classList.remove('show');
                        }, 3000);}}};
            xhr.send('product_id=' + productId + '&product_name=' + encodeURIComponent(productName) + '&price=' + price);}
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
                        var deselectXhr = new XMLHttpRequest();
                        deselectXhr.open('POST', 'deselect_cart_items.php', true);
                        deselectXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                        deselectXhr.onload = function () {
                            var selectXhr = new XMLHttpRequest();
                            selectXhr.open('POST', 'select_cart_item.php', true);
                            selectXhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                            selectXhr.onload = function () {
                                window.location.href = 'checkout.php';};
                            selectXhr.send('product_id=' + productId); };
                        deselectXhr.send();}}};
            xhr.send('product_id=' + productId + '&product_name=' + encodeURIComponent(productName) + '&price=' + price + '&buy_now=1');}
        function notifyMe(buttonElement) {
            var productId = buttonElement.getAttribute('data-product-id');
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
                                const successMessage = document.getElementById('success-message');
                                successMessage.textContent = response.message;
                                successMessage.classList.add('show');
                                    setTimeout(function () {
                                    successMessage.classList.remove('show');
                                }, 3000);
                            } else {
                                const successMessage = document.getElementById('success-message');
                                successMessage.textContent = response.message || 'Could not set notification.';
                                successMessage.classList.add('show');
                                setTimeout(function () {
                                    successMessage.classList.remove('show');
                                }, 3000);}
                        } catch (e) {
                            const successMessage = document.getElementById('success-message');
                            successMessage.textContent = 'Error processing response.';
                            successMessage.classList.add('show');
                            setTimeout(function () {
                                successMessage.classList.remove('show');
                            }, 3000);}
                    } else {
                        const successMessage = document.getElementById('success-message');
                        successMessage.textContent = 'Request failed. Please try again.';
                        successMessage.classList.add('show');
                        setTimeout(function () {
                            successMessage.classList.remove('show');
                        }, 3000);} };
                xhr.onerror = function() {
                    const successMessage = document.getElementById('success-message');
                    successMessage.textContent = 'Network error. Please try again.';
                    successMessage.classList.add('show');
                    setTimeout(function () {
                        successMessage.classList.remove('show');
                    }, 3000); };
                xhr.send('product_id=' + productId);
            } else {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname + window.location.search); }}
    </script>
    <?php include 'footer.php' ?>
</body>
</html>