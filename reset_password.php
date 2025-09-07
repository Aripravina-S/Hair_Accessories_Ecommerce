<?php
include 'db.php';
session_start();
$message = '';
$token_valid = false;
$email = '';
$success = false;

// Verify token
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Check if token exists and is not expired
    $sql = "SELECT * FROM password_reset WHERE token = ? AND expires > NOW()";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $token_valid = true;
        $row = $result->fetch_assoc();
        $email = $row['email'];
    } else {
        $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Invalid or expired password reset link.</div>";
    }
} else {
    $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Reset token is missing.</div>";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_password']) && isset($_POST['confirm_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $token = $_POST['token'];
    
    // Validate passwords
    if (strlen($new_password) < 8) {
        $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Password must be at least 8 characters long.</div>";
    } elseif ($new_password !== $confirm_password) {
        $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Passwords do not match.</div>";
    } else {
        // Get email from token
        $sql = "SELECT email FROM password_reset WHERE token = ? AND expires > NOW()";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $email = $row['email'];
            
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update the password in the database
            $update_sql = "UPDATE users SET password = ? WHERE email = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ss", $hashed_password, $email);
            
            if ($update_stmt->execute()) {
                // Delete the used token
                $delete_sql = "DELETE FROM password_reset WHERE token = ?";
                $delete_stmt = $conn->prepare($delete_sql);
                $delete_stmt->bind_param("s", $token);
                $delete_stmt->execute();
                
                $success = true;
                $token_valid = false; // Hide the form
            } else {
                $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Error updating password. Please try again.</div>";
            }
        } else {
            $message = "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle'></i> Invalid or expired password reset link.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password | Sleek Strands</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f9f9f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            width: 400px;
            max-width: 90%;
            padding: 30px;
        }
        
        .logo-container {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .logo-icon {
            font-size: 24px;
            color: #7b1fa2;
        }
        
        h1 {
            font-size: 22px;
            color: #333;
            font-weight: 600;
            margin: 0;
        }
        
        h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .subtitle {
            color: #666;
            font-size: 14px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        label {
            display: block;
            color: #555;
            margin-bottom: 5px;
            font-weight: 500;
            font-size: 14px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #7b1fa2;
        }
        
        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #7b1fa2;
            cursor: pointer;
        }
        
        input {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border 0.3s;
        }
        
        input:focus {
            border-color: #7b1fa2;
            outline: none;
        }
        
        .gradient-button {
            background: linear-gradient(to right, #7b1fa2, #9c27b0);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 12px 20px;
            width: 100%;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            transition: opacity 0.3s;
        }
        
        .gradient-button:hover {
            opacity: 0.9;
        }
        
        .message {
            text-align: center;
            margin-top: 20px;
        }
        
        .message a {
            color: #7b1fa2;
            text-decoration: none;
            font-weight: 500;
        }
        
        .password-requirements {
            background-color: #f9f9f9;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 13px;
        }
        
        .password-requirements h4 {
            margin-bottom: 10px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .password-requirements ul {
            list-style-type: none;
            margin-left: 5px;
        }
        
        .password-requirements li {
            margin-bottom: 5px;
            color: #555;
            position: relative;
            padding-left: 25px;
        }
        
        .password-requirements li i {
            position: absolute;
            left: 0;
            color: #ccc;
        }
        
        .password-requirements li.valid i {
            color: #4CAF50;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background-color: #f44336;
            color: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transform: translateX(150%);
            transition: transform 0.3s ease;
            z-index: 1000;
        }
        
        .notification.show {
            transform: translateX(0);
        }
        
        .notification.success {
            background-color: #4CAF50;
        }
        
        .spin {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* New success message styling */
        .success-container {
            text-align: center;
            padding: 20px 10px;
        }
        
        .success-icon {
            font-size: 60px;
            color: #4CAF50;
            margin-bottom: 20px;
            display: block;
        }
        
        .success-title {
            font-size: 22px;
            color: #333;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .success-message {
            color: #666;
            margin-bottom: 25px;
            font-size: 15px;
            line-height: 1.5;
        }
        
        .login-button {
            background: linear-gradient(to right, #7b1fa2, #9c27b0);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 12px 25px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .login-button:hover {
            opacity: 0.9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(123, 31, 162, 0.2);
        }
        
        .timer {
            font-size: 15px;
            color: #666;
            margin-top: 15px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-danger {
            background-color: #ffebee;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }
        
        .alert i {
            font-size: 18px;
        }
    </style>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <i class="bi bi-scissors logo-icon"></i>
            <h1>Sleek Strands</h1>
        </div>
        
        <?php if (!$success && isset($message)): ?>
            <?php echo $message; ?>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <!-- Success state -->
            <div class="success-container">
                <i class="bi bi-check-circle-fill success-icon"></i>
                <h2 class="success-title">Password Updated!</h2>
                <p class="success-message">Your password has been successfully changed. You can now log in to your account with your new password.</p>
                <a href="login.php" class="login-button" id="login-link">
                    <i class="bi bi-box-arrow-in-right"></i> Go to Login
                </a>
                <p class="timer">Redirecting in <span id="countdown">5</span> seconds...</p>
            </div>
        <?php else: ?>
            <?php if ($token_valid): ?>
                <h2>Reset Password</h2>
                <p class="subtitle">Enter your new password below</p>
                
                <form id="reset-form" action="reset_password.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                    
                    <div class="password-requirements">
                        <h4><i class="bi bi-shield-lock"></i> Password Requirements</h4>
                        <ul>
                            <li id="length-check"><i class="bi bi-circle"></i> At least 8 characters long</li>
                            <li id="uppercase-check"><i class="bi bi-circle"></i> Contains uppercase letter</li>
                            <li id="lowercase-check"><i class="bi bi-circle"></i> Contains lowercase letter</li>
                            <li id="number-check"><i class="bi bi-circle"></i> Contains a number</li>
                        </ul>
                    </div>
                    
                    <div class="input-group">
                        <label for="new_password">New Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                            <i class="bi bi-eye toggle-password" id="toggle-new-password"></i>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock-fill input-icon"></i>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                            <i class="bi bi-eye toggle-password" id="toggle-confirm-password"></i>
                        </div>
                    </div>

                    <button type="submit" id="submit-button" class="gradient-button">Reset Password <i class="bi bi-check-circle"></i></button>
                </form>
                
                <div class="message">
                    <p>Remember your password? <a href="login.php">Login here</a></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script>
        // Toggle password visibility
        document.getElementById("toggle-new-password")?.addEventListener("click", function() {
            togglePasswordVisibility("new_password", this);
        });
        
        document.getElementById("toggle-confirm-password")?.addEventListener("click", function() {
            togglePasswordVisibility("confirm_password", this);
        });
        
        function togglePasswordVisibility(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                icon.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                input.type = "password";
                icon.classList.replace("bi-eye-slash", "bi-eye");
            }
        }
        
        // Password validation
        const newPasswordInput = document.getElementById("new_password");
        const confirmPasswordInput = document.getElementById("confirm_password");
        
        if (newPasswordInput) {
            newPasswordInput.addEventListener("input", validatePassword);
        }
        
        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener("input", checkPasswordMatch);
        }
        
        function validatePassword() {
            const password = newPasswordInput.value;
            
            // Check length
            if (password.length >= 8) {
                document.getElementById("length-check").classList.add("valid");
                document.getElementById("length-check").querySelector("i").classList.replace("bi-circle", "bi-check-circle-fill");
            } else {
                document.getElementById("length-check").classList.remove("valid");
                document.getElementById("length-check").querySelector("i").classList.replace("bi-check-circle-fill", "bi-circle");
            }
            
            // Check uppercase
            if (/[A-Z]/.test(password)) {
                document.getElementById("uppercase-check").classList.add("valid");
                document.getElementById("uppercase-check").querySelector("i").classList.replace("bi-circle", "bi-check-circle-fill");
            } else {
                document.getElementById("uppercase-check").classList.remove("valid");
                document.getElementById("uppercase-check").querySelector("i").classList.replace("bi-check-circle-fill", "bi-circle");
            }
            
            // Check lowercase
            if (/[a-z]/.test(password)) {
                document.getElementById("lowercase-check").classList.add("valid");
                document.getElementById("lowercase-check").querySelector("i").classList.replace("bi-circle", "bi-check-circle-fill");
            } else {
                document.getElementById("lowercase-check").classList.remove("valid");
                document.getElementById("lowercase-check").querySelector("i").classList.replace("bi-check-circle-fill", "bi-circle");
            }
            
            // Check number
            if (/[0-9]/.test(password)) {
                document.getElementById("number-check").classList.add("valid");
                document.getElementById("number-check").querySelector("i").classList.replace("bi-circle", "bi-check-circle-fill");
            } else {
                document.getElementById("number-check").classList.remove("valid");
                document.getElementById("number-check").querySelector("i").classList.replace("bi-check-circle-fill", "bi-circle");
            }
            
            // Check match if confirm password is not empty
            if (confirmPasswordInput.value) {
                checkPasswordMatch();
            }
        }
        
        function checkPasswordMatch() {
            if (newPasswordInput.value === confirmPasswordInput.value && confirmPasswordInput.value !== '') {
                confirmPasswordInput.style.borderColor = "#4CAF50";
            } else {
                confirmPasswordInput.style.borderColor = "#f44336";
            }
        }
        
        // Form submission
        const resetForm = document.getElementById("reset-form");
        if (resetForm) {
            resetForm.addEventListener("submit", function(e) {
                const password = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                // Check if passwords match
                if (password !== confirmPassword) {
                    e.preventDefault();
                    showNotification("Passwords do not match");
                    return false;
                }
                
                // Check password length
                if (password.length < 8) {
                    e.preventDefault();
                    showNotification("Password must be at least 8 characters long");
                    return false;
                }
                
                // Check password complexity
                const hasUppercase = /[A-Z]/.test(password);
                const hasLowercase = /[a-z]/.test(password);
                const hasNumber = /[0-9]/.test(password);
                
                if (!hasUppercase || !hasLowercase || !hasNumber) {
                    e.preventDefault();
                    showNotification("Password must contain uppercase, lowercase and number");
                    return false;
                }
                
                // Show loading state
                const button = document.getElementById("submit-button");
                button.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Processing...';
                button.disabled = true;
            });
        }
        
        function showNotification(message, type = "error") {
            // Check if notification already exists
            let notification = document.querySelector('.notification');
            
            if (!notification) {
                notification = document.createElement('div');
                notification.className = 'notification';
                document.body.appendChild(notification);
            }
            
            notification.textContent = message;
            notification.className = 'notification ' + (type === "error" ? "" : type) + ' show';
            
            setTimeout(() => {
                notification.className = 'notification';
            }, 3000);
        }
        
        // Countdown timer and auto-redirect for success page
        <?php if ($success): ?>
        let timeLeft = 5;
        const countdownElement = document.getElementById('countdown');
        const loginLink = document.getElementById('login-link');
        
        const countdownTimer = setInterval(() => {
            timeLeft--;
            countdownElement.textContent = timeLeft;
            
            if (timeLeft <= 0) {
                clearInterval(countdownTimer);
                window.location.href = 'login.php';
            }
        }, 1000);
        
        // If user clicks the login button, clear the timer
        loginLink.addEventListener('click', () => {
            clearInterval(countdownTimer);
        });
        <?php endif; ?>
    </script>
</body>
</html>