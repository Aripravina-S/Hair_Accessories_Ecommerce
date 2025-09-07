<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo 'Please log in to move items to the cart.';
    exit();
}

$user_id = $_SESSION['user_id'];
$wishlist_id = isset($_POST['wishlist_id']) ? intval($_POST['wishlist_id']) : 0;

if ($wishlist_id == 0) {
    echo 'Wishlist ID is missing or invalid.';
    exit();
}

// Fetch the item from the wishlist
$sql = "SELECT product_id FROM wishlist WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo "SQL Error (wishlist fetch): " . $conn->error;
    exit();
}

$stmt->bind_param("ii", $wishlist_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

// Check if item exists in the wishlist
if ($result->num_rows > 0) {
    $item = $result->fetch_assoc();
    $product_id = $item['product_id'];  // Assuming this is a string (varchar)

    // Check if the item already exists in the cart
    $check_sql = "SELECT cart_id FROM cart WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($check_sql);

    if (!$stmt) {
        echo "SQL Error (cart check): " . $conn->error;
        exit();
    }

    $stmt->bind_param("is", $user_id, $product_id);
    $stmt->execute();
    $check_result = $stmt->get_result();

    if ($check_result->num_rows > 0) {
        // Item already in cart, update quantity
        $update_sql = "UPDATE cart SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?";
        $stmt = $conn->prepare($update_sql);

        if (!$stmt) {
            echo "SQL Error (cart update): " . $conn->error;
            exit();
        }

        $stmt->bind_param("is", $user_id, $product_id);
        if (!$stmt->execute()) {
            echo "Error updating cart: " . $stmt->error;
            exit();
        }
    } else {
        // Insert item into cart with quantity 1
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)";
        $stmt = $conn->prepare($insert_sql);

        if (!$stmt) {
            echo "SQL Error (cart insert): " . $conn->error;
            exit();
        }

        $stmt->bind_param("is", $user_id, $product_id);
        if (!$stmt->execute()) {
            echo "Error inserting into cart: " . $stmt->error;
            exit();
        }
    }

    // Remove the item from the wishlist
    $delete_sql = "DELETE FROM wishlist WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($delete_sql);

    if (!$stmt) {
        echo "SQL Error (wishlist delete): " . $conn->error;
        exit();
    }

    $stmt->bind_param("ii", $wishlist_id, $user_id);
    if (!$stmt->execute()) {
        echo "Error deleting wishlist item: " . $stmt->error;
        exit();
    }

    echo 'Product moved to cart!';
} else {
    echo 'Item not found in wishlist.';
}

$conn->close();
?>
