<?php
include 'db.php';

header('Content-Type: application/json');

// Check if required parameters are provided
if (isset($_POST['product_id']) && isset($_POST['discount_value']) && isset($_POST['discount_type'])) {
    $productId = $_POST['product_id'];
    $discountValue = $_POST['discount_value'];
    $discountType = $_POST['discount_type']; // Discount type (e.g., percentage, flat, etc.)

    // Check if the roduct exists in the inventory
    $checkSql = "SELECT * FROM inventory WHERE product_id = ?";
    if ($stmt = $conn->prepare($checkSql)) {
        $stmt->bind_param("s", $productId);
        $stmt->execute();
        $checkResult = $stmt->get_result();
        $stmt->close();

        if ($checkResult->num_rows > 0) {
            // Update the inventory with discount details if the product exists
            $updateSql = "UPDATE inventory SET price_dis = ?, dis_type = ? WHERE product_id = ?";
            if ($stmt = $conn->prepare($updateSql)) {
                $stmt->bind_param("dss", $discountValue, $discountType, $productId);
                if ($stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'Discount updated successfully!']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Error updating discount: ' . $stmt->error]);
                }
                $stmt->close();
            }
        } else {
            // Insert a new record into the inventory if the product is not found
            $insertSql = "INSERT INTO inventory (product_id, quantity, price_dis, dis_type) VALUES (?, 0, ?, ?)";
            if ($stmt = $conn->prepare($insertSql)) {
                $stmt->bind_param("sds", $productId, $discountValue, $discountType);
                if ($stmt->execute()) {
                    echo json_encode(['status' => 'success', 'message' => 'New inventory record created with discount!']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Error inserting inventory: ' . $stmt->error]);
                }
                $stmt->close();
            }
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error checking inventory: ' . $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Required parameters not provided.']);
}
?>
