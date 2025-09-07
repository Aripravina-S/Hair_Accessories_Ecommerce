<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $phone = $_POST['phone'];
    $flat_no = $_POST['flat_no'];
    $street1 = $_POST['street1'];
    $street2 = $_POST['street2'] ?? '';
    $area = $_POST['area'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $landmark = $_POST['landmark'] ?? '';
    $pincode = $_POST['pincode'];

    if (!preg_match('/^\d{10}$/', $phone)) {
        $message = "<p class='error-message'>Invalid phone number! Must be exactly 10 digits.</p>";
    } else {
        $allowed_domains = ['gmail.com', 'yahoo.com'];
        $email_parts = explode('@', $email);

        if (count($email_parts) !== 2 || !in_array($email_parts[1], $allowed_domains)) {
            $message = "<p class='error-message'>Invalid email domain! Use a valid domain.</p>";
        } else {
            // Use prepared statements to prevent SQL injection
            $check_sql = "SELECT * FROM users WHERE username = ? OR email = ?";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param("ss", $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $message = "<p class='error-message'>Username or Email already exists.</p>";
            } else {
                // Set address name to 'Home' and is_default to 1 for registration address
                $sql = "INSERT INTO users (username, email, password, phone, flat_no, street1, street2, area, city, state, landmark, pincode, address_name, is_default) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Home', 1)";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssssss", 
                    $username, $email, $password, $phone, $flat_no, $street1, $street2, $area, $city, $state, $landmark, $pincode);

                if ($stmt->execute()) {
                    echo "<script>
                    document.addEventListener('DOMContentLoaded', function() {
                    showSuccessPopup();
                    });
                    </script>";
                } else {
                    $message = "<p class='error-message'>Error: " . $conn->error . "</p>";
                }
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="res.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
</head>

<body>
    <div class="popup-overlay"></div>
    <div id="success-popup" class="popup">
        <div class="popup-content">
            <span class="emoji">😊</span>
            <h3>Registration Successful!</h3>
            <p>You will be redirected to the login page shortly...</p>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container" id="toast-container"></div>

    <div class="container">
        <h2>User Registration</h2>
        <?php if (isset($message))
            echo $message; ?>

        <div class="form-steps">
            <div class="step active" data-step="1">
                <div class="step-number">1</div>
                <div class="step-title">Account Details</div>
            </div>
            <div class="step" data-step="2">
                <div class="step-number">2</div>
                <div class="step-title">Address Information</div>
            </div>
        </div>

        <form action="register.php" method="POST" id="registration-form">
            <!-- Page 1: Account Details -->
            <div class="form-page active" id="page1">
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" name="username" id="username" required placeholder="Enter your username">
                </div>

                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" name="email" id="email" required placeholder="Enter your email">
                </div>

                <div class="form-group">
                    <label for="password">Password:</label>
                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" required placeholder="Enter your password">
                        <i id="strength-tick" class="bi bi-check-circle-fill strength-tick"></i>
                        <i class="bi bi-eye toggle-password"></i>
                    </div>
                    <div class="password-strength-meter">
                        <div class="strength-value"></div>
                    </div>
                    <div class="password-requirements">
                        <ul>
                            <li id="length-req"><i class="bi bi-x-circle"></i> At least 8 characters</li>
                            <li id="uppercase-req"><i class="bi bi-x-circle"></i> At least 1 uppercase letter</li>
                            <li id="lowercase-req"><i class="bi bi-x-circle"></i> At least 1 lowercase letter</li>
                            <li id="number-req"><i class="bi bi-x-circle"></i> At least 1 number</li>
                            <li id="special-req"><i class="bi bi-x-circle"></i> At least 1 special character (@$!%*?&)
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number:</label>
                    <input type="text" name="phone" id="phone" required placeholder="Enter your phone number"
                        pattern="\d{10}">
                </div>

                <div class="form-nav">
                    <div></div> <!-- Empty div for flex positioning -->
                    <button type="button" class="next-btn" id="to-page2">Next <i class="bi bi-arrow-right"></i></button>
                </div>
            </div>

            <!-- Page 2: Address Information -->
            <div class="form-page" id="page2">
                <div class="address-note">
                    <p>This will be your default address. You can add more addresses after registration.</p>
                </div>
                
                <div class="form-group">
                    <label for="flat_no">Flat/House No:</label>
                    <input type="text" name="flat_no" id="flat_no" required placeholder="Enter your flat no">
                </div>

                <div class="form-group">
                    <label for="street1">Street/Colony Name:</label>
                    <input type="text" name="street1" id="street1" required placeholder="Enter your street 1">
                </div>

                <div class="form-group">
                    <label for="street2">Street 2 (Optional):</label>
                    <input type="text" name="street2" id="street2" placeholder="Enter your street 2 (optional)">
                </div>

                <div class="form-group">
                    <label for="area">Area/Locality:</label>
                    <input type="text" name="area" id="area" required placeholder="Enter your area">
                </div>

                <div class="form-group">
                    <label for="city">City:</label>
                    <input type="text" name="city" id="city" required placeholder="Enter your city">
                </div>

                <div class="form-group">
                    <label for="state">State:</label>
                    <input type="text" name="state" id="state" required placeholder="Enter your state">
                </div>

                <div class="form-group">
                    <label for="landmark">Landmark (Optional):</label>
                    <input type="text" name="landmark" id="landmark" placeholder="Enter landmark">
                </div>

                <div class="form-group">
                    <label for="pincode">Pincode:</label>
                    <input type="text" name="pincode" id="pincode" required placeholder="Enter your pincode">
                </div>

                <div class="form-nav">
                    <button type="button" class="prev-btn" id="to-page1"><i class="bi bi-arrow-left"></i>
                        Previous</button>
                    <button type="submit" class="submit-btn">Register <i class="bi bi-check2"></i></button>
                </div>
            </div>

            <div class="message">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </form>
    </div>

    <script>
        const passwordInput = document.getElementById("password");
        const strengthTick = document.getElementById("strength-tick");
        const togglePassword = document.querySelector(".toggle-password");
        const strengthMeter = document.querySelector(".password-strength-meter");
        const strengthValue = document.querySelector(".strength-value");

        // Password requirement elements
        const lengthReq = document.getElementById("length-req");
        const uppercaseReq = document.getElementById("uppercase-req");
        const lowercaseReq = document.getElementById("lowercase-req");
        const numberReq = document.getElementById("number-req");
        const specialReq = document.getElementById("special-req");

        // Toast notification functions
        function showToast(message, type = 'info') {
            const toastContainer = document.getElementById('toast-container');

            const toast = document.createElement('div');
            toast.className = `toast ${type}`;

            let icon = '';
            switch (type) {
                case 'success':
                    icon = '<i class="bi bi-check-circle-fill toast-icon success"></i>';
                    break;
                case 'error':
                    icon = '<i class="bi bi-x-circle-fill toast-icon error"></i>';
                    break;
                case 'warning':
                    icon = '<i class="bi bi-exclamation-triangle-fill toast-icon warning"></i>';
                    break;
                default:
                    icon = '<i class="bi bi-info-circle-fill toast-icon info"></i>';
            }

            toast.innerHTML = `
                <div class="toast-content">
                    ${icon}
                    <span class="toast-text">${message}</span>
                </div>
                <span class="toast-close"><i class="bi bi-x"></i></span>
            `;

            toastContainer.appendChild(toast);

            // Add event listener to close button
            const closeBtn = toast.querySelector('.toast-close');
            closeBtn.addEventListener('click', () => {
                toast.style.animation = 'fadeOut 0.3s ease-out forwards';
                setTimeout(() => {
                    toast.remove();
                }, 300);
            });

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.style.animation = 'fadeOut 0.3s ease-out forwards';
                    setTimeout(() => {
                        if (toast.parentNode) {
                            toast.remove();
                        }
                    }, 300);
                }
            }, 5000);
        }

        togglePassword.addEventListener("click", () => {
            passwordInput.type = passwordInput.type === "password" ? "text" : "password";
            togglePassword.classList.toggle("bi-eye-slash");
        });

        passwordInput.addEventListener("input", () => {
            const value = passwordInput.value;
            strengthTick.style.display = value.length > 0 ? "inline" : "none";
            togglePassword.style.display = value.length > 0 ? "inline" : "none";

            // Check requirements
            const hasLength = value.length >= 8;
            const hasUppercase = /[A-Z]/.test(value);
            const hasLowercase = /[a-z]/.test(value);
            const hasNumber = /\d/.test(value);
            const hasSpecial = /[@$!%*?&]/.test(value);

            // Update requirement indicators
            updateRequirement(lengthReq, hasLength);
            updateRequirement(uppercaseReq, hasUppercase);
            updateRequirement(lowercaseReq, hasLowercase);
            updateRequirement(numberReq, hasNumber);
            updateRequirement(specialReq, hasSpecial);

            // Calculate strength
            let strength = 0;
            if (value.length > 0) strength += 1;
            if (hasLength) strength += 1;
            if (hasUppercase) strength += 1;
            if (hasLowercase) strength += 1;
            if (hasNumber) strength += 1;
            if (hasSpecial) strength += 1;

            // Update strength meter
            if (strength <= 2) {
                strengthMeter.className = "password-strength-meter weak";
                strengthTick.className = "bi bi-check-circle-fill strength-tick weak";
            } else if (strength <= 4) {
                strengthMeter.className = "password-strength-meter medium";
                strengthTick.className = "bi bi-check-circle-fill strength-tick medium";
            } else {
                strengthMeter.className = "password-strength-meter strong";
                strengthTick.className = "bi bi-check-circle-fill strength-tick strong";
            }
        });

        function updateRequirement(element, isMet) {
            if (isMet) {
                element.classList.add('met');
                element.querySelector('i').className = 'bi bi-check-circle';
            } else {
                element.classList.remove('met');
                element.querySelector('i').className = 'bi bi-x-circle';
            }
        }

        // Form multi-step navigation
        const toPage2Btn = document.getElementById('to-page2');
        const toPage1Btn = document.getElementById('to-page1');
        const page1 = document.getElementById('page1');
        const page2 = document.getElementById('page2');
        const step1 = document.querySelector('.step[data-step="1"]');
        const step2 = document.querySelector('.step[data-step="2"]');

        toPage2Btn.addEventListener('click', () => {
            // Validate first page fields
            const username = document.getElementById('username').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const phone = document.getElementById('phone').value;

            if (!username || !email || !password || !phone) {
                showToast('Please fill in all required fields', 'error');
                return;
            }

            // Phone validation
            if (!phone.match(/^\d{10}$/)) {
                showToast('Phone number must be exactly 10 digits', 'error');
                return;
            }

            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showToast('Please enter a valid email address', 'error');
                return;
            }

            // Show next page
            page1.classList.remove('active');
            page2.classList.add('active');
            step1.classList.add('completed');
            step2.classList.add('active');
            showToast('Please complete your address information', 'info');
        });

        toPage1Btn.addEventListener('click', () => {
            page2.classList.remove('active');
            page1.classList.add('active');
            step2.classList.remove('active');
        });

        function showSuccessPopup() {
            const popup = document.getElementById("success-popup");
            const overlay = document.querySelector(".popup-overlay");

            popup.classList.add("show");
            overlay.style.display = "block"; // Show overlay
            showToast('Registration successful!', 'success');

            setTimeout(() => {
                window.location.href = "login.php"; // Redirect after animation
            }, 3000);
        }

        // Add form input animation
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                input.parentElement.classList.add('focused');
            });

            input.addEventListener('blur', () => {
                if (!input.value) {
                    input.parentElement.classList.remove('focused');
                }
            });

            if (input.value) {
                input.parentElement.classList.add('focused');
            }
        });

        // Check for PHP errors and display as toast
        document.addEventListener('DOMContentLoaded', function () {
            const errorMessages = document.querySelectorAll('.error-message');
            if (errorMessages.length > 0) {
                errorMessages.forEach(message => {
                    showToast(message.textContent, 'error');
                    message.style.display = 'none'; // Hide original message
                });
            }
        });
    </script>
</body>

</html>