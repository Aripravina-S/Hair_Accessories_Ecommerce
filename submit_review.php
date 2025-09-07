<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a review']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? '';
    $rating = $_POST['rating'] ?? 0;
    $comment = $_POST['comment'] ?? '';
    $user_id = $_SESSION['user_id'];

    // Validate inputs
    if (empty($product_id)) {
        echo json_encode(['success' => false, 'message' => 'Product ID is required']);
        exit;
    }

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Please select a rating between 1 and 5 stars']);
        exit;
    }

    // Check if user already reviewed this product
    $check_stmt = $conn->prepare("SELECT review_id FROM product_reviews WHERE user_id = ? AND product_id = ?");
    $check_stmt->bind_param("is", $user_id, $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        // Update existing review
        $row = $check_result->fetch_assoc();
        $review_id = $row['review_id'];
        
        $stmt = $conn->prepare("UPDATE product_reviews SET rating = ?, comment = ? WHERE review_id = ?");
        $stmt->bind_param("isi", $rating, $comment, $review_id);
    } else {
        // Insert new review
        $stmt = $conn->prepare("INSERT INTO product_reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siis", $product_id, $user_id, $rating, $comment);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Review submitted successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit review. Please try again.']);
    }

    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>