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
    }  

    // If not admin, check in users table
    $sql = "SELECT * FROM users WHERE email = '$email'";     
    $result = $conn->query($sql);      

    if ($result->num_rows > 0) {         
        $row = $result->fetch_assoc();  

        if (password_verify($password, $row['password'])) {             
            $_SESSION['user_id'] = $row['id'];             
            $_SESSION['username'] = $row['username'];             
            header("Location: index.php");             
            exit();         
        } else {             
            $message = "<p style='color: red; text-align: center;'>Invalid password!</p>";         
        }     
    } else {         
        $message = "<p style='color: red; text-align: center;'>No user found with this email!</p>";     
    } 
} 
?>
<!DOCTYPE html> 
<html> 
<head>     
    <title>Login</title>  
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"> 
    <link rel="stylesheet" href="login.css">  
    
</head> 
<body>     
    <div class="container">         
        <h2>User Login</h2>         
        <?php if (isset($message)) echo $message; ?>         
        <form action="login.php" method="POST">             
            <label>Email:</label>             
            <input type="email" name="email" required>              
            
            <label for="password">Password:</label> 
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required> 
                <i id="strength-tick" class="bi bi-check-circle-fill strength-tick"></i>
                <i class="bi bi-eye toggle-password"></i>
            </div>
            
            <button type="submit">Login</button>         
        </form>         
        <p><a href="forgot_password.php">Forgot Password?</a></p>          
        <div class="message">             
            <p>Don't have an account? <a href="register.php">Register here</a></p>         
        </div>     
    </div> 

    <script>
        const passwordInput = document.getElementById("password");
        const strengthTick = document.getElementById("strength-tick");
        const togglePassword = document.querySelector(".toggle-password");

        togglePassword.addEventListener("click", () => {
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                togglePassword.classList.replace("bi-eye", "bi-eye-slash");
            } else {
                passwordInput.type = "password";
                togglePassword.classList.replace("bi-eye-slash", "bi-eye");
            }
        });

        passwordInput.addEventListener("input", () => {
            const value = passwordInput.value;
            strengthTick.style.display = value.length > 0 ? "inline" : "none";
            togglePassword.style.display = value.length > 0 ? "inline" : "none";

            if (value.length >= 8 && /[A-Z]/.test(value) && /[a-z]/.test(value) && /\d/.test(value) && /[@$!%*?&]/.test(value)) {
                strengthTick.className = "bi bi-check-circle-fill strength-tick strong";
            } else if (value.length >= 6) {
                strengthTick.className = "bi bi-check-circle-fill strength-tick medium";
            } else {
                strengthTick.className = "bi bi-check-circle-fill strength-tick weak";
            }
        });
    </script>
</body> 
</html>
