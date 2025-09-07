<?php
include 'db.php';
include 'navbar.php';

// Function to check if product is in wishlist
function checkWishlist($product_id, $user_id)
{
    global $conn;
    $stmt = $conn->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ss", $user_id, $product_id);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

// Check if product_id is set in the URL
if (isset($_GET['product_id'])) {
    $product_id = $_GET['product_id'];
    // Prepare a query to fetch the details of the product
    $sql = "SELECT * FROM add_product WHERE product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    // Fetch product details
    $product = $result->fetch_assoc();
    // Fetch inventory and discount details
    $sql_inventory = "SELECT * FROM inventory WHERE product_id = ?";
    $stmt_inventory = $conn->prepare($sql_inventory);
    $stmt_inventory->bind_param("s", $product_id);
    $stmt_inventory->execute();
    $result_inventory = $stmt_inventory->get_result();
    $inventory = $result_inventory->fetch_assoc();

    // Get all categories for navigation or filtering
    $category_sql = "SELECT DISTINCT category FROM add_product";
    $category_result = $conn->query($category_sql);
    $categories = [];
    if ($category_result->num_rows > 0) {
        while ($row = $category_result->fetch_assoc()) {
            $categories[] = $row['category'];
        }
    }

    // Check if product is in user's wishlist
    $is_in_wishlist = false;
    if (isset($_SESSION['user_id'])) {
        $is_in_wishlist = checkWishlist($product_id, $_SESSION['user_id']);
    }

    // Get reviews for this product
    $reviews = [];
    $average_rating = 0;
    $user_review = null;
    $review_count = 0;

    $review_sql = "SELECT r.*, u.username FROM product_reviews r 
                  JOIN users u ON r.user_id = u.id 
                  WHERE r.product_id = ? 
                  ORDER BY r.created_at DESC";
    $review_stmt = $conn->prepare($review_sql);
    $review_stmt->bind_param("s", $product_id);
    $review_stmt->execute();
    $review_result = $review_stmt->get_result();

    if ($review_result->num_rows > 0) {
        while ($row = $review_result->fetch_assoc()) {
            $reviews[] = $row;
            $average_rating += $row['rating'];

            // Check if this is the current user's review
            if (isset($_SESSION['user_id']) && $row['user_id'] == $_SESSION['user_id']) {
                $user_review = $row;
            }
        }
        $review_count = count($reviews);
        $average_rating = round($average_rating / $review_count, 1);
    }

    // If no product found, show an error
    if (!$product) {
        echo "product not found!";
        exit;
    }
    // Get discount details from inventory
    $price_mrp = $product['price_mrp'];
    $discount_price = $price_mrp;

    // Check if inventory exists
    if ($inventory) {
        $dis_type = $inventory['dis_type'];
        $dis_value = $inventory['price_dis'];

        // Calculate discount based on dis_type
        if ($dis_type == 'fixed') {
            $discount_price = $price_mrp - $dis_value;
        } elseif ($dis_type == 'percentage') {
            $discount_price = $price_mrp - ($price_mrp * ($dis_value / 100));
        }
    } else {
        // Set default values if inventory record doesn't exist
        $inventory = ['quantity' => 0, 'dis_type' => '', 'price_dis' => 0];
        $dis_type = '';
        $dis_value = 0;
    }

    $category = $product['category'];  // Assuming the current product's category

    $sql_recommended = "SELECT * FROM add_product WHERE category = ? LIMIT 5";
    $stmt_recommended = $conn->prepare($sql_recommended);
    $stmt_recommended->bind_param("s", $category); // Correctly bind category as a string
    $stmt_recommended->execute();
    $result_recommended = $stmt_recommended->get_result();

    // Get recommended products for slider (same as cart.php)
    $recommend_sql = "SELECT p.*, i.dis_type, i.price_dis, i.quantity 
        FROM add_product p
        LEFT JOIN inventory i ON p.product_id = i.product_id
        WHERE p.category = ? AND p.product_id != ? LIMIT 12";
    $recommend_stmt = $conn->prepare($recommend_sql);
    $recommend_stmt->bind_param("ss", $category, $product_id);
    $recommend_stmt->execute();
    $recommend_result = $recommend_stmt->get_result();

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details - <?php echo htmlspecialchars($product['product_name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="product-details.css">
    <link rel="stylesheet" href="smoothproduct.css">
    <link rel="stylesheet" href="in.css">
    <style type="text/css">
        
        .slider-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            background-color: #6a1b9a !important;
            color: #ffff !important;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .slider-arrow i {
            color: #ffff !important;
        }

        /* Review Section Styles */
        .reviews-container {
            min-width: 1150px;
            margin: 30px auto;
            padding: 30px;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .reviews-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
            flex-wrap: wrap;
        }

        .average-rating {
            display: flex;
            align-items: center;
            margin-right: 15px;
        }

        .average-rating .stars {
            color: #f5b301;
            font-size: 24px;
            margin-right: 10px;
        }

        .average-rating .rating-text {
            font-size: 18px;
            font-weight: bold;
        }

        .review-count {
            color: #666;
            font-size: 14px;
            margin-right: auto;
        }

        .review-button-container {
            /* Added this container to hold the button at the bottom */
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
            text-align: left;
        }

        .review-button {
            padding: 10px 20px;
            background-color: #6a1b9a;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            white-space: nowrap;
        }

        .review-button:hover {
            background-color: #4a148c;
        }

        .reviews-list {
            margin-top: 20px;
        }

        .no-reviews {
            text-align: center;
            padding: 30px;
            color: #666;
        }

        .review-item {
            padding: 20px 0;
            border-bottom: 1px solid #eee;
        }

        .review-item:last-child {
            border-bottom: none;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .review-user {
            font-weight: bold;
        }

        .review-date {
            color: #666;
            font-size: 14px;
        }

        .review-stars {
            color: #f5b301;
            margin-bottom: 10px;
        }

        .review-comment {
            line-height: 1.6;
            color: #333;
        }

        /* Review Modal Styles */
        .review-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .modal-title {
            font-size: 20px;
            font-weight: bold;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }

        .rating-input {
            margin-bottom: 20px;
            text-align: center;
        }

        .rating-input .star-rating {
            direction: rtl;
            display: inline-block;
            font-size: 2rem;
        }

        .rating-input .star-rating input[type="radio"] {
            display: none;
        }

        .rating-input .star-rating label {
            color: #ccc;
            cursor: pointer;
            transition: color 0.2s;
        }

        .rating-input .star-rating input[type="radio"]:checked~label,
        .rating-input .star-rating label:hover,
        .rating-input .star-rating label:hover~label {
            color: #f5b301;
        }

        .comment-input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            min-height: 100px;
            margin-bottom: 20px;
            resize: vertical;
        }

        .submit-review {
            padding: 10px 20px;
            background-color: #6a1b9a;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
            width: 100%;
        }

        .submit-review:hover {
            background-color: #4a148c;
        }

        /* Out of stock overlay for recommendation items */
        .recommendation-item-img-container {
            position: relative;
        }
 
        .out-of-stock-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(219, 219, 219, 0.8);
            display: flex;
            align-items: center;
            opacity: 0.8;
            justify-content: center;
            color: #e63946;
            font-weight: bold;
            font-size: 16px;
            text-transform: uppercase;
            z-index: 2;
            border-radius: 8px;
        }

        @media (max-width: 768px) {
            .reviews-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .average-rating {
                margin-bottom: 10px;
            }

            .review-count {
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>
    <!-- product Detail Content -->
    <div class="product-detail-container col8">
        <a href="index.php" class="bbtn"><i class="fas fa-chevron-left"></i></a>
        <div class="wishlist-icon <?php echo $is_in_wishlist ? 'active' : ''; ?>"
            data-product-id="<?php echo $product['product_id']; ?>" onclick="toggleWishlist(this)">
            <i class="fas fa-heart"></i>
        </div>

        <div class="sp-wrap">
            <a href="<?php echo htmlspecialchars($product['image'] ?: 'default-image.jpg'); ?>">
                <img src="<?php echo htmlspecialchars($product['image'] ?: 'default-image.jpg'); ?>" alt="">
            </a>
        </div>

        <div class="product-info">
            <h2><?php echo htmlspecialchars($product['product_name']); ?></h2>
            <p><span>Brand:</span> <?php echo htmlspecialchars($product['brand']); ?></p>
            <!-- Price Section -->
            <p><span>Price:</span>
                <?php if ($inventory['quantity'] > 0): // If product is in stock, show discount ?>
                    <?php if ($discount_price < $price_mrp): ?>
                        <span style="text-decoration: line-through; color: #333;">₹<?php echo htmlspecialchars($price_mrp); ?></span>
                        <span style="color : green;"> ₹<?php echo htmlspecialchars($discount_price); ?></span>
                    <?php else: ?>
                        ₹<?php echo htmlspecialchars($price_mrp); ?>
                    <?php endif; ?>

                    <?php if ($dis_type == 'fixed' && $dis_value > 0): ?>
                        <span style="color: red; font-weight: bold;">₹<?php echo htmlspecialchars($dis_value); ?>/- OFF</span>
                    <?php elseif ($dis_type == 'percentage' && $dis_value > 0): ?>
                        <span style="color: red; font-weight: bold; background: #f8f4ff; border-radius: 25px; text-align: center;">
                            <?php echo htmlspecialchars($dis_value); ?>% OFF
                        </span>
                        <span style="font-size: 12px; color: green; font-weight: bold; margin-left: 5px;">
                            (Save: ₹<?php echo number_format($price_mrp - $discount_price, 2); ?>)
                        </span>
                    <?php endif; ?>

                <?php else: // If product is out of stock, show only original price ?>
                    ₹<?php echo htmlspecialchars($price_mrp); ?>
                <?php endif; ?>
            </p>
            <p><span>Product Type:</span> <?php echo htmlspecialchars($product['product_type']); ?></p>
              <!-- Stock Status -->
              <p><span>Stock Status:</span>
                <?php
                if ($inventory['quantity'] > 10) {
                    echo '<span class="stock-status in-stock">In stock</span>';
                } elseif ($inventory['quantity'] <= 10 && $inventory['quantity'] > 0) {
                    echo '<span class="stock-status only-left">' . '*Only ' . $inventory['quantity'] . ' left</span>';
                } else {
                    echo '<span class="stock-status out-of-stock">Out of stock</span>';
                    echo '<style>.action-buttons .btn { display: none; }</style>'; // Hide Add to Cart button if out of stock
                }
                ?>
            </p>

            <p><span>Description:</span> <?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
           
           
         
            <!-- Add to Cart Form -->
            <form id="addToCartForm" action="add_to_cart.php" method="POST">
                <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product['product_id']); ?>">
                <!-- Quantity Selection -->
                <div class="quantity">
                    <span>Quantity:</span>
                    <input type="number" min="1" name="quantity" value="1" <?php echo ($inventory['quantity'] == 0) ? 'disabled' : ''; ?> required>
                </div>

                <div class="action-buttons">
                    <button type="submit" class="btn">
                        <?php echo isset($is_logged_in) && $is_logged_in ? 'Add to Cart' : ' Add to Cart'; ?>
                    </button>
                </div>
            </form>
            <!-- Success Message -->
            <div id="successMessage" style="display: none; color: white; padding: 10px;"></div>

        </div>
    </div>

    <!-- Reviews Section -->
    <div class="reviews-container">
        <div class="reviews-header">
            <div class="average-rating">
                <div class="stars">
                    <?php
                    $full_stars = floor($average_rating);
                    $half_star = ($average_rating - $full_stars) >= 0.5;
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
                <div class="rating-text"><?php echo number_format($average_rating, 1); ?> out of 5</div>
            </div>
            <div class="review-count"><?php echo $review_count; ?> review<?php echo $review_count != 1 ? 's' : ''; ?>
            </div>
            <!-- Review button removed from here -->
        </div>

        <?php if ($review_count > 0): ?>
            <div class="reviews-list">
                <?php foreach ($reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div class="review-user"><?php echo htmlspecialchars($review['username']); ?></div>
                            <div class="review-date"><?php echo date('F j, Y', strtotime($review['created_at'])); ?></div>
                        </div>
                        <div class="review-stars">
                            <?php
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $review['rating']) {
                                    echo '<i class="fas fa-star"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                        <div class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-reviews">
                <p>No reviews yet. Be the first to review this product!</p>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <p><a href="login.php">Login</a> to write a review</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Review button container added at bottom -->
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="review-button-container">
                <button class="review-button" id="reviewButton">
                    <?php echo $user_review ? 'Update Your Review' : 'Write a Review'; ?>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Review Modal -->
    <div class="review-modal" id="reviewModal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title"><?php echo $user_review ? 'Update Your Review' : 'Write a Review'; ?></div>
                <button class="close-modal">&times;</button>
            </div>
            <form id="reviewForm">
                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                <div class="rating-input">
                    <div class="star-rating">
                        <input type="radio" id="star5" name="rating" value="5" <?php echo ($user_review && $user_review['rating'] == 5) ? 'checked' : ''; ?>>
                        <label for="star5" title="5 stars"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star4" name="rating" value="4" <?php echo ($user_review && $user_review['rating'] == 4) ? 'checked' : ''; ?>>
                        <label for="star4" title="4 stars"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star3" name="rating" value="3" <?php echo ($user_review && $user_review['rating'] == 3) ? 'checked' : ''; ?>>
                        <label for="star3" title="3 stars"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star2" name="rating" value="2" <?php echo ($user_review && $user_review['rating'] == 2) ? 'checked' : ''; ?>>
                        <label for="star2" title="2 stars"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star1" name="rating" value="1" <?php echo ($user_review && $user_review['rating'] == 1) ? 'checked' : ''; ?>>
                        <label for="star1" title="1 star"><i class="fas fa-star"></i></label>
                    </div>
                </div>
                <textarea class="comment-input" name="comment"
                    placeholder="Share your thoughts about this product..."><?php echo $user_review ? htmlspecialchars($user_review['comment']) : ''; ?></textarea>
                <button type="submit"
                    class="submit-review"><?php echo $user_review ? 'Update Review' : 'Submit Review'; ?></button>
            </form>
        </div>
    </div>

    <!-- Recommendation Slider -->
    <?php if ($recommend_result->num_rows > 0): ?>
        <div class="recommendations-slider-container">
            <div class="recommendations-slider">
                <h2>You Might Also Like</h2>
                <div class="slider-arrow left" onclick="slideRecommendations(-1)"><i class="fas fa-chevron-left"></i></div>
                <div class="slider-arrow right" onclick="slideRecommendations(1)"><i class="fas fa-chevron-right"></i></div>
                <div class="recommendations-slider-content" id="recommendationsSlider">
                    <?php while ($recommend_item = $recommend_result->fetch_assoc()):
                        $price_mrp = $recommend_item['price_mrp'];
                        $dis_type = $recommend_item['dis_type'];
                        $price_dis = $recommend_item['price_dis'];
                        $quantity_in_stock = $recommend_item['quantity'] ?? 0;

                        if ($dis_type === 'percentage') {
                            $after_discount = $price_mrp - ($price_mrp * $price_dis / 100);
                        } elseif ($dis_type === 'fixed') {
                            $after_discount = $price_mrp - $price_dis;
                        } else {
                            $after_discount = $price_mrp;
                        }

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
                            $disabled = "";
                        }
                        ?>
                        <div class="recommendations-slider-item">
                            <a href="product-details.php?product_id=<?php echo $recommend_item['product_id']; ?>"
                                class="recommendation-item">
                                <div class="recommendation-item-img-container">
                                    <img src="<?php echo htmlspecialchars($recommend_item['image']); ?>" class="main-image"
                                        alt="<?php echo htmlspecialchars($recommend_item['product_name']); ?>">
                                    <img src="<?php echo !empty($recommend_item['image_hover']) ? htmlspecialchars($recommend_item['image_hover']) : htmlspecialchars($recommend_item['image']); ?>"
                                        class="hover-image"
                                        alt="<?php echo htmlspecialchars($recommend_item['product_name']); ?>">
                                    <?php if ($quantity_in_stock <= 0): ?>
                                        <div class="out-of-stock-overlay">OUT OF STOCK</div>
                                    <?php endif; ?>
                                </div>
                                <div class="recommendation-item-content">
                                    <h3><?php echo htmlspecialchars($recommend_item['product_name']); ?></h3>
                                    <div class="rprice-container">
                                        <?php if ($price_dis > 0): ?>
                                            <span class="original-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                            <span class="discounted-price">₹<?php echo number_format($after_discount, 2); ?></span>
                                            <span
                                                class="discount-info"><?php echo ($dis_type === 'percentage' ? $price_dis . '% OFF' : '₹' . number_format($price_dis, 2) . ' OFF'); ?></span>
                                        <?php else: ?>
                                            <span class="current-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="stock-message <?php echo $stock_class; ?>"><?php echo $stock_message; ?></p>
                                    <button
                                        onclick="event.preventDefault(); addToCart('<?php echo $recommend_item['product_id']; ?>');"
                                        class="add-to-cart" <?php echo $disabled; ?>>
                                        <i class="fas fa-shopping-cart"></i>
                                        <?php echo ($quantity_in_stock == 0 ? 'Out of Stock' : 'Add to Cart'); ?>
                                    </button>
                                </div>
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script type="text/javascript" src="js/jquery-2.1.3.min.js"></script>
    <script type="text/javascript" src="js/smoothproducts.min.js"></script>

    <script>
        $(window).load(function () {
            $('.sp-wrap').smoothproducts();
        });

        document.getElementById("addToCartForm").addEventListener("submit", function (event) {
            event.preventDefault();  // Prevent default form submission

            var formData = new FormData(this);
            var xhr = new XMLHttpRequest();
            xhr.open("POST", "add_to_cart.php", true);

            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    var response = JSON.parse(xhr.responseText);

                    if (response.status === "success") {
                        var messageDiv = document.getElementById('successMessage');
                        messageDiv.textContent = response.message;
                        messageDiv.style.display = 'block';
                        messageDiv.style.opacity = '1';
                        setTimeout(function () {
                            messageDiv.style.opacity = '0';
                        }, 1500);

                        setTimeout(function () {
                            messageDiv.style.display = 'none';
                        }, 3000);

                        updateCartCount();
                    } else {
                        alert('Something went wrong: ' + response.message);
                    }
                }
            };
            xhr.send(formData);
        });

        function updateCartCount() {
            var cartIcon = document.querySelector('.cart-icon-container .cart-count');
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'get_cart_count.php', true);
            xhr.onload = function () {
                if (xhr.status == 200) {
                    var count = xhr.responseText;
                    if (count > 0) {
                        cartIcon.innerHTML = count;
                        cartIcon.style.display = 'inline-block';
                    } else {
                        cartIcon.style.display = 'none';
                    }
                }
            };
            xhr.send();
        }

        function toggleWishlist(iconElement) {
            const productId = iconElement.getAttribute('data-product-id');
            const isActive = iconElement.classList.contains('active');
            const action = isActive ? 'remove' : 'add';
            iconElement.classList.toggle('active');
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'update_wishlist.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function () {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (!response.success) {
                        alert('Error: ' + response.message);
                        iconElement.classList.toggle('active');
                    }
                } else {
                    alert('Server error occurred');
                    iconElement.classList.toggle('active');
                }
            };
            xhr.send(`product_id=${productId}&status=${action}`);
        }

      // Recommendation slider functionality
function slideRecommendations(direction) {
    const slider = document.getElementById('recommendationsSlider');
    const scrollAmount = slider.clientWidth * 0.8; // Scroll 80% of the visible width
    
    slider.scrollBy({
        left: direction * scrollAmount,
        behavior: 'smooth'
    });
}

// Review Modal Functionality
document.addEventListener('DOMContentLoaded', function() {
    const reviewButton = document.getElementById('reviewButton');
    const reviewModal = document.getElementById('reviewModal');
    const closeModal = document.querySelector('.close-modal');
    
    if (reviewButton) {
        reviewButton.addEventListener('click', function() {
            reviewModal.style.display = 'flex';
        });
    }
    
    if (closeModal) {
        closeModal.addEventListener('click', function() {
            reviewModal.style.display = 'none';
        });
    }
    
    // Close modal when clicking outside of it
    window.addEventListener('click', function(event) {
        if (event.target === reviewModal) {
            reviewModal.style.display = 'none';
        }
    });
    
    // Handle review form submission
    const reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'submit_review.php', true);
            
            xhr.onload = function() {
                if (xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        alert(response.message);
                        window.location.reload(); // Reload to show the updated review
                    } else {
                        alert('Error: ' + response.message);
                    }
                } else {
                    alert('Server error occurred');
                }
            };
            
            xhr.send(formData);
        });
    }
});

function addToCart(productId) {
    var xhr = new XMLHttpRequest();
    xhr.open("POST", "add_to_cart.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var response = JSON.parse(xhr.responseText);
            
            if (response.status === "success") {
                var messageDiv = document.getElementById('successMessage');
                messageDiv.textContent = response.message;
                messageDiv.style.display = 'block';
                messageDiv.style.opacity = '1';
                setTimeout(function() {
                    messageDiv.style.opacity = '0';
                }, 1500);

                setTimeout(function() {
                    messageDiv.style.display = 'none';
                }, 3000);
                
                updateCartCount();
            } else {
                alert('Something went wrong: ' + response.message);
            }
        }
    };
    
    xhr.send("product_id=" + productId + "&quantity=1");
}
</script>
<?php include 'footer.php'?>
</body>
</html>