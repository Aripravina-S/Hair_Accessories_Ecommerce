<?php
include 'db.php';

// Fetch products from the database
$sql = "SELECT * FROM add_product";
$result = $conn->query($sql);

// Fetch categories for the filter
$category_sql = "SELECT DISTINCT category FROM add_product";
$category_result = $conn->query($category_sql);
$categories = [];
if ($category_result->num_rows > 0) {
    while ($row = $category_result->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="productt.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <title>Product List</title>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2><i class="fas fa-box-open"></i> Product List</h2>
        </div>
        
        <div class="search-category-add-container">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="search" placeholder="Search products">
            </div>
            
            <div class="select-wrapper">
                <select id="category-filter" onchange="filterproducts()">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $category) { ?>
                        <option value="<?php echo htmlspecialchars($category); ?>">
                            <?php echo htmlspecialchars($category); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            
            <a href="product.php">
                <button class="add-product-button"><i class="fas fa-plus"></i> Add Product</button>
            </a>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>S.No</th>
                        <th>Product Image</th>
                        <th>Product Name & Price</th>
                        <th>Product Details</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="product-table">
                    <?php
                    if ($result->num_rows > 0) {
                        $serial = 1;
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr class='product' data-category='".htmlspecialchars($row['category'])."'>
                                <td>{$serial}</td>
                                <td><div class='product-img-container'><img src='{$row['image']}' alt='product Image'></div></td>
                                <td class='product-info'>
                                    <span class='product-name'>{$row['product_name']}</span>
                                    <span class='product-price'>₹{$row['price_mrp']}</span>
                                </td>
                                <td class='product-details'>
                                    <div class='detail-item'><span class='detail-label'>Brand:</span> {$row['brand']}</div>
                                    <div class='detail-item'><span class='detail-label'>Year Of Manufacturing:</span> {$row['year']}</div>
                                    <div class='detail-item'><span class='detail-label'>Description:</span> {$row['description']}</div>
                                    <div class='detail-item'><span class='detail-label'>Product Type:</span> {$row['product_type']}</div>
                                    <div class='detail-item'><span class='detail-label'>Color:</span> {$row['color']}</div>
                                    <div class='detail-item'><span class='detail-label'>Material:</span> {$row['material']}</div>
                                </td>
                                <td>
                                    <form action='edit.php' method='get'>
                                        <input type='hidden' name='product_id' value='{$row['product_id']}'>
                                        <button type='submit' class='action-button'><i class='fas fa-edit'></i> Edit</button>
                                    </form>
                                </td>
                            </tr>";
                            $serial++;
                        }
                    } else {
                        echo "<tr><td colspan='5'>No products found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function filterproducts() {
            const searchTerm = document.getElementById('search').value.toLowerCase();
            const selectedCategory = document.getElementById('category-filter').value.toLowerCase();
            const products = document.querySelectorAll('.product');

            products.forEach(product => {
                const productDetails = product.querySelector('.product-details').textContent.toLowerCase();
                const productCategory = product.getAttribute('data-category').toLowerCase();

                const matchesSearch = productDetails.includes(searchTerm);
                const matchesCategory = selectedCategory === 'all' || productCategory === selectedCategory;

                if (matchesSearch && matchesCategory) {
                  product.style.display = 'table-row';
                } else {
                  product.style.display = 'none';
                }
            });
        }
        document.getElementById('search').addEventListener('input', filterproducts);
        document.getElementById('category-filter').addEventListener('change', filterproducts);
    </script>
</body>
</html>