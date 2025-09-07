<?php
session_start();
include 'db.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $cart_sql = "SELECT COUNT(*) AS cart_count FROM cart WHERE user_id = ?";
    $stmt = $conn->prepare($cart_sql);
    $stmt->bind_param("s", $user_id);
    $stmt->execute();
    $cart_result = $stmt->get_result();
    $cart_count = $cart_result->fetch_assoc()['cart_count'];

    echo $cart_count; // Return the cart count
} else {
    echo 0; // If not logged in, return 0
}
?>
