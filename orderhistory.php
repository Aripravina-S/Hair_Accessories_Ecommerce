<?php
include 'db.php';

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch order history with discount details and total amount from sales table
$sql = "SELECT o.order_id, o.bill_no, o.customer_name, o.contact_info, o.customer_address, 
               o.product_id, o.quantity, o.price AS original_price, o.order_date, 
               i.dis_type, i.price_dis, b.image, b.product_name, o.tracking_status,
               s.total_amount
        FROM orders o
        JOIN inventory i ON o.product_id = i.product_id
        JOIN add_product b ON o.product_id = b.product_id
        JOIN sales s ON o.bill_no = s.bill_no AND o.product_id = s.product_id
        ORDER BY o.order_date DESC, o.order_id";

$result = $conn->query($sql);

// Grouping orders by order_id
$orders = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['order_id'];

    // Calculate discounted price
    $after_discount = $row['original_price'];
    if ($row['dis_type'] === 'percentage') {
        $after_discount -= ($row['original_price'] * $row['price_dis']) / 100;
    } elseif ($row['dis_type'] === 'fixed') {
        $after_discount -= $row['price_dis'];
    }
    $after_discount = max($after_discount, 0);

    if (!isset($orders[$order_id])) {
        $orders[$order_id] = [
            'order_id' => $row['order_id'],
            'bill_no' => $row['bill_no'],
            'customer_name' => $row['customer_name'],
            'contact_info' => $row['contact_info'],
            'customer_address' => $row['customer_address'],
            'order_date' => $row['order_date'],
            'tracking_status' => $row['tracking_status'],
            'total_amount' => 0, // Initialize total amount
            'products' => []
        ];
    }

    $orders[$order_id]['products'][] = [
        'product_id' => $row['product_id'],
        'product_name' => $row['product_name'],
        'quantity' => $row['quantity'],
        'original_price' => $row['original_price'],
        'discounted_price' => $after_discount,
        'image' => $row['image'],
        'total_amount' => $row['total_amount'] // Add total amount from sales table
    ];

    // Sum up the total amount for the order
    $orders[$order_id]['total_amount'] += $row['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="orderhistory.css">
    <title>Order History</title>
    <style>
        /* Additional CSS for status badges */
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: capitalize;
            display: inline-block;
            min-width: 80px;
            text-align: center;
        }
        
        .status-processing {
            background-color: #FFE0B2;
            color: #E65100;
        }
        
        .status-shipped {
            background-color: #BBDEFB;
            color: #0D47A1;
        }
        
        .status-out-for-delivery {
            background-color: #D1C4E9;
            color: #4A148C;
        }
        
        .status-delivered {
            background-color: #C8E6C9;
            color: #1B5E20;
        }
        
        .status-cancelled {
            background-color: #FFCDD2;
            color: #B71C1C;
        }
        
        /* Product list styles */
        .product-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .product-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            background-color: #f9f5ff;
            border-radius: 8px;
        }
        
        .product-image-container {
            width: 50px;
            height: 50px;
            flex-shrink: 0;
        }
        
        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 6px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .product-info {
            flex-grow: 1;
            min-width: 0;
        }
        
        .product-name {
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .product-id {
            font-size: 12px;
            color: #666;
        }
        
        .product-price {
            font-size: 14px;
            margin-top: 4px;
        }
        
        .original-price {
            text-decoration: line-through;
            color: #999;
        }
        
        .discounted-price {
            color: #2e7d32;
            font-weight: bold;
        }
        
        .product-quantity {
            font-weight: 500;
            color: #5e35b1;
        }
    </style>
    <script>
        function filterOrders() {
            const searchTerm = document.getElementById('search').value.toLowerCase();
            const orders = document.querySelectorAll('.order');
            
            orders.forEach(order => {
                const orderId = order.getAttribute('data-order-id').toLowerCase();
                const billNo = order.getAttribute('data-bill-no').toLowerCase();
                const status = order.getAttribute('data-status').toLowerCase();
                
                const matchesSearch = orderId.includes(searchTerm) || 
                                    billNo.includes(searchTerm) || 
                                    status.includes(searchTerm);
                
                order.style.display = matchesSearch ? 'table-row' : 'none';
            });
        }
    </script>
</head>
<body>
    <div class="container">
        <h1 class="page-title">Order History</h1>
        <div class="search-bar">
            <input type="text" id="search" oninput="filterOrders()" placeholder="Search by Order ID, Bill No, or Status...">
        </div>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Bill No</th>
                    <th>Customer</th>
                    <th>Products</th>
                    <th>Total</th>
                    <th>Order Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($orders) > 0): ?>
                    <?php foreach ($orders as $order): ?>
                        <tr class="order" 
                            data-order-id="<?= $order['order_id']; ?>" 
                            data-bill-no="<?= $order['bill_no']; ?>"
                            data-status="<?= strtolower($order['tracking_status']); ?>">
                            <td><?= $order['order_id']; ?></td>
                            <td><?= $order['bill_no']; ?></td>
                            <td>
                                <div class="customer-info">
                                    <strong><?= $order['customer_name']; ?></strong><br>
                                    <?= $order['contact_info']; ?><br>
                                    <small class="address"><?= $order['customer_address']; ?></small>
                                </div>
                            </td>
                            <td>
                                <div class="product-list">
                                    <?php foreach ($order['products'] as $product): ?>
                                        <div class="product-item">
                                            <div class="product-image-container">
                                                <img src="<?= $product['image']; ?>" alt="<?= $product['product_name']; ?>" class="product-image">
                                            </div>
                                            <div class="product-info">
                                                <div class="product-name"><?= $product['product_name']; ?></div>
                                                <div class="product-id">ID: <?= $product['product_id']; ?></div>
                                                <div class="product-price">
                                                    <?php if ($product['discounted_price'] < $product['original_price']): ?>
                                                        <span class="original-price">₹<?= number_format($product['original_price'], 2); ?></span>
                                                        <span class="discounted-price">₹<?= number_format($product['discounted_price'], 2); ?></span>
                                                    <?php else: ?>
                                                        ₹<?= number_format($product['original_price'], 2); ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="product-quantity">
                                                Qty: <?= $product['quantity']; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td>
                                <strong>₹<?= number_format($order['total_amount'], 2); ?></strong>
                            </td>
                            <td><?= date('M d, Y', strtotime($order['order_date'])); ?></td>
                            <td>
                                <span class="status-badge status-<?= strtolower($order['tracking_status']); ?>">
                                    <?= $order['tracking_status']; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No orders found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
<?php $conn->close(); ?>