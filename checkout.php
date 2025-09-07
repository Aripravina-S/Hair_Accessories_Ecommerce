<?php
ob_start();
include('db.php');
include('navbar.php');
$user_id = $_SESSION['user_id']; // Assuming user_id is stored in the session

// Fetch cart items
$sql = "SELECT c.cart_id, c.product_id, c.quantity, b.product_name, b.price_mrp AS original_price, b.image, 
        i.dis_type, i.price_dis 
        FROM cart c
        JOIN add_product b ON c.product_id = b.product_id 
        JOIN inventory i ON b.product_id = i.product_id 
        WHERE c.user_id = $user_id AND c.is_selected = 1";
$result = $conn->query($sql);

// Calculate totals
$subtotal = 0;
$discount_total = 0;
$coupon_discount = 0;
$shipping_fee = 0;
$grand_total = 0;

// Reset the result pointer if needed
$result->data_seek(0);
while ($cart_item = $result->fetch_assoc()) {
    $price_mrp = $cart_item['original_price'];
    $dis_type = $cart_item['dis_type'];
    $price_dis = $cart_item['price_dis'];
    if ($dis_type === 'percentage') {
        $after_discount = $price_mrp - ($price_mrp * $price_dis / 100);
    } elseif ($dis_type === 'fixed') {
        $after_discount = $price_mrp - $price_dis;
    } else {
        $after_discount = $price_mrp;
    }
    $item_total = $after_discount * $cart_item['quantity'];
    $subtotal += $item_total;
    $discount_total += ($price_mrp - $after_discount) * $cart_item['quantity'];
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
$grand_total = ($subtotal - $coupon_discount) + $shipping_fee;

// Fetch all addresses (from users table and newaddress table)
$addresses_query = "
    (SELECT 
        u.id, u.username AS user_name, u.phone, u.flat_no, u.street1, u.street2, u.area, u.city, u.state, u.landmark, u.pincode, u.is_default, 0 AS is_new_address,
        'user_table' AS address_option_value FROM users u WHERE u.id = $user_id) UNION ALL
    (SELECT  n.id, u.username AS user_name, n.phone, n.flat_no, n.street1, n.street2, n.area, n.city, n.state, n.landmark, n.pincode, n.is_default, 1 AS is_new_address,
        CAST(n.id AS CHAR) AS address_option_value
     FROM newaddress n 
     JOIN users u ON n.user_id = u.id
     WHERE n.user_id = $user_id)
    ORDER BY is_default DESC, id ASC
";
$addresses_result = $conn->query($addresses_query);
$all_addresses = [];
$default_address = null;
while ($address = $addresses_result->fetch_assoc()) {
    $all_addresses[] = $address;   
    // Track the default address
    if ($address['is_default'] == 1) {
        $default_address = $address;
    }
}
if (!$default_address && !empty($all_addresses)) {
    $default_address = $all_addresses[0];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle address form submission from modal
    if (isset($_POST['save_address'])) {
        $address_name = $_POST['address_name'] ?? 'Other';
        if ($address_name === 'Other' && !empty($_POST['custom_address_label'])) {
            $address_name = $_POST['custom_address_label'];
        }
        $flat_no = $_POST['flat_no'] ?? '';
        $street1 = $_POST['street1'] ?? '';
        $street2 = $_POST['street2'] ?? '';
        $area = $_POST['area'] ?? '';
        $city = $_POST['city'] ?? '';
        $state = $_POST['state'] ?? '';
        $landmark = $_POST['landmark'] ?? '';
        $pincode = $_POST['pincode'] ?? '';
        $phone = $_POST['phone'] ?? '';
        
        // Enhanced validation
        $validation_errors = [];
        
        if (empty($flat_no)) $validation_errors[] = "Flat/House number is required";
        if (empty($street1)) $validation_errors[] = "Street address is required";
        if (empty($area)) $validation_errors[] = "Area/Locality is required";
        if (empty($city)) $validation_errors[] = "City is required";
        if (empty($state)) $validation_errors[] = "State is required";
        if (empty($pincode)) $validation_errors[] = "PIN code is required";
        if (empty($phone)) $validation_errors[] = "Phone number is required";
        
        if (!empty($pincode) && !preg_match('/^\d{6}$/', $pincode)) {
            $validation_errors[] = "PIN code must be 6 digits";
        }
        
        if (!empty($phone) && !preg_match('/^\d{10}$/', $phone)) {
            $validation_errors[] = "Phone number must be 10 digits";
        }
        
        if (empty($validation_errors)) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // First reset all defaults
                $conn->query("UPDATE users SET is_default = 0 WHERE id = $user_id");
                $conn->query("UPDATE newaddress SET is_default = 0 WHERE user_id = $user_id");
                
                // Insert new address as default
                $stmt = $conn->prepare("
                    INSERT INTO newaddress 
                    (user_id, address_name, flat_no, street1, street2, area, city, state, landmark, pincode, phone, is_default)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->bind_param("issssssssss", 
                    $user_id, $address_name, $flat_no, $street1, $street2, $area, $city, $state, $landmark, $pincode, $phone);
                
                if ($stmt->execute()) {
                    $conn->commit();
                    // Refresh the page to show new address
                    header("Location: checkout.php?address_added=1");
                    exit;
                } else {
                    $conn->rollback();
                    $error = "Error saving address. Please try again.";
                }
                $stmt->close();
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error saving address: " . $e->getMessage();
            }
        } else {
            $error = implode("<br>", $validation_errors);
        }
    }
    // Handle checkout form submission
    elseif (isset($_POST['continue_to_payment'])) {
        $selected_address_value = $_POST['address_option'];
        
        // Find the selected address from all_addresses array
        $selected_address = null;
        foreach ($all_addresses as $address) {
            if ($address['address_option_value'] == $selected_address_value) {
                $selected_address = $address;
                break;
            }
        }
        
        if ($selected_address) {
            // Start transaction to update default address
            $conn->begin_transaction();
            
            try {
                // Reset all defaults
                $conn->query("UPDATE users SET is_default = 0 WHERE id = $user_id");
                $conn->query("UPDATE newaddress SET is_default = 0 WHERE user_id = $user_id");
                
                // Set the selected address as default
                if ($selected_address['is_new_address'] == 1) {
                    // For new addresses
                    $stmt = $conn->prepare("UPDATE newaddress SET is_default = 1 WHERE id = ? AND user_id = ?");
                    $stmt->bind_param("ii", $selected_address['id'], $user_id);
                } else {
                    // For user's original address
                    $stmt = $conn->prepare("UPDATE users SET is_default = 1 WHERE id = ?");
                    $stmt->bind_param("i", $user_id);
                }
                
                $stmt->execute();
                $stmt->close();
                $conn->commit();
                
                // Prepare the full address string
                $full_address = implode(', ', array_filter([
                    $selected_address['flat_no'],
                    $selected_address['street1'],
                    $selected_address['street2'],
                    $selected_address['area'],
                    $selected_address['city'],
                    $selected_address['state'],
                    $selected_address['landmark'],
                    $selected_address['pincode']
                ]));
                
                // Store in session for payment page
                $_SESSION['customer_name'] = $selected_address['user_name'];
                $_SESSION['customer_address'] = $full_address;
                $_SESSION['contact_info'] = $selected_address['phone'];
                
                // Redirect to payment page
                header("Location: payment.php");
                exit();
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error updating default address: " . $e->getMessage();
            }
        } else {
            $error = "Please select a valid address";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="checkoutt.css">
    <title>Checkout - Billing Information</title>
    <style>
        .namein{
            border: none !important;
            outline: none !important;
            cursor: not-allowed;
        }
        .address-radio {
            display: none;
        }
        .error-input {
            border: 1px solid red !important;
        }
        .error-message {
            color: red;
            margin-top: 5px;
            font-size: 0.8em;
        }
        .modal-content .error {
            color: red;
            background: #ffeeee;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
    </style>
    <script>
        function toggleNewAddress() {
            let newAddressForm = document.getElementById("newAddressForm");
            newAddressForm.style.display = document.getElementById("newAddress").checked ? "block" : "none";
        }
        function openAddressModal() {
            document.getElementById("addressModal").style.display = "block";
            document.body.style.overflow = "hidden"; // Prevent scrolling behind modal
        }
        function closeAddressModal() {
            document.getElementById("addressModal").style.display = "none";
            document.body.style.overflow = "auto"; // Re-enable scrolling
        }
        window.onclick = function(event) {
            let modal = document.getElementById("addressModal");
            if (event.target == modal) {
                closeAddressModal();
            }
        }
        function toggleAddressDropdown() {
            const dropdown = document.getElementById('addressDropdown');
            dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        } 
        function selectAddress(addressId) {
            const selectedOption = document.getElementById('address-option-' + addressId);
            if (!selectedOption) return;
            const addressContent = selectedOption.innerHTML;
            document.getElementById('selectedAddressContent').innerHTML = addressContent;
            document.getElementById('address-radio-' + addressId).checked = true;
            document.getElementById('addressDropdown').style.display = 'none';
        }
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('addressDropdown');
            const changeBtn = document.getElementById('changeAddressBtn');
            if (dropdown && dropdown.style.display === 'block' && 
                !dropdown.contains(event.target) && 
                event.target !== changeBtn) {
                dropdown.style.display = 'none';
            }
        });
    </script>
</head>
<body>
    <h1>Checkout</h1>
    <div class="container">
        <a href="cart.php" class="bbtn"><i class="fas fa-chevron-left"></i></a>
        <div class="billing">
            <h2>Billing Information</h2>
            <?php if (isset($_GET['address_added']) && $_GET['address_added'] == 1): ?>
                <div class="success-message">New address has been added successfully!</div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="error-message"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST" action="checkout.php">
                <label for="customer_name">Name:</label>
                <input class="namein" type="text" name="customer_name" value="<?= htmlspecialchars($default_address['user_name'] ?? ''); ?>" disabled >
                <label>Delivery Address:</label>  
                <!-- Selected address container with change button -->
                <div class="address-container">
                    <div class="selected-address">
                        <div id="selectedAddressContent">
                            <?php if ($default_address): ?>
                                <?php if (isset($default_address['address_name']) && !empty($default_address['address_name'])): ?>
                                    <strong><?= htmlspecialchars($default_address['address_name'] ?? 'Address'); ?></strong><br>
                                <?php endif; ?>
                                <?= htmlspecialchars($default_address['flat_no']); ?><br>
                                <?= htmlspecialchars($default_address['street1']); ?><br>
                                <?php if (!empty($default_address['street2'])): ?>
                                    <?= htmlspecialchars($default_address['street2']); ?><br>
                                <?php endif; ?>
                                <?= htmlspecialchars($default_address['area']); ?>,<br>
                                <?= htmlspecialchars($default_address['city']); ?>, <?= htmlspecialchars($default_address['state']); ?><br>
                                <?php if (!empty($default_address['landmark'])): ?>
                                    <?= htmlspecialchars($default_address['landmark']); ?><br>
                                <?php endif; ?>
                                PIN: <?= htmlspecialchars($default_address['pincode']); ?><br>
                                Phone: <?= htmlspecialchars($default_address['phone']); ?>
                                <?php if ($default_address['is_default'] == 1): ?>
                                    <div class="default-badge">Default</div>
                                <?php endif; ?>
                            <?php else: ?>
                                <p>No address found. Please add a new address.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" id="changeAddressBtn" class="change-address-btn" onclick="toggleAddressDropdown()">Change</button>
                    </div>
                    <!-- Hidden radio buttons for form submission -->
                    <?php foreach ($all_addresses as $index => $address): ?>
                        <input type="radio" name="address_option" 
                               id="address-radio-<?= htmlspecialchars($address['address_option_value']); ?>"
                               class="address-radio"
                               value="<?= htmlspecialchars($address['address_option_value']); ?>" 
                               <?= ($address === $default_address) ? 'checked' : ''; ?>>
                    <?php endforeach; ?>   
                    <!-- Address dropdown -->
                    <div class="address-dropdown" id="addressDropdown">
                        <?php foreach ($all_addresses as $index => $address): ?>
                            <?php if ($address !== $default_address): ?>
                            <div class="address-option" 
                                 id="address-option-<?= htmlspecialchars($address['address_option_value']); ?>"
                                 onclick="selectAddress('<?= htmlspecialchars($address['address_option_value']); ?>')">
                                <?php if ($address['is_new_address'] == 1): ?>
                                    <strong><?= htmlspecialchars($address['address_name'] ?? 'Address'); ?></strong><br>
                                <?php endif; ?>
                                <?= htmlspecialchars($address['flat_no']); ?><br>
                                <?= htmlspecialchars($address['street1']); ?><br>
                                <?php if (!empty($address['street2'])): ?>
                                    <?= htmlspecialchars($address['street2']); ?><br>
                                <?php endif; ?>
                                <?= htmlspecialchars($address['area']); ?>,<br>
                                <?= htmlspecialchars($address['city']); ?>, <?= htmlspecialchars($address['state']); ?><br>
                                <?php if (!empty($address['landmark'])): ?>
                                    <?= htmlspecialchars($address['landmark']); ?><br>
                                <?php endif; ?>
                                PIN: <?= htmlspecialchars($address['pincode']); ?><br>
                                Phone: <?= htmlspecialchars($address['phone']); ?>
                                <?php if ($address['is_default'] == 1): ?>
                                    <div class="default-badge">Default</div>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <!-- Add new address option at the bottom -->
                        <div class="add-address-option" onclick="openAddressModal()">
                            <i class="fas fa-plus-circle"></i> Add New Address</div> </div></div>
                <input type="submit" name="continue_to_payment" value="Continue to Payment">
            </form></div>
        <div class="summary">
            <h2>Order Summary</h2>
            <?php if ($result->num_rows > 0): ?>
                <div class="order-summary-container">
                    <!-- Item details removed, only showing amount summary -->
                    <div class="order-summary-divider"></div>
                    
                    <div class="order-summary-row">
                        <span class="order-summary-label">Subtotal:</span>
                        <span class="order-summary-value">₹<?= number_format($subtotal, 2); ?></span>
                    </div>
                    
                    <?php if ($discount_total > 0): ?>
                    <div class="order-summary-row">
                        <span class="order-summary-label">Item Discount:</span>
                        <span class="order-summary-value order-summary-discount">- ₹<?= number_format($discount_total, 2); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['coupon'])): ?>
                        <div class="order-summary-row">
                            <span class="order-summary-label">Coupon Discount:</span>
                            <span class="order-summary-value order-summary-discount">- ₹<?= number_format($coupon_discount, 2); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="order-summary-row">
                        <span class="order-summary-label">Shipping:</span>
                        <span class="order-summary-value"><?= $shipping_fee > 0 ? '₹'.number_format($shipping_fee, 2) : 'Free' ?></span>
                    </div>
                    
                    <div class="order-summary-total">
                        <span>Grand Total:</span>
                        <span>₹<?= number_format($grand_total, 2); ?></span>
                    </div>
                    
                    <div class="order-summary-footer">
                        <i class="fas fa-info-circle"></i> Review your order details above before proceeding
                    </div>
                </div>
            <?php else: ?>
                <p>Your cart is empty.</p>
            <?php endif; ?>
        </div>
    </div>
    <!-- Add Address Modal -->
    <div id="addressModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeAddressModal()">&times;</span>
            <h1>Add New Address</h1>
            <?php if (!empty($error)): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST" class="address-form" id="addressForm">
                <div class="form-section-title">Address Details</div>
                <div class="required-text">Fields marked with * are required</div>
                <div class="form-group full-width">
                    <label for="address_name">Address Label</label>
                    <div class="address-type-options">
                        <input type="radio" id="address-home" name="address_name" value="Home" class="address-type-radio" checked>
                        <label for="address-home" class="address-type-label">
                            <i class="fas fa-home"></i> Home
                        </label>
                        <input type="radio" id="address-work" name="address_name" value="Work" class="address-type-radio">
                        <label for="address-work" class="address-type-label">
                            <i class="fas fa-briefcase"></i> Work
                        </label>
                        <input type="radio" id="address-other" name="address_name" value="Other" class="address-type-radio">
                        <label for="address-other" class="address-type-label">
                            <i class="fas fa-map-marker-alt"></i> Other
                        </label>
                    </div>
                   <!-- Custom Label field that appears when "Other" is selected -->
                   <div id="custom-label-container" class="form-group full-width" style="display: none;">
                        <label for="custom_address_label">Custom Label</label>
                        <input type="text" id="custom_address_label" name="custom_address_label" placeholder="Enter a name for this address">
                    </div></div>
                <div class="form-group">
                    <label for="flat_no" class="required-field">Flat/House Number *</label>
                    <input type="text" id="flat_no" name="flat_no" placeholder="Enter flat or house number" required>
                    <div class="error-message" id="flat_no_error"></div>
                </div>
                <div class="form-group">
                    <label for="street1" class="required-field">Street Address *</label>
                    <input type="text" id="street1" name="street1" placeholder="Enter street address" required>
                    <div class="error-message" id="street1_error"></div>
                </div>
                <div class="form-group">
                    <label for="street2">Street Address Line 2 (optional)</label>
                    <input type="text" id="street2" name="street2" placeholder="Apartment, suite, unit, etc.">
                </div>
                <div class="form-group">
                    <label for="area" class="required-field">Area/Locality *</label>
                    <input type="text" id="area" name="area" placeholder="Enter area or locality" required>
                    <div class="error-message" id="area_error"></div>
                </div>
                <div class="form-group">
                    <label for="city" class="required-field">City *</label>
                    <input type="text" id="city" name="city" placeholder="Enter city" required>
                    <div class="error-message" id="city_error"></div>
                </div>
                <div class="form-group">
                    <label for="state" class="required-field">State *</label>
                    <input type="text" id="state" name="state" placeholder="Enter state" required>
                    <div class="error-message" id="state_error"></div>
                </div>
                <div class="form-group">
                    <label for="landmark">Landmark (optional)</label>
                    <input type="text" id="landmark" name="landmark" placeholder="Enter nearby landmark">
                </div>
                <div class="form-group">
                    <label for="pincode" class="required-field">PIN Code *</label>
                    <input type="text" id="pincode" name="pincode" placeholder="Enter PIN code" required maxlength="6">
                    <div class="error-message" id="pincode_error"></div>
                </div>
                <div class="form-group">
                    <label for="phone" class="required-field">Phone Number *</label>
                    <div class="input-icon">
                        <i class="fas fa-phone"></i>
                        <input type="text" id="phone" name="phone" placeholder="Enter phone number" required maxlength="10">
                    </div>
                    <div class="error-message" id="phone_error"></div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeAddressModal()">Cancel</button>
                    <button type="submit" name="save_address" class="btn-save">Save Address</button>
                </div>
            </form> </div> </div>
    <script>
        // Show custom label field when "Other" is selected
        document.getElementById('address-other').addEventListener('change', function() {
            document.getElementById('custom-label-container').style.display = this.checked ? 'block' : 'none';
        }); 
        // Hide custom label field when other options are selected
        document.getElementById('address-home').addEventListener('change', function() {
            document.getElementById('custom-label-container').style.display = 'none';
        });
        document.getElementById('address-work').addEventListener('change', function() {
            document.getElementById('custom-label-container').style.display = 'none';
        });
        
        // Enhanced form validation
        document.getElementById('addressForm').addEventListener('submit', function(event) {
            let isValid = true;
            
            // Clear previous error messages
            document.querySelectorAll('.error-message').forEach(el => el.textContent = '');
            document.querySelectorAll('input').forEach(el => el.classList.remove('error-input'));
            
            // Validate required fields
            const requiredFields = [
                {id: 'flat_no', errorId: 'flat_no_error', message: 'Flat/House number is required'},
                {id: 'street1', errorId: 'street1_error', message: 'Street address is required'},
                {id: 'area', errorId: 'area_error', message: 'Area/Locality is required'},
                {id: 'city', errorId: 'city_error', message: 'City is required'},
                {id: 'state', errorId: 'state_error', message: 'State is required'},
                {id: 'pincode', errorId: 'pincode_error', message: 'PIN code is required'},
                {id: 'phone', errorId: 'phone_error', message: 'Phone number is required'}
            ];
            
            requiredFields.forEach(field => {
                const input = document.getElementById(field.id);
                if (!input.value.trim()) {
                    document.getElementById(field.errorId).textContent = field.message;
                    input.classList.add('error-input');
                    isValid = false;
                }
            });
            
            // Validate PIN code format (6 digits)
            const pincode = document.getElementById('pincode');
            if (pincode.value.trim() && !/^\d{6}$/.test(pincode.value)) {
                document.getElementById('pincode_error').textContent = 'PIN code must be 6 digits';
                pincode.classList.add('error-input');
                isValid = false;
            }
            
            // Validate phone number format (10 digits)
            const phone = document.getElementById('phone');
            if (phone.value.trim() && !/^\d{10}$/.test(phone.value)) {
                document.getElementById('phone_error').textContent = 'Phone number must be 10 digits';
                phone.classList.add('error-input');
                isValid = false;
            }
            
            if (!isValid) {
                event.preventDefault();
            }
        });
        
        // Restrict input to numbers only for PIN code and phone
        document.getElementById('phone').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
        
        document.getElementById('pincode').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 6) {
                this.value = this.value.slice(0, 6);
            }
        });
    </script>
    <?php include 'footer.php'; ?>
</body>
</html>