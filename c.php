<?php
ob_start(); // Start output buffering

include('db.php'); // Include the database connection file
include('navbar.php');

$user_id = $_SESSION['user_id']; // Assuming user_id is stored in the session

// Fetch cart items
$sql = "SELECT c.cart_id, c.product_id, c.quantity, b.product_name, b.price_mrp AS original_price, b.image, 
        i.dis_type, i.price_dis 
        FROM cart c
        JOIN add_product b ON c.product_id = b.product_id 
        JOIN inventory i ON b.product_id = i.product_id 
        WHERE c.user_id = $user_id";
$result = $conn->query($sql);

// Fetch the user's predefined address
$user_address_query = "SELECT username, address, phone FROM users WHERE id = $user_id";
$user_address_result = $conn->query($user_address_query);
$saved_user = $user_address_result->num_rows > 0 ? $user_address_result->fetch_assoc() : '';

// When the billing form is submitted, store billing info in session and redirect to the payment page
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['continue_to_payment'])) {
    // Sanitize input data to avoid potential issues
    $customer_name = htmlspecialchars($_POST['customer_name']);
    $contact_info = htmlspecialchars($_POST['contact_info']);
    
    // Handle address type and save it in session
    $address_type = $_POST['address_type'];
    if ($address_type === 'saved') {
        $_SESSION['customer_name'] = $customer_name;
        $_SESSION['customer_address'] = $saved_user['address'];
        $_SESSION['contact_info'] = $contact_info;
    } elseif ($address_type === 'new') {
        $_SESSION['customer_name'] = $customer_name;
        $_SESSION['customer_address'] = implode(", ", [
            htmlspecialchars($_POST['flat_no']),
            htmlspecialchars($_POST['street']),
            htmlspecialchars($_POST['area']),
            htmlspecialchars($_POST['city']),
            htmlspecialchars($_POST['landmark']),
            htmlspecialchars($_POST['pincode'])
        ]);
        $_SESSION['contact_info'] = $contact_info;

        // Update customer details in the database if a new address is provided
        $new_address = $_SESSION['customer_address']; // New address from the form
        $new_name = $customer_name;
        $new_contact_info = $contact_info;
        
        $update_customer = "UPDATE users SET username = '$new_name', address = '$new_address', phone = '$new_contact_info' WHERE id = $user_id";
        $conn->query($update_customer);
    }

    // Redirect to payment page
    header("Location: payment.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="c.css"> 
    <title>Checkout - Billing Information</title>
   
    <script>
        function toggleNewAddressInput() {
            const newAddressField = document.getElementById('new_address_field');
            const newAddressRadio = document.getElementById('new_address');

            if (newAddressRadio.checked) {
                newAddressField.classList.remove('hidden');
            } else {
                newAddressField.classList.add('hidden');
            }
        }
    </script>
</head>

<body>

    <h1>Checkout</h1>
    <div class="container">
        <!-- Billing Information (Left Column) -->
        <div class="billing">
            <h2>Billing Information</h2>
            <form method="POST" action="checkout.php">
                <label for="customer_name">Name:</label>
                <input type="text" name="customer_name" value="<?= htmlspecialchars($saved_user['username']); ?>" required>

                <label>Address:</label>
                <div class="address-options">
                    <?php if ($saved_user['address']): ?>
                        <label>
                            <input type="radio" name="address_type" value="saved" onclick="toggleNewAddressInput()" checked>
                            Address: <?= htmlspecialchars($saved_user['address']); ?>
                        </label>
                    <?php endif; ?>
                    <label>
                        <input type="radio" name="address_type" value="new" id="new_address" onclick="toggleNewAddressInput()">
                        New Address
                    </label>
                </div>

                <div id="new_address_field" class="hidden">
                    <div class="address-container">
                        <input type="text" name="flat_no" class="address-field" placeholder="Flat No." required>
                        <input type="text" name="street" class="address-field" placeholder="Street" required>
                    </div>
                    <div class="address-container">
                        <input type="text" name="area" class="address-field" placeholder="Area" required>
                        <input type="text" name="city" class="address-field" placeholder="City" required>
                    </div>
                    <div class="address-container">
                        <input type="text" name="landmark" class="address-field" placeholder="Landmark" required>
                        <input type="text" name="pincode" class="address-field" placeholder="Pincode" required>
                    </div>
                </div>

                <label for="contact_info">Contact Info:</label>
                <input type="text" name="contact_info" value="<?= htmlspecialchars($saved_user['phone']); ?>" required>

                <input type="submit" name="continue_to_payment" value="Continue to Payment">
            </form>
        </div>
        <!-- Order Summary (Right Column) -->
        <div class="summary">
          <!-- Order Summary (Right Column) -->

          <h2>Order Summary</h2>
<?php if ($result->num_rows > 0): ?>
    <div style="border: 1px solid #ddd; padding: 15px; border-radius: 8px;">
        <?php
        $total = 0;
        while ($cart_item = $result->fetch_assoc()):
            $after_discount = $cart_item['original_price'];
            if ($cart_item['dis_type'] === 'percentage') {
                $after_discount -= ($cart_item['original_price'] * $cart_item['price_dis']) / 100;
            } elseif ($cart_item['dis_type'] === 'fixed') {
                $after_discount -= $cart_item['price_dis'];
            }
            $after_discount = max($after_discount, 0);
            $subtotal = $cart_item['quantity'] * $after_discount;
            $total += $subtotal;
        ?>
            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                <img src="<?= htmlspecialchars($cart_item['image'] ?? 'default.jpg'); ?>" alt="<?= htmlspecialchars($cart_item['product_name']); ?>" style="width: 70px; height: 70px; object-fit: cover; margin-right: 10px;">
                <div style="flex-grow: 1;">
                    <h4 style="margin: 0; font-size: 16px;"><?= htmlspecialchars($cart_item['product_name']); ?></h4>
                    <p style="margin: 5px 0; font-size: 14px;">Quantity: <?= htmlspecialchars($cart_item['quantity']); ?></p>
                    <p style="margin: 5px 0; font-size: 14px; color: #555;">
                        Price: ₹<?= number_format($after_discount, 2); ?> 
                        <span style="color: green; font-size: 12px;">(<?= ($cart_item['dis_type'] === 'percentage') ? $cart_item['price_dis'] . "%" : "₹" . $cart_item['price_dis'] . " OFF"; ?>)</span>
                    </p>
                </div>
                <p style="font-weight: bold; margin-left: auto;">₹<?= number_format($subtotal, 2); ?></p>
            </div>
        <?php endwhile; ?>
        <hr style="margin: 15px 0;">
        <div style="display: flex; justify-content: space-between; font-size: 16px; font-weight: bold;">
            <span>Total:</span>
            <span>₹<?= number_format($total, 2); ?></span>
        </div>
        <div style="margin-top: 15px; text-align: center;">
            <p style="font-size: 14px; color: #555;">Review your order details above before proceeding.</p>
        </div>
    </div>
<?php else: ?>
    <p>Your cart is empty.</p>
<?php endif; ?>
</div>
    </div>
    <br><br>
    <?php include 'footer.php'; ?>
</body>

</html>
<?php
ob_end_flush();
?>
