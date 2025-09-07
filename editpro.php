<?php
include 'db.php';
include 'navbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get the current user's details
$userId = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = '$userId'";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

// Check if form is submitted for profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];

    // Update the user's profile
    $updateQuery = "UPDATE users SET username = ?, email = ?, phone = ? WHERE id = ?";
    if ($stmt = $conn->prepare($updateQuery)) {
        $stmt->bind_param("sssi", $username, $email, $phone, $userId);
        if ($stmt->execute()) {
            $_SESSION['username'] = $username; // Update session username
            echo "<script>alert('Profile updated successfully!'); window.location.href='editpro.php';</script>";
        } else {
            echo "Error updating record: " . $conn->error;
        }
        $stmt->close();
    } else {
        echo "Error preparing statement: " . $conn->error;
    }
}

// Set editing mode - default to view mode
$editMode = isset($_GET['edit']) && $_GET['edit'] == 'true';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="editpro.css">
    <title>User Profile</title>
</head>
<body>
    <div class="container">
        <a href="your_profile.php" class="back-btn"><i class="fas fa-chevron-left"></i></a>
        
        <?php if ($editMode): ?>
            <!-- Edit Mode - Show Form -->
            <h1>Edit Profile</h1>
            <form action="editpro.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                </div>
                <div class="button-group">
                    <button type="submit" class="save-btn">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <a href="editpro.php" class="cancel-btn">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        <?php else: ?>
            <!-- View Mode - Show Profile Details -->
            <h1>Your Profile</h1>
            <div class="profile-details">
                <div class="profile-item">
                    <span class="profile-label">Username</span>
                    <span class="profile-value"><?php echo htmlspecialchars($user['username']); ?></span>
                </div>
                <div class="profile-item">
                    <span class="profile-label">Email</span>
                    <span class="profile-value"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
                <div class="profile-item">
                    <span class="profile-label">Phone</span>
                    <span class="profile-value"><?php echo htmlspecialchars($user['phone']); ?></span>
                </div>
             <a href="editpro.php?edit=true">
             <button class="edit-btn"><i class="fas fa-pencil-alt"></i> Edit Profile</button>  
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="foot">
        <?php include 'footer.php'; ?>
    </div>

    <script>
    // Add smooth animations
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.querySelector('.container');
        
        // Add entrance animation
        container.style.opacity = '0';
        container.style.transform = 'translateY(20px)';
        
        setTimeout(function() {
            container.style.transition = 'all 0.5s ease';
            container.style.opacity = '1';
            container.style.transform = 'translateY(0)';
        }, 100);
        
        // Add animation for form inputs in edit mode
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transition = 'all 0.3s ease';
                this.parentElement.style.transform = 'translateY(-5px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    });
    </script>
</body>
</html>