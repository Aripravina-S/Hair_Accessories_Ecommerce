<?php
include('db.php');
include 'navbar.php';

$user_id = $_SESSION['user_id'];

// Check for billing info in session
if (!isset($_SESSION['customer_name'], $_SESSION['customer_address'], $_SESSION['contact_info'])) {
    header("Location: checkout.php");
    exit();
}
// ===== END OF HEADER CODE ===== //

// Then include other files

// Fetch cart items again
$sql = "SELECT c.cart_id, c.product_id, c.quantity, b.product_name, b.price_mrp AS original_price, b.image, 
        i.dis_type, i.price_dis 
        FROM cart c
        JOIN add_product b ON c.product_id = b.product_id 
        JOIN inventory i ON b.product_id = i.product_id 
        WHERE c.user_id = $user_id AND c.is_selected = 1";
$result = $conn->query($sql);

// Calculate order totals
$subtotal = 0;
$discount = 0;
$coupon_discount = 0;
$shipping_fee = 0;
$total = 0;

// Store items for display
$items = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $price_mrp = $row['original_price'];
        $dis_type = $row['dis_type'];
        $price_dis = $row['price_dis'];
        
        // Calculate the price after item discount
        if ($dis_type === 'percentage') {
            $after_discount = $price_mrp - ($price_mrp * $price_dis / 100);
        } elseif ($dis_type === 'fixed') {
            $after_discount = $price_mrp - $price_dis;
        } else {
            $after_discount = $price_mrp;
        }
        
        $item_total = $after_discount * $row['quantity'];
        $subtotal += $item_total;
        $item_discount = ($price_mrp - $after_discount) * $row['quantity'];
        $discount += $item_discount;

        // Store item details
        $items[] = [
            'name' => $row['product_name'],
            'quantity' => $row['quantity'],
            'price' => $after_discount, // Use the discounted price instead of original
            'original_price' => $price_mrp,
            'discount' => $item_discount,
            'product_id' => $row['product_id']
        ];
    }
}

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
    }
}

// Calculate shipping fee (free shipping for orders over ₹499)
$shipping_fee = ($subtotal - $coupon_discount) > 499 ? 0 : 50;

// Calculate the grand total
$total = ($subtotal - $coupon_discount) + $shipping_fee;

// Process payment form submission and order processing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
    $payment_type = $_POST['payment_method'];  // Selected payment method

    // Additional payment details based on method
    $payment_details = '';
    if ($payment_type == 'UPI') {
        $payment_details = isset($_POST['upi_id']) ? $_POST['upi_id'] : '';
        // Add selected wallet info if available
        if (isset($_POST['selected_wallet']) && !empty($_POST['selected_wallet'])) {
            $payment_details .= ' via ' . $_POST['selected_wallet'];
        }
    } elseif ($payment_type == 'Credit Card' || $payment_type == 'Debit Card') {
        $card_number = isset($_POST['card_number']) ? substr(str_replace(' ', '', $_POST['card_number']), -4) : '';
        $card_name = isset($_POST['card_name']) ? $_POST['card_name'] : '';
        $payment_details = "Card: **** **** **** $card_number, Name: $card_name";
    }

    // Retrieve billing info from session
    $customer_name = $_SESSION['customer_name'];
    $customer_address = $_SESSION['customer_address'];
    $contact_info = $_SESSION['contact_info'];

    // Generate unique bill number
    $bill_sql = "SELECT MAX(CAST(SUBSTRING(bill_no, 2) AS UNSIGNED)) AS max_bill FROM sales";
    $bill_result = $conn->query($bill_sql);
    $bill_row = $bill_result->fetch_assoc();
    $bill_number = $bill_row['max_bill'] + 1;
    $next_bill_no = 'B' . str_pad($bill_number, 3, '0', STR_PAD_LEFT);

    // Generate order ID
    $next_order_id = '20250' . str_pad($bill_number, 3, '0', STR_PAD_LEFT);

    // Generate Sale ID
    $sale_sql = "SELECT MAX(sale_id) AS max_sale_id FROM sales";
    $sale_result = $conn->query($sale_sql);
    $sale_row = $sale_result->fetch_assoc();
    $next_sale_id = (!empty($sale_row['max_sale_id'])) ? $sale_row['max_sale_id'] + 1 : 1;

    // Generate Customer ID
    $current_date = date("ydm");
    $customer_sql = "SELECT MAX(CAST(SUBSTRING(customer_id, 7) AS UNSIGNED)) AS max_serial FROM customers WHERE customer_id LIKE '$current_date%'";
    $customer_result = $conn->query($customer_sql);

    if ($customer_result) {
        $customer_row = $customer_result->fetch_assoc();
        $serial_number = isset($customer_row['max_serial']) && !empty($customer_row['max_serial']) ? $customer_row['max_serial'] + 1 : 1;
        $serial_number_padded = str_pad($serial_number, 3, '0', STR_PAD_LEFT);
        $next_customer_id = $current_date . $serial_number_padded;
    } else {
        $next_customer_id = null;
        $error_msg = "Error fetching customer ID";
    }

    // Insert customer details
    $insert_customer = "INSERT INTO customers (customer_id, customer_name, customer_address, contact_info) 
                        VALUES ('$next_customer_id', '$customer_name', '$customer_address', '$contact_info')";
    if ($conn->query($insert_customer) === TRUE) {
        $customer_id = $next_customer_id;

        // Calculate the per-item total including all discounts and shipping
        $item_count = count($items);
        $shipping_per_item = $shipping_fee / $item_count;
        $coupon_discount_per_item = $coupon_discount / $item_count;

        // Insert sales details for each cart item
        $result->data_seek(0);
        
        if ($result->num_rows == 0 && !empty($items)) {
            foreach ($items as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                $sold_price = $item['price'];
                $item_total = ($sold_price * $quantity) - $coupon_discount_per_item + $shipping_per_item;
                
                $insert_sale = "INSERT INTO sales (sale_id, date, bill_no, payment_type, product_id, customer_id, quantity, sold_price, total_amount, payment_details) 
                                VALUES ($next_sale_id, CURDATE(), '$next_bill_no', '$payment_type', '$product_id', '$customer_id', $quantity, $sold_price, $item_total, '$payment_details')";
                
                $conn->query($insert_sale);
                $next_sale_id++;
            }
        } else {
            while ($cart_item = $result->fetch_assoc()) {
                $product_id = $cart_item['product_id'];
                $quantity = $cart_item['quantity'];
                $after_discount = (float) $cart_item['original_price'];
                if ($cart_item['dis_type'] === 'percentage') {
                    $after_discount -= ($after_discount * (float) $cart_item['price_dis']) / 100;
                } elseif ($cart_item['dis_type'] === 'fixed') {
                    $after_discount -= (float) $cart_item['price_dis'];
                }
                $sold_price = $after_discount;
                $item_total = ($sold_price * $quantity) - $coupon_discount_per_item + $shipping_per_item;

                $insert_sale = "INSERT INTO sales (sale_id, date, bill_no, payment_type, product_id, customer_id, quantity, sold_price, total_amount, payment_details) 
                                VALUES ($next_sale_id, CURDATE(), '$next_bill_no', '$payment_type', '$product_id', '$customer_id', $quantity, $sold_price, $item_total, '$payment_details')";
                
                $conn->query($insert_sale);
                $next_sale_id++;
            }
        }

        // Re-query cart items for order insertion
        $result = $conn->query($sql);
        if ($result->num_rows > 0) {
            while ($cart_item = $result->fetch_assoc()) {
                $product_id = $cart_item['product_id'];
                $quantity = $cart_item['quantity'];
                $price = $cart_item['original_price'];
                $insert_order = "INSERT INTO orders (order_id, user_id, product_id, quantity, price, order_date, bill_no, customer_name, customer_address, contact_info) 
                                VALUES ('$next_order_id', $user_id, '$product_id', $quantity, '$price', CURDATE(), '$next_bill_no', '$customer_name', '$customer_address', '$contact_info')";
                $conn->query($insert_order);
            }
        } else if (!empty($items)) {
            foreach ($items as $item) {
                $product_id = $item['product_id'];
                $quantity = $item['quantity'];
                $price = $item['original_price'];
                $insert_order = "INSERT INTO orders (order_id, user_id, product_id, quantity, price, order_date, bill_no, customer_name, customer_address, contact_info) 
                                VALUES ('$next_order_id', $user_id, '$product_id', $quantity, '$price', CURDATE(), '$next_bill_no', '$customer_name', '$customer_address', '$contact_info')";
                $conn->query($insert_order);
            }
        }

        // Clear the cart
        $clear_cart = "DELETE FROM cart WHERE user_id = $user_id";
        $conn->query($clear_cart);

        // Optionally clear session billing info
        unset($_SESSION['customer_name'], $_SESSION['customer_address'], $_SESSION['contact_info']);

        $success_msg = "Payment successful! Your order has been confirmed. <br>Order ID: $next_order_id <br>Bill Number: $next_bill_no";
    } else {
        $error_msg = "Error: " . $conn->error;
    }
}

// After successful order placement
if (isset($success_msg) && isset($_SESSION['coupon'])) {
    $coupon = $_SESSION['coupon'];
    $stmt = $conn->prepare("INSERT INTO coupon_usage (coupon_id, user_id, order_id) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $coupon['coupon_id'], $user_id, $next_order_id);
    $stmt->execute();
    
    // Remove coupon from session
    unset($_SESSION['coupon']);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="pay.css">
    <title>Complete Your Payment</title>
</head>

<body>
    <div class="payment-container">
        <div class="payment-header">
            <a href="checkout.php" class="back-btn">
                <i class="fas fa-chevron-left"></i>
            </a>
            <h1>Complete Your Payment</h1>
        </div>

        <?php
        if (isset($success_msg)) {
            echo '
            <div id="success-popup" class="popup">
                <div class="popup-content">
                    <div class="checkmark-wrapper">
                        <svg class="checkmark" viewBox="0 0 52 52">
                            <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                            <path class="checkmark-check" fill="none" d="M14 27l7 7 16-16"/>
                        </svg>
                    </div>
                    <h3>Order Confirmed!</h3>
                    <p>' . $success_msg . '</p>
                </div>
            </div>

            <script>
                setTimeout(function() {
                    document.getElementById("success-popup").style.animation = "fadeOut 0.5s ease-in-out forwards";
                    setTimeout(() => window.location.href = "index.php", 500);
                }, 3000);
            </script>';
        }
        
        if (isset($error_msg)) {
            echo '<div class="error-message">' . $error_msg . '</div>';
        }
        ?>

        <div class="payment-content">
            <div class="payment-summary">
                <div class="summary-card">
                    <h3><i class="fas fa-receipt"></i> Order Summary</h3>
                    <div class="summary-items">
                        <?php foreach ($items as $item): ?>
                            <div class="summary-item">
                                <div class="item-name"><?php echo htmlspecialchars($item['name']) . ' x ' . htmlspecialchars($item['quantity']); ?></div>
                                <div class="item-price">₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span>₹<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        
                        <?php if ($discount > 0): ?>
                            <div class="summary-row">
                                <span>Item Discount</span>
                                <span class="discount">-₹<?php echo number_format($discount, 2); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($coupon_discount > 0): ?>
                            <div class="summary-row">
                                <span>Coupon Discount</span>
                                <span class="discount">-₹<?php echo number_format($coupon_discount, 2); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span><?php echo $shipping_fee > 0 ? '₹' . number_format($shipping_fee, 2) : 'Free'; ?></span>
                        </div>

                        <div class="summary-total">
                            <span>Total Amount</span>
                            <span class="total-amount">₹<?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="payment-methods">
                <form method="POST" action="" id="payment-form">
                    <div class="methods-card">
                        <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                        
                        <div class="payment-options">
                            <div class="payment-option">
                                <input type="radio" id="cod" name="payment_method" value="Cash on Delivery" required>
                                <label for="cod">
                                    <div class="option-icon">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div class="option-details">
                                        <span>Cash on Delivery</span>
                                        <small>Pay when you receive your order</small>
                                    </div>
                                </label>
                            </div>

                            <div class="payment-option">
                                <input type="radio" id="upi" name="payment_method" value="UPI">
                                <label for="upi">
                                    <div class="option-icon">
                                        <i class="fas fa-mobile-alt"></i>
                                    </div>
                                    <div class="option-details">
                                        <span>UPI Payment</span>
                                        <small>Pay using any UPI app</small>
                                    </div>
                                </label>
                            </div>

                            <div class="payment-details upi-details">
                                <div class="wallets-grid">
                                    <div class="wallet-option" data-wallet="gpay">
                                        <i class="fab fa-google-pay"></i>
                                        <span>Google Pay</span>
                                    </div>
                                    <div class="wallet-option" data-wallet="phonepe">
                                        <i class="fas fa-mobile-alt"></i>
                                        <span>PhonePe</span>
                                    </div>
                                    <div class="wallet-option" data-wallet="paytm">
                                        <i class="fas fa-wallet"></i>
                                        <span>Paytm</span>
                                    </div>
                                </div>
                                <div class="input-group">
                                    <label for="upi_id">UPI ID</label>
                                    <input type="text" name="upi_id" id="upi_id" placeholder="name@upi">
                                </div>
                                <input type="hidden" name="selected_wallet" id="selected_wallet">
                            </div>

                            <div class="payment-option">
                                <input type="radio" id="credit" name="payment_method" value="Credit Card">
                                <label for="credit">
                                    <div class="option-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="option-details">
                                        <span>Credit Card</span>
                                        <small>Pay with your credit card</small>
                                    </div>
                                </label>
                            </div>

                            <div class="payment-option">
                                <input type="radio" id="debit" name="payment_method" value="Debit Card">
                                <label for="debit">
                                    <div class="option-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="option-details">
                                        <span>Debit Card</span>
                                        <small>Pay with your debit card</small>
                                    </div>
                                </label>
                            </div>

                            <div class="payment-details card-details">
                                <div class="input-group">
                                    <label for="card_name">Cardholder Name</label>
                                    <input type="text" name="card_name" id="card_name" placeholder="John Doe">
                                </div>
                                <div class="input-group">
                                    <label for="card_number">Card Number</label>
                                    <input type="text" name="card_number" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                                </div>
                                <div class="card-row">
                                    <div class="input-group">
                                        <label for="expiry">Expiry Date</label>
                                        <input type="text" name="expiry" id="expiry" placeholder="MM/YY" maxlength="5">
                                    </div>
                                    <div class="input-group">
                                        <label for="cvv">CVV</label>
                                        <input type="text" name="cvv" id="cvv" placeholder="123" maxlength="3">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="confirm_payment" class="payment-button">
                        <i class="fas fa-lock"></i> Complete Payment - ₹<?php echo number_format($total, 2); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Handle payment method selection
            const upiRadio = document.getElementById('upi');
            const creditRadio = document.getElementById('credit');
            const debitRadio = document.getElementById('debit');
            const upiDetails = document.querySelector('.upi-details');
            const cardDetails = document.querySelector('.card-details');

            // Function to toggle details sections
            function togglePaymentDetails() {
                upiDetails.style.display = upiRadio.checked ? 'block' : 'none';
                cardDetails.style.display = (creditRadio.checked || debitRadio.checked) ? 'block' : 'none';
                
                // Remove required attributes when not visible
                if (!upiRadio.checked) {
                    document.querySelector('input[name="upi_id"]').removeAttribute('required');
                }
                if (!creditRadio.checked && !debitRadio.checked) {
                    document.querySelector('input[name="card_name"]').removeAttribute('required');
                    document.querySelector('input[name="card_number"]').removeAttribute('required');
                    document.querySelector('input[name="expiry"]').removeAttribute('required');
                    document.querySelector('input[name="cvv"]').removeAttribute('required');
                }
            }

            // Add event listeners to radio buttons
            document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
                radio.addEventListener('change', togglePaymentDetails);
            });

            // Handle wallet selection
            document.querySelectorAll('.wallet-option').forEach(function (wallet) {
                wallet.addEventListener('click', function () {
                    // Remove selected class from all wallets
                    document.querySelectorAll('.wallet-option').forEach(w => w.classList.remove('selected'));
                    // Add selected class to clicked wallet
                    this.classList.add('selected');

                    // Set the hidden input value
                    const walletType = this.getAttribute('data-wallet');
                    document.getElementById('selected_wallet').value = walletType;
                });
            });

            // Initial toggle based on any pre-selected radio
            togglePaymentDetails();

            // Form validation
            document.getElementById('payment-form').addEventListener('submit', function (event) {
                const selectedPayment = document.querySelector('input[name="payment_method"]:checked');
                
                if (!selectedPayment) {
                    alert('Please select a payment method.');
                    event.preventDefault();
                    return false;
                }
                
                // Add required attributes based on selected payment method
                if (upiRadio.checked) {
                    document.querySelector('input[name="upi_id"]').setAttribute('required', 'required');
                    
                    const upiId = document.querySelector('input[name="upi_id"]').value;
                    if (!upiId) {
                        alert('Please enter your UPI ID.');
                        event.preventDefault();
                        return false;
                    }
                    
                    // UPI ID validation (basic format check)
                    const upiPattern = /^[\w\.\-]{3,}@[a-zA-Z]{3,}$/;
                    if (!upiPattern.test(upiId)) {
                        alert('Please enter a valid UPI ID (e.g., name@upi).');
                        event.preventDefault();
                        return false;
                    }
                } else if (creditRadio.checked || debitRadio.checked) {
                    const cardFields = [
                        document.querySelector('input[name="card_name"]'),
                        document.querySelector('input[name="card_number"]'),
                        document.querySelector('input[name="expiry"]'),
                        document.querySelector('input[name="cvv"]')
                    ];

                    // Add required attributes
                    cardFields.forEach(field => field.setAttribute('required', 'required'));

                    for (let field of cardFields) {
                        if (!field.value) {
                            alert('Please fill out all card details.');
                            event.preventDefault();
                            return false;
                        }
                    }

                    // Validate card number (simple check)
                    const cardNumber = document.querySelector('input[name="card_number"]').value.replace(/\s/g, '');
                    if (cardNumber.length !== 16 || isNaN(cardNumber)) {
                        alert('Please enter a valid 16-digit card number.');
                        event.preventDefault();
                        return false;
                    }

                    // Validate expiry (simple check)
                    const expiry = document.querySelector('input[name="expiry"]').value;
                    if (!expiry.match(/^(0[1-9]|1[0-2])\/[0-9]{2}$/)) {
                        alert('Please enter a valid expiry date (MM/YY).');
                        event.preventDefault();
                        return false;
                    }
                    
                    // Check if expiry date is in the future
                    const [expiryMonth, expiryYear] = expiry.split('/');
                    const expiryDate = new Date(2000 + parseInt(expiryYear), parseInt(expiryMonth) - 1);
                    const today = new Date();
                    
                    if (expiryDate < today) {
                        alert('Your card has expired. Please use a valid card.');
                        event.preventDefault();
                        return false;
                    }

                    // Validate CVV (simple check)
                    const cvv = document.querySelector('input[name="cvv"]').value;
                    if (cvv.length !== 3 || isNaN(cvv)) {
                        alert('Please enter a valid 3-digit CVV.');
                        event.preventDefault();
                        return false;
                    }
                }
                
                return true;
            });
            
            // Format credit card number with spaces
            document.getElementById("card_number").addEventListener("input", function (e) {
                // Remove all non-digits
                let value = e.target.value.replace(/\D/g, "");
                
                // Limit to 16 digits
                value = value.slice(0, 16);

                // Add space every 4 digits
                let formatted = value.match(/.{1,4}/g)?.join(" ") || "";

                e.target.value = formatted;
            });
        });
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>