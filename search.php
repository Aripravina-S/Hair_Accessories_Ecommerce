<?php
include 'db.php';

// Get search query
$query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Prepare response array
$response = [
    'success' => false,
    'results' => [],
    'query' => $query
];

if (!empty($query)) {
    // Search for products
    $searchQuery = "%$query%";
    
    // Use the correct column names from your database
    $stmt = $conn->prepare("SELECT product_id, product_name, price_mrp, image 
                           FROM add_product 
                           WHERE product_name LIKE ? OR description LIKE ? 
                           LIMIT 8");
    $stmt->bind_param("ss", $searchQuery, $searchQuery);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $response['results'][] = [
            'id' => $row['product_id'],
            'name' => $row['product_name'],
            'price' => $row['price_mrp'], // Using price_mrp instead of price_after_discount
            'image' => $row['image'] ?: 'default-image.jpg'
        ];
    }
    
    $response['success'] = true;
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>