<?php
$servername = "localhost";
$username = "root"; 
$password = "";
$dbname = "hair";

$conn = new mysqli($servername, $username, $password, $dbname); 
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$stocks = []; // Initialize the stocks array
// Output the filtered rows (if AJAX request)
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
    $search = isset($_POST['search']) ? $_POST['search'] : '';
    $sort = isset($_POST['sort']) ? $_POST['sort'] : 'newest';
    
    // Base query
    $sql = "SELECT p.*, b.product_name 
            FROM purchase p 
            JOIN add_product b ON p.product_id = b.product_id";
    
    // Add search filter if provided
    if (!empty($search)) {
        $search = $conn->real_escape_string($search);
        $sql .= " WHERE b.product_name LIKE '%$search%'";
    }
    
    // Add sorting
    switch ($sort) {
        case 'oldest':
            $sql .= " ORDER BY p.date ASC";
            break;
        case 'alphabet':
            $sql .= " ORDER BY b.product_name ASC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY p.date DESC";
            break;
    }
    
    $result = $conn->query($sql);
    $stocks = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $stocks[] = $row;
        }
    }
    
    foreach ($stocks as $stock) {
        echo '<tr>';
        echo '<td>' . $stock['purchase_id'] . '</td>';
        echo '<td>' . $stock['product_name'] . '</td>';
        echo '<td>' . $stock['dealer_id'] . '</td>';
        echo '<td>' . $stock['quantity'] . '</td>';
        echo '<td>' . $stock['purchase_price'] . '</td>';
        echo '<td>';
        echo '<button class="btn btn-warning btn-sm edit-btn" data-toggle="modal" data-target="#editStockModal" 
            data-purchase_id="' . $stock['purchase_id'] . '"
            data-product_id="' . $stock['product_id'] . '"
            data-dealer_id="' . $stock['dealer_id'] . '"
            data-quantity="' . $stock['quantity'] . '"
            data-purchase_price="' . $stock['purchase_price'] . '"
            data-bill_no="' . $stock['bill_no'] . '"
            data-date="' . $stock['date'] . '"
            data-payment_type="' . $stock['payment_type'] . '">Edit</button>';
        echo '<form method="POST" action="" style="display:inline;">
                  <input type="hidden" name="delete_purchase_id" value="' . $stock['purchase_id'] . '">
                  <input type="hidden" name="delete_product_id" value="' . $stock['product_id'] . '">
                  <input type="hidden" name="delete_quantity" value="' . $stock['quantity'] . '">
                  <button type="submit" class="btn btn-danger btn-sm" name="delete_stock">Delete</button>
              </form>';
        echo '</td>';
        echo '</tr>';
    }
    exit; // Exit after returning the rows
}
// Fetch dealers for the dealer dropdown
$dealers = [];
$sql = "SELECT dealer_id, dealer_name FROM dealer";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $dealers[] = $row;
    }
}
// Fetch products for the products ID dropdown
$products = [];
$sql = "SELECT product_id, product_name FROM add_product";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Generate sequential purchase ID
function generatePurchaseId($conn) {
    $sql = "SELECT MAX(CAST(SUBSTRING(purchase_id, 4) AS UNSIGNED)) as max_id FROM purchase WHERE purchase_id LIKE 'PUR%'";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $next_id = ($row['max_id'] ?? 0) + 1;
    return 'PUR' . str_pad($next_id, 5, '0', STR_PAD_LEFT);
}

// Generate sequential bill number
function generateBillNumber($conn) {
    $sql = "SELECT MAX(CAST(bill_no AS UNSIGNED)) as max_bill FROM purchase WHERE bill_no REGEXP '^[0-9]+$'";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $next_bill = ($row['max_bill'] ?? 0) + 1;
    return str_pad($next_bill, 6, '0', STR_PAD_LEFT);
}

function updateInventory($conn, $product_id, $quantity_change) {
    // Check if the product exists in the inventory table
    $check_sql = "SELECT * FROM inventory WHERE product_id = '$product_id'";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows > 0) {
        // Product exists, update quantity by adding the change
        // $update_sql = "UPDATE inventory SET quantity = quantity + $quantity_change WHERE product_id = '$product_id'";
        // return $conn->query($update_sql);
    } else {
        // Product doesn't exist, insert new record
        $insert_sql = "INSERT INTO inventory (product_id, quantity) VALUES ('$product_id', $quantity_change)";
        return $conn->query($insert_sql);
    }
}

// Pre-generate IDs for the add form
$new_purchase_id = generatePurchaseId($conn);
$new_bill_number = generateBillNumber($conn);

// Handle form submission for adding or updating stock
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Update stock
    if (isset($_POST['update_stock'])) {
        $dealer_id = $conn->real_escape_string($_POST["dealer_id"]);
        $purchase_id = $conn->real_escape_string($_POST["purchase_id"]);
        $date = $conn->real_escape_string($_POST["date"]);
        $bill_no = $conn->real_escape_string($_POST["bill_no"]);
        $payment_type = $conn->real_escape_string($_POST["payment_type"]);
        $product_id = $conn->real_escape_string($_POST["product_id"]);
        $quantity = (int)$conn->real_escape_string($_POST["quantity"]);
        $purchase_price = $conn->real_escape_string($_POST["purchase_price"]);
        
        // Get the old quantity to calculate the difference for inventory update
        $old_quantity_sql = "SELECT product_id, quantity FROM purchase WHERE purchase_id='$purchase_id'";
        $old_result = $conn->query($old_quantity_sql);
        
        if ($old_result->num_rows > 0) {
            $old_data = $old_result->fetch_assoc();
            $old_quantity = (int)$old_data['quantity'];
            $old_product_id = $old_data['product_id'];
            
            // Begin transaction to ensure data consistency
            $conn->begin_transaction();
            
            try {
                // Update purchase record
                $sql = "UPDATE purchase SET date='$date', bill_no='$bill_no', payment_type='$payment_type', 
                        product_id='$product_id', dealer_id='$dealer_id', quantity='$quantity', purchase_price='$purchase_price' 
                        WHERE purchase_id='$purchase_id'";
                
                $conn->query($sql);
                
                // If product has changed, update both products in inventory
                if ($old_product_id != $product_id) {
                    // Remove old product quantity
                    updateInventory($conn, $old_product_id, -$old_quantity);
                    // Add new product quantity
                    updateInventory($conn, $product_id, $quantity);
                } else {
                    // Same product, just update the difference
                    $quantity_difference = $quantity - $old_quantity;
                    updateInventory($conn, $product_id, $quantity_difference);
                }
                
                // Commit transaction
                $conn->commit();
                echo "<div class='alert alert-success'>Stock updated successfully!</div>";
            } catch (Exception $e) {
                // Rollback in case of error
                $conn->rollback();
                echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
            }
        } else {
            echo "<div class='alert alert-danger'>Error: Original purchase not found.</div>";
        }
    }
    // Add new stock
    elseif (isset($_POST['add_stock'])) {
        $dealer_id = $conn->real_escape_string($_POST["dealer_id"]);
        $purchase_id = $conn->real_escape_string($_POST["purchase_id"]);
        $date = $conn->real_escape_string($_POST["date"]);
        $bill_no = $conn->real_escape_string($_POST["bill_no"]);
        $payment_type = $conn->real_escape_string($_POST["payment_type"]);
        $product_id = $conn->real_escape_string($_POST["product_id"]);
        $quantity = (int)$conn->real_escape_string($_POST["quantity"]);
        $purchase_price = $conn->real_escape_string($_POST["purchase_price"]);
        
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Insert into purchase table
            $sql = "INSERT INTO purchase (purchase_id, date, bill_no, payment_type, product_id, dealer_id, quantity, purchase_price) 
                    VALUES ('$purchase_id', '$date', '$bill_no', '$payment_type', '$product_id', '$dealer_id', $quantity, $purchase_price)";
            
            $conn->query($sql);
            
            // Update inventory
            updateInventory($conn, $product_id, $quantity);
            
            // Commit transaction
            $conn->commit();
            echo "<div class='alert alert-success'>Stock added successfully!</div>";
            
            // Regenerate new IDs after successful addition
            $new_purchase_id = generatePurchaseId($conn);
            $new_bill_number = generateBillNumber($conn);
        } catch (Exception $e) {
            // Rollback in case of error
            $conn->rollback();
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    }
    // Handle deletion of stock
    elseif (isset($_POST['delete_stock'])) {
        $purchase_id = $conn->real_escape_string($_POST['delete_purchase_id']);
        $product_id = $conn->real_escape_string($_POST['delete_product_id']);
        $quantity = (int)$conn->real_escape_string($_POST['delete_quantity']);
        
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Delete from purchase table
            $sql = "DELETE FROM purchase WHERE purchase_id='$purchase_id'";
            $conn->query($sql);
            
            // Update inventory (reduce quantity)
            updateInventory($conn, $product_id, -$quantity);
            
            // Commit transaction
            $conn->commit();
            echo "<div class='alert alert-success'>Stock deleted successfully!</div>";
        } catch (Exception $e) {
            // Rollback in case of error
            $conn->rollback();
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    }
}

$stocks = [];

// Fetch all stock data with product name
$sql = "SELECT p.*, b.product_name 
        FROM purchase p 
        JOIN add_product b ON p.product_id = b.product_id";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $stocks[] = $row;
    }
}

// Close the connection
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="updatestocks.css">
</head>
<body>
    <div class="container">
        <h1 class="page-title">Stock Management</h1>

        <!-- Add Stock Button -->
        <button class="btn btn-primary mb-4" data-toggle="modal" data-target="#addStockModal">Add Stock</button>

        <!-- Add Stock Modal -->
        <div class="modal" id="addStockModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add New Stock</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="dealer_id">Dealer</label>
                                <select class="custom-select" id="dealer_id" name="dealer_id" required>
                                    <option value="" disabled selected>Select Dealer</option>
                                    <?php foreach ($dealers as $dealer): ?>
                                        <option value="<?= $dealer['dealer_id'] ?>"><?= $dealer['dealer_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="purchase_id">Purchase ID</label>
                                <input type="text" class="form-control" id="purchase_id" name="purchase_id" value="<?= $new_purchase_id ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="date">Date</label>
                                <input type="date" class="form-control" id="date" name="date" required>
                            </div>
                            <div class="form-group">
                                <label for="bill_no">Bill Number</label>
                                <input type="text" class="form-control" id="bill_no" name="bill_no" value="<?= $new_bill_number ?>" readonly>
                            </div>
                            <div class="form-group">
                                <label for="payment_type">Payment Type</label>
                                <select class="custom-select" id="payment_type" name="payment_type" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Credit Card">Credit Card</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="product_id">Product ID</label>
                                <select class="custom-select" id="product_id" name="product_id" required>
                                    <option value="" disabled selected>Select product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['product_id'] ?>"><?= $product['product_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="quantity">Quantity</label>
                                <input type="number" class="form-control" id="quantity" name="quantity" required>
                            </div>
                            <div class="form-group">
                                <label for="purchase_price">Purchase Price</label>
                                <input type="text" class="form-control" id="purchase_price" name="purchase_price" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block" name="add_stock">Add Stock</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Edit Stock Modal -->
        <div class="modal" id="editStockModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Stock</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" action="">
                            <input type="hidden" id="edit_purchase_id" name="purchase_id">
                            <div class="form-group">
                                <label for="edit_dealer_id">Dealer</label>
                                <select class="custom-select" id="edit_dealer_id" name="dealer_id" required>
                                    <option value="" disabled>Select Dealer</option>
                                    <?php foreach ($dealers as $dealer): ?>
                                        <option value="<?= $dealer['dealer_id'] ?>"><?= $dealer['dealer_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit_date">Date</label>
                                <input type="date" class="form-control" id="edit_date" name="date" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_bill_no">Bill Number</label>
                                <input type="text" class="form-control" id="edit_bill_no" name="bill_no" readonly>
                            </div>
                            <div class="form-group">
                                <label for="edit_payment_type">Payment Type</label>
                                <select class="custom-select" id="edit_payment_type" name="payment_type" required>
                                    <option value="Cash">Cash</option>
                                    <option value="Credit Card">Credit Card</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit_product_id">Product ID</label>
                                <select class="custom-select" id="edit_product_id" name="product_id" required>
                                    <option value="" disabled>Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?= $product['product_id'] ?>"><?= $product['product_name'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit_quantity">Quantity</label>
                                <input type="number" class="form-control" id="edit_quantity" name="quantity" required>
                            </div>
                            <div class="form-group">
                                <label for="edit_purchase_price">Purchase Price</label>
                                <input type="text" class="form-control" id="edit_purchase_price" name="purchase_price" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block" name="update_stock">Update Stock</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
      <!-- Filter Container -->
<div class="filter-container">
    <div class="row align-items-end">
        <div class="col-lg-7 col-md-6">
            <div class="search-container">
                <label for="searchInput" class="filter-label">Find Products</label>
                <div class="search-input-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="searchInput" class="form-control"
                        placeholder="Search by product name..." autocomplete="off">
                    <span id="clearSearchBtn" class="clear-search-icon" style="display: none;">×</span>
                </div>
            </div>
        </div>
        <div class="col-lg-5 col-md-6">
            <div class="sort-container">
                <label for="sortSelect" class="filter-label">Sort Results By</label>
                <div class="position-relative">
                    <select id="sortSelect" class="custom-select">
                        <option value="newest">Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="alphabet">A-Z by Product Name</option>
                    </select>
                    <span class="sort-icon">⌄</span>
                </div>
            </div>
        </div>
    </div>
    <div id="stockCount" class="mt-3"></div>
</div>
        <!-- Stock Table -->
        <table class="table table-bordered mt-3">
            <thead>
                <tr>
                    <th>Purchase ID</th>
                    <th>Product Name</th>
                    <th>Dealer</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="stocksTableBody">
                <?php foreach ($stocks as $stock): ?>
                    <tr>
                        <td><?= $stock['purchase_id'] ?></td>
                        <td><?= $stock['product_name'] ?></td>
                        <td><?= $stock['dealer_id'] ?></td>
                        <td><?= $stock['quantity'] ?></td>
                        <td><?= $stock['purchase_price'] ?></td>
                        <td>
                            <!-- Edit Button -->
                            <button class="btn btn-warning btn-sm edit-btn" data-toggle="modal" data-target="#editStockModal" 
                                    data-purchase_id="<?= $stock['purchase_id'] ?>"
                                    data-product_id="<?= $stock['product_id'] ?>"
                                    data-dealer_id="<?= $stock['dealer_id'] ?>"
                                    data-quantity="<?= $stock['quantity'] ?>"
                                    data-purchase_price="<?= $stock['purchase_price'] ?>"
                                    data-bill_no="<?= $stock['bill_no'] ?>"
                                    data-date="<?= $stock['date'] ?>"
                                    data-payment_type="<?= $stock['payment_type'] ?>">Edit</button>

                            <!-- Delete Button -->
                            <form method="POST" action="" style="display:inline;">
                                <input type="hidden" name="delete_purchase_id" value="<?= $stock['purchase_id'] ?>">
                                <input type="hidden" name="delete_product_id" value="<?= $stock['product_id'] ?>">
                                <input type="hidden" name="delete_quantity" value="<?= $stock['quantity'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm" name="delete_stock">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Set today's date as default for the date input in add form
    document.addEventListener('DOMContentLoaded', function() {
        var today = new Date().toISOString().split('T')[0];
        document.getElementById('date').value = today;
    });
    
    // Edit Modal Handling
    $('#editStockModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); // Button that triggered the modal
        var purchase_id = button.data('purchase_id');
        var product_id = button.data('product_id');
        var dealer_id = button.data('dealer_id');
        var quantity = button.data('quantity');
        var purchase_price = button.data('purchase_price');
        var bill_no = button.data('bill_no');
        var date = button.data('date');
        var payment_type = button.data('payment_type');

        // Update the modal fields with the data
        $('#edit_purchase_id').val(purchase_id);
        $('#edit_product_id').val(product_id);
        $('#edit_dealer_id').val(dealer_id);
        $('#edit_quantity').val(quantity);
        $('#edit_purchase_price').val(purchase_price);
        $('#edit_bill_no').val(bill_no);
        $('#edit_date').val(date);
        $('#edit_payment_type').val(payment_type);
    });
    
    // Real-time search with debounce
    let typingTimer;
    const doneTypingInterval = 300; // ms
    $("#searchInput").on("keyup", function () {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(loadStocks, doneTypingInterval);
    });

    $("#searchInput").on("keydown", function () {
        clearTimeout(typingTimer);
    });

    // Clear search button click event
    $("#clearSearchBtn").on("click", function () {
        $("#searchInput").val("");
        $(this).hide();
        loadStocks();
    });

    // Sort select change event
    $("#sortSelect").on("change", function () {
        const selectedSort = $(this).val();
        localStorage.setItem("stockSortPreference", selectedSort);
        loadStocks();
    });

    // Show/hide clear search button depending on input content
    $("#searchInput").on("input", function () {
        if ($(this).val().length > 0) {
            $("#clearSearchBtn").show();
        } else {
            $("#clearSearchBtn").hide();
        }
    });

    // Load previously stored preferences on page load
    $(document).ready(function () {
        // Load stored sort preference
        const savedSort = localStorage.getItem("stockSortPreference");
        if (savedSort) {
            $("#sortSelect").val(savedSort);
        }
        
        // Set today's date as default for date input in add modal
        const today = new Date().toISOString().split('T')[0];
        $("#date").val(today);
        
        // Set initial stock count
        updateStockCount();
        
        // Initial load of stocks with preferences
        loadStocks();
    });

    // Function to load stocks with filters
    function loadStocks() {
        const searchText = $("#searchInput").val();
        const sortBy = $("#sortSelect").val();
        
        $.ajax({
            type: "POST",
            url: window.location.href,
            data: {
                search: searchText,
                sort: sortBy
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                $("#stocksTableBody").html(response);
                updateStockCount();
            },
            error: function() {
                alert("Error loading stocks. Please try again.");
            }
        });
    }

    // Function to update the stock count display
    function updateStockCount() {
        const rowCount = $("#stocksTableBody tr").length;
        $("#stockCount").text(`Showing ${rowCount} stock item${rowCount !== 1 ? 's' : ''}`);
    }
</script>
</body>
</html>