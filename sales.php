<?php
include 'db.php';
$sql_products = "SELECT product_id, product_name FROM add_product";
$result_products = $conn->query($sql_products);

if (isset($_GET['product_id'], $_GET['from_date'], $_GET['to_date'])) {
    $productId = $_GET['product_id'];
    $fromDate = $_GET['from_date'];
    $toDate = $_GET['to_date'];
    
    if ($productId == '0') {
        $sql_sales = "
            SELECT 
                s.sale_id, 
                s.date, 
                s.product_id, 
                s.customer_id, 
                s.quantity AS sold_qty, 
                s.sold_price, 
                b.product_name
            FROM 
                sales s
            JOIN 
                add_product b ON s.product_id = b.product_id
            WHERE 
                s.date BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql_sales);
        $stmt->bind_param("ss", $fromDate, $toDate);
    } else {
        $sql_sales = "
            SELECT 
                s.sale_id, 
                s.date, 
                s.product_id, 
                s.customer_id, 
                s.quantity AS sold_qty, 
                s.sold_price, 
                b.product_name
            FROM 
                sales s
            JOIN 
                add_product b ON s.product_id = b.product_id
            WHERE 
                s.product_id = ? AND s.date BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql_sales);
        $stmt->bind_param("sss", $productId, $fromDate, $toDate);
    }
    $stmt->execute();
    $result_sales = $stmt->get_result();
    $sales = $result_sales->fetch_all(MYSQLI_ASSOC);
    echo json_encode($sales);
    exit;
} else {
    $sql_sales = "
        SELECT 
            s.sale_id, 
            s.date, 
            s.product_id, 
            s.customer_id, 
            s.quantity AS sold_qty, 
            s.sold_price, 
            b.product_name
        FROM 
            sales s
        JOIN 
            add_product b ON s.product_id = b.product_id";
    $result_sales = $conn->query($sql_sales);
    $sales = [];
    if ($result_sales) {
        $sales = $result_sales->fetch_all(MYSQLI_ASSOC);
    }
}

if (isset($_GET['sale_id'])) {
    $saleId = $_GET['sale_id'];
    $sql = "
        SELECT 
            s.sale_id, 
            s.product_id, 
            s.bill_no, 
            s.payment_type, 
            s.quantity, 
            s.sold_price, 
            (s.quantity * s.sold_price) AS total_amount, 
            c.customer_name, 
            c.customer_address, 
            c.contact_info
        FROM 
            sales s
        JOIN 
            customers c ON s.customer_id = c.customer_id
        WHERE 
            s.sale_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $saleId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        echo json_encode($data);
    } else {
        echo json_encode(['error' => 'Sale not found']);
    }
    exit;
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
  />
  <link rel="stylesheet" href="sales.css">
  <title>Sales Report</title>
  
</head>
<body class="list-view">
  <div class="settings-icon-container">
    <i class="fas fa-cogs settings-icon" onclick="toggleSettingsMenu()"></i>
    <div id="settings-menu" class="settings-menu">
      <ul>
        <li onclick="setView('list')">Show as List</li>
        <li onclick="setView('grid')">Show as Grid</li>
      </ul>
    </div>
  </div>
  <h1 class="page-title">Sales Report</h1>
  <div class="filter-section">
    <div>
      <label for="product-select">Product Name:</label>
      <select id="product-select" name="product" onchange="filterSalesByProduct()">
        <option value="0">Select Record (All Products)</option>
        <?php
          $selectedProductName = isset($_GET['productName']) ? $_GET['productName'] : '';
          while ($row = $result_products->fetch_assoc()):
            $isSelected = ($row['product_name'] === $selectedProductName) ? 'selected' : '';
        ?>
          <option value="<?= $row['product_id']; ?>" <?= $isSelected; ?>>
            <?= $row['product_name']; ?> (ID: <?= $row['product_id']; ?>)
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div>
      <label for="from-date">From:</label>
      <input type="date" id="from-date" />
    </div>
    <div>
      <label for="to-date">To:</label>
      <input type="date" id="to-date" />
    </div>
    <div>
      <label for="sort-by">Sort By:</label>
      <select id="sort-by" onchange="applySorting()">
        <option value="name">Product Name (A-Z)</option>
        <option value="recent">Most Recent First</option>
      </select>
    </div>
    <button onclick="loadSalesReport()">Filter</button>
  </div>
  <table class="report-table">
    <thead>
      <tr>
        <th>Sale ID</th>
        <th>Date</th>
        <th>Product Name</th>
        <th>Customer ID</th>
        <th>Sold Quantity</th>
        <th>Sold Price</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody id="sales-table-body">
      <?php foreach ($sales as $sale): ?>
        <tr>
          <td><?= $sale['sale_id']; ?></td>
          <td><?= $sale['date']; ?></td>
          <td><?= $sale['product_name']; ?></td>
          <td>
            <span class="customer-id" 
                  data-customer-id="<?= $sale['customer_id']; ?>" 
                  style="color:blue; cursor:pointer; text-decoration:underline;"
                  onclick="fetchCustomerDetails(this)">
              <?= $sale['customer_id']; ?>
            </span>
          </td>
          <td><?= $sale['sold_qty']; ?></td>
          <td><?= $sale['sold_price']; ?></td>
          <td>
            <button onclick="viewSaleDetails('<?= $sale['sale_id']; ?>')">View</button>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- Customer Details Modal -->
  <div id="customerModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div class="modal-content" style="background:white; padding:20px; width:50%; margin:10% auto; border-radius:8px;">
      <span class="close" onclick="closeCustomerModal()" style="float:right; cursor:pointer; color:red; font-size:22px;">&times;</span>
      <h2>Customer Details</h2>
      <p><strong>Name:</strong> <span id="customerName"></span></p>
      <p><strong>Address:</strong> <span id="customerAddress"></span></p>
      <p><strong>Contact Info:</strong> <span id="customerContact"></span></p>
    </div>
  </div>

  <!-- Sale Details Modal -->
  <div id="salesModal" style="display:none;">
    <div class="modal-content">
      <span class="close" onclick="closeModal()">&times;</span>
      <h2>Sale Details</h2>
      <div id="saledetails"></div>
    </div>
  </div>

  <div class="reset-button-container">
    <button class="reset-button" onclick="resetAll()">Reset</button>
  </div>
  <div class="back-button-container">
    <button class="back-button" onclick="window.location.href='inventory.php'">Back to Inventory</button>
  </div>
  <script>
    let currentSales = <?php echo json_encode($sales); ?>;

    window.onload = function () {
      const currentDate = new Date().toISOString().split('T')[0];
      document.getElementById('to-date').value = currentDate;
      
      // Set default from date to 30 days ago
      const fromDate = new Date();
      fromDate.setDate(fromDate.getDate() - 30);
      document.getElementById('from-date').value = fromDate.toISOString().split('T')[0];
      
      // Load sales data immediately
      displaySales(currentSales);
      
      const savedSortBy = localStorage.getItem('sortBy') || 'recent';
      document.getElementById('sort-by').value = savedSortBy;
      applySorting();
      
      // Apply saved view type
      const savedViewType = localStorage.getItem('viewType') || 'list';
      setView(savedViewType);
      
      const referrer = document.referrer;
      const backButton = document.querySelector('.back-button-container');
      if (referrer.includes('inventory.php')) {
        backButton.style.display = 'block';
      } else {
        backButton.style.display = 'none';
      }
    };

    function loadSalesReport() {
      const productId = document.getElementById('product-select').value;
      const fromDate = document.getElementById('from-date').value || '';
      const toDate = document.getElementById('to-date').value || '';

      const xhr = new XMLHttpRequest();
      xhr.open('GET', `?product_id=${productId}&from_date=${fromDate}&to_date=${toDate}`, true);
      xhr.onload = function () {
        if (xhr.status === 200) {
          try {
            currentSales = JSON.parse(xhr.responseText);
            applySorting();
          } catch (e) {
            console.error("Error parsing sales data:", e);
            currentSales = [];
            displaySales(currentSales);
          }
        }
      };
      xhr.send();
    }

    function applySorting() {
      const sortBy = document.getElementById('sort-by').value;
      localStorage.setItem('sortBy', sortBy);
      let sortedSales = [...currentSales];
      
      if (sortBy === 'name') {
        sortedSales.sort((a, b) => a.product_name.localeCompare(b.product_name));
      } else if (sortBy === 'recent') {
        sortedSales.sort((a, b) => new Date(b.date) - new Date(a.date));
      }
      
      displaySales(sortedSales);
    }

    function displaySales(sales) {
      const reportBody = document.getElementById('sales-table-body');
      const reportHeader = document.querySelector('.report-table thead');
      reportBody.innerHTML = '';

      if (!sales || sales.length === 0) {
        reportBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No sales data found.</td></tr>';
        return;
      }

      if (document.body.classList.contains('grid-view')) {
        if (reportHeader) {
          reportHeader.style.display = 'none';
        }
        sales.forEach(sale => {
          const saleDiv = `
            <div class="grid-item">
              <p><strong>Sale ID:</strong> ${sale.sale_id}</p>
              <p><strong>Date:</strong> ${sale.date}</p>
              <p><strong>Product Name:</strong> ${sale.product_name}</p>
              <p>
                <strong>Customer ID:</strong>
                <span class="customer-id" onclick="fetchCustomerDetails(this)" data-customer-id="${sale.customer_id}" style="color:blue; cursor:pointer; text-decoration:underline;">
                  ${sale.customer_id}
                </span>
              </p>
              <p><strong>Sold Quantity:</strong> ${sale.sold_qty}</p>
              <p><strong>Sold Price:</strong> ${sale.sold_price}</p>
              <button onclick="viewSaleDetails('${sale.sale_id}')">View</button>
            </div>
          `;
          reportBody.innerHTML += saleDiv;
        });
      } else {
        if (reportHeader) {
          reportHeader.style.display = 'table-header-group';
        }
        sales.forEach(sale => {
          const row = `
            <tr>
              <td>${sale.sale_id}</td>
              <td>${sale.date}</td>
              <td>${sale.product_name}</td>
              <td>
                <span class="customer-id" onclick="fetchCustomerDetails(this)" data-customer-id="${sale.customer_id}" style="color:blue; cursor:pointer; text-decoration:underline;">
                  ${sale.customer_id}
                </span>
              </td>
              <td>${sale.sold_qty}</td>
              <td>${sale.sold_price}</td>
              <td><button onclick="viewSaleDetails('${sale.sale_id}')">View</button></td>
            </tr>
          `;
          reportBody.innerHTML += row;
        });
      }
    }

    function viewSaleDetails(saleId) {
      const xhr = new XMLHttpRequest();
      xhr.open('GET', `?sale_id=${saleId}`, true);
      xhr.onload = function () {
        if (xhr.status === 200) {
          const data = JSON.parse(xhr.responseText);
          const dataDiv = document.getElementById('saledetails');
          if (data.error) {
            dataDiv.innerHTML = '<p>Sale details not found.</p>';
          } else {
            dataDiv.innerHTML = `
              <p><strong>Sale ID:</strong> ${data.sale_id}</p>
              <p><strong>Product ID:</strong> ${data.product_id}</p>
              <p><strong>Bill No:</strong> ${data.bill_no}</p>
              <p><strong>Payment Type:</strong> ${data.payment_type}</p>
              <p><strong>Total Amount:</strong> ${data.total_amount}</p>
              <p><strong>Customer Name:</strong> ${data.customer_name}</p>
              <p><strong>Contact Info:</strong> ${data.contact_info}</p>
              <p><strong>Address:</strong> ${data.customer_address}</p>
            `;
          }
          document.getElementById('salesModal').style.display = 'block';
        }
      };
      xhr.send();
    }

    function closeModal() {
      document.getElementById('salesModal').style.display = 'none';
    }

    function resetAll() {
      document.getElementById('product-select').value = '0';
      document.getElementById('from-date').value = '';
      document.getElementById('to-date').value = new Date().toISOString().split('T')[0];
      window.location.reload(); // Reload the page to reset everything
    }

    function toggleSettingsMenu() {
      const menu = document.getElementById('settings-menu');
      menu.classList.toggle('show');
    }

    function setView(viewType) {
      localStorage.setItem('viewType', viewType);
      
      const body = document.body;
      body.classList.remove('list-view', 'grid-view');
      body.classList.add(viewType + '-view');
      
      displaySales(currentSales);
    }

    // Function to fetch and display customer details in the modal
    function fetchCustomerDetails(element) {
      const customerId = element.getAttribute("data-customer-id");
      fetch("fetch_customer.php?customer_id=" + customerId)
        .then(response => response.json())
        .then(data => {
          if (data.error) {
            alert("Customer not found!");
          } else {
            document.getElementById("customerName").innerText = data.customer_name;
            document.getElementById("customerAddress").innerText = data.customer_address;
            document.getElementById("customerContact").innerText = data.contact_info;
            document.getElementById("customerModal").style.display = "block";
          }
        })
        .catch(error => console.error("Error fetching customer details:", error));
    }

    // Function to close the customer modal
    function closeCustomerModal() {
      document.getElementById("customerModal").style.display = "none";
    }
    
    // Close settings menu when clicking outside
    document.addEventListener('click', function(event) {
      const settingsMenu = document.getElementById('settings-menu');
      const settingsIcon = document.querySelector('.settings-icon');
      
      // Check if the menu is open and the click is outside the menu and icon
      if (settingsMenu.classList.contains('show') && 
          !settingsMenu.contains(event.target) && 
          event.target !== settingsIcon) {
        settingsMenu.classList.remove('show');
      }
    });
  </script>
</body>
</html>