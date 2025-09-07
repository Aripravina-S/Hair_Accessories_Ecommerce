<?php
include 'db.php';
$sql_products = "SELECT product_id, product_name FROM add_product";
$result_products = $conn->query($sql_products);
if (isset($_GET['product_id'], $_GET['from_date'], $_GET['to_date'])) {
    $productId = $_GET['product_id'];
    $fromDate = $_GET['from_date'];
    $toDate = $_GET['to_date'];
    if ($productId == '0') {
        $sql_purchase = "
            SELECT 
                p.purchase_id, 
                p.date, 
                p.product_id, 
                p.dealer_id, 
                p.quantity AS purchased_qty, 
                p.purchase_price, 
                b.product_name
            FROM 
                purchase p
            JOIN 
                add_product b ON p.product_id = b.product_id
            WHERE 
                p.date BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql_purchase);
        $stmt->bind_param("ss", $fromDate, $toDate);
    } else {
        $sql_purchase = "
            SELECT 
                p.purchase_id, 
                p.date, 
                p.product_id, 
                p.dealer_id, 
                p.quantity AS purchased_qty, 
                p.purchase_price, 
                b.product_name
            FROM 
                purchase p
            JOIN 
                add_product b ON p.product_id = b.product_id
            WHERE 
                p.product_id = ? AND p.date BETWEEN ? AND ?";
        $stmt = $conn->prepare($sql_purchase);
        $stmt->bind_param("sss", $productId, $fromDate, $toDate);
    }
    $stmt->execute();
    $result_purchase = $stmt->get_result();
    $purchases = $result_purchase->fetch_all(MYSQLI_ASSOC);
    echo json_encode($purchases);
    exit;
} else {
    $sql_purchase = "
        SELECT 
            p.purchase_id, 
            p.date, 
            p.product_id, 
            p.dealer_id, 
            p.quantity AS purchased_qty, 
            p.purchase_price, 
            b.product_name
        FROM 
            purchase p
        JOIN 
            add_product b ON p.product_id = b.product_id";
    $result_purchase = $conn->query($sql_purchase);
    $purchases = $result_purchase->fetch_all(MYSQLI_ASSOC);
}
if (isset($_GET['purchase_id'])) {
    $purchaseId = $_GET['purchase_id'];
    $sql = "
        SELECT 
            p.purchase_id, 
            p.product_id, 
            p.bill_no, 
            p.payment_type, 
            p.quantity, 
            p.purchase_price, 
            (p.quantity * p.purchase_price) AS total_amount, 
            p.dealer_id, 
            d.dealer_name, 
            d.contact_info, 
            d.address
        FROM 
            purchase p
        JOIN 
            dealer d ON p.dealer_id = d.dealer_id
        WHERE 
            p.purchase_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $purchaseId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        echo json_encode($data);
    } else {
        echo json_encode(['error' => 'Purchase not found']);
    }
    exit;
}
if (isset($_GET['dealer_id'])) {
    $dealerId = $_GET['dealer_id'];

    $sql = "SELECT dealer_id, dealer_name, contact_info, address FROM dealer WHERE dealer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $dealerId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode($result->fetch_assoc());
    } else {
        echo json_encode(['error' => 'Dealer not found']);
    }
    exit;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="purchase.css">
    <title>Purchase Report</title>
</head>
<body>
<div class="settings-icon-container">
    <i class="fas fa-cogs settings-icon" onclick="toggleSettingsMenu()"></i>
    <div id="settings-menu" class="settings-menu">
        <ul>
            <li onclick="setView('list')">Show as List</li>
            <li onclick="setView('grid')">Show as Grid</li>
        </ul>
    </div>
</div>
    <h1 class="page-title">Purchase Report</h1>
    <div class="filter-section">
        <div>
            <label for="product-select">Product Name:</label>
            <select id="product-select" name="product" onchange="filterSalesByProduct()">
                <option value="0">Select Record (All products)</option>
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
            <input type="date" id="from-date">
        </div>
        <div>
            <label for="to-date">To:</label>
            <input type="date" id="to-date">
        </div>
        <div>
    <label for="sort-by">Sort By:</label>
    <select id="sort-by" onchange="applySorting()">
        <option value="name">Product Name (A-Z)</option>
        <option value="recent">Most Recent First</option>
    </select>
</div>
        <button onclick="loadPurchaseReport()">Filter</button>
    </div>
    <table class="report-table">
        <thead>
            <tr>
                <th>Purchase ID</th>
                <th>Date</th>
                <th>Product Name</th>
                <th>Dealer ID</th>
                <th>Purchased Quantity</th>
                <th>Purchase Price</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="report-body">
        </tbody>
    </table>
    <div id="purchaseModal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Purchase Details</h2>
            <div id="purchasedetails"></div>
        </div>
    </div>
    <div id="dealerModal">
    <div class="modal-content">
        <span class="closes" onclick="closeDealerModal()">&times;</span>
        <h2>Dealer Details</h2>
        <div id="dealerDetails"></div>
    </div>
</div>

    <div class="reset-button-container">
        <button class="reset-button" onclick="resetAll()">Reset</button>
    </div>
    <div class="back-button-container">
        <button class="back-button" onclick="window.location.href='inventory.php'">Back to Inventory</button>
    </div>
    <script>
    let currentPurchases = [];
    window.onload = function () {
    const currentDate = new Date().toISOString().split('T')[0];
    document.getElementById('to-date').value = currentDate;
    loadPurchaseReport();
    const savedSortBy = localStorage.getItem('sortBy') || 'recent'; // Default to recent if not saved
    document.getElementById('sort-by').value = savedSortBy;
    applySorting(); // Apply sorting based on the saved value
    const savedViewType = localStorage.getItem('viewType') || 'list'; // Default to list view
    applyView(savedViewType);
    const referrer = document.referrer;
    const backButton = document.querySelector('.back-button-container');
    if (referrer.includes('inventory.php')) {
        backButton.style.display = 'block';
    } else {
        backButton.style.display = 'none';
    }
};
    function loadPurchaseReport() {
    const productId = document.getElementById('product-select').value;
    const fromDate = document.getElementById('from-date').value;
    const toDate = document.getElementById('to-date').value;

    // Prevent the request if no product is selected
    if (productId === "0" && !fromDate && !toDate) {
        document.getElementById("report-body").innerHTML = "";
        return; 
    }

    const xhr = new XMLHttpRequest();
    xhr.open('GET', `?product_id=${productId}&from_date=${fromDate}&to_date=${toDate}`, true);
    xhr.onload = function () {
        if (xhr.status === 200) {
            currentPurchases = JSON.parse(xhr.responseText);
            applySorting();
        }
    };
    xhr.send();
}

function applySorting() {
    const sortBy = document.getElementById('sort-by').value;
    localStorage.setItem('sortBy', sortBy);
    let sortedPurchases = [...currentPurchases];
    
    if (sortBy === 'name') {
        sortedPurchases.sort((a, b) => a.product_name.localeCompare(b.product_name));
    } else if (sortBy === 'recent') {
        sortedPurchases.sort((a, b) => new Date(b.date) - new Date(a.date));
    }
    
    displayPurchases(sortedPurchases);
}
function displayPurchases(purchases) {
    const reportBody = document.getElementById('report-body');
    const reportHeader = document.querySelector('.report-table thead');
    reportBody.innerHTML = '';

    if (document.body.classList.contains('grid-view')) {
        // Hide table header in grid view
        if (reportHeader) {
            reportHeader.style.display = 'none';
        }

        purchases.forEach(purchase => {
            const purchaseDiv = document.createElement('div');
            purchaseDiv.classList.add('grid-item');

            purchaseDiv.innerHTML = `
                <p><strong>Purchase ID:</strong> ${purchase.purchase_id}</p>
                <p><strong>Date:</strong> ${purchase.date}</p>
                <p><strong>Product Name:</strong> ${purchase.product_name} (ID: ${purchase.product_id})</p>
                <p><strong>Dealer ID:</strong> 
                    <span class="dealer-id" onclick="loadDealerDetails('${purchase.dealer_id}')">
                        ${purchase.dealer_id}
                    </span>
                </p>
                <p><strong>Purchased Quantity:</strong> ${purchase.purchased_qty}</p>
                <p><strong>Purchase Price:</strong> ${purchase.purchase_price}</p>
                <button onclick="viewPurchaseDetails('${purchase.purchase_id}')">View</button>
            `;

            reportBody.appendChild(purchaseDiv);
        });

    } else {
        // Show table header in table view
        if (reportHeader) {
            reportHeader.style.display = 'table-header-group';
        }

        purchases.forEach(purchase => {
            const row = document.createElement('tr');

            row.innerHTML = `
                <td>${purchase.purchase_id}</td>
                <td>${purchase.date}</td>
                <td>${purchase.product_name} (ID: ${purchase.product_id})</td>
                <td>
                    <span class="dealer-id" onclick="loadDealerDetails('${purchase.dealer_id}')">
                        ${purchase.dealer_id}
                    </span>
                </td>
                <td>${purchase.purchased_qty}</td>
                <td>${purchase.purchase_price}</td>
                <td><button onclick="viewPurchaseDetails('${purchase.purchase_id}')">View</button></td>
            `;

            reportBody.appendChild(row);
        });
    }
}



    function viewPurchaseDetails(purchaseId) {
        const xhr = new XMLHttpRequest();
        xhr.open('GET', `?purchase_id=${purchaseId}`, true);
        xhr.onload = function () {
            if (xhr.status === 200) {
                const data = JSON.parse(xhr.responseText);
                const dataDiv = document.getElementById('purchasedetails');
                if (data.error) {
                    dataDiv.innerHTML = '<p>Purchase details not found.</p>';
                } else {
                    dataDiv.innerHTML = `
                        <p><strong>Purchase ID:</strong> ${data.purchase_id}</p>
                        <p><strong>Product ID:</strong> ${data.product_id}</p>
                        <p><strong>Bill No:</strong> ${data.bill_no}</p>
                        <p><strong>Payment Type:</strong> ${data.payment_type}</p>
                        <p><strong>Total Amount:</strong> ${data.total_amount}</p>
                        <p><strong>Dealer ID:</strong> ${data.dealer_id}</p>
                        <p><strong>Dealer Name:</strong> ${data.dealer_name}</p>
                        <p><strong>Contact Info:</strong> ${data.contact_info}</p>
                        <p><strong>Address:</strong> ${data.address}</p>
                    `;
                }
                document.getElementById('purchaseModal').style.display = 'block';
            }
        };
        xhr.send();
    }
    function closeModal() {
        document.getElementById('purchaseModal').style.display = 'none';
    }
    function resetAll() {
        document.getElementById('product-select').value = '0';
        document.getElementById('from-date').value = '';
        document.getElementById('to-date').value = new Date().toISOString().split('T')[0];
        currentPurchases = [];
        loadPurchaseReport();
    }
    function toggleSettingsMenu() {
        const menu = document.getElementById('settings-menu');
        menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    }
    function setView(viewType) {
        localStorage.setItem('viewType', viewType);
        applyView(viewType);
    }
    function applyView(viewType) {
        const body = document.body;
        if (viewType === 'grid') {
            body.classList.add('grid-view');
            body.classList.remove('list-view');
        } else {
            body.classList.add('list-view');
            body.classList.remove('grid-view');
        }
        loadPurchaseReport();  // Refresh the report after view change
    }
    let settingsMenu = document.getElementById('settings-menu');
let settingsIcon = document.querySelector('.settings-icon');

function toggleSettingsMenu() {
    // Toggle the "show" class to control the dropdown visibility
    settingsMenu.classList.toggle('show');
}

// Close the settings menu when the user clicks outside of it
document.addEventListener('click', function (event) {
    // Check if the click was outside the settings menu and icon
    if (!settingsMenu.contains(event.target) && event.target !== settingsIcon) {
        settingsMenu.classList.remove('show');
    }
});
function loadDealerDetails(dealerId) {
    const xhr = new XMLHttpRequest();
    xhr.open('GET', `?dealer_id=${dealerId}`, true);
    xhr.onload = function () {
        if (xhr.status === 200) {
            const dealer = JSON.parse(xhr.responseText);
            if (dealer.error) {
                alert(dealer.error);
                return;
            }
            document.getElementById('dealerDetails').innerHTML = `
                <p><strong>Dealer ID:</strong> ${dealer.dealer_id}</p>
                <p><strong>Name:</strong> ${dealer.dealer_name}</p>
                <p><strong>Contact:</strong> ${dealer.contact_info}</p>
                <p><strong>Address:</strong> ${dealer.address}</p>
            `;
            document.getElementById('dealerModal').style.display = 'block';
        }
    };
    xhr.send();
}

function closeDealerModal() {
    document.getElementById('dealerModal').style.display = 'none';
}

    </script>
</body>
</html>