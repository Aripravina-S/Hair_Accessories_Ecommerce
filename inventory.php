<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="inventory.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <title>Inventory Management</title>
</head>
<style>
  /* Add these styles to your inventory.css file */

.search-container {
  position: relative;
  margin-right: 10px;
  flex-grow: 1;
  max-width: 300px;
}

#searchInput {
  width: 100%;
  padding: 10px 30px 10px 15px;
  border: 1px solid #ddd;
  border-radius: 50px;
  font-size: 14px;
  transition: all 0.3s ease;
  outline: none;
}

#searchInput:focus {
  border-color: #7b1fa2;
  box-shadow: 0 0 0 2px rgba(123, 31, 162, 0.2);
}

.clear-search {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
  color: #999;
  font-size: 18px;
  display: none;
}

.clear-search:hover {
  color: #555;
}

.bulk-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: 20px 0;
}

@media (max-width: 768px) {
  .bulk-actions {
    flex-direction: column;
    align-items: stretch;
  }
  
  .search-container {
    max-width: 100%;
    margin-right: 0;
    margin-bottom: 10px;
  }
}
  </style>
<body>
  <div class="container">
    <header>
      <h1 class="page-title">Inventory Management</h1>
    </header>

    <div class="notification-container"></div>
    
    <div class="card">
      <div class="bulk-actions">
        <div class="search-container">
          <input type="text" id="searchInput" placeholder="Search products...">
          <span class="clear-search" id="clearSearch">×</span>
        </div>
        <button id="selectMode" class="bulk-action-btn">Select Items</button>
        <div id="actionButtons" class="hidden">
          <button id="viewPurchaseBtn" class="bulk-action-btn">View Purchase</button>
          <button id="viewSalesBtn" class="bulk-action-btn">View Sales</button>
          <button id="addDiscountBtn" class="bulk-action-btn">Add Discount</button>
          <button id="cancelSelect" class="bulk-action-btn">Cancel</button>
        </div>
      </div>
      
      <div class="table-container">
        <table class="inventory-table">
          <thead>
            <tr>
              <th class="checkbox-column hidden" id="checkboxHeader">
                <input type="checkbox" id="selectAll">
              </th>
              <th>S.No</th>
              <th>Product Image</th>
              <th>Product Details</th>
              <th>Discount</th>
              <th>Quantity</th>
              <th>Sold Products</th>
            </tr>
          </thead>
          <tbody id="inventoryTableBody">
            <?php
            include 'db.php';
            $sql = "SELECT 
                      a.product_id, 
                      a.product_name, 
                      a.brand,  
                      a.price_mrp, 
                      a.image, 
                      IFNULL(i.price_dis, 0) AS discount,
                      (IFNULL(p.total_quantity, 0) - IFNULL(s.sold_quantity, 0) + IFNULL(c.returned_quantity, 0)) AS inventory_quantity,
                      IFNULL(s.sold_quantity, 0) - IFNULL(c.returned_quantity, 0) AS sold_products,
                      IFNULL(i.dis_type, 'fixed') AS dis_type
                  FROM add_product a
                  LEFT JOIN inventory i ON a.product_id = i.product_id
                  LEFT JOIN (
                      SELECT product_id, SUM(quantity) AS total_quantity
                      FROM purchase
                      GROUP BY product_id
                  ) p ON a.product_id = p.product_id
                  LEFT JOIN (
                      SELECT product_id, SUM(quantity) AS sold_quantity
                      FROM sales
                      GROUP BY product_id
                  ) s ON a.product_id = s.product_id
                  LEFT JOIN (
                      SELECT o.product_id, SUM(o.quantity) AS returned_quantity
                      FROM orders o
                      WHERE o.tracking_status = 'Cancelled'
                      GROUP BY o.product_id
                  ) c ON a.product_id = c.product_id
                  GROUP BY a.product_id, a.product_name, a.brand, a.price_mrp, a.image, i.price_dis, i.dis_type, p.total_quantity, s.sold_quantity, c.returned_quantity";
            //echo $sql;
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
              $serialNo = 1;
              while ($row = $result->fetch_assoc()) {
                $productDetails = "
                          <div class='product-details'>
                              <p><strong>Name:</strong> {$row['product_name']}</p>
                              <p><strong>Brand:</strong> {$row['brand']}</p>
                              <p><strong>MRP:</strong> <span class='price'>₹{$row['price_mrp']}</span></p>
                          </div>";

                $discountDisplay = $row['dis_type'] === 'percentage'
                  ? "<span class='discount-badge percentage'>{$row['discount']}%</span>"
                  : "<span class='discount-badge fixed'>₹{$row['discount']}</span>";

                $inventoryStatus = '';
                if ($row['inventory_quantity'] <= 5) {
                  $inventoryStatus = 'low-stock';
                } else if ($row['inventory_quantity'] >= 20) {
                  $inventoryStatus = 'high-stock';
                }

                echo "<tr data-product-id='{$row['product_id']}' data-product-name='{$row['product_name']}'>
                                  <td class='checkbox-column hidden'>
                                      <input type='checkbox' class='row-checkbox'>
                                  </td>
                                  <td>{$serialNo}</td>
                                  <td><img src='{$row['image']}' alt='{$row['product_name']}' class='product-image' /></td> 
                                  <td>{$productDetails}</td>
                                  <td>{$discountDisplay}</td> 
                                  <td><span class='quantity-badge {$inventoryStatus}'>{$row['inventory_quantity']}</span></td> 
                                  <td>{$row['sold_products']}</td>
                              </tr>";
                $serialNo++;
              }
            } else {
              echo "<tr><td colspan='7' class='no-data'>No inventory data available</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div id="discount-popup" style="display:none;">
    <div class="popup-content">
      <h2>Add Discount</h2>
      <div class="discount-type">
        <div class="discount-option">
          <input type="radio" id="percentage" name="discount_type" value="percentage">
          <label for="percentage">Percentage (%)</label>
        </div>
        <div class="discount-option">
          <input type="radio" id="fixed" name="discount_type" value="fixed" checked>
          <label for="fixed">Amount (₹)</label>
        </div>
      </div>
      <div class="input-group">
        <label for="discount" id="discount-label">Discount Value:</label>
        <input type="number" id="discount" min="0" required>
      </div>
      <div class="popup-buttons">
        <button id="apply-discount">Apply Discount</button>
        <button id="close-popup">Cancel</button>
      </div>
    </div>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', () => {
    function showNotification(message, type = 'error') {
        const notificationContainer = document.querySelector('.notification-container');
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;

        notificationContainer.appendChild(notification);

        notification.offsetHeight; // Trigger reflow
        notification.classList.add('show');

        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                notificationContainer.removeChild(notification);
            }, 300);
        }, 3000);
    }

    const discountPopup = document.getElementById('discount-popup');
    const discountInput = document.getElementById('discount');
    const applyDiscountBtn = document.getElementById('apply-discount');
    const closePopupBtn = document.getElementById('close-popup');
    const selectModeBtn = document.getElementById('selectMode');
    const actionButtons = document.getElementById('actionButtons');
    const checkboxHeader = document.getElementById('checkboxHeader');
    const selectAllCheckbox = document.getElementById('selectAll');
    const checkboxColumns = document.querySelectorAll('tbody .checkbox-column');
    const searchInput = document.getElementById('searchInput');
    const clearSearch = document.getElementById('clearSearch');
    const inventoryTableBody = document.getElementById('inventoryTableBody');
    let isSelectMode = false;

    // Search functionality
    function filterProducts() {
        const searchTerm = searchInput.value.toLowerCase();
        const rows = inventoryTableBody.getElementsByTagName('tr');
        
        for (let row of rows) {
            const productName = row.dataset.productName.toLowerCase();
            if (productName.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
        
        // Show/hide clear button based on input
        clearSearch.style.display = searchTerm.length > 0 ? 'block' : 'none';
    }

    // Clear search
    function clearSearchInput() {
        searchInput.value = '';
        clearSearch.style.display = 'none';
        filterProducts();
    }

    searchInput.addEventListener('input', filterProducts);
    clearSearch.addEventListener('click', clearSearchInput);

    function toggleSelectMode() {
        isSelectMode = !isSelectMode;
        checkboxHeader.classList.toggle('hidden');
        checkboxColumns.forEach(col => col.classList.toggle('hidden'));
        actionButtons.classList.toggle('hidden');
        selectModeBtn.classList.toggle('hidden');

        if (!isSelectMode) {
            document.querySelectorAll('.row-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });
            selectAllCheckbox.checked = false;
        }
    }

    function getSelectedProducts() {
        const selected = [];
        document.querySelectorAll('.row-checkbox:checked').forEach(checkbox => {
            const row = checkbox.closest('tr');
            selected.push({
                id: row.dataset.productId,
                name: row.dataset.productName
            });
        });
        return selected;
    }

    function updateActionButtonsVisibility() {
        const anyChecked = Array.from(document.querySelectorAll('.row-checkbox'))
            .some(checkbox => checkbox.checked);
        if (isSelectMode) {
            actionButtons.style.display = anyChecked ? 'flex' : 'flex';
        }
    }

    selectModeBtn.addEventListener('click', toggleSelectMode);
    document.getElementById('cancelSelect').addEventListener('click', toggleSelectMode);

    selectAllCheckbox.addEventListener('change', (e) => {
        document.querySelectorAll('.row-checkbox').forEach(checkbox => {
            checkbox.checked = e.target.checked;
        });
        updateActionButtonsVisibility();
    });

    document.getElementById('viewPurchaseBtn').addEventListener('click', () => {
        const selectedProducts = getSelectedProducts();
        if (selectedProducts.length === 0) {
            showNotification('Please select a product');
            return;
        }
        if (selectedProducts.length > 1) {
            showNotification('Please select only one product for viewing purchase details');
            return;
        }
        const firstProduct = selectedProducts[0];
        window.location.href = `purchase.php?ProductId=${firstProduct.id}&productName=${encodeURIComponent(firstProduct.name)}`;
    });

    document.getElementById('viewSalesBtn').addEventListener('click', () => {
        const selectedProducts = getSelectedProducts();
        if (selectedProducts.length === 0) {
            showNotification('Please select a product');
            return;
        }
        if (selectedProducts.length > 1) {
            showNotification('Please select only one product for viewing sales details');
            return;
        }
        const firstProduct= selectedProducts[0];
        window.location.href = `sales.php?productId=${firstProduct.id}&productName=${encodeURIComponent(firstProduct.name)}`;
    });

    document.getElementById('addDiscountBtn').addEventListener('click', () => {
        const selectedProducts = getSelectedProducts();
        if (selectedProducts.length === 0) {
            showNotification('Please select at least one product');
            return;
        }
        discountPopup.style.display = 'block';
    });

    document.querySelectorAll('.row-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateActionButtonsVisibility);
    });

    closePopupBtn.addEventListener('click', () => {
        discountPopup.style.display = 'none';
    });

    let discountType = 'fixed';
    document.querySelectorAll('input[name="discount_type"]').forEach(input => {
        input.addEventListener('change', () => {
            discountType = document.querySelector('input[name="discount_type"]:checked').value;
        });
    });

    applyDiscountBtn.addEventListener('click', () => {
        const discountValue = parseFloat(discountInput.value);
        const selectedProducts = getSelectedProducts();

        if (isNaN(discountValue) || discountValue < 0 || discountValue > 100000) {
            showNotification('Please enter a valid discount value');
            return;
        }

        let successCount = 0;
        let failureCount = 0;

        Promise.all(selectedProducts.map(product =>
            fetch('apply_discount.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    'product_id': product.id,
                    'discount_value': discountValue,
                    'discount_type': discountType
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    successCount++;
                } else {
                    failureCount++;
                }
            })
            .catch(() => {
                failureCount++;
            })
        )).then(() => {
            if (successCount > 0) {
                showNotification(`Discount applied successfully to ${successCount} product(s)`, 'success');
                discountPopup.style.display = 'none';
                window.location.reload();
            } else {
                showNotification('Error applying discount. Please try again.');
            }
        });
    });
});
</script>
</body>
</html>