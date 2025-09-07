<?php 

include 'db.php';

// Queries to count records
$productCount = $conn->query("SELECT COUNT(*) AS count FROM add_product")->fetch_assoc()['count'];
$userCount = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'];
$dealerCount = $conn->query("SELECT COUNT(*) AS count FROM dealer")->fetch_assoc()['count'];
$orderCount = $conn->query("SELECT COUNT(*) AS count FROM orders")->fetch_assoc()['count'];

// Get total sold products count
$soldProductsCount = $conn->query("SELECT SUM(quantity) AS total_sold FROM sales")->fetch_assoc()['total_sold'];
$soldProductsCount = $soldProductsCount ? $soldProductsCount : 0; // If null, set to 0

// Get total purchased products count
$purchasedProductsCount = $conn->query("SELECT SUM(quantity) AS total_purchased FROM purchase")->fetch_assoc()['total_purchased'];
$purchasedProductsCount = $purchasedProductsCount ? $purchasedProductsCount : 0; // If null, set to 0

$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" 
          integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" 
          crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="home.css">
    <title>Hair Accessories Shop Dashboard</title>
</head>
<body>
    <div class="header">
        <h1>Hair Accessories Shop</h1>
        <p class="subtitle">Management Dashboard</p>
    </div>
    
    <div class="dashboard-summary">
        <div class="summary-text">Overview</div>
    </div>
    
    <div class="container">
        <a href="productT.php" class="card">
            <div class="card-content">
                <div class="card-info">
                    <h3>Total Products</h3>
                    <p><?php echo $productCount; ?></p>
                </div>
                <div class="icon"><i class="fas fa-box"></i></div>
            </div>
            <div class="card-footer">
                <span>View Details</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a href="users.php" class="card">
            <div class="card-content">
                <div class="card-info">
                    <h3>Total Users</h3>
                    <p><?php echo $userCount; ?></p>
                </div>
                <div class="icon"><i class="fas fa-users"></i></div>
            </div>
            <div class="card-footer">
                <span>View Details</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a href="adddealer.php" class="card">
            <div class="card-content">
                <div class="card-info">
                    <h3>Total Dealers</h3>
                    <p><?php echo $dealerCount; ?></p>
                </div>
                <div class="icon"><i class="fas fa-handshake"></i></div>
            </div>
            <div class="card-footer">
                <span>View Details</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a href="purchase.php" class="card">
            <div class="card-content">
                <div class="card-info">
                    <h3>Purchased Products</h3>
                    <p><?php echo $purchasedProductsCount; ?></p>
                </div>
                <div class="icon"><i class="fas fa-truck-loading"></i></div>
            </div>
            <div class="card-footer">
                <span>View Details</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a href="sales.php" class="card">
            <div class="card-content">
                <div class="card-info">
                    <h3>Sold Products</h3>
                    <p><?php echo $soldProductsCount; ?></p>
                </div>
                <div class="icon"><i class="fas fa-shopping-bag"></i></div>
            </div>
            <div class="card-footer">
                <span>View Details</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
        
        <a href="orderhistory.php" class="card">
            <div class="card-content">
                <div class="card-info">
                    <h3>Total Orders</h3>
                    <p><?php echo $orderCount; ?></p>
                </div>
                <div class="icon"><i class="fas fa-shopping-cart"></i></div>
            </div>
            <div class="card-footer">
                <span>View Details</span>
                <i class="fas fa-arrow-right"></i>
            </div>
        </a>
    </div>
    
    <div class="footer">
        <p>&copy; 2025 Hair Accessories Shop Inc. All Rights Reserved.</p>
    </div>
</body>
</html>