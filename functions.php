<?php
// functions.php
function checkWishlist($product_id, $user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ss", $user_id, $product_id);
    $stmt->execute();
    $stmt->store_result();
    return $stmt->num_rows > 0;
}

function getBestsellerThreshold($conn) {
    // You can adjust this threshold as needed
    return 10; // Example: 10 sales makes a product a bestseller
}
?>