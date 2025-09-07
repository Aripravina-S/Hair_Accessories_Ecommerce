<?php
include 'db.php'; // Include the database connection file

// Check if necessary parameter is passed
if (isset($_POST['wishlist_id'])) {
    $wishlistId = $_POST['wishlist_id'];

    // Prepare SQL statement to delete from wishlist
    $sql = "DELETE FROM wishlist WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $wishlistId);

    if ($stmt->execute()) {
        echo "Product removed from wishlist!";
    } else {
        echo "Error removing Product from wishlist.";
    }
} else {
    echo "Invalid request.";
}

// Close the connection
$conn->close();
?>
