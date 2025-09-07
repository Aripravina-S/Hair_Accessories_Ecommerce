<?php
ob_start();
include('db.php'); // Include the database connection file
include('navbar.php');
// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); // Redirect to login page
    exit();
}
$user_id = $_SESSION['user_id']; // Get the user_id from session

// Fetch orders sorted by order_id and order_date
$sql = "SELECT o.order_id, o.product_id, b.product_name, b.image, o.quantity, o.price AS original_price, 
               o.order_date, o.bill_no, i.dis_type, i.price_dis, o.tracking_status, o.last_status_update 
        FROM orders o
        JOIN add_product b ON o.product_id = b.product_id
        JOIN inventory i ON b.product_id = i.product_id
        WHERE o.user_id = ?
        ORDER BY o.order_id, o.order_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Group orders by order_id
$grouped_orders = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['order_id'];
    if (!isset($grouped_orders[$order_id])) {
        $grouped_orders[$order_id] = [
            'order_id' => $order_id,
            'order_date' => $row['order_date'],
            'bill_no' => $row['bill_no'],
            'tracking_status' => $row['tracking_status'],
            'last_status_update' => $row['last_status_update'],
            'products' => []
        ];
    }
    // Calculate discounted price
    $after_discount = $row['original_price'];
    if ($row['dis_type'] === 'percentage') {
        $after_discount -= ($row['original_price'] * $row['price_dis']) / 100;
    } elseif ($row['dis_type'] === 'fixed') {
        $after_discount -= $row['price_dis'];
    }
    $after_discount = max($after_discount, 0);
    // Add product to this order
    $grouped_orders[$order_id]['products'][] = [
        'product_name' => $row['product_name'],
        'product_id' => $row['product_id'],
        'image' => $row['image'],
        'quantity' => $row['quantity'],
        'original_price' => $row['original_price'],
        'discounted_price' => $after_discount,
        'has_discount' => ($row['price_dis'] > 0)
    ];
}

$grouped_orders = array_values($grouped_orders);
usort($grouped_orders, function ($a, $b) {
    return strtotime($b['order_date']) - strtotime($a['order_date']);
});

// Function to update order status based on time elapsed
function updateOrderStatus($conn, $user_id) {
    // Get all orders for this user that aren't delivered or cancelled
    $sql = "SELECT order_id, order_date, tracking_status, last_status_update 
            FROM orders 
            WHERE user_id = ? AND tracking_status NOT IN ('Delivered', 'Cancelled')
            GROUP BY order_id";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($order = $result->fetch_assoc()) {
        $order_date = new DateTime($order['order_date']);
        $current_date = new DateTime();
        $interval = $current_date->diff($order_date);
        
        // Calculate total hours since order was placed
        $total_hours = ($interval->days * 24) + $interval->h;
        $total_hours += $interval->i / 60; // Add minutes as fraction of an hour
        
        $new_status = $order['tracking_status'];
        $status_changed = false;

        // Determine new status based on hours passed
        if ($total_hours >= 120) { // 5 days (120 hours)
            $new_status = 'Delivered';
        } elseif ($total_hours >= 96) { // 4 days
            $new_status = 'Out for Delivery';
        } elseif ($total_hours >= 48) { // 2 days
            $new_status = 'Shipped';
        } elseif ($total_hours >= 24) { // 1 day
            $new_status = 'Processing';
        }
        
        // Only update if status has actually changed
        if ($new_status != $order['tracking_status']) {
            $status_changed = true;
        }

        // If status changed, update it
        if ($status_changed) {
            $update_sql = "UPDATE orders 
                          SET tracking_status = ?, last_status_update = NOW() 
                          WHERE order_id = ? AND user_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sii", $new_status, $order['order_id'], $user_id);
            $update_stmt->execute();
        }
    }
}

// Call the function to update statuses when page loads
updateOrderStatus($conn, $user_id);

// Handle order cancellation if requested
// Handle order cancellation if requested
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    
    // First check if the order is still in Processing status
    $check_sql = "SELECT tracking_status FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $order_id, $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $order = $check_result->fetch_assoc();
        if ($order['tracking_status'] === 'Processing') {
            // Get all products in this order
            $products_sql = "SELECT product_id, quantity FROM orders WHERE order_id = ?";
            $products_stmt = $conn->prepare($products_sql);
            $products_stmt->bind_param("i", $order_id);
            $products_stmt->execute();
            $products_result = $products_stmt->get_result();
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Update each product's quantity in inventory
                while ($product = $products_result->fetch_assoc()) {
                    $update_inventory_sql = "UPDATE inventory SET quantity = quantity + ? WHERE product_id = ?";
                    $update_stmt = $conn->prepare($update_inventory_sql);
                    $update_stmt->bind_param("is", $product['quantity'], $product['product_id']);
                    $update_stmt->execute();
                }
                
                // Update order status to Cancelled
                $update_order_sql = "UPDATE orders SET tracking_status = 'Cancelled', last_status_update = NOW() WHERE order_id = ?";
                $update_order_stmt = $conn->prepare($update_order_sql);
                $update_order_stmt->bind_param("i", $order_id);
                $update_order_stmt->execute();
                
                // Commit transaction
                $conn->commit();
                
                $_SESSION['success_message'] = "Order #$order_id has been cancelled successfully and quantities restored.";
                ob_end_clean(); // Clean the buffer before redirect
                header("Location: orders.php");
                exit();
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $_SESSION['error_message'] = "Failed to cancel order. Please try again.";
                ob_end_clean(); // Clean the buffer before redirect
                header("Location: orders.php");
                exit();
            }
        } else {
            $_SESSION['error_message'] = "Order can only be cancelled while in Processing status.";
            ob_end_clean(); // Clean the buffer before redirect
            header("Location: orders.php");
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Order not found or you don't have permission to cancel it.";
        ob_end_clean(); // Clean the buffer before redirect
        header("Location: orders.php");
        exit();
    }
}

// At the very end of the file, before any HTML output:
ob_end_flush(); // Send the buffered output
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="in.css">
    <link rel="stylesheet" href="orderss.css">
    <style>
        /* Add smooth transition for progress bar */
        .progress-fill {
            transition: width 0.5s ease-out, background-color 0.3s ease;
        }
        
        /* Animation for active steps */
        .step-icon.active {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
    </style>
</head>

<body>
    <div class="container">
        <button onclick="window.location.href='index.php'" class="back-btn">
        <i class="fas fa-chevron-left"></i>
        </button>
        <h1>My Orders</h1>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success" style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger" style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
            </div>
        <?php endif; ?>
        
        <div class="order-filter">
            <select id="orderFilter" class="filter-select" onchange="filterOrders()">
                <option value="all">All Orders</option>
                <option value="30days">Past 30 Days</option>
                <option value="3months">Past 3 Months</option>
                <?php
                // Generate year options dynamically (last 4 years)
                $currentYear = date('Y');
                for ($i = 0; $i < 4; $i++) {
                    $year = $currentYear - $i;
                    echo "<option value='year-$year'>$year</option>";
                }
                ?>
                <option value="archived">Archived Orders</option>
            </select>
        </div>
        <?php if (!empty($grouped_orders)): ?>
            <div class="order-cards">
                <?php foreach ($grouped_orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <h3>Order #<?= htmlspecialchars($order['order_id']); ?></h3>
                            <span class="tracking-status status-<?= strtolower(str_replace(' ', '-', $order['tracking_status'])); ?>">
                                <?= htmlspecialchars($order['tracking_status']); ?>
                            </span>
                        </div>
                        <div class="order-details">
                            <div class="order-detail-row">
                                <span class="detail-label">Ordered on:</span>
                                <span><?= date('M d, Y h:i A', strtotime($order['order_date'])); ?></span>
                            </div>
                            <div class="order-detail-row">
                                <span class="detail-label">Bill No:</span>
                                <span><?= htmlspecialchars($order['bill_no']); ?></span>
                            </div>
                            <div class="order-detail-row">
                                <span class="detail-label">Items:</span>
                                <span><?= count($order['products']); ?></span>
                            </div>
                        </div>
                        <div class="products-list">
                            <?php foreach ($order['products'] as $product): ?>
                                <div class="product-item">
                                    <a href="product-details.php?product_id=<?= htmlspecialchars($product['product_id']); ?>"
                                        class="product-link">
                                        <img src="<?= htmlspecialchars($product['image']); ?>"
                                            alt="<?= htmlspecialchars($product['product_name']); ?>" class="product-image">
                                        <div class="product-info">
                                            <div class="product-name"><?= htmlspecialchars($product['product_name']); ?></div>
                                            <div class="product-meta">
                                                <span class="product-quantity">Qty:
                                                    <?= htmlspecialchars($product['quantity']); ?></span>
                                            </div>
                                        </div>
                                    </a>
                                    <div class="price-info">
                                        <?php if ($product['has_discount']): ?>
                                            <div class="original-price">₹<?= number_format($product['original_price'], 2); ?></div>
                                            <div class="discounted-price">₹<?= number_format($product['discounted_price'], 2); ?></div>
                                        <?php else: ?>
                                            <div>₹<?= number_format($product['original_price'], 2); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php
                        // Calculate total for this order
                        $total = 0;
                        foreach ($order['products'] as $product) {
                            $total += $product['has_discount']
                                ? ($product['discounted_price'] * $product['quantity'])
                                : ($product['original_price'] * $product['quantity']);
                        }
                        ?>

                        <div class="order-footer">
                            <div class="button-group">
                                <button class="track-btn"
                                    onclick="openTrackingModal('<?= $order['order_id']; ?>', '<?= $order['tracking_status']; ?>', '<?= $order['order_date']; ?>', '<?= $order['last_status_update']; ?>')">
                                    <i class="fas fa-truck"></i> Track Order
                                </button>
                                <?php if ($order['tracking_status'] === 'Processing'): ?>
                                    <form method="post" style="display: inline;  margin-top: 20px;">
                                        <input type="hidden" name="order_id" value="<?= $order['order_id']; ?>">
                                        <button type="submit" name="cancel_order" class="cancel-btn" onclick="return confirm('Are you sure you want to cancel this order?')">
                                            <i class="fas fa-times-circle"></i> Cancel Order
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="detail-label">Total:</span>
                                <span class="discounted-price">₹<?= number_format($total, 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-orders">
                <i class="fas fa-shopping-bag"></i>
                <p>You have no past orders.</p>
                <button class="track-btn" onclick="window.location.href='index.php'">Start Shopping</button>
            </div>
        <?php endif; ?>
    </div>
    <!-- Tracking Modal -->
    <div class="modal-overlay" id="trackingModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Order Tracking</h3>
                <button class="close-modal" onclick="closeTrackingModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="order-summary" id="orderSummary">
                    <!-- Order summary will be populated dynamically -->
                </div>
                <div class="tracking-progress-container">
                    <h4>Shipment Progress</h4>
                    <div class="tracking-progress">
                        <div class="progress-line">
                            <div class="progress-fill" id="progressFill"></div>
                        </div>
                        <div class="tracking-step" id="orderPlacedStep">
                            <div class="step-icon" id="orderPlacedIcon">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                            <div class="step-label" id="orderPlacedLabel">Order Placed</div>
                            <div class="step-datetime" id="orderPlacedDate"></div>
                        </div>
                        <div class="tracking-step" id="processingStep">
                            <div class="step-icon" id="processingIcon">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="step-label" id="processingLabel">Processing</div>
                            <div class="step-datetime" id="processingDate"></div>
                        </div>
                        <div class="tracking-step" id="shippedStep">
                            <div class="step-icon" id="shippedIcon">
                                <i class="fas fa-truck"></i>
                            </div>
                            <div class="step-label" id="shippedLabel">Shipped</div>
                            <div class="step-datetime" id="shippedDate"></div>
                        </div>
                        <div class="tracking-step" id="outForDeliveryStep">
                            <div class="step-icon" id="outForDeliveryIcon">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                            <div class="step-label" id="outForDeliveryLabel">Out for Delivery</div>
                            <div class="step-datetime" id="outForDeliveryDate"></div>
                        </div>
                        <div class="tracking-step" id="deliveredStep">
                            <div class="step-icon" id="deliveredIcon">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="step-label" id="deliveredLabel">Delivered</div>
                            <div class="step-datetime" id="deliveredDate"></div>
                        </div>
                    </div>
                    <div class="time-remaining" id="timeRemaining">
                        <!-- Time remaining to next status will be shown here -->
                    </div>
                </div>
                <div id="cancelledInfo" style="display: none;">
                    <div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-top: 20px;">
                        <h4 style="margin-top: 0;"><i class="fas fa-exclamation-circle"></i> Order Cancelled</h4>
                        <p style="margin-bottom: 0;">This order has been cancelled. If you did not request this
                            cancellation, please contact customer support.</p>
                    </div>
                </div>
                <div style="margin-top: 30px;">
                    <h4 style="color:black;">Need Help?</h4>
                    <p style="color:black;">If you have any questions about your order, feel free to contact our customer support team.</p>
                    <button class="track-btn" style="background: #4caf50;">
                        <i class="fas fa-headset"></i> Contact Support
                    </button>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Function to open tracking modal
        function openTrackingModal(orderId, status, orderDate, lastStatusUpdate) {
            // Show the modal
            document.getElementById('trackingModal').classList.add('active');

            // Populate order summary
            const orderSummary = document.getElementById('orderSummary');
            orderSummary.innerHTML = `
                <div class="summary-item">
                    <span class="summary-label">Order ID:</span> ${orderId}
                </div>
                <div class="summary-item">
                    <span class="summary-label">Status:</span> ${status}
                </div>
                <div class="summary-item">
                    <span class="summary-label">Order Date:</span> ${formatDate(orderDate)}
                </div>
                <div class="summary-item">
                    <span class="summary-label">Last Update:</span> ${formatDate(lastStatusUpdate)}
                </div>
                <div class="summary-item">
                    <span class="summary-label">Estimated Delivery:</span> ${getEstimatedDeliveryDate(orderDate)}
                </div>`;

            // Reset all steps first
            resetAllSteps();
            
            // Set order placed date (always shown)
            document.getElementById('orderPlacedDate').textContent = formatDate(orderDate);
            
            // Set progress based on current status
            const progressFill = document.getElementById('progressFill');
            let progressPercentage = 0;
            
            // Calculate dates based on order date and status progression logic
            const orderDateObj = new Date(orderDate);
            const lastUpdateObj = new Date(lastStatusUpdate);
            const currentDate = new Date();
            
            // Calculate time differences in hours
            const hoursSinceOrder = (currentDate - orderDateObj) / (1000 * 60 * 60);
            
            // Calculate the actual dates for each status based on the business logic
            const processingDate = new Date(orderDateObj.getTime() + 24 * 60 * 60 * 1000); // +1 day
            const shippedDate = new Date(orderDateObj.getTime() + 48 * 60 * 60 * 1000); // +2 days
            const outForDeliveryDate = new Date(orderDateObj.getTime() + 96 * 60 * 60 * 1000); // +4 days
            const deliveredDate = new Date(orderDateObj.getTime() + 120 * 60 * 60 * 1000); // +5 days

            if (status === 'Cancelled') {
                handleCancelledOrder();
                return;
            }

            // Set active steps based on status
            setStepActive('orderPlacedStep', true);
            
            // Set dates for each step based on actual progression
            document.getElementById('processingDate').textContent = status === 'Order Placed' ? 
                'Expected: ' + formatDate(processingDate) : 
                formatDate(status === 'Processing' ? lastUpdateObj : processingDate);
            
            document.getElementById('shippedDate').textContent = ['Order Placed', 'Processing'].includes(status) ? 
                'Expected: ' + formatDate(shippedDate) : 
                formatDate(status === 'Shipped' ? lastUpdateObj : shippedDate);
            
            document.getElementById('outForDeliveryDate').textContent = ['Order Placed', 'Processing', 'Shipped'].includes(status) ? 
                'Expected: ' + formatDate(outForDeliveryDate) : 
                formatDate(status === 'Out for Delivery' ? lastUpdateObj : outForDeliveryDate);
            
            document.getElementById('deliveredDate').textContent = status === 'Delivered' ? 
                formatDate(lastUpdateObj) : 
                'Expected: ' + formatDate(deliveredDate);

            if (status === 'Processing') {
                // Calculate progress towards next status (Shipped)
                const timeToNextStatus = shippedDate - currentDate;
                const totalTimeBetweenStatuses = shippedDate - processingDate;
                const progressBetweenStatuses = 1 - (timeToNextStatus / totalTimeBetweenStatuses);
                
                // Cap progress between 0 and 1
                const cappedProgress = Math.max(0, Math.min(1, progressBetweenStatuses));
                progressPercentage = 25 + (cappedProgress * 25); // 25-50%
                
                setStepActive('processingStep', true);
                
                // Show time remaining to next status
                showTimeRemaining(currentDate, shippedDate, 'Shipped');
            } else if (status === 'Shipped') {
                // Calculate progress towards next status (Out for Delivery)
                const timeToNextStatus = outForDeliveryDate - currentDate;
                const totalTimeBetweenStatuses = outForDeliveryDate - shippedDate;
                const progressBetweenStatuses = 1 - (timeToNextStatus / totalTimeBetweenStatuses);
                
                // Cap progress between 0 and 1
                const cappedProgress = Math.max(0, Math.min(1, progressBetweenStatuses));
                progressPercentage = 50 + (cappedProgress * 25); // 50-75%
                
                setStepActive('processingStep', true);
                setStepActive('shippedStep', true);
                
                // Show time remaining to next status
                showTimeRemaining(currentDate, outForDeliveryDate, 'Out for Delivery');
            } else if (status === 'Out for Delivery') {
                // Calculate progress towards next status (Delivered)
                const timeToNextStatus = deliveredDate - currentDate;
                const totalTimeBetweenStatuses = deliveredDate - outForDeliveryDate;
                const progressBetweenStatuses = 1 - (timeToNextStatus / totalTimeBetweenStatuses);
                
                // Cap progress between 0 and 1
                const cappedProgress = Math.max(0, Math.min(1, progressBetweenStatuses));
                progressPercentage = 75 + (cappedProgress * 25); // 75-100%
                
                setStepActive('processingStep', true);
                setStepActive('shippedStep', true);
                setStepActive('outForDeliveryStep', true);
                
                // Show time remaining to next status
                showTimeRemaining(currentDate, deliveredDate, 'Delivered');
            } else if (status === 'Delivered') {
                progressPercentage = 100;
                setAllStepsActive(true);
                
                // Show delivery completed message
                document.getElementById('timeRemaining').innerHTML = `
                    <div class="time-remaining-message">
                        <i class="fas fa-check-circle"></i> Your order has been delivered!
                    </div>`;
            }

            // Update progress bar
            progressFill.style.width = `${progressPercentage}%`;
            
            // Start progress animation if not delivered
            if (status !== 'Delivered') {
                startProgressAnimation(orderId, orderDateObj, status);
            }
        }

        // Function to animate progress bar in real-time
        function startProgressAnimation(orderId, orderDate, currentStatus) {
            // Clear any existing interval
            if (window.progressInterval) {
                clearInterval(window.progressInterval);
            }
            
            // Set up new interval to update progress every minute
            window.progressInterval = setInterval(() => {
                const now = new Date();
                const progressFill = document.getElementById('progressFill');
                let progressPercentage = 0;
                
                // Calculate time since order was placed in hours
                const hoursSinceOrder = (now - orderDate) / (1000 * 60 * 60);
                
                // Calculate dates for each status
                const processingDate = new Date(orderDate.getTime() + 24 * 60 * 60 * 1000); // +1 day
                const shippedDate = new Date(orderDate.getTime() + 48 * 60 * 60 * 1000); // +2 days
                const outForDeliveryDate = new Date(orderDate.getTime() + 96 * 60 * 60 * 1000); // +4 days
                const deliveredDate = new Date(orderDate.getTime() + 120 * 60 * 60 * 1000); // +5 days
                
                // Update progress based on current status
                if (currentStatus === 'Processing') {
                    const timeToNextStatus = shippedDate - now;
                    const totalTimeBetweenStatuses = shippedDate - processingDate;
                    const progressBetweenStatuses = 1 - (timeToNextStatus / totalTimeBetweenStatuses);
                    const cappedProgress = Math.max(0, Math.min(1, progressBetweenStatuses));
                    progressPercentage = 25 + (cappedProgress * 25);
                    
                    // Update time remaining display
                    showTimeRemaining(now, shippedDate, 'Shipped');
                } else if (currentStatus === 'Shipped') {
                    const timeToNextStatus = outForDeliveryDate - now;
                    const totalTimeBetweenStatuses = outForDeliveryDate - shippedDate;
                    const progressBetweenStatuses = 1 - (timeToNextStatus / totalTimeBetweenStatuses);
                    const cappedProgress = Math.max(0, Math.min(1, progressBetweenStatuses));
                    progressPercentage = 50 + (cappedProgress * 25);
                    
                    // Update time remaining display
                    showTimeRemaining(now, outForDeliveryDate, 'Out for Delivery');
                } else if (currentStatus === 'Out for Delivery') {
                    const timeToNextStatus = deliveredDate - now;
                    const totalTimeBetweenStatuses = deliveredDate - outForDeliveryDate;
                    const progressBetweenStatuses = 1 - (timeToNextStatus / totalTimeBetweenStatuses);
                    const cappedProgress = Math.max(0, Math.min(1, progressBetweenStatuses));
                    progressPercentage = 75 + (cappedProgress * 25);
                    
                    // Update time remaining display
                    showTimeRemaining(now, deliveredDate, 'Delivered');
                }
                
                // Update progress bar
                progressFill.style.width = `${progressPercentage}%`;
                
                // Check if we should move to next status
                if (hoursSinceOrder >= 120 && currentStatus !== 'Delivered') {
                    // Order should be delivered
                    clearInterval(window.progressInterval);
                    location.reload(); // Refresh to show new status
                } else if (hoursSinceOrder >= 96 && currentStatus !== 'Out for Delivery' && currentStatus !== 'Delivered') {
                    // Order should be out for delivery
                    clearInterval(window.progressInterval);
                    location.reload();
                } else if (hoursSinceOrder >= 48 && currentStatus !== 'Shipped' && currentStatus !== 'Out for Delivery' && currentStatus !== 'Delivered') {
                    // Order should be shipped
                    clearInterval(window.progressInterval);
                    location.reload();
                } else if (hoursSinceOrder >= 24 && currentStatus === 'Order Placed') {
                    // Order should be processing
                    clearInterval(window.progressInterval);
                    location.reload();
                }
                
            }, 60000); // Update every minute
        }

        // Function to show time remaining to next status
        function showTimeRemaining(currentDate, nextStatusDate, nextStatusName) {
            const timeRemainingElem = document.getElementById('timeRemaining');
            const timeDiff = nextStatusDate - currentDate;
            
            if (timeDiff <= 0) {
                timeRemainingElem.innerHTML = `
                    <div class="time-remaining-message">
                        <i class="fas fa-clock"></i> Your order should update to ${nextStatusName} soon.
                    </div>`;
                return;
            }
            
            // Calculate days, hours, minutes
            const days = Math.floor(timeDiff / (1000 * 60 * 60 * 24));
            const hours = Math.floor((timeDiff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((timeDiff % (1000 * 60 * 60)) / (1000 * 60));
            
            let timeString = '';
            if (days > 0) {
                timeString += `${days} day${days !== 1 ? 's' : ''} `;
            }
            if (hours > 0 || days > 0) {
                timeString += `${hours} hour${hours !== 1 ? 's' : ''} `;
            }
            timeString += `${minutes} minute${minutes !== 1 ? 's' : ''}`;
            
            timeRemainingElem.innerHTML = `
                <div class="time-remaining-message">
                    <i class="fas fa-clock"></i> Estimated time to ${nextStatusName}: ${timeString}
                </div>`;
        }

        // Helper functions
        function resetAllSteps() {
            const steps = ['orderPlacedStep', 'processingStep', 'shippedStep', 'outForDeliveryStep', 'deliveredStep'];
            steps.forEach(step => {
                document.getElementById(step).classList.remove('active');
                const icon = document.getElementById(step.replace('Step', 'Icon'));
                const label = document.getElementById(step.replace('Step', 'Label'));
                icon.classList.remove('active');
                label.classList.remove('active');
                icon.style.backgroundColor = '';
            });
            
            // Reset progress bar
            document.getElementById('progressFill').style.width = '0%';
            document.getElementById('progressFill').style.backgroundColor = '';
            document.getElementById('cancelledInfo').style.display = 'none';
            document.getElementById('timeRemaining').innerHTML = '';
            
            // Clear any existing interval
            if (window.progressInterval) {
                clearInterval(window.progressInterval);
            }
        }

        function setStepActive(stepId, isActive) {
            const step = document.getElementById(stepId);
            const icon = document.getElementById(stepId.replace('Step', 'Icon'));
            const label = document.getElementById(stepId.replace('Step', 'Label'));

            if (isActive) {
                step.classList.add('active');
                icon.classList.add('active');
                label.classList.add('active');
            }
        }

        function setAllStepsActive(isActive) {
            const steps = ['orderPlacedStep', 'processingStep', 'shippedStep', 'outForDeliveryStep', 'deliveredStep'];
            steps.forEach(step => setStepActive(step, isActive));
        }

        function handleCancelledOrder() {
            // Show cancelled info
            document.getElementById('cancelledInfo').style.display = 'block';
            document.getElementById('progressFill').style.width = '0%';
            document.getElementById('progressFill').style.backgroundColor = '#dc3545';
            // Only order placed step is active
            setStepActive('orderPlacedStep', true);
            document.getElementById('orderPlacedIcon').style.backgroundColor = '#dc3545';
        }

        function getEstimatedDeliveryDate(orderDate) {
            const date = new Date(orderDate);
            date.setHours(date.getHours() + 120); // 5 days (120 hours) after order date
            return formatDate(date);
        }

        // Function to format date
        function formatDate(dateString) {
            if (typeof dateString === 'string') {
                dateString = new Date(dateString);
            }
            const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
            return dateString.toLocaleDateString('en-US', options);
        }

        // Function to close tracking modal
        function closeTrackingModal() {
            document.getElementById('trackingModal').classList.remove('active');
            // Clear any progress interval when modal closes
            if (window.progressInterval) {
                clearInterval(window.progressInterval);
            }
        }

        // Close modal when clicking outside of it
        window.addEventListener('click', function (event) {
            const modal = document.getElementById('trackingModal');
            if (event.target === modal) {
                closeTrackingModal();
            }
        });

        // Function to filter orders based on selection
        function filterOrders() {
            const filterValue = document.getElementById('orderFilter').value;
            const orderCards = document.querySelectorAll('.order-card');
            const currentDate = new Date();
            
            orderCards.forEach(card => {
                const orderDateText = card.querySelector('.order-detail-row span').textContent;
                const orderDate = new Date(orderDateText);
                const status = card.querySelector('.tracking-status').textContent;
                
                card.style.display = 'block'; // Reset display
                
                if (filterValue === 'all') {
                    return; // Show all cards
                } else if (filterValue === '30days') {
                    const thirtyDaysAgo = new Date();
                    thirtyDaysAgo.setDate(currentDate.getDate() - 30);
                    if (orderDate < thirtyDaysAgo) {
                        card.style.display = 'none';
                    }
                } else if (filterValue === '3months') {
                    const threeMonthsAgo = new Date();
                    threeMonthsAgo.setMonth(currentDate.getMonth() - 3);
                    if (orderDate < threeMonthsAgo) {
                        card.style.display = 'none';
                    }
                } else if (filterValue.startsWith('year-')) {
                    const year = filterValue.split('-')[1];
                    if (orderDate.getFullYear() != year) {
                        card.style.display = 'none';
                    }
                } else if (filterValue === 'archived') {
                    const isArchived = status === 'Cancelled' || 
                                     (status === 'Delivered' && 
                                      (currentDate - orderDate) > (1000 * 60 * 60 * 24 * 180)); // Older than 6 months
                    if (!isArchived) {
                        card.style.display = 'none';
                    }
                }
            });
        }
    </script>
    <?php include 'footer.php'; ?>
</body>

</html>