<?php
include 'db.php';
include 'mail.php'; // Include the mail.php file for email functionality
session_start();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];

    // Check if the email exists in the database
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Generate a password reset token
        $token = bin2hex(random_bytes(16));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Store token in database - first check if there's an existing token
        $check_sql = "SELECT * FROM password_reset WHERE email = '$email'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            // Update existing token
            $sql = "UPDATE password_reset SET token = '$token', expires = '$expires' WHERE email = '$email'";
        } else {
            // Insert new token
            $sql = "INSERT INTO password_reset (email, token, expires) VALUES ('$email', '$token', '$expires')";
        }
        
        if ($conn->query($sql)) {
            // Send the reset email
            // $reset_link = "http://localhost/Intern_Project/reset_password.php?token=$token";
            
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
            
            $message = "<p style='color: green; text-align: center;'>Password reset link has been sent to your email address.</p>";
        } else {
            $message = "<p style='color: red; text-align: center;'>Error generating password reset link.</p>";
        }
    } else {
        $message = "<p style='color: red; text-align: center;'>No user found with this email!</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password | Sleek Strands</title>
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
    </style>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <i class="bi bi-scissors logo-icon"></i>
            <h1>Sleek Strands</h1>
        </div>
        
        <?php if (isset($message)) echo $message; ?>
        
        <h2>Forgot Password</h2>
        <form id="forgot-form" action="forgot_password.php" method="POST">
            <div class="input-group">
                <label for="email">Email Address</label>
                <div class="input-wrapper">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>
            </div>

            <button type="submit" id="submit-button" class="gradient-button">Send Reset Link <i class="bi bi-send"></i></button>
        </form>
        
        <div class="message">
            <p>Remembered your password? <a href="login.php">Login here</a></p>
        </div>
    </div>

    <script>
        document.getElementById("forgot-form").addEventListener("submit", function(e) {
            const email = document.getElementById("email").value.trim();
            
            if (!email) {
                e.preventDefault();
                showNotification("Please enter your email address");
                return false;
            }
            
            if (!isValidEmail(email)) {
                e.preventDefault();
                showNotification("Please enter a valid email address");
                return false;
            }
            
            // Show loading state
            const button = document.getElementById("submit-button");
            button.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Processing...';
            button.disabled = true;
        });
        
        function isValidEmail(email) {
            const re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
            return re.test(String(email).toLowerCase());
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
            notification.className = 'notification ' + type + ' show';
            
            setTimeout(() => {
                notification.className = 'notification';
            }, 3000);
        }
    </script>
</body>
</html>