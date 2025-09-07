<?php
include('db.php');
include('navbar.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Account</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f9f9f9;
        }

        h1 {
            margin-bottom: 20px;
            font-size: 2.5rem;
            font-weight: 800;
            color: #111;
        }

        .container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            max-width: 700px;
            margin-top: 20px;
            /* Reduced from 150px */
        }

        .box {
            flex: 1 1 calc(50% - 15px);
            min-width: 330px;
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #ddd;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: inherit;
        }

        .icon {
            width: 60px;
            height: 60px;
            margin-right: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .content h2 {
            margin: 0 0 5px 0;
            font-size: 16px;
            color: #111;
            font-weight: bold;
        }

        .content p {
            margin: 0;
            color: #555;
            font-size: 14px;
            line-height: 1.4;
        }

        .order-icon {
            color: #8B4513;
        }

        .security-icon {
            color: #666;
        }

        .address-icon {
            color: #F0981F;
        }

        .business-icon {
            background-color: #7271dc;
            color: white;
            border-radius: 4px;
            padding: 3px;
            text-align: center;
        }

        .back-btn {
            text-decoration: none;
            color: #6a1b9a;
            height: 40px;
            width: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            transition: all 0.3s ease;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
            /* Added margin to separate from boxes */
            border: none;
            cursor: pointer;
           
        }

        .back-btn:hover {
            background-color: #6a1b9a;
            color: #fff;
            transform: translateX(-5px);
            border: none;
        }

        .back-btn-container {
            width: 80%;
            max-width: 700px;
            margin: 2px auto;
        }

        .cont1 {
            margin-top: 100px;
        }

        .cont1 h1 {
            color: #6a1b9a;
        }
    </style>
</head>

<body>
    <div class="cont1">
        <h1>Your Account</h1>

        <div class="back-btn-container">
            <button onclick="window.location.href='index.php'" class="back-btn">
                <i class="fas fa-chevron-left"></i>
            </button>
        </div>

        <div class="container">
            <!-- Orders Box -->
            <a href="orders.php" class="box">
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"
                        class="order-icon">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2" fill="#f5f5f5"></rect>
                        <path d="M16 6l-8 0" stroke="#8B4513"></path>
                        <rect x="6" y="10" width="12" height="8" rx="1" stroke="#8B4513" fill="#f5deb3"></rect>
                    </svg>
                </div>
                <div class="content">
                    <h2>Your Orders</h2>
                    <p>Track, return, or buy things again</p>
                </div>
            </a>

            <!-- Login & Security Box -->
            <a href="editpro.php" class="box">
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="security-icon">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2" fill="#f5f5f5"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        <circle cx="12" cy="16" r="1"></circle>
                    </svg>
                </div>
                <div class="content">
                    <h2>Login & security</h2>
                    <p>Edit name, email and mobile number</p>
                </div>
            </a>

            <!-- Addresses Box -->
            <a href="addresses.php" class="box">
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        class="address-icon">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" fill="#FFA500"></path>
                        <circle cx="12" cy="10" r="3" fill="white"></circle>
                    </svg>
                </div>
                <div class="content">
                    <h2>Your Addresses</h2>
                    <p>Edit addresses for orders and gifts</p>
                </div>
            </a>
        </div>
        <?php include 'footer.php'; ?>
    </div>
</body>

</html>