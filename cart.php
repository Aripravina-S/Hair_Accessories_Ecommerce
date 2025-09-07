<?php
include('db.php');  // Include the database connection file
include('navbar.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id']; // Assuming user_id is stored in the session

// Remove from cart logic (AJAX)
if (isset($_POST['remove_from_cart'])) {
    $cart_id = $_POST['cart_id'];
    $remove_cart = "DELETE FROM cart WHERE cart_id = $cart_id AND user_id = $user_id";
    $conn->query($remove_cart);
    exit;
}

// Toggle item selection status
if (isset($_POST['toggle_selection'])) {
    $cart_id = $_POST['cart_id'];
    $is_selected = $_POST['is_selected'];
    
    $update_sql = "UPDATE cart SET is_selected = $is_selected WHERE cart_id = $cart_id AND user_id = $user_id";
    $conn->query($update_sql);
    exit;
}

// Toggle all items selection status
if (isset($_POST['toggle_all_selection'])) {
    $is_selected = $_POST['is_selected'];
    
    $update_sql = "UPDATE cart SET is_selected = $is_selected WHERE user_id = $user_id";
    $conn->query($update_sql);
    exit;
}

if (isset($_POST['move_to_save_for_later'])) {
    // Ensure no output has happened yet
    if (ob_get_level()) ob_end_clean();
    
    $cart_id = $_POST['cart_id'];
    $product_id = $_POST['product_id'];

    // Check if the product already exists in save for later
    $check_save_sql = "SELECT * FROM save_for_later WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($check_save_sql);
    $stmt->bind_param("is", $user_id, $product_id);
    $stmt->execute();
    $check_save_result = $stmt->get_result();

    if ($check_save_result->num_rows == 0) {
        // Add to save for later if not already present
        $move_to_save_sql = "INSERT INTO save_for_later (user_id, product_id) VALUES (?, ?)";
        $stmt = $conn->prepare($move_to_save_sql);
        $stmt->bind_param("is", $user_id, $product_id);
        $stmt->execute();

        // Remove from cart after moving to save for later
        $remove_cart = "DELETE FROM cart WHERE cart_id = ? AND user_id = ?";
        $stmt = $conn->prepare($remove_cart);
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Product saved for later!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product is already in your saved items.']);
    }
    exit;
}
// Move back to cart from save for later
if (isset($_POST['move_back_to_cart'])) {
    // Ensure no output has happened yet
    if (ob_get_level()) ob_end_clean();
    
    $save_id = $_POST['save_id'];
    $product_id = $_POST['product_id'];

    // Check if the product already exists in cart
    $check_cart_sql = "SELECT * FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($check_cart_sql);
    $stmt->bind_param("is", $user_id, $product_id);
    $stmt->execute();
    $check_cart_result = $stmt->get_result();

    if ($check_cart_result->num_rows == 0) {
        // Add to cart if not already present
        $move_to_cart_sql = "INSERT INTO cart (user_id, product_id, quantity, is_selected) VALUES (?, ?, 1, 1)";
        $stmt = $conn->prepare($move_to_cart_sql);
        $stmt->bind_param("is", $user_id, $product_id);
        $stmt->execute();

        // Remove from save for later after moving to cart
        $remove_save = "DELETE FROM save_for_later WHERE save_id = ? AND user_id = ?";
        $stmt = $conn->prepare($remove_save);
        $stmt->bind_param("ii", $save_id, $user_id);
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Product moved back to cart!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product is already in your cart.']);
    }
    exit;
}

// Remove from save for later
if (isset($_POST['remove_from_save'])) {
    $save_id = $_POST['save_id'];
    $remove_save = "DELETE FROM save_for_later WHERE save_id = $save_id AND user_id = $user_id";
    $conn->query($remove_save);
    exit;
}

// Move to Wishlist logic
if (isset($_POST['move_to_wishlist'])) {
    // Clean output buffer to prevent any unwanted output
    if (ob_get_level()) ob_end_clean();
    
    $cart_id = $_POST['cart_id'];
    $product_id = $_POST['product_id'];

    // Check if the product already exists in the wishlist
    $check_wishlist_sql = "SELECT * FROM wishlist WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($check_wishlist_sql);
    $stmt->bind_param("is", $user_id, $product_id);
    $stmt->execute();
    $check_wishlist_result = $stmt->get_result();

    if ($check_wishlist_result->num_rows == 0) {
        // Add to wishlist if not already present
        $move_to_wishlist_sql = "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)";
        $stmt = $conn->prepare($move_to_wishlist_sql);
        $stmt->bind_param("is", $user_id, $product_id);
        $stmt->execute();

        // Remove from cart after moving to wishlist
        $remove_cart = "DELETE FROM cart WHERE cart_id = ? AND user_id = ?";
        $stmt = $conn->prepare($remove_cart);
        $stmt->bind_param("ii", $cart_id, $user_id);
        $stmt->execute();

        echo json_encode(['success' => true, 'message' => 'Product moved to wishlist!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product is already in the wishlist.']);
    }
    exit;
}

if (isset($_POST['update_quantity'])) {
    $cart_id = $_POST['cart_id'];
    $quantity = $_POST['quantity'];

    // Get available stock
    $stock_query = "SELECT quantity FROM inventory WHERE product_id = 
                   (SELECT product_id FROM cart WHERE cart_id = ? AND user_id = ?)";
    $stmt_stock = $conn->prepare($stock_query);
    $stmt_stock->bind_param("ii", $cart_id, $user_id);
    $stmt_stock->execute();
    $stock_result = $stmt_stock->get_result();
    $stock_data = $stock_result->fetch_assoc();
    $max_stock = $stock_data ? (int) $stock_data['quantity'] : 0;

    if ($quantity > 0 && $quantity <= $max_stock) {
        $update_quantity_sql = "UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?";
        $stmt = $conn->prepare($update_quantity_sql);
        $stmt->bind_param("iii", $quantity, $cart_id, $user_id);
        $stmt->execute();
    } else {
        echo "Invalid quantity. Please select between 1 and $max_stock.";
    }

    exit;
}

// For apply_coupon
if (isset($_POST['apply_coupon'])) {
    // Prevent any output before JSON response
    ob_clean(); // Clear output buffer
    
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
        $_SESSION['coupon'] = $coupon;
        echo json_encode(['success' => true, 'message' => 'Coupon applied successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon code.']);
    }
    exit;
}
// For remove_coupon 
if (isset($_POST['remove_coupon'])) {
    // Prevent any output before JSON response
    ob_clean(); // Clear output buffer
    
    unset($_SESSION['coupon']);
    echo json_encode(['success' => true, 'message' => 'Coupon removed successfully!']);
    exit;
}
// Add to cart from recommendations
if (isset($_POST['add_to_cart_from_recommendation'])) {
    $product_id = $_POST['product_id'];
    // Check if product already exists in cart
    $check_cart_sql = "SELECT * FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($check_cart_sql);
    $stmt->bind_param("is", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result(); 
    if ($result->num_rows > 0) {
        // Update quantity if already exists
        $update_sql = "UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("is", $user_id, $product_id);
        $stmt->execute();
        $message = "Product quantity updated in cart!";
    } else {
        // Insert new item
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity, is_selected) VALUES (?, ?, 1, 1)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("is", $user_id, $product_id);
        $stmt->execute();
        $message = "Product added to cart successfully!";
    }
    echo json_encode(['status' => 'success', 'message' => $message]);
    exit;
}
// Retrieve cart items and calculate the discounted price for selected items only
$sql = "SELECT 
            c.cart_id, c.product_id,  c.quantity,  c.is_selected, b.product_name,  b.price_mrp,  b.image, b.image_hover, b.category, b.brand, i.dis_type,  i.price_dis
        FROM 
            cart c
        JOIN 
            add_product b ON c.product_id = b.product_id
        LEFT JOIN 
            inventory i ON c.product_id = i.product_id
        WHERE 
            c.user_id = $user_id";
$result = $conn->query($sql);
// Retrieve saved for later items
$save_for_later_sql = "SELECT  s.save_id, s.product_id, p.product_name, p.price_mrp, p.image,p.image_hover, p.category,   p.brand,i.dis_type, i.price_dis
                    FROM 
                        save_for_later s
                    JOIN 
                        add_product p ON s.product_id = p.product_id
                    LEFT JOIN 
                        inventory i ON s.product_id = i.product_id
                    WHERE 
                        s.user_id = $user_id";
$save_for_later_result = $conn->query($save_for_later_sql);
$saved_items = [];
while ($saved_item = $save_for_later_result->fetch_assoc()) {
    $saved_items[] = $saved_item;
}
// Calculate totals for selected items only
$subtotal = 0;
$discount_total = 0;
$coupon_discount = 0;
$shipping_fee = 0;
$grand_total = 0;
$cart_items = [];
$all_selected = true;
$any_selected = false;
while ($cart_item = $result->fetch_assoc()) {
    $price_mrp = $cart_item['price_mrp'];
    $dis_type = $cart_item['dis_type'];
    $price_dis = $cart_item['price_dis'];
    $product_id = $cart_item['product_id'];
    $quantity_in_stock = 0;
    $is_selected = $cart_item['is_selected'];
    // Track selection status
    if (!$is_selected) {
        $all_selected = false;
    } else {
        $any_selected = true;
    }
    // Fetch stock quantity from inventory
    $inventory_sql = "SELECT quantity FROM inventory WHERE product_id = '$product_id'";
    $inventory_result = $conn->query($inventory_sql);
    if ($inventory_result->num_rows > 0) {
        $inventory_data = $inventory_result->fetch_assoc();
        $quantity_in_stock = $inventory_data['quantity'];
    }
    
    // Get average rating and review count for each product
    $rating_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
    $rating_stmt = $conn->prepare($rating_sql);
    $rating_stmt->bind_param("s", $product_id);
    $rating_stmt->execute();
    $rating_result = $rating_stmt->get_result();
    $rating_data = $rating_result->fetch_assoc();
    $cart_item['avg_rating'] = $rating_data['avg_rating'] ?? 0;
    $cart_item['review_count'] = $rating_data['review_count'] ?? 0;
    
    if ($dis_type === 'percentage') {
        $after_discount = $price_mrp - ($price_mrp * $price_dis / 100);
    } elseif ($dis_type === 'fixed') {
        $after_discount = $price_mrp - $price_dis;
    } else {
        $after_discount = $price_mrp;
    }
    // Only calculate for selected items
    if ($is_selected) {
        $item_total = $after_discount * $cart_item['quantity'];
        $subtotal += $item_total;
        $discount_total += ($price_mrp - $after_discount) * $cart_item['quantity'];
    }
    $cart_item['after_discount'] = $after_discount;
    $cart_item['quantity_in_stock'] = $quantity_in_stock;
    $cart_item['item_total'] = $after_discount * $cart_item['quantity'];
    $cart_items[] = $cart_item;
}
// Apply coupon discount if available (only on selected items)
if (isset($_SESSION['coupon'])) {
    $coupon = $_SESSION['coupon'];
    if ($coupon['discount_type'] == 'percentage') {
        $coupon_discount = ($subtotal * $coupon['discount_value']) / 100;
        if ($coupon_discount > $coupon['max_discount']) {
            $coupon_discount = $coupon['max_discount'];
        }
    } else {
        $coupon_discount = $coupon['discount_value'];
    }}
// Calculate shipping fee (free shipping for orders over ₹499)
$shipping_fee = ($subtotal - $coupon_discount) > 499 ? 0 : 50;
$grand_total = ($subtotal - $coupon_discount) + $shipping_fee;
if (isset($_POST['get_updated_totals'])) {
    // Recalculate totals (similar to your existing code)
    $subtotal = 0;
    $discount_total = 0;
    $coupon_discount = 0;
    $shipping_fee = 0;
    $grand_total = 0;
    foreach ($cart_items as $cart_item) {
        if ($cart_item['is_selected']) {
            $item_total = $cart_item['after_discount'] * $cart_item['quantity'];
            $subtotal += $item_total;
            $discount_total += ($cart_item['price_mrp'] - $cart_item['after_discount']) * $cart_item['quantity'];
        } }
    // Apply coupon discount if available
    if (isset($_SESSION['coupon'])) {
        $coupon = $_SESSION['coupon'];
        if ($coupon['discount_type'] == 'percentage') {
            $coupon_discount = ($subtotal * $coupon['discount_value']) / 100;
            if ($coupon_discount > $coupon['max_discount']) {
                $coupon_discount = $coupon['max_discount'];
            }
        } else {
            $coupon_discount = $coupon['discount_value'];
        }}
    $shipping_fee = ($subtotal - $coupon_discount) > 499 ? 0 : 50;
    $grand_total = ($subtotal - $coupon_discount) + $shipping_fee;

    echo json_encode([
        'subtotal' => $subtotal,
        'discount_total' => $discount_total,
        'coupon_discount' => $coupon_discount,
        'shipping_fee' => $shipping_fee,
        'grand_total' => $grand_total
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="cart.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Shopping Cart</title>
    <style>
        #coupon-message {
    display: none;
    margin-top: 10px;
    padding: 8px 12px;
    border-radius: 4px;
    font-size: 14px;
    transition: all 0.3s ease;
}

#coupon-message.show {
    display: block;
}

#coupon-message.success {
    background-color: rgba(76, 175, 80, 0.1);
    color: #4caf50;
    border-left: 3px solid #4caf50;
}

#coupon-message.error {
    background-color: rgba(244, 67, 54, 0.1);
    color: #f44336;
    border-left: 3px solid #f44336;
}

#coupon-message i {
    margin-right: 5px;
}

/* Star rating styles */
.product-rating {
    display: flex;
    align-items: center;
    margin: 5px 0;
}

.product-rating .stars {
    color: #f5b301;
    font-size: 14px;
    margin-right: 5px;
    
}

.product-rating .rating-count {
    font-size: 12px;
    color: #666;
}

/* For saved items */
.saved-item-card .product-rating {
    justify-content: flex-start;
    margin: 5px 0 10px;
}

/* For recommendation items */
.recommendation-item-content .product-rating {
    justify-content: center;
    margin: 5px 0;
}
    </style>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function updateQuantity(cart_id, maxStock, change = 0) {
            var quantityInput = document.getElementById('quantity_' + cart_id);
            var currentQuantity = parseInt(quantityInput.value);
            var newQuantity = currentQuantity;
            // Handle button clicks (change is +1 or -1)
            if (change !== 0) {
                newQuantity = currentQuantity + change;
            } else {
                // Handle direct input changes
                newQuantity = parseInt(quantityInput.value);
            }
            // Validate the new quantity
            if (isNaN(newQuantity) || newQuantity < 1) {
                newQuantity = 1;
            } else if (newQuantity > maxStock) {
                showNotification('You cannot select more than ' + maxStock + ' items.', 'error');
                newQuantity = maxStock;
            }
            // Only update if quantity changed
            if (newQuantity !== currentQuantity) {
                quantityInput.value = newQuantity;
                
                var formData = new FormData();
                formData.append('cart_id', cart_id);
                formData.append('quantity', newQuantity);
                formData.append('update_quantity', true);
                $.ajax({
                    url: 'cart.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        location.reload();
                    }
                });}}
        function toggleSelection(cart_id, checkbox) {
            var is_selected = checkbox.checked ? 1 : 0;
            var formData = new FormData();
            formData.append('cart_id', cart_id);
            formData.append('is_selected', is_selected);
            formData.append('toggle_selection', true);

            $.ajax({
                url: 'cart.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    location.reload();
                }});}

        function toggleAllSelection() {
            var is_selected = <?php echo $all_selected ? '0' : '1'; ?>;
            var formData = new FormData();
            formData.append('is_selected', is_selected);
            formData.append('toggle_all_selection', true);

            $.ajax({
                url: 'cart.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    location.reload();
                }});}
                function moveToWishlist(cart_id, product_id) {
    var formData = new FormData();
    formData.append('cart_id', cart_id);
    formData.append('product_id', product_id);
    formData.append('move_to_wishlist', true);

    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json', // Explicitly expect JSON response
        success: function(response) {
            if (typeof response === 'object') {
                showNotification(response.message, response.success ? 'success' : 'error');
            } else {
                // Fallback in case response isn't JSON
                showNotification('Item moved to wishlist', 'success');
            }
            
            // Delay reload to show notification
            setTimeout(function() {
                location.reload();
            }, 1500);
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", xhr.responseText);
            showNotification('Error moving item to wishlist', 'error');
            
            // Still reload the page even on error
            setTimeout(function() {
                location.reload();
            }, 1500);
        }
    });
}
        function moveToSaveForLater(cart_id, product_id, event) {
    if (event) event.preventDefault();
    var formData = new FormData();
    formData.append('cart_id', cart_id);
    formData.append('product_id', product_id);
    formData.append('move_to_save_for_later', true);

    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json', // Explicitly expect JSON response
        success: function(response) {
            if (typeof response === 'object') {
                showNotification(response.message, response.success ? 'success' : 'error');
            } else {
                // Fallback in case response isn't JSON
                showNotification('Item saved for later', 'success');
            }
            
            // Delay reload to show notification
            setTimeout(function() {
                location.reload();
            }, 1500);
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", xhr.responseText);
            showNotification('Item saved for later', 'success');
            
            // Still reload the page even on error
            setTimeout(function() {
                location.reload();
            }, 1500);
        }
    });
}
function moveBackToCart(save_id, product_id) {
    var formData = new FormData();
    formData.append('save_id', save_id);
    formData.append('product_id', product_id);
    formData.append('move_back_to_cart', true);

    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json', // Expect JSON response
        success: function(response) {
            if (typeof response === 'object') {
                showNotification(response.message, response.success ? 'success' : 'error');
            } else {
                // Fallback in case response isn't JSON
                showNotification('Item moved to cart', 'success');
            }
            
            // Delay reload to show notification
            setTimeout(function() {
                location.reload();
            }, 1500);
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", xhr.responseText);
            showNotification('Item moved to cart', 'success');
            
            // Still reload the page even on error
            setTimeout(function() {
                location.reload();
            }, 1500);
        }
    });
}
        function removeFromCart(cart_id) {
            var formData = new FormData();
            formData.append('cart_id', cart_id);
            formData.append('remove_from_cart', true);

            $.ajax({
                url: 'cart.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    showNotification('Item removed from cart', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                }
            });
        }
        function removeFromSave(save_id) {
            var formData = new FormData();
            formData.append('save_id', save_id);
            formData.append('remove_from_save', true);

            $.ajax({
                url: 'cart.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    showNotification('Item removed from saved items', 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                }
            });}
            function applyCoupon() {
    var couponCode = $('#coupon_code').val().trim();
    if (!couponCode) {
        // Show error in the coupon container
        showCouponMessage('Please enter a coupon code', 'error');
        return;
    }

    $.ajax({
        url: 'apply_coupon.php',  // Use dedicated endpoint
        type: 'POST',
        data: {
            coupon_code: couponCode
        },
        dataType: 'json',
        success: function(result) {
            if (result.success) {
                showCouponMessage(result.message, 'success');
                setTimeout(function() {
                    location.reload();
                }, 1000);
            } else {
                showCouponMessage(result.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", xhr.responseText);
            showCouponMessage('Error applying coupon. Please try again.', 'error');
        }
    });
}

function removeCoupon() {
    $.ajax({
        url: 'remove_coupon.php',  // Use dedicated endpoint
        type: 'POST',
        dataType: 'json',
        success: function(result) {
            if (result.success) {
                showCouponMessage(result.message, 'success');
                setTimeout(function() {
                    location.reload();
                }, 1000);
            } else {
                showCouponMessage(result.message, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", xhr.responseText);
            showCouponMessage('Error removing coupon. Please try again.', 'error');
        }
    });
}

// New function to show messages inside the coupon container
function showCouponMessage(message, type) {
    var couponMessage = $('#coupon-message');
    
    // If the message element doesn't exist, create it
    if (couponMessage.length === 0) {
        $('.coupon-input').after('<div id="coupon-message"></div>');
        couponMessage = $('#coupon-message');
    }
    
    couponMessage.removeClass('success error').addClass(type);
    
    if (type === 'success') {
        couponMessage.html('<i class="fas fa-check-circle"></i> ' + message);
    } else {
        couponMessage.html('<i class="fas fa-exclamation-circle"></i> ' + message);
    }
    
    // Show the message
    couponMessage.addClass('show');
    
    // Hide after 3 seconds
    setTimeout(function() {
        couponMessage.removeClass('show');
    }, 3000);
}
function updateOrderSummary(coupon) {    
    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: {
            get_updated_totals: true
        },
        success: function(response) {
            var data = JSON.parse(response);
            
            // Update the summary fields
            $('.summary-row:nth-child(1) span:last-child').text('₹' + data.subtotal.toFixed(2));
            $('.summary-row:nth-child(2) span:last-child').text('- ₹' + data.discount_total.toFixed(2));
            
            if (coupon) {
                // Show coupon discount row if it doesn't exist
                if ($('.summary-row').length === 4) {
                    $('.summary-row:nth-child(2)').after(`
                        <div class="summary-row">
                            <span>Coupon Discount (${coupon.coupon_code}):</span>
                            <span>- ₹${data.coupon_discount.toFixed(2)}</span>
                        </div>
                    `);
                }
                $('.summary-row:nth-child(3) span:last-child').text('- ₹' + data.coupon_discount.toFixed(2));
            } else {
                // Remove coupon discount row if it exists
                if ($('.summary-row').length === 5) {
                    $('.summary-row:nth-child(3)').remove();
                }
            }
            
            $('.summary-row:last span:last-child').text('₹' + data.grand_total.toFixed(2));
            
            // Update shipping message
            if (data.subtotal >= 499) {
                $('.free-shipping-message').html('<i class="fas fa-check-circle"></i> Congratulations! You\'ve unlocked free shipping.');
                $('.free-shipping-message').css('color', 'var(--success)');
            } else {
                $('.free-shipping-message').text('Spend ₹' + (499 - data.subtotal).toFixed(2) + ' more to get free shipping!');
                $('.free-shipping-message').css('color', 'var(--text-dark)');
            }
            
            // Update progress bar
            var progress = (data.subtotal / 499) * 100;
            if (progress > 100) progress = 100;
            $('.progress-bar').css('width', progress + '%');
        }});}

        function addToCart(product_id) {
    // Show notification immediately
    showNotification('Adding product to cart...', 'success');
    
    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: {
            product_id: product_id,
            add_to_cart_from_recommendation: true
        },
        success: function(response) {
            try {
                var result = JSON.parse(response);
                
                // Find and remove the recommendation element
                var recommendationItem = $("a[onclick*=\"addToCart('" + product_id + "')\"]").closest('.col-md-3');
                if(recommendationItem.length > 0) {
                    recommendationItem.fadeOut(300, function() {
                        $(this).remove();
                    });
                }
                
                // Show success notification
                showNotification(result.message || 'Product added to cart!', 'success');
                
                // Force page reload after a short delay
                setTimeout(function() {
                    window.location.reload(true); // true forces reload from server, not cache
                }, 1000);
                
            } catch(e) {
                console.error("Error parsing response:", e);
                showNotification('Error adding to cart', 'error');
                // Force reload anyway
                setTimeout(function() {
                    window.location.reload(true);
                }, 1000);
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", error);
            showNotification('Error adding to cart', 'error');
        } }); 
    // Return false to prevent default link behavior
    return false;
}
        function showNotification(message, type) {
            var notification = $('#notification');
            notification.removeClass('show success error');
            
            notification.text(message);
            notification.addClass(type + ' show');
            
            if (type === 'success') {
                notification.prepend('<i class="fas fa-check-circle"></i>');
            } else {
                notification.prepend('<i class="fas fa-exclamation-circle"></i>');
            }
            
            setTimeout(function() {
                notification.removeClass('show');
            }, 3000);
        }
        function slideRecommendations(direction) {
    const slider = document.getElementById('recommendationsSlider');
    const scrollAmount = slider.clientWidth * 0.8; // Scroll 80% of container width
    
    if (direction === -1) {
        // Scroll left
        slider.scrollBy({
            left: -scrollAmount,
            behavior: 'smooth'
        });
    } else {
        // Scroll right
        slider.scrollBy({
            left: scrollAmount,
            behavior: 'smooth'
        });}}
        $(document).ready(function() {
            // Update progress bar for free shipping
            var progress = (<?php echo $subtotal; ?> / 499) * 100;
            if (progress > 100) progress = 100;
            $('.progress-bar').css('width', progress + '%');

            // Image hover effect
            $('.image-hover-container').hover(
                function() {
                    $(this).find('.main-image').css('opacity', '0');
                    $(this).find('.hover-image').css('opacity', '1');
                },
                function() {
                    $(this).find('.main-image').css('opacity', '1');
                    $(this).find('.hover-image').css('opacity', '0');
                });  }); 
    </script>
</head>
<body>
    <div id="notification"></div>
    <div class="container">
        <div class="bbtn">
            <a href="index.php" ><i class="fas fa-chevron-left"></i></a>
        </div>
        <h1 style="color: #6a1b9a !important;">Your Shopping Cart</h1>
        <?php if (count($cart_items) > 0 || count($saved_items) > 0): ?>
            <div class="cart-layout">
                <div class="cart-items-container">
                    <?php if (count($cart_items) > 0): ?>
                        <div class="cart-items-header">
                            <h2>Shopping Cart</h2>
                            <a href="#" class="select-all-btn" onclick="toggleAllSelection()">
                                <?php echo $all_selected ? 'Deselect all items' : 'Select all items'; ?>
                            </a></div>
                        <div class="cart-items-list">
                            <?php foreach ($cart_items as $cart_item): 
                                $product_id = $cart_item['product_id'];
                                $price_mrp = $cart_item['price_mrp'];
                                $after_discount = $cart_item['after_discount'];
                                $quantity_in_stock = $cart_item['quantity_in_stock'];
                                $item_total = $cart_item['item_total'];
                                $is_selected = $cart_item['is_selected'];
                                
                                // Determine stock status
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
                                // Check if in wishlist
                                $check_wishlist_sql = "SELECT * FROM wishlist WHERE user_id = $user_id AND product_id = '$product_id'";
                                $check_wishlist_result = $conn->query($check_wishlist_sql);
                                $is_in_wishlist = $check_wishlist_result->num_rows > 0;
                            ?>
                                <div class="cart-item-card">
                                    <div class="cart-item-main">
                                        <div class="cart-item-checkbox">
                                            <input type="checkbox" <?php echo $is_selected ? 'checked' : ''; ?> 
                                                   onchange="toggleSelection(<?php echo $cart_item['cart_id']; ?>, this)">
                                        </div>
                                        <div class="cart-item-image">
    <a href="product-details.php?product_id=<?php echo $product_id; ?>">
        <div class="image-hover-container">
            <img src="<?php echo htmlspecialchars($cart_item['image']); ?>" 
                 class="main-image" 
                 alt="<?php echo htmlspecialchars($cart_item['product_name']); ?>">
            <img src="<?php echo !empty($cart_item['image_hover']) ? htmlspecialchars($cart_item['image_hover']) : htmlspecialchars($cart_item['image']); ?>" 
                 class="hover-image" 
                 alt="<?php echo htmlspecialchars($cart_item['product_name']); ?>">
        </div></a></div>
                                        <div class="cart-item-details">
                                            <h3><?php echo htmlspecialchars($cart_item['product_name']); ?></h3>
                                            <p class="stock-message <?php echo $stock_class; ?>"><?php echo $stock_message; ?></p>
                                            
                                            <!-- Star Rating -->
                                            <?php if ($cart_item['avg_rating'] > 0): ?>
                                                <div class="product-rating">
                                                    <div class="stars">
                                                        <?php
                                                        $full_stars = floor($cart_item['avg_rating']);
                                                        $half_star = ($cart_item['avg_rating'] - $full_stars) >= 0.5;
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
                                                    <span class="rating-count">(<?php echo $cart_item['review_count']; ?>)</span>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="price-container">
                                                <?php if ($cart_item['price_dis'] > 0): ?>
                                                    <span class="original-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                                    <span class="discounted-price">₹<?php echo number_format($after_discount, 2); ?></span>
                                                    <span class="discount-info"><?php echo ($cart_item['dis_type'] === 'percentage' ? $cart_item['price_dis'] . '% OFF' : '₹' . number_format($cart_item['price_dis'], 2) . ' OFF'); ?></span>
                                                <?php else: ?>
                                                    <span class="current-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="quantity-control">
                                                <button onclick="updateQuantity(<?php echo $cart_item['cart_id']; ?>, <?php echo $quantity_in_stock; ?>, -1)">-</button>
                                                <input type="number" id="quantity_<?php echo $cart_item['cart_id']; ?>" 
                                                       value="<?php echo $cart_item['quantity']; ?>" 
                                                       min="1" max="<?php echo $quantity_in_stock; ?>" 
                                                       <?php echo $disabled; ?>
                                                       onchange="updateQuantity(<?php echo $cart_item['cart_id']; ?>, <?php echo $quantity_in_stock; ?>)">
                                                <button onclick="updateQuantity(<?php echo $cart_item['cart_id']; ?>, <?php echo $quantity_in_stock; ?>, 1)">+</button>
                                            </div></div> </div>
                                    <div class="cart-item-actions">
                                        <a href="#" onclick="removeFromCart(<?php echo $cart_item['cart_id']; ?>)" class="action-link">Delete</a>
                                        <a href="#" onclick="moveToSaveForLater(<?php echo $cart_item['cart_id']; ?>, '<?php echo $product_id; ?>', event)" class="action-link">Save for later</a>
                                        <?php if (!$is_in_wishlist): ?>
                                            <a href="#" onclick="moveToWishlist(<?php echo $cart_item['cart_id']; ?>, '<?php echo $product_id; ?>')" class="action-link">Move to wishlist</a>
                                        <?php endif; ?>
                                        <a href="#" class="action-link">Share</a>
                                    </div> </div> <?php endforeach; ?></div> 
                    <?php endif; ?>
                </div>
                <div class="order-summary-container">
                <div class="coupon-container">
    <h3 class="cart-summary-title">Have a Coupon?</h3>
    <?php if (isset($_SESSION['coupon'])): ?>
        <div class="coupon-success">
            <i class="fas fa-check-circle"></i>
            Coupon "<?php echo $_SESSION['coupon']['coupon_code']; ?>" applied successfully!
            <a href="#" onclick="removeCoupon()" style="margin-left: auto; color: var(--error);">Remove</a>
        </div>
    <?php else: ?>
        <div class="coupon-input">
            <input type="text" id="coupon_code" placeholder="Enter coupon code">
            <button onclick="applyCoupon()" class="p">Apply</button>
        </div>
        <!-- The coupon message will appear here -->
        <div id="coupon-message" class=""></div>
    <?php endif; ?>
</div>
                    <div class="cart-summary">
                        <h3 class="cart-summary-title">Order Summary</h3>
                        <div class="summary-row" style="color: black !important;">
                            <span>Subtotal (<?php echo count(array_filter($cart_items, function($item) { return $item['is_selected']; })); ?> items):</span>
                            <span>₹<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="summary-row" style="color: black !important;">
                            <span>Discount:</span>
                            <span>- ₹<?php echo number_format($discount_total, 2); ?></span>
                        </div>
                        <?php if (isset($_SESSION['coupon'])): ?>
                        <div class="summary-row" style="color: black !important;" >
                            <span>Coupon Discount (<?php echo $_SESSION['coupon']['coupon_code']; ?>):</span>
                            <span>- ₹<?php echo number_format($coupon_discount, 2); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="summary-row" style="color: black !important;">
                            <span>Shipping:</span>
                            <span>₹<?php echo number_format($shipping_fee, 2); ?></span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span>₹<?php echo number_format($grand_total, 2); ?></span>
                        </div>
                        
                        <div class="estimated-delivery">
                            <i class="fas fa-truck delivery-icon"></i>
                            <span style="color: black !important;">Estimated delivery: <?php echo date('D, M j', strtotime('+3 days')); ?></span>
                        </div>
                        
                        <div class="progress-container">
                            <div class="progress-bar"></div>
                        </div>
                        <?php if ($subtotal < 499): ?>
                            <div class="free-shipping-message">
                                Spend ₹<?php echo number_format(499 - $subtotal, 2); ?> more to get free shipping!
                            </div>
                        <?php else: ?>
                            <div class="free-shipping-message" style="color: var(--success);">
                                <i class="fas fa-check-circle"></i> Congratulations! You've unlocked free shipping.
                            </div>
                        <?php endif; ?>
                        
                        <button class="checkout-btn" onclick="window.location.href='checkout.php?selected_only=1'" <?php echo !$any_selected ? 'disabled' : ''; ?>>
                            Proceed to Checkout 
                        </button></div></div></div>
            <?php if (count($saved_items) > 0): ?>
    <div class="saved-items-section">
        <h2>Saved for Later (<?php echo count($saved_items); ?>)</h2>
        <div class="saved-items-list">
            <?php foreach ($saved_items as $saved_item): 
                $product_id = $saved_item['product_id'];
                $price_mrp = $saved_item['price_mrp'];
                $dis_type = $saved_item['dis_type'];
                $price_dis = $saved_item['price_dis'];
                
                if ($dis_type === 'percentage') {
                    $after_discount = $price_mrp - ($price_mrp * $price_dis / 100);
                } elseif ($dis_type === 'fixed') {
                    $after_discount = $price_mrp - $price_dis;
                } else {
                    $after_discount = $price_mrp;
                }  
                
                // Get average rating and review count for saved items
                $rating_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
                $rating_stmt = $conn->prepare($rating_sql);
                $rating_stmt->bind_param("s", $product_id);
                $rating_stmt->execute();
                $rating_result = $rating_stmt->get_result();
                $rating_data = $rating_result->fetch_assoc();
                $avg_rating = $rating_data['avg_rating'] ?? 0;
                $review_count = $rating_data['review_count'] ?? 0;
                
                // Check if already in cart
                $check_cart_sql = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = '$product_id'";
                $check_cart_result = $conn->query($check_cart_sql);
                $is_in_cart = $check_cart_result->num_rows > 0;
            ?>
                <div class="saved-item-card">
                <div class="saved-item-image">
    <a href="product-details.php?product_id=<?= $saved_item['product_id'] ?>">
        <div class="image-hover-container">
            <img src="<?= htmlspecialchars($saved_item['image']) ?>" 
                 class="main-image" 
                 alt="<?= htmlspecialchars($saved_item['product_name']) ?>">
            <img src="<?= !empty($saved_item['image_hover']) ? htmlspecialchars($saved_item['image_hover']) : htmlspecialchars($saved_item['image']) ?>" 
                 class="hover-image" 
                 alt="<?= htmlspecialchars($saved_item['product_name']) ?>">
        </div></a></div>
                    <div class="saved-item-details">
                        <h3><?php echo htmlspecialchars($saved_item['product_name']); ?></h3>
                        <p class="category"><?php echo htmlspecialchars($saved_item['category']); ?> • <?php echo htmlspecialchars($saved_item['brand']); ?></p>
                        
                        <!-- Star Rating for Saved Items -->
                        <?php if ($avg_rating > 0): ?>
                            <div class="product-rating">
                                <div class="stars">
                                    <?php
                                    $full_stars = floor($avg_rating);
                                    $half_star = ($avg_rating - $full_stars) >= 0.5;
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
                                <span class="rating-count">(<?php echo $review_count; ?>)</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="saved-item-price">
                            <?php if ($price_dis > 0): ?>
                                <span class="original-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                <span class="discounted-price">₹<?php echo number_format($after_discount, 2); ?></span>
                                <span class="discount-info"><?php echo ($dis_type === 'percentage' ? $price_dis . '% OFF' : '₹' . number_format($price_dis, 2) . ' OFF'); ?></span>
                            <?php else: ?>
                                <span class="current-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                            <?php endif; ?>
                        </div> 
                        <div class="saved-item-actions">
                            <a href="#" onclick="removeFromSave(<?php echo $saved_item['save_id']; ?>)" class="action-link">Delete</a>
                            <?php if (!$is_in_cart): ?>
                                <a href="#" onclick="moveBackToCart(<?php echo $saved_item['save_id']; ?>, '<?php echo $product_id; ?>')" class="action-link">Move to Cart</a>
                            <?php endif; ?></div></div></div><?php endforeach; ?> </div> </div>
<?php endif; ?>
            <?php else: ?>
            <div class="empty-cart-container">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2 class="empty-cart-title">Your Cart is Empty</h2>
                <p class="empty-cart-message">Looks like you haven't added anything to your cart yet.</p>
                <a href="index.php" class="empty-cart-btn">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>
    <?php if (count($cart_items) > 0): ?>
<div class="recommendations-slider-container">
    <div class="recommendations-slider">
        <h2>You Might Also Like</h2>
        <div class="slider-arrow left" onclick="slideRecommendations(-1)"><i class="fas fa-chevron-left"></i></div>
        <div class="slider-arrow right" onclick="slideRecommendations(1)"><i class="fas fa-chevron-right"></i></div>
        <div class="recommendations-slider-content" id="recommendationsSlider">
            <?php
            $recommend_sql = "SELECT p.*, i.dis_type, i.price_dis, i.quantity 
                FROM add_product p
                LEFT JOIN inventory i ON p.product_id = i.product_id
                WHERE p.category IN (
                    SELECT DISTINCT category FROM add_product WHERE product_id IN (
                        SELECT product_id FROM cart WHERE user_id = $user_id
                    )
                ) AND p.product_id NOT IN (
                    SELECT product_id FROM cart WHERE user_id = $user_id
                ) LIMIT 12";
            $recommend_result = $conn->query($recommend_sql);
            if ($recommend_result->num_rows > 0) {
                while ($recommend_item = $recommend_result->fetch_assoc()) {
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
                    
                    // Get average rating and review count for recommended items
                    $rating_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM product_reviews WHERE product_id = ?";
                    $rating_stmt = $conn->prepare($rating_sql);
                    $rating_stmt->bind_param("s", $recommend_item['product_id']);
                    $rating_stmt->execute();
                    $rating_result = $rating_stmt->get_result();
                    $rating_data = $rating_result->fetch_assoc();
                    $avg_rating = $rating_data['avg_rating'] ?? 0;
                    $review_count = $rating_data['review_count'] ?? 0;
                    ?>  
                    <div class="recommendations-slider-item">
                        <a href="product-details.php?product_id=<?php echo $recommend_item['product_id']; ?>" class="recommendation-item">
                            <div class="recommendation-item-img-container">
                                <img src="<?php echo htmlspecialchars($recommend_item['image']); ?>" 
                                     class="main-image" 
                                     alt="<?php echo htmlspecialchars($recommend_item['product_name']); ?>">
                                <img src="<?php echo !empty($recommend_item['image_hover']) ? htmlspecialchars($recommend_item['image_hover']) : htmlspecialchars($recommend_item['image']); ?>" 
                                     class="hover-image" 
                                     alt="<?php echo htmlspecialchars($recommend_item['product_name']); ?>">
                            </div>
                            <div class="recommendation-item-content">
                                <h3><?php echo htmlspecialchars($recommend_item['product_name']); ?></h3>
                                
                              
                                <div class="rprice-container">
                                    <?php if ($price_dis > 0): ?>
                                        <span class="original-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                        <span class="discounted-price">₹<?php echo number_format($after_discount, 2); ?></span>
                                        <span class="discount-info"><?php echo ($dis_type === 'percentage' ? $price_dis . '% OFF' : '₹' . number_format($price_dis, 2) . ' OFF'); ?></span>
                                    <?php else: ?>
                                        <span class="current-price">₹<?php echo number_format($price_mrp, 2); ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="stock-message <?php echo $stock_class; ?>"><?php echo $stock_message; ?></p>

                                  <!-- Star Rating for Recommended Items -->
                                  <?php if ($avg_rating > 0): ?>
                                    <div class="product-rating">
                                        <div class="stars" style="margin-bottom: 10px;">
                                            <?php
                                            $full_stars = floor($avg_rating);
                                            $half_star = ($avg_rating - $full_stars) >= 0.5;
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
                                        <span  style="margin-bottom: 10px;" class="rating-count">(<?php echo $review_count; ?>)</span>
                                    </div>
                                <?php endif; ?>
                                
                                <button onclick="event.preventDefault(); addToCart('<?php echo $recommend_item['product_id']; ?>');" 
                                        class="add-to-cart" 
                                        <?php echo $disabled; ?>>
                                    <i class="fas fa-shopping-cart"></i>
                                    <?php echo ($quantity_in_stock == 0 ? 'Out of Stock' : 'Add to Cart'); ?>
                                </button>

                                
                            </div>
                        </a>
                    </div>
                    <?php
                }
            }
            ?>
        </div>
    </div>
</div>
<?php endif; ?>
    <div class="foot">
        <?php include 'footer.php'; ?>
    </div>
</body>
</html>