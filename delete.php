<?php
include 'db.php';

// Check if the 'id' is passed in the URL
if (isset($_GET['id'])) {
    // Get the 'id' from the query parameter
    $product_id = $_GET['id'];

    // Validate the product_id (make sure it's a valid integer)
    if (filter_var($product_id, FILTER_VALIDATE_INT)) {
        // SQL query to delete the product from the database
        $sql = "DELETE FROM add_product WHERE product_id = :product_id";

        if ($stmt = $pdo->prepare($sql)) {
            // Bind the parameter to the SQL query
            $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);

            // Execute the query
            if ($stmt->execute()) {
                // Redirect to the product list page after successful deletion
                header("Location: productT.php?message=Product deleted successfully");
                exit();
            } else {
                echo "Error deleting product.";
            }

            // Close the statement
            $stmt->closeCursor();
        } else {
            echo "Failed to prepare SQL statement.";
        }
    } else {
        echo "Invalid product ID.";
    }
} else {
    echo "No product ID provided.";
}
?>
