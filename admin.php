<?php 
include 'db.php'; 

session_start();  

if ($_SERVER['REQUEST_METHOD'] == 'POST') {     
    $email = $_POST['email'];     
    $password = $_POST['password'];  

    // Check if the entered email is admin email
    if ($email === "admin@gmail.com" && $password === "admin123") {
        $_SESSION['admin_id'] = 1; 
        $_SESSION['admin_email'] = $email;
        header("Location: dashboard.html"); 
        exit();
    }else {         
        $message = "<p class='error-message'>No user found with this email!</p>";     
    } 
} 
?>
<!DOCTYPE html> 
<html> 
<head>     
    <title>Admin Login</title>  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f9f2f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .container {
  background-color: #fff;
  padding: 30px;
  border-radius: 16px;
  box-shadow: 0 10px 30px rgba(123, 31, 162, 0.1);
  width: 100%;
  max-width: 420px;
  box-sizing: border-box;
  position: relative;
  overflow: hidden;
 
}
.container:hover {
  transform: translateY(-5px);
}
.container::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 5px;
  background: linear-gradient(to right, #f8bbd0, #e1bee7);
}
  
        
        h2 {
            color: #7b1fa2;
            text-align: center;
            margin-bottom: 30px;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }
        
        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 50px;
            height: 3px;
            background: linear-gradient(to right, #f8bbd0, #e1bee7);
            border-radius: 2px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #7b1fa2;
            font-weight: 500;
        }
        
        input {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 24px;
            border: 2px solid #e1bee7;
            border-radius: 8px;
            outline: none;
            transition: all 0.3s ease;
            font-size: 15px;
        }
        
        input:focus {
            border-color: #ce93d8;
            box-shadow: 0 0 0 3px rgba(206, 147, 216, 0.2);
        }
        
        .password-wrapper {
            position: relative;
            margin-bottom: 24px;
        }
        
        .password-wrapper input {
            margin-bottom: 0;
            padding-right: 80px;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #ab47bc;
            font-size: 18px;
            display: none;
        }
        
        .strength-tick {
            position: absolute;
            right: 45px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            display: none;
        }
        
        .strength-tick.weak {
            color: #ff5252;
        }
        
        .strength-tick.medium {
            color: #ffa726;
        }
        
        .strength-tick.strong {
            color: #66bb6a;
        }
        
        .password-strength-bar {
            height: 4px;
            background-color: #f5f5f5;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .strength-percent {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
            border-radius: 2px;
        }
        
        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(to right, #f8bbd0, #e1bee7);
            border: none;
            border-radius: 8px;
            color: #7b1fa2;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        button:hover {
            background: linear-gradient(to right, #f48fb1, #ce93d8);
            box-shadow: 0 4px 12px rgba(171, 71, 188, 0.3);
            transform: translateY(-2px);
        }
        
        button i {
            margin-right: 8px;
        }
        
        .error-message {
            color: #f44336;
            text-align: center;
            margin-bottom: 20px;
            font-size: 14px;
            background-color: rgba(244, 67, 54, 0.1);
            padding: 10px;
            border-radius: 6px;
        }
        
        .form-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
        }
        
        .loading {
            display: none;
            width: 24px;
            height: 24px;
            border: 3px solid rgba(225, 190, 231, 0.3);
            border-radius: 50%;
            border-top-color: #ab47bc;
            animation: spin 1s ease-in-out infinite;
            margin-right: 10px;
        }
        
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        
        .shake {
            animation: shake 0.5s cubic-bezier(.36,.07,.19,.97) both;
        }
        
        @keyframes shake {
            10%, 90% {
                transform: translate3d(-1px, 0, 0);
            }
            20%, 80% {
                transform: translate3d(2px, 0, 0);
            }
            30%, 50%, 70% {
                transform: translate3d(-3px, 0, 0);
            }
            40%, 60% {
                transform: translate3d(3px, 0, 0);
            }
        }
    </style>
</head> 
<body>     
    <div class="container">         
        <h2>Admin Login</h2>         
        <?php if (isset($message)) echo $message; ?>         
        <form action="admin.php" method="POST" id="loginForm">
            <label for="email">Email:</label>             
            <input type="email" id="email" name="email" required autocomplete="off" placeholder="Enter your email">              
            
            <label for="password">Password:</label> 
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required placeholder="Enter your password"> 
                <i id="strength-tick" class="bi bi-check-circle-fill strength-tick"></i>
                <i class="bi bi-eye toggle-password"></i>
            </div>
            <div class="password-strength-bar">
                <div class="strength-percent" id="strengthBar"></div>
            </div>
            
            <button type="submit" id="loginBtn">
                <div class="loading" id="loadingSpinner"></div>
                <i class="bi bi-shield-lock"></i>Secure Login
            </button>         
        </form>
        <div class="form-footer">
            <p>Admin Portal Access Only</p>
        </div>
    </div> 

    <script>
        const passwordInput = document.getElementById("password");
        const strengthTick = document.getElementById("strength-tick");
        const togglePassword = document.querySelector(".toggle-password");
        const strengthBar = document.getElementById("strengthBar");
        const loginForm = document.getElementById("loginForm");
        const loginBtn = document.getElementById("loginBtn");
        const loadingSpinner = document.getElementById("loadingSpinner");
        const container = document.querySelector(".container");

        // Toggle password visibility
        togglePassword.addEventListener("click", () => {
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                togglePassword.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                passwordInput.type = "password";
                togglePassword.classList.replace("bi-eye-slash", "bi-eye");
            }
        });

        // Password strength check
        passwordInput.addEventListener("input", () => {
            const value = passwordInput.value;
            togglePassword.style.display = value.length > 0 ? "inline" : "none";
            strengthTick.style.display = value.length > 0 ? "inline" : "none";
            
            // Calculate password strength
            let strength = 0;
            let percentage = 0;
            
            if (value.length > 0) {
                percentage = 20;
                strength = 1;
            }
            if (value.length >= 6) {
                percentage = 40;
                strength = 2;
            }
            if (/[A-Z]/.test(value)) {
                percentage += 15;
                strength = 2;
            }
            if (/[a-z]/.test(value)) {
                percentage += 15;
                strength = 2;
            }
            if (/\d/.test(value)) {
                percentage += 15;
                strength = 2;
            }
            if (/[@$!%*?&]/.test(value)) {
                percentage += 15;
                strength = 2;
            }

            // Set strength bar width and color
            strengthBar.style.width = `${percentage}%`;
            
            if (percentage <= 40) {
                strengthTick.className = "bi bi-check-circle-fill strength-tick weak";
                strengthBar.style.backgroundColor = "#ff5252";
            } else if (percentage <= 70) {
                strengthTick.className = "bi bi-check-circle-fill strength-tick medium";
                strengthBar.style.backgroundColor = "#ffa726";
            } else {
                strengthTick.className = "bi bi-check-circle-fill strength-tick strong";
                strengthBar.style.backgroundColor = "#66bb6a";
                strength = 3;
            }
        });

        // Form submission with loading effect
        loginForm.addEventListener("submit", function(e) {
            // If you already have PHP handling the form, no need to prevent default
            // This is just for the animation effect
            loginBtn.disabled = true;
            loadingSpinner.style.display = "block";
            
            // If the form validation fails (like in your PHP)
            // This will only run briefly before PHP redirects
            <?php if (isset($message)) { ?>
                setTimeout(() => {
                    container.classList.add("shake");
                    setTimeout(() => {
                        container.classList.remove("shake");
                    }, 500);
                }, 100);
            <?php } ?>
        });

        // Focus animation
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            input.addEventListener('blur', function() {
                this.parentElement.classList.remove('focused');
            });
        });
    </script>
</body> 
</html>