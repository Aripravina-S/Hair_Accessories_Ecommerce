<?php
session_start();
include 'db.php'; // Database connection
include 'mail.php'; // Email

$message = "";

// Check for remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_user'])) {
    $token = $_COOKIE['remember_user'];
    
    // Verify the remember me token
    $stmt = $conn->prepare("SELECT user_id FROM remember_tokens WHERE token = ? AND expires > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $user_id = $row['user_id'];
        
        // Get user details
        $stmt = $conn->prepare("SELECT id, username FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $user_result = $stmt->get_result();
        
        if ($user_result->num_rows > 0) {
            $user = $user_result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            // Redirect to home page if cookie is valid
            header("Location: index.php");
            exit();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);

    // Handle Password Login
    if (isset($_POST['password'])) {
        $password = $conn->real_escape_string($_POST['password']);
        $remember = isset($_POST['remember_me']) ? true : false;

        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = $conn->query($sql);

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                
                // Handle remember me
                if ($remember) {
                    $token = bin2hex(random_bytes(32)); // Create a secure token
                    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                    
                    // Store token in database
                    $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $row['id'], $token, $expires);
                    $stmt->execute();
                    
                    // Set cookie
                    setcookie('remember_user', $token, time() + (86400 * 30), "/"); // 30 days
                }
                
                echo "success";
                exit();
            } else {
                echo "Invalid password!";
                exit();
            }
        } else {
            echo "User not found!";
            exit();
        }
    }

    // Handle OTP Login
    if (isset($_POST['otp_input'])) {
        $remember = isset($_POST['remember_me']) ? true : false;
        
        if ($_SESSION['otp'] == $_POST['otp_input']) {
            $sql = "SELECT * FROM users WHERE email = '$email'";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];

                // Handle remember me
                if ($remember) {
                    $token = bin2hex(random_bytes(32)); // Create a secure token
                    $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                    
                    // Store token in database
                    $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $row['id'], $token, $expires);
                    $stmt->execute();
                    
                    // Set cookie
                    setcookie('remember_user', $token, time() + (86400 * 30), "/"); // 30 days
                }

                // Remove OTP session
                unset($_SESSION['otp']);
                echo "success";
                exit();
            } else {
                echo "User not found!";
                exit();
            }
        } else {
            echo "Invalid OTP!";
            exit();
        }
    }
    
    // Handle Forgot Password
    if (isset($_POST['forgot_password'])) {
        $sql = "SELECT * FROM users WHERE email = '$email'";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            // Generate a reset token
            $token = bin2hex(random_bytes(16));
            $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Store token in database
            $stmt = $conn->prepare("INSERT INTO password_reset (email, token, expires) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $email, $token, $expires);
            $stmt->execute();
            
            $reset_link = "http://localhost/Intern_Project/reset_password.php?token=$token";
            
            $From = "studentintern@trinitedigital.com";
            $FromName = "Sleek Strands";
            $EmailTo = $email;
            $ToName = "User";
            $Subject = "Sleek Strands - Password Reset";
            $AltBody = "";
            
            $Body = '<html>
                <body style="background-color: #f9f9f9; width: 600px; padding: 30px; font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
                    <div style="background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); text-align: center;">
                        <p style="margin: 0 0 20px; font-weight: 600; font-size: 16px;">Hello,</p>
                        <p style="margin: 0 0 20px; font-weight: 600; font-size: 14px;">You have requested to reset your password.</p>
                        <p style="margin: 20px 0; font-size: 14px;">Click the button below to reset your password:</p>
                        <a href="' . $reset_link . '" style="background-color: #7b1fa2; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0;">Reset Password</a>
                        <p style="margin: 20px 0 0; font-size: 13px; color: #888;">If you did not request this password reset, please ignore this email.</p>
                        <p style="margin: 10px 0 0; font-size: 12px; color: #888;">This link will expire in 1 hour.</p>
                    </div>
                </body>
            </html>';
            
            SendEmail($From, $FromName, $EmailTo, $ToName, $Subject, $Body, $AltBody);
            echo "reset_email_sent";
            exit();
        } else {
            echo "User not found!";
            exit();
        }
    }
}

// Handle OTP Sending
if (isset($_POST['send_otp'])) {
    $email = $_POST['email'];
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $_SESSION['otp'] = rand(100000, 999999);
        $_SESSION['otp_email'] = $email;
        
        $From = "studentintern@trinitedigital.com";
        $FromName = "Sleek Strands";
        $EmailTo = $email;
        $ToName = "User";
        $Subject = "Sleek Strands - OTP";
        $AltBody = "";

        $Body = '<html>
            <body style="background-color: #f9f9f9; width: 600px; padding: 30px; font-family: Arial, sans-serif; color: #333; line-height: 1.6;">
                <div style="background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); text-align: center;">
                    <p style="margin: 0 0 20px; font-weight: 600; font-size: 16px;">Hello,</p>
                    <p style="margin: 0 0 20px; font-weight: 600; font-size: 14px;">Your OTP for Sleek Strands login is:</p>
                    <p style="font-size: 24px; font-weight: bold; color: #7b1fa2; margin: 20px 0;">' . $_SESSION['otp'] . '</p>
                    <p style="margin: 0 0 20px; font-size: 14px;">Please enter this OTP to proceed. This OTP is valid for a limited time.</p>
                    <p style="margin: 20px 0 0; font-size: 13px; color: #888;">If you did not request this OTP, please ignore this email.</p>
                </div>
            </body>
        </html>';

        SendEmail($From, $FromName, $EmailTo, $ToName, $Subject, $Body, $AltBody);
        echo "OTP sent: " . $_SESSION['otp']; 

    } else {
        echo "User not found!";
    }
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login | Sleek Strands</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="login.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<style>
    body {
  background-image: url("img/bg.jpg") !important;
  background-repeat: no-repeat!important;
  background-position: center!important;
  background-attachment: fixed!important;
  background-size: cover!important;
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100vh;
  padding: 20px;
 
}
</style>
<body>
    <div class="login-container">
        <div class="container">
            <div class="logo-container">
                <i class="bi bi-scissors logo-icon"></i>
                <h1>Sleek Strands</h1>
            </div>
            <h2>Welcome Back</h2>
            <p class="subtitle">Sign in to continue</p>
            
            <form id="login-form">
                <div id="step-1">
                    <div class="input-group">
                        <label for="email">Email Address</label>
                        <div class="input-wrapper">
                            <i class="bi bi-envelope input-icon"></i>
                            <input type="email" name="email" id="email" placeholder="Enter your email" required>
                        </div>
                    </div>
                    
                    <div class="login-options">
                        <p>Sign in with:</p>
                        <div class="radio-group">
                            <input type="radio" name="login_type" value="password" id="login_password" checked required>
                            <label for="login_password"><i class="bi bi-lock"></i> Password</label>

                            <input type="radio" name="login_type" value="otp" id="login_otp" required>
                            <label for="login_otp"><i class="bi bi-shield-lock"></i> OTP</label>
                            
                            <!-- input type="radio" name="login_type" value="fingerprint" id="login_fingerprint" required>
                            <label for="login_fingerprint"><i class="bi bi-fingerprint"></i> Fingerprint</label> -->
                        </div>
                    </div>
                    
                    <button type="button" id="next-step" class="gradient-button">Continue <i class="bi bi-arrow-right"></i></button>
                </div>

                <div id="password-field" style="display: none;">
                    <div class="input-group">
                        <label for="password">Password</label>
                        <div class="input-wrapper">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" id="password" name="password" placeholder="Enter your password">
                            <i class="bi bi-eye toggle-password"></i>
                        </div>
                    </div>
                    <div class="remember-forgot">
                        <div class="remember-me">
                            <input type="checkbox" id="remember_me" name="remember_me">
                            <label for="remember_me">Remember me</label>
                        </div>
                        <a href="#" id="forgot-password-link" class="forgot-link">Forgot Password?</a>
                    </div>
                    <button type="button" id="password-login" class="gradient-button">Sign In <i class="bi bi-box-arrow-in-right"></i></button>
                </div>

                <div id="otp-field" style="display: none;">
                    <div class="otp-message">
                        <i class="bi bi-envelope-check"></i>
                        <p>We've sent a verification code to your email</p>
                    </div>
                    
                    <div class="otp-container">
                        <label for="otp_input">Enter 6-digit OTP</label>
                        <div class="otp-inputs">
                            <input type="text" maxlength="1" class="otp-box" data-index="1">
                            <input type="text" maxlength="1" class="otp-box" data-index="2">
                            <input type="text" maxlength="1" class="otp-box" data-index="3">
                            <input type="text" maxlength="1" class="otp-box" data-index="4">
                            <input type="text" maxlength="1" class="otp-box" data-index="5">
                            <input type="text" maxlength="1" class="otp-box" data-index="6">
                            <input type="hidden" id="otp_input" name="otp_input">
                        </div>
                        
                        <div class="resend-otp">
                            <p>Didn't receive code? <a href="#" id="resend-otp">Resend OTP</a></p>
                            <div id="countdown" style="display: none;">Resend in <span id="timer">30</span>s</div>
                        </div>
                    </div>
                    
                    <div class="remember-me otp-remember">
                        <input type="checkbox" id="remember_me_otp" name="remember_me">
                        <label for="remember_me_otp">Remember me</label>
                    </div>
                    
                    <button type="button" id="otp-verify" class="gradient-button">Verify & Sign In</button>
                </div>
                
                <div id="fingerprint-field" style="display: none;">
                    <div class="fingerprint-container">
                        <div class="fingerprint-icon">
                            <i class="bi bi-fingerprint"></i>
                        </div>
                        <h3>Fingerprint Authentication</h3>
                        <p>Place your finger on the sensor to verify your identity</p>
                        <div class="fingerprint-animation">
                            <div class="scan-line"></div>
                        </div>
                        <p class="fingerprint-note">This is a simulation. Your device may not support fingerprint authentication.</p>
                    </div>
                    
                    <div class="remember-me fingerprint-remember">
                        <input type="checkbox" id="remember_me_fingerprint" name="remember_me">
                        <label for="remember_me_fingerprint">Remember me for 30 days</label>
                    </div>
                    
                    <button type="button" id="simulate-fingerprint" class="gradient-button">Simulate Fingerprint</button>
                </div>
                
                <div id="forgot-password-field" style="display: none;">
                    <div class="input-group">
                        <div class="forgot-password-message">
                            <i class="bi bi-key"></i>
                            <p>Enter your email to receive password reset instructions</p>
                        </div>
                        <div class="input-wrapper">
                            <i class="bi bi-envelope input-icon"></i>
                            <input type="email" id="forgot-email" name="forgot-email" placeholder="Enter your email">
                        </div>
                    </div>
                    <div class="forgot-actions">
                        <button type="button" id="back-to-login" class="gradient-button secondary-button">
                            <i class="bi bi-arrow-left"></i> Back
                        </button>
                        <button type="button" id="send-reset-link" class="gradient-button">
                            Send Reset Link <i class="bi bi-send"></i>
                        </button>
                    </div>
                </div>
            </form>
            
            <div class="social-login">
                <p>Or sign in with</p>
                <div class="social-buttons">
                    <button class="social-btn google"><i class="bi bi-google"></i></button>
                    <button class="social-btn facebook"><i class="bi bi-facebook"></i></button>
                    <button class="social-btn apple"><i class="bi bi-apple"></i></button>
                </div>
            </div>
            
            <div class="register-link">
                <p>Don't have an account? <a href="register.php">Sign Up</a></p>
            </div>
        </div>
    </div>

    <script>
        document.getElementById("next-step").addEventListener("click", function () {
            const email = document.getElementById("email").value.trim();
            const loginPassword = document.getElementById("login_password").checked;
            const loginOtp = document.getElementById("login_otp").checked;
            const loginFingerprint = document.getElementById("login_fingerprint");
            const loginFingerprintChecked = loginFingerprint ? loginFingerprint.checked : false;

            if (!email) {
                showNotification("Please enter your email address");
                return;
            }
            
            if (!isValidEmail(email)) {
                showNotification("Please enter a valid email address");
                return;
            }

            document.getElementById("step-1").style.display = "none";

            if (loginPassword) {
                document.getElementById("password-field").style.display = "block";
            } else if (loginOtp) {
                document.getElementById("otp-field").style.display = "block";
                startCountdown();

                // Send OTP automatically using AJAX
                fetch("login.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "send_otp=1&email=" + encodeURIComponent(email)
                })
                .then(response => response.text())
                .then(data => {
                    if (data.includes("User not found")) {
                        showNotification("Email not registered with us");
                        setTimeout(() => {
                            document.getElementById("otp-field").style.display = "none";
                            document.getElementById("step-1").style.display = "block";
                        }, 2000);
                    } else {
                        showNotification("OTP sent to your email", "success");
                    }
                });
            } else if (loginFingerprintChecked) {
                document.getElementById("fingerprint-field").style.display = "block";
                simulateScanning();
            }
        });

        // Password Login
        document.getElementById("password-login").addEventListener("click", function () {
            const email = document.getElementById("email").value;
            const password = document.getElementById("password").value;
            const rememberMe = document.getElementById("remember_me").checked;
            
            if (!password) {
                showNotification("Please enter your password");
                return;
            }

            showLoadingState("password-login");

            fetch("login.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "email=" + encodeURIComponent(email) + 
                      "&password=" + encodeURIComponent(password) + 
                      (rememberMe ? "&remember_me=1" : "")
            })
            .then(response => response.text())
            .then(data => {
                resetLoadingState("password-login", "Sign In <i class='bi bi-box-arrow-in-right'></i>");
                
                if (data.trim() === "success") {
                    showNotification("Login successful, redirecting...", "success");
                    setTimeout(() => {
                        window.location.href = "index.php";
                    }, 1500);
                } else {
                    showNotification(data);
                }
            });
        });

        // OTP Verification
        const otpInputs = document.querySelectorAll('.otp-box');
        otpInputs.forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.length === 1) {
                    const nextIndex = parseInt(this.getAttribute('data-index')) + 1;
                    if (nextIndex <= 6) {
                        const nextInput = document.querySelector(`.otp-box[data-index="${nextIndex}"]`);
                        nextInput.focus();
                    }
                }
                
                // Combine all inputs to form the complete OTP
                const completeOtp = Array.from(otpInputs).map(input => input.value).join('');
                document.getElementById('otp_input').value = completeOtp;
            });
            
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Backspace' && this.value.length === 0) {
                    const prevIndex = parseInt(this.getAttribute('data-index')) - 1;
                    if (prevIndex >= 1) {
                        const prevInput = document.querySelector(`.otp-box[data-index="${prevIndex}"]`);
                        prevInput.focus();
                    }
                }
            });
        });

        document.getElementById("otp-verify").addEventListener("click", function () {
            const email = document.getElementById("email").value;
            const otp = document.getElementById("otp_input").value;
            const rememberMe = document.getElementById("remember_me_otp").checked;
            
            if (otp.length !== 6) {
                showNotification("Please enter the 6-digit OTP");
                return;
            }
            
            showLoadingState("otp-verify");

            fetch("login.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "email=" + encodeURIComponent(email) + 
                      "&otp_input=" + encodeURIComponent(otp) + 
                      (rememberMe ? "&remember_me=1" : "")
            })
            .then(response => response.text())
            .then(data => {
                resetLoadingState("otp-verify", "Verify & Sign In");
                
                if (data.trim() === "success") {
                    showNotification("OTP verified successfully, redirecting...", "success");
                    setTimeout(() => {
                        window.location.href = "index.php";
                    }, 1500);
                } else {
                    showNotification(data);
                }
            });
        });
        
        // Resend OTP functionality
        document.getElementById("resend-otp").addEventListener("click", function(e) {
            e.preventDefault();
            
            if (this.classList.contains('disabled')) {
                return;
            }
            
            const email = document.getElementById("email").value;
            
            fetch("login.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "send_otp=1&email=" + encodeURIComponent(email)
            })
            .then(response => response.text())
            .then(data => {
                showNotification("OTP resent to your email", "success");
                startCountdown();
            });
        });
        
        // Simulate fingerprint authentication
        document.getElementById("simulate-fingerprint").addEventListener("click", function() {
            const email = document.getElementById("email").value;
            const rememberMe = document.getElementById("remember_me_fingerprint").checked;
            
            showLoadingState("simulate-fingerprint");
            
            setTimeout(() => {
                resetLoadingState("simulate-fingerprint", "Simulate Fingerprint");
                showNotification("Fingerprint verified successfully, redirecting...", "success");
                
                // Set remember me cookie if checked (for demo)
                if (rememberMe) {
                    document.cookie = "remember_demo=1; max-age=" + (86400 * 30) + "; path=/";
                }
                
                setTimeout(() => {
                    window.location.href = "index.php";
                }, 1500);
            }, 2000);
        });

        // Forgot Password Functionality
        document.getElementById("forgot-password-link").addEventListener("click", function(e) {
            e.preventDefault();
            document.getElementById("password-field").style.display = "none";
            document.getElementById("forgot-password-field").style.display = "block";
            
            // Pre-fill email from the login form
            document.getElementById("forgot-email").value = document.getElementById("email").value;
        });
        
        document.getElementById("back-to-login").addEventListener("click", function() {
            document.getElementById("forgot-password-field").style.display = "none";
            document.getElementById("password-field").style.display = "block";
        });
        
        document.getElementById("send-reset-link").addEventListener("click", function() {
            const email = document.getElementById("forgot-email").value.trim();
            
            if (!email) {
                showNotification("Please enter your email address");
                return;
            }
            
            if (!isValidEmail(email)) {
                showNotification("Please enter a valid email address");
                return;
            }
            
            showLoadingState("send-reset-link");
            
            fetch("login.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "email=" + encodeURIComponent(email) + "&forgot_password=1"
            })
            .then(response => response.text())
            .then(data => {
                resetLoadingState("send-reset-link", "Send Reset Link <i class='bi bi-send'></i>");
                
                if (data.trim() === "reset_email_sent") {
                    showNotification("Password reset link has been sent to your email", "success");
                    setTimeout(() => {
                        document.getElementById("forgot-password-field").style.display = "none";
                        document.getElementById("step-1").style.display = "block";
                    }, 3000);
                } else if (data.includes("User not found")) {
                    showNotification("Email not registered with us");
                } else {
                    showNotification("Something went wrong. Please try again later.");
                }
            });
        });

        // Toggle Password Visibility
        document.querySelector(".toggle-password").addEventListener("click", function () {
            let passwordInput = document.getElementById("password");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                this.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                passwordInput.type = "password";
                this.classList.replace("bi-eye-slash", "bi-eye");
            }
        });
        
        // Utility functions
        function showNotification(message, type = "error") {
            // Check if notification already exists
            let notification = document.querySelector('.notification');
            
            if (!notification) {
                notification = document.createElement('div');
                notification.className = 'notification';
                document.body.appendChild(notification);
            }
            
            notification.textContent = message;
            notification.className = 'notification ' + type + ' show';
            
            setTimeout(() => {
                notification.className = 'notification';
            }, 3000);
        }
        
        function startCountdown() {
            const resendLink = document.getElementById("resend-otp");
            const countdown = document.getElementById("countdown");
            const timer = document.getElementById("timer");
            let seconds = 30;
            
            resendLink.classList.add('disabled');
            countdown.style.display = 'block';
            timer.textContent = seconds;
            
            const interval = setInterval(() => {
                seconds--;
                timer.textContent = seconds;
                
                if (seconds <= 0) {
                    clearInterval(interval);
                    resendLink.classList.remove('disabled');
                    countdown.style.display = 'none';
                }
            }, 1000);
        }
        
        function isValidEmail(email) {
            const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
            return re.test(String(email).toLowerCase());
        }
        
        function showLoadingState(buttonId) {
            const button = document.getElementById(buttonId);
            button.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Processing...';
            button.disabled = true;
        }
        
        function resetLoadingState(buttonId, originalText) {
            const button = document.getElementById(buttonId);
            button.innerHTML = originalText;
            button.disabled = false;
        }
        
        function simulateScanning() {
            const scanLine = document.querySelector('.scan-line');
            scanLine.style.animationPlayState = 'running';
        }
        
        // Social login buttons (for demo)
        document.querySelectorAll('.social-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                showNotification("Social login features coming soon", "info");
            });
        });
    </script>
</body>
</html>