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
function updateInventory($conn, $product_id, $quantity_change) {
    echo "In updateInventory <br>";

    echo "quantity_change ".$quantity_change." <br>";

    // Check if the product exists in the inventory table
    $check_sql = "SELECT * FROM inventory WHERE product_id = '$product_id'";
    echo "In check_sql ".$check_sql."<br>";
    $result = $conn->query($check_sql);
    
    if ($result->num_rows > 0) {

        // Product exists: fetch the current quantity
        $row = $result->fetch_assoc();
        $current_quantity = $row['quantity'];

        echo "In current_quantity ".$current_quantity."<br>";
        echo "In quantity_change ".$quantity_change."<br>";
        
        // Calculate new quantity by adding the selected change to the current quantity
        $new_quantity = $current_quantity + $quantity_change;

        echo "In new_quantity ".$new_quantity."<br>";

        // Product exists, update quantity by adding the change
        //$update_sql = "UPDATE inventory SET quantity = quantity + $quantity_change WHERE product_id = '$product_id'";
        // $update_sql = "UPDATE inventory SET quantity = $new_quantity WHERE product_id = '$product_id'";
        // echo "update_sql -- ".$update_sql;
        // return $conn->query($update_sql);
    } else {
        // Product doesn't exist, insert new record
        $insert_sql = "INSERT INTO inventory (product_id, quantity) VALUES ('$product_id', $quantity_change)";
        echo "insert_sql -- ".$insert_sql;
        return $conn->query($insert_sql);
    }
}

// Handle form submission for adding or updating stock
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    echo "<br><br> POST <br>";
    print_r($_POST);
    echo "<br><br>";

    // Update stock
    if (isset($_POST['update_stock'])) {

        echo "In update_stock <br>";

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
        echo "In add_stock <br>";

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
            echo "In sql ".$sql."<br>";
            $conn->query($sql);
            //echo "In conn ".$conn."<br>";
            echo "In product_id ".$product_id."<br>";
            echo "In quantity ".$quantity."<br>";
            // Update inventory
            updateInventory($conn, $product_id, $quantity);
            
            // Commit transaction
            $conn->commit();
            echo "<div class='alert alert-success'>Stock added successfully!</div>";
        } catch (Exception $e) {
            // Rollback in case of error
            $conn->rollback();
            echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
        }
    }
    // Handle deletion of stock
    elseif (isset($_POST['delete_stock'])) {

        echo "In delete_stock <br>";
        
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
echo $sql;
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
    <link rel="stylesheet" href="updatestock.css">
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
                                <input type="text" class="form-control" id="purchase_id" name="purchase_id" required>
                            </div>
                            <div class="form-group">
                                <label for="date">Date</label>
                                <input type="date" class="form-control" id="date" name="date" required>
                            </div>
                            <div class="form-group">
                                <label for="bill_no">Bill Number</label>
                                <input type="text" class="form-control" id="bill_no" name="bill_no" required>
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
                                <input type="text" class="form-control" id="edit_bill_no" name="bill_no" required>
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
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
    </script>
</body>
</html>