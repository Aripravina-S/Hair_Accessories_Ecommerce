<?php
include 'db.php';
include 'navbar.php';
include 'get_new_products.php';
// Get products but we will filter them again
$products = getNewProducts($conn);
$filteredProducts = []; // Array to store only truly new products
// Filter products to keep only those added within the last 10 days
foreach ($products as $product) {
    if (!empty($product['date_added'])) {
        $addedDate = strtotime($product['date_added']);
        $currentDate = time();
        $isNew = ($currentDate - $addedDate < 10 * 24 * 60 * 60); // Less than 10 days in seconds

        if ($isNew) {
            // Get average rating for each product
            $rating_sql = "SELECT AVG(rating) as avg_rating FROM product_reviews WHERE product_id = ?";
            $rating_stmt = $conn->prepare($rating_sql);
            $rating_stmt->bind_param("s", $product['product_id']);
            $rating_stmt->execute();
            $rating_result = $rating_stmt->get_result();
            $rating_data = $rating_result->fetch_assoc();
            $product['avg_rating'] = $rating_data['avg_rating'] ?? 0;
            
            $filteredProducts[] = $product;
        }
    }
}
// Replace the original products array with our filtered one
$products = $filteredProducts;

$bestSelling = getBestSellingProducts($conn);
// Get ratings for best selling products
foreach ($bestSelling as &$product) {
    $rating_sql = "SELECT AVG(rating) as avg_rating FROM product_reviews WHERE product_id = ?";
    $rating_stmt = $conn->prepare($rating_sql);
    $rating_stmt->bind_param("s", $product['product_id']);
    $rating_stmt->execute();
    $rating_result = $rating_stmt->get_result();
    $rating_data = $rating_result->fetch_assoc();
    $product['avg_rating'] = $rating_data['avg_rating'] ?? 0;
}
unset($product); // Break the reference

function checkWishlist($product_id, $user_id)
{
    global $conn;
    $stmt = $conn->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ss", $user_id, $product_id);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

$category_sql = "SELECT DISTINCT category FROM add_product";
$category_result = $conn->query($category_sql);
$categories = [];
if ($category_result->num_rows > 0) {
    while ($row = $category_result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}

$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : ''; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="in.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Online Hair Accessories Shop</title>
    <style>
.product-rating {
    display: flex;
    align-items: center;
    justify-content: center; /* This centers the content horizontally */
    margin: 5px 0;
}
        .product-rating .stars {
            color: #f5b301;
            font-size: 14px;
            margin-right: 5px;
            margin-bottom: 15px;
        }
        .product-rating .rating-count {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
        }
        
    </style>
</head>
<body>
    <br><br><br>
    <div class="slider">
        <div class="slides">
            <div class="slide"><video autoplay muted loop playsinline style="width: 100%; !important">
                    <source src="img/TRENDY.MP4">
                </video></div>
            <div class="slide"><video autoplay muted loop playsinline style="width: 100%; !important">
                    <source src="img/BEST SELLERS.MP4">
                </video></div>
            <div class="slide"><video autoplay muted loop playsinline style="width: 100%; !important">
                    <source src="img/code.MP4">
                </video></div></div></div>
    <div class="category-container">
        <h2>Shop By Category</h2>
        <div class="category-slider-wrapper">
            <div class="slider-arrow left hidden">
                <i class="fas fa-chevron-left"></i>
            </div>
            <div class="category-grid">
                <?php
                if (!empty($categories)) {
                    foreach ($categories as $category) {
                        $sample_img_sql = "SELECT image FROM add_product WHERE category = ? LIMIT 1";
                        $sample_img_stmt = $conn->prepare($sample_img_sql);
                        $sample_img_stmt->bind_param("s", $category);
                        $sample_img_stmt->execute();
                        $sample_img_result = $sample_img_stmt->get_result();
                        $sample_img = 'default-image.jpg';

                        if ($sample_img_result->num_rows > 0) {
                            $img_data = $sample_img_result->fetch_assoc();
                            $sample_img = $img_data['image'] ?: 'default-image.jpg';
                        } ?>
                        <div class="category-card"
                            onclick="window.location.href='category.php?category=<?php echo urlencode($category); ?>'">
                            <div class="category-label"><?php echo htmlspecialchars($category); ?></div>
                            <img src="<?php echo htmlspecialchars($sample_img); ?>"
                                alt="<?php echo htmlspecialchars($category); ?>">
                            <div class="shop-now-btn">SHOP NOW →</div>
                        </div><?php }
                } else {
                    echo "<p>No categories available.</p>";
                } ?>
            </div>
            <div class="slider-arrow right <?php echo (count($categories) <= 4) ? 'hidden' : ''; ?>">
                <i class="fas fa-chevron-right"></i>
            </div> </div> </div>
    <div class="container mb-3" id="product-list">
        <h1><?php echo getNewProductsHeading($products); ?></h1>
        <div class="product-list">
            <?php
            if (!empty($products)) {
                foreach ($products as $product) {
                    $is_in_wishlist = $is_logged_in ? checkWishlist($product['product_id'], $_SESSION['user_id']) : false;
                    ?>
                    <div class="product <?php echo ($product['quantity'] <= 0) ? 'out-of-stock' : ''; ?>"
                        data-category="<?php echo htmlspecialchars($product['category']); ?>"
                        data-price="<?php echo htmlspecialchars($product['price_after_discount']); ?>"
                        data-bestseller="<?php echo htmlspecialchars($product['total_sales']); ?>"
                        data-year="<?php echo htmlspecialchars($product['year']); ?>"
                        data-date-added="<?php echo htmlspecialchars($product['date_added'] ?? ''); ?>">
                        <!-- New Label (if product is new and still within 10 days) -->
                        <?php
                        // We know all products here are new, but let's keep the check for clarity
                        $isNew = true; // We already filtered it above
                        ?>
                        <div class="product-label new-label">New</div>
                        <!-- Bestseller Label (if product has more than 10 sales) -->
                        <?php
                        $isBestseller = false;
                        if (!empty($product['total_sales'])) {
                            $bestsellerThreshold = getBestsellerThreshold($conn);
                            $isBestseller = ($product['total_sales'] >= $bestsellerThreshold);
                        }
                        ?>
                        <!-- Wishlist Icon -->
                        <div class="wishlist-icon <?php echo $is_in_wishlist ? 'active' : ''; ?>"
                            data-product-id="<?php echo $product['product_id']; ?>" onclick="toggleWishlist(this)">
                            <i class="fas fa-heart"></i>
                        </div>
                        <!-- Product Image -->
                        <a href="product-details.php?product_id=<?php echo htmlspecialchars($product['product_id']); ?>">
                            <div class="product-image-container">
                                <img class="product-image-main"
                                    src="<?php echo htmlspecialchars($product['image'] ?: 'default-image.jpg'); ?>"
                                    alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <img class="product-image-hover"
                                    src="<?php echo htmlspecialchars($product['image_hover'] ?: $product['image'] ?: 'default-image.jpg'); ?>"
                                    alt="<?php echo htmlspecialchars($product['product_name']); ?> - Hover View">
                            </div>
                            <!-- Product Name -->
                            <h3><?php echo htmlspecialchars($product['product_name']); ?> </h3>
                        </a>
                        <!-- Price Information -->
                        <p class="price-info">
                            <?php if ($product['price_after_discount'] < $product['price_mrp']) { ?>
                                <span class="old-price">₹<?php echo htmlspecialchars($product['price_mrp']); ?></span>
                            <?php } ?>
                            Price: ₹<span
                                style="color: green;"><?php echo htmlspecialchars($product['price_after_discount']); ?></span>

                            <?php if ($product['price_dis'] > 0) {
                                echo $product['dis_type'] == 'percentage' ?
                                    '<span class="discount">' . htmlspecialchars($product['price_dis']) . '% OFF</span>' :
                                    '<span class="discount">₹' . htmlspecialchars($product['price_dis']) . ' OFF</span>';
                            } ?>
                        </p><br>
                        
                        <!-- Star Rating -->
                        <?php if ($product['avg_rating'] > 0): ?>
                            <div class="product-rating">
                                <div class="stars">
                                    <?php
                                    $full_stars = floor($product['avg_rating']);
                                    $half_star = ($product['avg_rating'] - $full_stars) >= 0.5;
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
                                <?php
                                // Get review count
                                $count_sql = "SELECT COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
                                $count_stmt = $conn->prepare($count_sql);
                                $count_stmt->bind_param("s", $product['product_id']);
                                $count_stmt->execute();
                                $count_result = $count_stmt->get_result();
                                $count_data = $count_result->fetch_assoc();
                                $review_count = $count_data['review_count'] ?? 0;
                                ?>
                                <span class="rating-count">(<?php echo $review_count; ?>)</span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Stock Status -->
                        <p class="stock-status">
                            <?php if ($product['quantity'] > 10) { ?>
                                <span class="stock">In stock</span>
                            <?php } elseif ($product['quantity'] > 0) { ?>
                                <span style="color: orangered; background-color:  rgba(243, 156, 18, 0.1); padding:10px; border-radius: 25px; margin-top: 10px;">*Only <?php echo $product['quantity']; ?> left</span>
                            <?php } else { ?>
                                <span style="color: red">Out of stock</span>
                            <?php } ?></p><br>
                        <!-- Buttons -->
                        <div class="button-group">
                            <?php if ($product['quantity'] > 0) { ?>
                                <button class="add-to-cart-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                    data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                    data-price="<?php echo $product['price_after_discount']; ?>" onclick="addToCart(this)"> <i
                                        class="fas fa-shopping-cart"></i> Add to
                                    Cart</button>
                                <button class="buy-now-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                    data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                    data-price="<?php echo $product['price_after_discount']; ?>" onclick="buyNow(this)"><i
                                        class="fa-solid fa-bag-shopping"></i> Buy
                                    Now</button>
                            <?php } else { ?>
                                <button class="notify-me-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                    onclick="notifyMe(this)"> <i class="fas fa-bell"></i> Notify Me</button>
                            <?php } ?>
                        </div> </div> <?php }
            } else {
                echo "<p>No new products available.</p>";
            }
            ?></div>
        <div class="no-search-message" id="no-search-message">
            No search results found. </div>
    </div>
    <div class="vidcont">
        <div class=banner1 style="width: 100%;">
            <video autoplay muted loop playsinline style="width: 100%; !important">
                <source src="img/Add a heading.MP4">
            </video> </div> </div>
    <h2>Best Selling Products</h2>
    <div class="product-best">
        <div class="product-lists">
            <?php
            if (!empty($bestSelling)) {
                // Get the bestseller threshold
                $bestsellerThreshold = getBestsellerThreshold($conn);
                foreach ($bestSelling as $product) {
                    $is_in_wishlist = $is_logged_in ? checkWishlist($product['product_id'], $_SESSION['user_id']) : false;
                    ?>
                    <div class="product <?php echo ($product['quantity'] <= 0) ? 'out-of-stock' : ''; ?>">
                        <!-- Bestseller Label with actual quantity sold -->
                        <div class="product-label bestseller-label">
                            Bestseller
                        </div>
                        <!-- Wishlist Icon -->
                        <div class="wishlist-icon <?php echo $is_in_wishlist ? 'active' : ''; ?>"
                            data-product-id="<?php echo $product['product_id']; ?>" onclick="toggleWishlist(this)">
                            <i class="fas fa-heart"></i>
                        </div>
                        <a href="product-details.php?product_id=<?php echo $product['product_id']; ?>">
                            <div class="product-image-container">
                                <img class="product-image-main"
                                    src="<?php echo htmlspecialchars($product['image'] ?: 'default-image.jpg'); ?>"
                                    alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <img class="product-image-hover"
                                    src="<?php echo htmlspecialchars($product['image_hover'] ?: $product['image'] ?: 'default-image.jpg'); ?>"
                                    alt="<?php echo htmlspecialchars($product['product_name']); ?> - Hover View">
                            </div>
                            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                        </a>
                        <!-- Price Information -->
                        <p class="price-info">
                            <?php if ($product['price_after_discount'] < $product['price_mrp']) { ?>
                                <span class="old-price">₹<?php echo htmlspecialchars($product['price_mrp']); ?></span>
                            <?php } ?>
                            Price: ₹<span
                                style="color: green;"><?php echo htmlspecialchars($product['price_after_discount']); ?></span>

                            <?php if ($product['price_dis'] > 0) {
                                echo $product['dis_type'] == 'percentage' ?
                                    '<span class="discount">' . htmlspecialchars($product['price_dis']) . '% OFF</span>' :
                                    '<span class="discount">₹' . htmlspecialchars($product['price_dis']) . ' OFF</span>';
                            } ?></p><br>
                        
                        <!-- Star Rating -->
                        <?php if ($product['avg_rating'] > 0): ?>
                            <div class="product-rating">
                                <div class="stars">
                                    <?php
                                    $full_stars = floor($product['avg_rating']);
                                    $half_star = ($product['avg_rating'] - $full_stars) >= 0.5;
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
                                <?php
                                // Get review count
                                $count_sql = "SELECT COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
                                $count_stmt = $conn->prepare($count_sql);
                                $count_stmt->bind_param("s", $product['product_id']);
                                $count_stmt->execute();
                                $count_result = $count_stmt->get_result();
                                $count_data = $count_result->fetch_assoc();
                                $review_count = $count_data['review_count'] ?? 0;
                                ?>
                                <span class="rating-count">(<?php echo $review_count; ?>)</span>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Stock Status -->
                        <p class="stock-status">
                            <?php if ($product['quantity'] > 10) { ?>
                                <span class="stock">In stock</span>
                            <?php } elseif ($product['quantity'] > 0) { ?>
                                <span style="color: orangered; background-color:  rgba(243, 156, 18, 0.1); padding:10px; border-radius: 25px; margin-top: 10px;">*Only <?php echo $product['quantity']; ?> left</span>
                            <?php } else { ?>
                                <span style="color: red">Out of stock</span>
                            <?php } ?></p><br>
                        <!-- Buttons -->
                        <div class="button-group">
                            <?php if ($product['quantity'] > 0) { ?>
                                <button class="add-to-cart-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                    data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                    data-price="<?php echo $product['price_after_discount']; ?>" onclick="addToCart(this)">
                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                </button>
                                <button class="buy-now-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                    data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>"
                                    data-price="<?php echo $product['price_after_discount']; ?>" onclick="buyNow(this)">
                                    <i class="fa-solid fa-bag-shopping"></i> Buy Now
                                </button>
                            <?php } else { ?>
                                <button class="notify-me-btn" data-product-id="<?php echo $product['product_id']; ?>"
                                    onclick="notifyMe(this)"> <i class="fas fa-bell"></i> Notify Me</button>
                            <?php } ?>
                        </div></div>
                        <?php }
            } else {
                echo "<p>No best selling products found.</p>";
            } ?></div></div>
    <?php include 'testimonial.php'; ?>
    <?php include 'footer.php'; ?>
    <script>
        // Main slider functionality
        let index = 0;
        const slides = document.querySelector('.slides');
        const slideItems = document.querySelectorAll('.slide');
        const totalSlides = slideItems.length;
        const firstSlide = slideItems[0].cloneNode(true);
        slides.appendChild(firstSlide);
        function moveSlide() {
            index = (index + 1) % (totalSlides + 1);
            slides.style.transform = `translateX(${-index * 100}%)`;
            if (index === totalSlides) {
                setTimeout(() => {
                    slides.style.transition = 'none';
                    slides.style.transform = 'translateX(0)';
                    index = 0;
                    setTimeout(() => {
                        slides.style.transition = 'transform 1s ease-in-out';
                    }, 50);
                }, 500);
            }}
        setInterval(moveSlide, 6000);

        // Category slider functionality
        document.addEventListener('DOMContentLoaded', function() {
            const sliderWrapper = document.querySelector('.category-slider-wrapper');
            const sliderGrid = document.querySelector('.category-grid');
            const sliderCards = document.querySelectorAll('.category-card');
            const leftArrow = document.querySelector('.slider-arrow.left');
            const rightArrow = document.querySelector('.slider-arrow.right');
            
            if (!sliderWrapper || !sliderGrid || !sliderCards.length) return;
            
            let currentPosition = 0;
            let cardWidth = sliderCards[0].offsetWidth + 20; // width + margin
            let visibleCards = Math.floor(sliderWrapper.offsetWidth / cardWidth);
            
            function updateSlider() {
                // Hide arrows if not needed
                leftArrow.classList.toggle('hidden', currentPosition === 0);
                rightArrow.classList.toggle('hidden', currentPosition >= sliderCards.length - visibleCards);
                
                // Move the grid
                sliderGrid.style.transform = `translateX(-${currentPosition * cardWidth}px)`;
            }
            
            function slideLeft() {
                if (currentPosition > 0) {
                    currentPosition--;
                    updateSlider();
                }
            }
            
            function slideRight() {
                if (currentPosition < sliderCards.length - visibleCards) {
                    currentPosition++;
                    updateSlider();
                }
            }
            
            // Event listeners
            leftArrow.addEventListener('click', slideLeft);
            rightArrow.addEventListener('click', slideRight);
            
            // Initialize
            updateSlider();
            
            // Handle window resize
            window.addEventListener('resize', function() {
                visibleCards = Math.floor(sliderWrapper.offsetWidth / cardWidth);
                // Reset to first position if current position is beyond new limit
                if (currentPosition > sliderCards.length - visibleCards) {
                    currentPosition = Math.max(0, sliderCards.length - visibleCards);
                }
                updateSlider();
            });
        });

        // Other existing functions (cart, wishlist, etc.)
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
                    }} };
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
                    if (response.success) {
                        // Show success message
                        const message = isActive ? 'Removed from wishlist' : 'Added to wishlist';
                        showSuccessMessage(message);
                    } else {
                        alert('Error: ' + response.message);
                        iconElement.classList.toggle('active'); // Revert the visual change
                    }
                } else {
                    alert('Server error occurred');
                    iconElement.classList.toggle('active'); // Revert the visual change
                }  };
            xhr.send(`product_id=${productId}&status=${action}`);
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
                        updateCartCount();
                        showSuccessMessage(response.message);
                    }}};
            xhr.send('product_id=' + productId + '&product_name=' + productName + '&price=' + price);
        }

        function showSuccessMessage(message) {
            var successMessage = document.createElement('div');
            successMessage.classList.add('success-message');
            successMessage.textContent = message;
            document.body.appendChild(successMessage);
            setTimeout(function () {
                successMessage.classList.add('show');
            }, 10);
            setTimeout(function () {
                successMessage.classList.remove('show');
                setTimeout(function () {
                    successMessage.remove();
                }, 500);
            }, 3000);
        }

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
                                window.location.href = 'checkout.php';
                            };
                            selectXhr.send('product_id=' + productId);
                        };
                        deselectXhr.send();
                    }}};
            xhr.send('product_id=' + productId + '&product_name=' + productName + '&price=' + price + '&buy_now=1');
        }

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
                        showSuccessMessage(response.message);
                    } else {
                        showSuccessMessage(response.message || 'Could not set notification.');
                    }
                } catch (e) {
                    showSuccessMessage('Error processing response.');
                }
            } else {
                showSuccessMessage('Request failed. Please try again.');
            }
        };
        xhr.onerror = function() {
            showSuccessMessage('Network error. Please try again.');
        };
        xhr.send('product_id=' + productId);
    } else {
        window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.pathname);
    }
}

        // Testimonial slider
        let currentIndex = 0;
        const testimonials = document.querySelectorAll('.testimonial');
        function showTestimonial(index) {
            testimonials.forEach((testimonial, i) => {
                testimonial.classList.toggle('active', i === index);
            });
        }
        function nextTestimonial() {
            currentIndex = (currentIndex + 1) % testimonials.length;
            showTestimonial(currentIndex);
        }
        function prevTestimonial() {
            currentIndex = (currentIndex - 1 + testimonials.length) % testimonials.length;
            showTestimonial(currentIndex);
        }
        setInterval(nextTestimonial, 5000);
    </script>
</body>
</html>