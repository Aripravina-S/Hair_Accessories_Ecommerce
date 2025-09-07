<?php
function getNewProducts($conn) {
    // Get current date and time
    $currentDateTime = date('Y-m-d H:i:s');
    
    // Calculate the date 2 days ago
    $twoDaysAgo = date('Y-m-d H:i:s', strtotime('-2 days', strtotime($currentDateTime)));
    
    // Query to get products added in the last 2 days, ordered by newest first
    $sql = "SELECT p.*, i.quantity, i.price_dis, i.dis_type, 
            IF(i.dis_type = 'percentage', 
               p.price_mrp * (1 - i.price_dis/100), 
               p.price_mrp - i.price_dis) as price_after_discount,
            (SELECT COALESCE(SUM(s.quantity), 0) FROM sales s WHERE s.product_id = p.product_id) as total_sales
            FROM add_product p
            LEFT JOIN inventory i ON p.product_id = i.product_id
            WHERE p.date_added >= ?
            ORDER BY p.date_added DESC
            LIMIT 10"; // Limit to 10 newest products
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $twoDaysAgo);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    // If we have fewer than 10 recent products, fill with older products
    if (count($products) < 10) {
        $needed = 10 - count($products);
        $olderProducts = getOlderProducts($conn, $needed, array_column($products, 'product_id'));
        $products = array_merge($products, $olderProducts);
    }
    
    return $products;
}

function getOlderProducts($conn, $limit, $excludeIds = []) {
    $excludeCondition = '';
    if (!empty($excludeIds)) {
        $excludeCondition = " AND p.product_id NOT IN ('" . implode("','", $excludeIds) . "')";
    }
    
    $sql = "SELECT p.*, i.quantity, i.price_dis, i.dis_type, 
            IF(i.dis_type = 'percentage', 
               p.price_mrp * (1 - i.price_dis/100), 
               p.price_mrp - i.price_dis) as price_after_discount,
            (SELECT COALESCE(SUM(s.quantity), 0) FROM sales s WHERE s.product_id = p.product_id) as total_sales
            FROM add_product p
            LEFT JOIN inventory i ON p.product_id = i.product_id
            WHERE 1=1 $excludeCondition
            ORDER BY p.date_added DESC
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    return $products;
}

function getNewProductsHeading($products) {
    if (empty($products)) {
        return "New Arrivals (Coming Soon)";
    }
    
    // Check if any products were added today
    $today = date('Y-m-d');
    $hasNewToday = false;
    
    foreach ($products as $product) {
        if (date('Y-m-d', strtotime($product['date_added'])) == $today) {
            $hasNewToday = true;
            break;
        }
    }
    
    if ($hasNewToday) {
        return "New Arrivals - Just Added!";
    }
    
    return "New Arrivals";
}

function getBestSellingProducts($conn, $limit = 5) {
    $sql = "SELECT 
                p.*, 
                i.quantity, 
                i.price_dis, 
                i.dis_type,
                IF(i.dis_type = 'percentage', 
                   p.price_mrp * (1 - i.price_dis/100), 
                   p.price_mrp - i.price_dis) as price_after_discount,
                SUM(s.quantity) AS total_quantity_sold 
            FROM 
                sales s
            JOIN 
                add_product p ON s.product_id = p.product_id
            LEFT JOIN 
                inventory i ON p.product_id = i.product_id
            GROUP BY 
                s.product_id
            ORDER BY 
                total_quantity_sold DESC
            LIMIT ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $bestSellingProducts = [];
    while ($row = $result->fetch_assoc()) {
        $bestSellingProducts[] = $row;
    }

    return $bestSellingProducts;
}

function getBestsellerThreshold($conn) {
    // Get the average quantity sold across all products
    $sql = "SELECT AVG(total_sold) as average_sales
            FROM (
                SELECT SUM(quantity) as total_sold
                FROM sales
                GROUP BY product_id
            ) as sales_summary";
    
    $result = $conn->query($sql);
    if ($row = $result->fetch_assoc()) {
        $avgSales = $row['average_sales'];
        // Use 50% of the average as the threshold, with a minimum of 5
        return max(round($avgSales * 0.5), 5);
    }
    
    // Default threshold if no data is available
    return 10;
}
// New function to check if a product is still new (within 10 days)
function isProductNew($dateAdded) {
    if (empty($dateAdded)) return false;
    $addedDate = strtotime($dateAdded);
    return ($addedDate > strtotime('-10 days'));
}

// New function to check if a product is a bestseller (more than 10 sales)
function isProductBestseller($conn, $totalSales) {
    static $threshold = null;
    
    // Calculate the threshold only once per page load
    if ($threshold === null) {
        $threshold = getBestsellerThreshold($conn);
    }
    
    return (!empty($totalSales) && $totalSales >= $threshold);
}