<?php 
session_start();
include('db.php');  // Include the database connection

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'You must be logged in to add items to the cart.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id']; // Ensure user is logged in
    $product_id = $_POST['product_id'];
    $buy_now = isset($_POST['buy_now']) ? (int)$_POST['buy_now'] : 0;
    
    // Get the selected quantity from the form (ensure it's at least 1)
    $quantity = isset($_POST['quantity']) && $_POST['quantity'] > 0 ? (int)$_POST['quantity'] : 1;

    // Check if the product is already in the cart using prepared statements
    $sql = "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // If the product is already in the cart, update the quantity by adding the selected amount
        $update_quantity = "UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?";
        $stmt_update = $conn->prepare($update_quantity);
        $stmt_update->bind_param("iis", $quantity, $user_id, $product_id);
        $stmt_update->execute();
    } else {
        // If the product is not in the cart, insert it with the selected quantity
        $insert_cart = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $stmt_insert = $conn->prepare($insert_cart);
        $stmt_insert->bind_param("isi", $user_id, $product_id, $quantity);
        $stmt_insert->execute();
    }

    // Return a success message in JSON format
    echo json_encode([
        'status' => 'success',
        'message' => 'Product added to cart successfully!'
    ]);
    exit;
} else {
    // Invalid request method
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request method.'
    ]);
    exit;
}
?>