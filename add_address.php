<?php
// Start output buffering right at the beginning before including any files
ob_start();

require_once 'db.php';
include 'navbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $address_name = $_POST['address_name'] ?? 'Other';
    // If "Other" is selected, use the custom label input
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
    
    // Basic validation
    if (empty($flat_no) || empty($street1) || empty($area) || empty($city) || empty($state) || empty($pincode) || empty($phone)) {
        $error = "Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO newaddress 
            (user_id, address_name, flat_no, street1, street2, area, city, state, landmark, pincode, phone, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)
        ");
        $stmt->bind_param("issssssssss", 
            $user_id, $address_name, $flat_no, $street1, $street2, $area, $city, $state, $landmark, $pincode, $phone);
        
        if ($stmt->execute()) {
            header("Location: addresses.php");
            exit;
        } else {
            $error = "Error saving address. Please try again.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Address</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --bg-color: #f9f2f9;
            --primary-purple: #7b1fa2; 
            --button-purple: #6a1b9a;
            --button-purple-hover: #ab47bc;
            --light-purple: #ce93d8;
            --lighter-purple: #e1bee7;
            --lightest-purple: #f3e5f5;
            --hover-bg: #f5f5f5;
            --text-color: #333;
            --shadow-color: rgba(106, 27, 154, 0.15);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 150px auto;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 8px 30px var(--shadow-color);
            padding: 40px;
            position: relative;
            overflow: hidden;
            
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(to right, var(--primary-purple), var(--button-purple-hover));
        }

        h1 {
            color: var(--primary-purple);
            margin-bottom: 30px;
            font-weight: 600;
            text-align: center;
            font-size: 28px;
            position: relative;
            padding-bottom: 15px;
        }

        h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background-color: var(--light-purple);
            border-radius: 3px;
        }

        .error {
            background-color: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            display: flex;
            align-items: center;
            border-left: 4px solid #c62828;
        }

        .error::before {
            content: '\f071';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            margin-right: 10px;
            font-size: 16px;
        }

        .address-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-purple);
            font-weight: 500;
            font-size: 14px;
        }

        label::after {
            content: attr(data-optional);
            margin-left: 5px;
            color: #999;
            font-weight: normal;
            font-size: 12px;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--lighter-purple);
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s ease;
            background-color: #fff;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: var(--light-purple);
            box-shadow: 0 0 0 3px rgba(206, 147, 216, 0.2);
        }

        input[type="text"]::placeholder {
            color: #bbb;
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            left: 12px;
            color: var(--light-purple);
        }

        .input-icon input {
            padding-left: 40px;
        }

        .form-actions {
            grid-column: span 2;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 20px;
        }

        .btn-save, .btn-cancel {
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 120px;
        }

        .btn-save {
            background-color: var(--button-purple);
            color: white;
            border: none;
            box-shadow: 0 4px 10px rgba(106, 27, 154, 0.3);
        }

        .btn-save:hover {
            background-color: var(--button-purple-hover);
            box-shadow: 0 6px 15px rgba(106, 27, 154, 0.4);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background-color: transparent;
            color: var(--primary-purple);
            border: 1px solid var(--light-purple);
        }

        .btn-cancel:hover {
            background-color: var(--lightest-purple);
            border-color: var(--primary-purple);
        }

        .btn-save i, .btn-cancel i {
            margin-right: 8px;
        }

        .form-section {
            margin-bottom: 35px;
            position: relative;
        }

        .form-section-title {
            font-size: 18px;
            color: var(--primary-purple);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--lighter-purple);
            grid-column: span 2;
            display: block;
        }

        .required-text {
            color: #888;
            font-size: 13px;
            margin-bottom: 20px;
            text-align: right;
            grid-column: span 2;
        }

        .required-field::after {
            content: '*';
            color: #e53935;
            margin-left: 3px;
        }

        /* Animation for form fields */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            animation: fadeIn 0.5s ease forwards;
        }

        .form-group:nth-child(2) { animation-delay: 0.1s; }
        .form-group:nth-child(3) { animation-delay: 0.2s; }
        .form-group:nth-child(4) { animation-delay: 0.3s; }
        .form-group:nth-child(5) { animation-delay: 0.4s; }
        .form-group:nth-child(6) { animation-delay: 0.5s; }
        .form-group:nth-child(7) { animation-delay: 0.6s; }
        .form-group:nth-child(8) { animation-delay: 0.7s; }
        .form-group:nth-child(9) { animation-delay: 0.8s; }
        .form-group:nth-child(10) { animation-delay: 0.9s; }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .container {
                padding: 25px;
                margin: 20px auto;
            }

            .address-form {
                grid-template-columns: 1fr;
            }

            .form-group, .form-section-title, .required-text {
                grid-column: span 1;
            }

            .form-actions {
                grid-column: span 1;
                flex-direction: column;
            }

            .btn-save, .btn-cancel {
                width: 100%;
            }
        }

        /* Radio button styles for address name */
        .address-type-options {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 20px;
            grid-column: span 2;
        }

        .address-type-radio {
            display: none;
        }

        .address-type-label {
            display: inline-flex;
            align-items: center;
            padding: 10px 16px;
            border: 1px solid var(--lighter-purple);
            border-radius: 30px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            background-color: white;
        }

        .address-type-label i {
            margin-right: 8px;
            color: var(--light-purple);
        }

        .address-type-radio:checked + .address-type-label {
            background-color: var(--lightest-purple);
            border-color: var(--primary-purple);
            color: var(--primary-purple);
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(206, 147, 216, 0.3);
        }

        .address-type-radio:checked + .address-type-label i {
            color: var(--primary-purple);
        }

        /* Custom label field for 'Other' option */
        #custom-label-container {
            margin-top: 15px;
            grid-column: span 2;
            display: none;
            animation: fadeIn 0.5s ease forwards;
        }

        /* Page entrance animation */
        @keyframes slideIn {
            from { 
                opacity: 0;
                transform: translateY(20px);
            }
            to { 
                opacity: 1;
                transform: translateY(0);
            }
        }

        .container {
            animation: slideIn 0.5s ease forwards;
        }

        /* Pulse animation for button */
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(106, 27, 154, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(106, 27, 154, 0); }
            100% { box-shadow: 0 0 0 0 rgba(106, 27, 154, 0); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }
       
    </style>
</head>
<body>
    <div class="container">
        <h1>Add New Address</h1>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST" class="address-form">
            <div class="form-section-title">Address Details</div>
            <div class="required-text">Fields marked with * are required</div>

            <div class="form-group full-width">
                <label for="address_name">Address Label</label>
                <div class="address-type-options">
                    <input type="radio" id="address-home" name="address_name" value="Home" class="address-type-radio" <?= ($_POST['address_name'] ?? '') == 'Home' ? 'checked' : '' ?>>
                    <label for="address-home" class="address-type-label">
                        <i class="fas fa-home"></i> Home
                    </label>
                    
                    <input type="radio" id="address-work" name="address_name" value="Work" class="address-type-radio" <?= ($_POST['address_name'] ?? '') == 'Work' ? 'checked' : '' ?>>
                    <label for="address-work" class="address-type-label">
                        <i class="fas fa-briefcase"></i> Work
                    </label>
                    
                    <input type="radio" id="address-other" name="address_name" value="Other" class="address-type-radio" <?= ($_POST['address_name'] ?? '') == 'Other' || (!in_array(($_POST['address_name'] ?? ''), ['Home', 'Work'])) ? 'checked' : '' ?>>
                    <label for="address-other" class="address-type-label">
                        <i class="fas fa-map-marker-alt"></i> Other
                    </label>
                </div>
                
                <!-- Custom Label field that appears when "Other" is selected -->
                <div id="custom-label-container" class="form-group full-width">
                    <label for="custom_address_label" class="required-field">Specify Label</label>
                    <div class="input-icon">
                        <i class="fas fa-tag"></i>
                        <input type="text" id="custom_address_label" name="custom_address_label" 
                            value="<?= htmlspecialchars(($_POST['address_name'] ?? '') != 'Home' && ($_POST['address_name'] ?? '') != 'Work' && ($_POST['address_name'] ?? '') != 'Other' ? ($_POST['address_name'] ?? '') : ($_POST['custom_address_label'] ?? '')) ?>" 
                            placeholder="Enter custom address label (e.g. Parent's Home, Office)">
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="flat_no" class="required-field">Flat/House No.</label>
                <div class="input-icon">
                    <i class="fas fa-building"></i>
                    <input type="text" id="flat_no" name="flat_no" required value="<?= htmlspecialchars($_POST['flat_no'] ?? '') ?>" placeholder="Enter flat or house number">
                </div>
            </div>
            
            <div class="form-group">
                <label for="street1" class="required-field">Street/Colony Name</label>
                <div class="input-icon">
                    <i class="fas fa-road"></i>
                    <input type="text" id="street1" name="street1" required value="<?= htmlspecialchars($_POST['street1'] ?? '') ?>" placeholder="Enter street or colony name">
                </div>
            </div>
            
            <div class="form-group">
                <label for="street2" data-optional="(optional)">Street 2</label>
                <div class="input-icon">
                    <i class="fas fa-map"></i>
                    <input type="text" id="street2" name="street2" value="<?= htmlspecialchars($_POST['street2'] ?? '') ?>" placeholder="Additional street information">
                </div>
            </div>
            
            <div class="form-group">
                <label for="area" class="required-field">Area/Locality</label>
                <div class="input-icon">
                    <i class="fas fa-map-marked-alt"></i>
                    <input type="text" id="area" name="area" required value="<?= htmlspecialchars($_POST['area'] ?? '') ?>" placeholder="Enter area or locality">
                </div>
            </div>
            
            <div class="form-group">
                <label for="city" class="required-field">City</label>
                <div class="input-icon">
                    <i class="fas fa-city"></i>
                    <input type="text" id="city" name="city" required value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" placeholder="Enter city">
                </div>
            </div>
            
            <div class="form-group">
                <label for="state" class="required-field">State</label>
                <div class="input-icon">
                    <i class="fas fa-map"></i>
                    <input type="text" id="state" name="state" required value="<?= htmlspecialchars($_POST['state'] ?? '') ?>" placeholder="Enter state">
                </div>
            </div>
            
            <div class="form-group">
                <label for="landmark" data-optional="(optional)">Landmark</label>
                <div class="input-icon">
                    <i class="fas fa-landmark"></i>
                    <input type="text" id="landmark" name="landmark" value="<?= htmlspecialchars($_POST['landmark'] ?? '') ?>" placeholder="Nearby landmark">
                </div>
            </div>
            
            <div class="form-group">
                <label for="pincode" class="required-field">Pincode</label>
                <div class="input-icon">
                    <i class="fas fa-map-pin"></i>
                    <input type="text" id="pincode" name="pincode" required value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>" placeholder="Enter pincode">
                </div>
            </div>
            
            <div class="form-group">
                <label for="phone" class="required-field">Phone Number</label>
                <div class="input-icon">
                    <i class="fas fa-phone-alt"></i>
                    <input type="text" id="phone" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="Enter phone number">
                </div>
            </div>
            
            <div class="form-actions">
                <a href="addresses.php" class="btn-cancel"><i class="fas fa-times"></i> Cancel</a>
                <button type="submit" class="btn-save pulse"><i class="fas fa-save"></i> Save Address</button>
            </div>
        </form>
    </div>

    <script>
        // Add focus effects to input fields
        const inputs = document.querySelectorAll('input[type="text"]');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.boxShadow = '0 0 0 3px rgba(206, 147, 216, 0.2)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.boxShadow = 'none';
            });
        });

        // Remove pulse animation after few seconds
        setTimeout(() => {
            document.querySelector('.pulse').classList.remove('pulse');
        }, 5000);

        // Add field validation highlight
        const requiredInputs = document.querySelectorAll('input[required]');
        requiredInputs.forEach(input => {
            input.addEventListener('invalid', function() {
                this.parentElement.style.borderColor = '#e53935';
            });
            
            input.addEventListener('input', function() {
                this.parentElement.style.borderColor = '';
            });
        });

        // Show/hide custom label field based on "Other" selection
        function toggleCustomLabelField() {
            const otherRadio = document.getElementById('address-other');
            const customLabelContainer = document.getElementById('custom-label-container');
            const customLabelInput = document.getElementById('custom_address_label');
            
            if (otherRadio.checked) {
                customLabelContainer.style.display = 'block';
                customLabelInput.setAttribute('required', 'required');
            } else {
                customLabelContainer.style.display = 'none';
                customLabelInput.removeAttribute('required');
            }
        }

        // Add event listeners to radio buttons
        const addressTypeRadios = document.querySelectorAll('.address-type-radio');
        addressTypeRadios.forEach(radio => {
            radio.addEventListener('change', toggleCustomLabelField);
        });

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleCustomLabelField();
        });
    </script>
    <?php include 'footer.php'; ?>
</body>
</html>
<?php
// End output buffering and send the content to the browser
ob_end_flush();
?>