<?php
include 'db.php';
function generateNextProductId($conn) {
    // Get the maximum current product_id
    $sql = "SELECT MAX(CAST(SUBSTRING(product_id, 3) AS UNSIGNED)) as max_id FROM add_product";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $next_id = $row['max_id'] + 1;
    } else {
        $next_id = 1; // Start from 1 if no products exist
    }
    
    // Format as PR0001, PR0002, etc.
    return 'PR' . str_pad($next_id, 4, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle product form submission
    if (isset($_POST['product_submit'])) {
        // Collect form data
        $category = mysqli_real_escape_string($conn, $_POST['category']);
        $product_id = mysqli_real_escape_string($conn, $_POST['product_id']); // Auto-generated, from hidden field
        $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
        $brand = mysqli_real_escape_string($conn, $_POST['brand']);
        $price_mrp = mysqli_real_escape_string($conn, $_POST['price_mrp']);
        $year = mysqli_real_escape_string($conn, $_POST['year']);
        $description = mysqli_real_escape_string($conn, $_POST['description']);
        $product_type = mysqli_real_escape_string($conn, $_POST['product_type']);
        $material = mysqli_real_escape_string($conn, $_POST['material']);
        $color = mysqli_real_escape_string($conn, $_POST['color']);

        // Handle main image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_name = $_FILES['image']['name'];
            $image_tmp_name = $_FILES['image']['tmp_name'];
            $image_folder = 'uploads/' . $image_name;

            // Ensure the uploads directory exists
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            if (move_uploaded_file($image_tmp_name, $image_folder)) {
                $image_path = $image_folder;
            } else {
                die('Failed to upload main image.');
            }
        } else {
            die('Error uploading main image.');
        }
        
        // Handle hover image upload
        $hover_image_path = null;
        if (isset($_FILES['image_hover']) && $_FILES['image_hover']['error'] === UPLOAD_ERR_OK) {
            $hover_image_name = $_FILES['image_hover']['name'];
            $hover_image_tmp_name = $_FILES['image_hover']['tmp_name'];
            $hover_image_folder = 'uploads/' . $hover_image_name;

            if (move_uploaded_file($hover_image_tmp_name, $hover_image_folder)) {
                $hover_image_path = $hover_image_folder;
            } else {
                die('Failed to upload hover image.');
            }
        }

        // Insert into database
        $sql = "INSERT INTO add_product (category, product_id, product_name, brand, price_mrp, year, image, image_hover, description, product_type, material, color) 
                VALUES ('$category', '$product_id', '$product_name', '$brand', '$price_mrp', '$year', '$image_path', '$hover_image_path', '$description', '$product_type', '$material', '$color')";

        if ($conn->query($sql) === TRUE) {
            echo "New product added successfully!";
            header('location: productT.php');
            exit();
        } else {
            echo "Error: " . $sql . "<br>" . $conn->error;
        }
    }
    
   
}

// Generate the next product ID for the form
$next_product_id = generateNextProductId($conn);


// Handle coupon deletion
if (isset($_GET['delete_coupon'])) {
    $coupon_id = intval($_GET['delete_coupon']);
    $stmt = $conn->prepare("DELETE FROM coupons WHERE coupon_id = ?");
    $stmt->bind_param("i", $coupon_id);
    if ($stmt->execute()) {
        $success = "Coupon deleted successfully!";
        header("Location: product.php?form_type=coupon");
        exit();
    } else {
        $error = "Error deleting coupon: " . $conn->error;
    }
}

// Handle coupon update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_coupon'])) {
    $coupon_id = intval($_POST['coupon_id']);
    $coupon_code = trim($_POST['coupon_code']);
    $discount_type = $_POST['discount_type'];
    $discount_value = $_POST['discount_value'];
    $max_discount = $_POST['max_discount'];
    $min_order_value = $_POST['min_order_value'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_one_time = isset($_POST['is_one_time']) ? 1 : 0;
    $description = $_POST['description'];

    $stmt = $conn->prepare("UPDATE coupons SET 
        coupon_code = ?, discount_type = ?, discount_value = ?, max_discount = ?, 
        min_order_value = ?, start_date = ?, end_date = ?, is_active = ?, 
        is_one_time = ?, description = ?
        WHERE coupon_id = ?");
    
    $stmt->bind_param("ssddsssiisi", 
        $coupon_code, $discount_type, $discount_value, $max_discount,
        $min_order_value, $start_date, $end_date, $is_active,
        $is_one_time, $description, $coupon_id
    );
    
    if ($stmt->execute()) {
        $success = "Coupon updated successfully!";
        header("Location: product.php?form_type=coupon");
        exit();
    } else {
        $error = "Error updating coupon: " . $conn->error;
    }
}

// Check if form is submitted for coupon
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    $coupon_code = trim($_POST['coupon_code']);
    $discount_type = $_POST['discount_type'];
    $discount_value = $_POST['discount_value'];
    $max_discount = $_POST['max_discount'];
    $min_order_value = $_POST['min_order_value'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_one_time = isset($_POST['is_one_time']) ? 1 : 0;
    $description = $_POST['description'];

    $stmt = $conn->prepare("INSERT INTO coupons (
        coupon_code, discount_type, discount_value, max_discount, 
        min_order_value, start_date, end_date, is_active, 
        is_one_time, description
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssddsssiis", 
        $coupon_code, $discount_type, $discount_value, $max_discount,
        $min_order_value, $start_date, $end_date, $is_active,
        $is_one_time, $description
    );
    
    if ($stmt->execute()) {
        $success = "Coupon added successfully!";
        header("Location: product.php?form_type=coupon");
        exit();
    } else {
        $error = "Error adding coupon: " . $conn->error;
    }
}

// Get coupon to edit
$edit_coupon = null;
if (isset($_GET['edit_coupon'])) {
    $coupon_id = intval($_GET['edit_coupon']);
    $result = $conn->query("SELECT * FROM coupons WHERE coupon_id = $coupon_id");
    if ($result && $result->num_rows > 0) {
        $edit_coupon = $result->fetch_assoc();
    }
}

// Get all coupons
$coupons = [];
$result = $conn->query("SELECT * FROM coupons ORDER BY created_at DESC");
if ($result) {
    $coupons = $result->fetch_all(MYSQLI_ASSOC);
}

// Generate the next product ID for the form
$next_product_id = generateNextProductId($conn);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="product.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <title>Add New Product/Coupon</title>
    <style>
        /* Main container layout */
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .form-selector {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }
        .form-selector label {
            display: flex;
            align-items: center;
            margin: 0 15px;
            cursor: pointer;
        }
        .form-selector input[type="radio"] {
            margin-right: 8px;
            accent-color: #7b1fa2;
        }
        .form-section {
            display: none;
        }
        .form-section.active {
            display: block;
        }
        .coupon-form {
            background: #fff;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(123, 31, 162, 0.1);
            margin-top: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #444;
            font-size: 14px;
            font-weight: 600;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 20px;
            font-size: 14px;
            border-radius: 8px;
            border: 1px solid #ddd;
            outline: none;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }
        .form-control:focus {
            border-color: #7b1fa2;
            box-shadow: 0 0 0 3px rgba(123, 31, 162, 0.1);
            background-color: #fff;
        }
        .coupon-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        .coupon-table th, .coupon-table td {
            padding: 12px 15px;
            border: 1px solid #ddd;
            text-align: left;
        }
        .coupon-table th {
            background: #f4f0fb;
        }
        .status-active {
            color: green;
        }
        .status-inactive {
            color: red;
        }
        /* Fix for checkbox alignment */
        .checkbox-group {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .checkbox-group input[type="checkbox"] {
            margin-right: 8px;
            height: 16px;
            width: 16px;
            cursor: pointer;
        }
        .checkbox-group label {
            margin-bottom: 0;
            cursor: pointer;
            display: flex;
            align-items: center;
        }
        /* Modified existing coupons container */
        .existing-coupons-container {
            background: #fff;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(123, 31, 162, 0.1);
            margin: 30px auto;
            max-width: 1200px;
            clear: both;
            width: 100%;
            box-sizing: border-box;
        }
        /* Hide coupons container by default but show when coupon tab is active */
        #coupon-table-container {
            display: none;
        }
        
        /* Action buttons */
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .edit-btn, .delete-btn {
            padding: 5px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        .edit-btn {
            background: linear-gradient(135deg, #ffc107 0%, #ffdb58 100%);
    color: #333;
    border: none;
    padding: 10px 20px;
    border-radius: 30px;
    font-weight: 500;
    letter-spacing: 0.5px;
    transition: var(--transition);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
text-decoration: none;
        }
        .delete-btn {
            background: linear-gradient(135deg, #ff5e62 0%, #ff9966 100%);
    color: white;
    padding: 10px 20px;
    border-radius: 30px;
    font-weight: 500;
    letter-spacing: 0.5px;
    transition: var(--transition);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
text-decoration: none;
        }
        .edit-btn:hover {
            background-color: #45a049;
        }
        .delete-btn:hover {
            background-color: #d32f2f;
        }
        
        /* Ensure container structure forces vertical layout */
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .page-wrapper {
            width:100%;
            display: flex;
            flex-direction: column;
        }
        #cancel-btn{
        background-color: #f44336; 
        margin-left: 10px; 
        color:white;
        padding: 10px 20px;
    border-radius: 30px;
    font-weight: 500;
    letter-spacing: 0.5px;
    transition: var(--transition);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
text-decoration: none;        }
.ubtn{
    margin-bottom: 40px;
}
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Poppins', sans-serif;
}

body {
  background-color: #f5f5f5;
  color: #333;
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 20px 0;
}

.container {
  max-width: 600px;
  width: 90%;
  margin: 30px auto;
  padding: 30px;
  box-shadow: 0 10px 30px rgba(123, 31, 162, 0.1);
  border-radius: 16px;
  background-color: #fff;
  border-top: 5px solid #7b1fa2;
}

h2 {
  font-size: 28px;
  color: #7b1fa2;
  text-align: center;
  margin-bottom: 30px;
  font-weight: 700;
  position: relative;
  padding-bottom: 10px;
}

h2::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 60px;
  height: 3px;
  background-color: #f48fb1;
  border-radius: 3px;
}

label {
  display: block;
  font-weight: 600;
  margin-bottom: 8px;
  color: #444;
  font-size: 14px;
}

input, textarea {
  width: 100%;
  padding: 12px 15px;
  margin-bottom: 20px;
  font-size: 14px;
  border-radius: 8px;
  border: 1px solid #ddd;
  outline: none;
  transition: all 0.3s ease;
  background-color: #f9f9f9;
}

input:focus, textarea:focus {
  border-color: #7b1fa2;
  box-shadow: 0 0 0 3px rgba(123, 31, 162, 0.1);
  background-color: #fff;
}

input[type="file"] {
  padding: 10px;
  background-color: #f0f0f0;
  cursor: pointer;
  border: 1px dashed #7b1fa2;
}

textarea {
  min-height: 100px;
  resize: vertical;
}

::placeholder {
  color: #999;
}

.error {
  color: #e53935;
  font-size: 14px;
  margin-bottom: 15px;
  text-align: center;
  background-color: #ffebee;
  padding: 10px;
  border-radius: 8px;
  border-left: 4px solid #e53935;
}

button {
  width: 100%;
  padding: 14px;
  background: linear-gradient(135deg, #9c27b0, #7b1fa2);
  color: #fff;
  border-radius: 30px;
  outline: none;
  border: none;
  cursor: pointer;
  font-size: 16px;
  font-weight: 600;
  transition: 0.3s;
  box-shadow: 0 4px 10px rgba(123, 31, 162, 0.2);
  margin-top: 10px;
}

button:hover {
  background: linear-gradient(135deg, #8e24aa, #6a1b9a);
  transform: translateY(-2px);
  box-shadow: 0 6px 15px rgba(123, 31, 162, 0.3);
}

.accessory-type-container {
  margin: 15px 0 25px;
  position: relative;
}

.type-selector-btn {
  background: linear-gradient(135deg, #f48fb1, #f06292);
  color: white;
  padding: 12px 15px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  transition: 0.3s;
  font-weight: 600;
  box-shadow: 0 4px 8px rgba(240, 98, 146, 0.2);
}

.type-selector-btn:hover {
  background: linear-gradient(135deg, #f06292, #ec407a);
  transform: translateY(-2px);
}

.type-selector-btn.active {
  border-radius: 8px 8px 0 0;
  background: linear-gradient(135deg, #ec407a, #d81b60);
}

.accessory-types-panel {
  max-height: 0;
  overflow: hidden;
  transition: max-height 0.4s ease;
  background-color: #fff;
  border-radius: 0 0 8px 8px;
  border: 1px solid #eee;
  border-top: none;
  box-shadow: 0 8px 15px rgba(0, 0, 0, 0.05);
  z-index: 100;
  position: absolute;
  width: 100%;
}

.accessory-types-panel.show {
  max-height: 250px;
  overflow-y: auto;
}

.accessory-types-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 10px;
  padding: 15px;
}

.accessory-type-option {
  display: flex;
  align-items: center;
  padding: 10px;
  border-radius: 6px;
  cursor: pointer;
  transition: 0.2s;
  font-size: 13px;
}

.accessory-type-option:hover {
  background-color: #f5f5f5;
}

.accessory-type-option input {
  margin-right: 8px;
  width: 16px;
  height: 16px;
  accent-color: #7b1fa2;
  margin-bottom: 0;
}

.selected-type {
  margin-top: 10px;
  padding: 10px 15px;
  background-color: #f3e5f5;
  border-radius: 6px;
  font-size: 14px;
  display: none;
  border-left: 3px solid #7b1fa2;
}

.selected-type span {
  font-weight: 600;
  color: #7b1fa2;
}

.reset-cross {
  color: #e91e63;
  font-size: 18px;
  font-weight: bold;
  cursor: pointer;
  margin-left: 8px;
  display: inline-block;
  transition: 0.2s;
}

.reset-cross:hover {
  color: #c2185b;
  transform: scale(1.2);
}

@media (max-width: 600px) {
  .container {
      width: 95%;
      padding: 20px;
  }
  
  h2 {
      font-size: 24px;
      margin-bottom: 25px;
  }
  
  input, textarea {
      font-size: 14px;
      padding: 10px;
      margin-bottom: 15px;
  }
  
  .accessory-types-grid {
      grid-template-columns: 1fr;
  }
  
  button {
      padding: 12px;
      font-size: 15px;
  }
}

/* Custom scrollbar for the accessory types panel */
.accessory-types-panel::-webkit-scrollbar {
  width: 6px;
}

.accessory-types-panel::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 0 0 8px 0;
}

.accessory-types-panel::-webkit-scrollbar-thumb {
  background: #f48fb1;
  border-radius: 10px;
}

.accessory-types-panel::-webkit-scrollbar-thumb:hover {
  background: #f06292;
}

/* Field group styling */
.field-group {
  position: relative;
  margin-bottom: 20px;
}

.field-icon {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  left: 15px;
  color: #9e9e9e;
  font-size: 18px;
}
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="container">
            <h2>Add New Product/Coupon</h2>
            
            <div class="form-selector">
                <label>
                    <input type="radio" name="form_type" value="product" checked onchange="toggleForm('product')">
                    Add Product
                </label>
                <label>
                    <input type="radio" name="form_type" value="coupon" onchange="toggleForm('coupon')">
                    Add Coupon
                </label>
            </div>

            <?php if(isset($error_message)): ?>
                <p class='error'><?php echo $error_message; ?></p>
            <?php endif; ?>
            
            <?php if(isset($success)): ?>
                <p class='success'><?php echo $success; ?></p>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <p class='error'><?php echo $error; ?></p>
            <?php endif; ?>

            <!-- Product Form Section -->
            <div id="product-form" class="form-section active">
                <form action="" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="product_submit" value="1">
                    
                    <label for="category">Product Category</label>
                    <input type="text" id="category" name="category" placeholder="Enter product category" required>
                    
                    <label for="product_id">Product ID</label>
                    <input type="text" id="product_id" name="product_id_display" value="<?php echo $next_product_id; ?>" disabled>
                    <input type="hidden" name="product_id" value="<?php echo $next_product_id; ?>">
                    
                    <label for="product_name">Product Name</label>
                    <input type="text" id="product_name" name="product_name" placeholder="Enter product name" required>
                    
                    <label for="brand">Product Brand</label>
                    <input type="text" id="brand" name="brand" placeholder="Enter product brand" required>
                    
                    <label for="price_mrp">Product Price</label>
                    <input type="text" id="price_mrp" name="price_mrp" placeholder="Enter price" required step="0.01">
                    
                    <label for="year">Year of Manufacturing</label>
                    <input type="text" id="year" name="year" placeholder="Enter manufacturing year" required>
                    
                    <label for="material">Material</label>
                    <input type="text" id="material" name="material" placeholder="Enter product material">
                    
                    <label for="color">Color</label>
                    <input type="text" id="color" name="color" placeholder="Enter product color">
                    
                    <label for="image">Choose Main Product Picture</label>
                    <input type="file" id="image" name="image" accept="image/*" required>
                    
                    <label for="image_hover">Choose Hover Product Picture (Optional)</label>
                    <input type="file" id="image_hover" name="image_hover" accept="image/*">
                    
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Enter product description" required></textarea>
                    
                    <label>Product Type</label>
                    
                    <!-- New accessory type selector with enhanced UI -->
                    <div class="accessory-type-container">
                        <button type="button" class="type-selector-btn" id="typeSelectorBtn">Select Accessory Type</button>
                        <div class="accessory-types-panel" id="accessoryTypesPanel">
                            <div class="accessory-types-grid">
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair clips"> Hair clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Bobby pins"> Bobby pins
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hairpins"> Hairpins
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Elastic hair ties"> Elastic hair ties
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Scrunchies"> Scrunchies
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Headbands"> Headbands
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair combs"> Hair combs
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair bows"> Hair bows
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Ribbons"> Ribbons
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Barrettes"> Barrettes
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Jeweled hair pins"> Jeweled hair pins
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair vines"> Hair vines
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair chains"> Hair chains
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Tiaras"> Tiaras
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Crowns"> Crowns
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Flower clips"> Flower clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Sectioning clips"> Sectioning clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair donuts"> Hair donuts
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Bun makers"> Bun makers
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair nets"> Hair nets
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Spiral hair ties"> Spiral hair ties
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair sticks"> Hair sticks
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair forks"> Hair forks
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Fascinators"> Fascinators
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Decorative scarves"> Decorative scarves
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair wraps"> Hair wraps
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Bridal veils"> Bridal veils
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Bridal combs"> Bridal combs
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Festival accessories"> Festival accessories
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Character clips"> Character clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Mini scrunchies"> Mini scrunchies
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Baby headbands"> Baby headbands
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Claw clips"> Claw clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Snap clips"> Snap clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Alligator clips"> Alligator clips
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Padded headbands"> Padded headbands
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Elastic headbands"> Elastic headbands
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair coils"> Hair coils
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair spirals"> Hair spirals
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair claws"> Hair claws
                                </label>
                                <label class="accessory-type-option">
                                    <input type="radio" name="product_type" value="Hair extensions"> Hair extensions
                                </label>
                            </div>
                        </div>
                        <div class="selected-type" id="selectedType">Selected: <span></span></div>
                    </div>
                    
                    <button type="submit" id="submitBtn">Add Product</button> 
                </form>
            </div>

            <!-- Coupon Form Section -->
            <div id="coupon-form" class="form-section">
                <div class="coupon-form">
                    <h2><?php echo isset($edit_coupon) ? 'Edit Coupon' : 'Add New Coupon'; ?></h2>
                    <form method="POST">
                        <?php if (isset($edit_coupon)): ?>
                            <input type="hidden" name="coupon_id" value="<?php echo $edit_coupon['coupon_id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label>Coupon Code</label>
                            <input type="text" name="coupon_code" class="form-control" 
                                   value="<?php echo isset($edit_coupon) ? htmlspecialchars($edit_coupon['coupon_code']) : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Discount Type</label>
                            <select name="discount_type" class="form-control" required>
                                <option value="percentage" <?php echo (isset($edit_coupon) && $edit_coupon['discount_type'] == 'percentage') ? 'selected' : ''; ?>>Percentage</option>
                                <option value="fixed" <?php echo (isset($edit_coupon) && $edit_coupon['discount_type'] == 'fixed') ? 'selected' : ''; ?>>Fixed Amount</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Discount Value</label>
                            <input type="number" step="0.01" name="discount_value" class="form-control" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['discount_value'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Max Discount (for percentage only)</label>
                            <input type="number" step="0.01" name="max_discount" class="form-control" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['max_discount'] : ''; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Minimum Order Value</label>
                            <input type="number" step="0.01" name="min_order_value" class="form-control" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['min_order_value'] : '0'; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Start Date</label>
                            <input type="date" name="start_date" class="form-control" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['start_date'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>End Date</label>
                            <input type="date" name="end_date" class="form-control" 
                                   value="<?php echo isset($edit_coupon) ? $edit_coupon['end_date'] : ''; ?>" required>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="is_active" name="is_active" 
                                   <?php echo (isset($edit_coupon) && $edit_coupon['is_active']) ? 'checked' : 'checked'; ?>>
                            <label for="is_active">Active</label>
                        </div>
                        
                        <div class="form-group checkbox-group">
                            <input type="checkbox" id="is_one_time" name="is_one_time" 
                                   <?php echo (isset($edit_coupon) && $edit_coupon['is_one_time']) ? 'checked' : ''; ?>>
                            <label for="is_one_time">One-time use only</label>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control"><?php echo isset($edit_coupon) ? htmlspecialchars($edit_coupon['description']) : ''; ?></textarea>
                        </div>
                        
                        <button type="submit" name="<?php echo isset($edit_coupon) ? 'update_coupon' : 'add_coupon'; ?>" class="ubtn">
                            <?php echo isset($edit_coupon) ? 'Update Coupon' : 'Add Coupon'; ?>
                        </button>
                        
                        <?php if (isset($edit_coupon)): ?>
                            <a href="product.php?form_type=coupon" class="btn"  id="cancel-btn" >Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Coupon table container moved outside main container but inside page-wrapper -->
        <div id="coupon-table-container" class="existing-coupons-container">
            <h2>Existing Coupons</h2>
            <table class="coupon-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Description</th>
                        <th>Discount</th>
                        <th>Valid From</th>
                        <th>Valid To</th>
                        <th>Min Order</th>
                        <th>Status</th>
                        <th>Type</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coupons as $coupon): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($coupon['coupon_code']); ?></td>
                            <td><?php echo htmlspecialchars($coupon['description']); ?></td>
                            <td>
                                <?php 
                                echo $coupon['discount_type'] === 'percentage' 
                                    ? $coupon['discount_value'] . '%' 
                                    : '₹' . $coupon['discount_value'];
                                if ($coupon['max_discount']) {
                                    echo ' (max ₹' . $coupon['max_discount'] . ')';
                                }
                                ?>
                            </td>
                            <td><?php echo $coupon['start_date']; ?></td>
                            <td><?php echo $coupon['end_date']; ?></td>
                            <td><?php echo $coupon['min_order_value'] ? '₹' . $coupon['min_order_value'] : 'None'; ?></td>
                            <td class="<?php echo $coupon['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo $coupon['is_active'] ? 'Active' : 'Inactive'; ?>
                            </td>
                            <td><?php echo $coupon['is_one_time'] ? 'One-time' : 'Multiple'; ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="product.php?form_type=coupon&edit_coupon=<?php echo $coupon['coupon_id']; ?>" class="edit-btn">Edit</a>
                                    <a href="product.php?form_type=coupon&delete_coupon=<?php echo $coupon['coupon_id']; ?>" 
                                       class="delete-btn" 
                                       onclick="return confirm('Are you sure you want to delete this coupon?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
   
    <script>
     document.addEventListener('DOMContentLoaded', function() {
        const typeSelectorBtn = document.getElementById('typeSelectorBtn');
        const accessoryTypesPanel = document.getElementById('accessoryTypesPanel');
        const selectedTypeDisplay = document.getElementById('selectedType');
        const radioButtons = document.querySelectorAll('input[name="product_type"]');
        const hiddenInput = document.createElement('input'); 

        // Create a hidden input field to store the selected product type
        hiddenInput.type = "hidden";
        hiddenInput.name = "product_type"; // Ensure name matches the PHP form processing
        document.querySelector('form').appendChild(hiddenInput);

        // Toggle the accessory types panel
        typeSelectorBtn.addEventListener('click', function() {
            this.classList.toggle('active');
            accessoryTypesPanel.classList.toggle('show');
        });

        // Update button text and hidden input when an option is selected
        radioButtons.forEach(function(radio) {
            radio.addEventListener('change', function() {
                if (this.checked) {
                    typeSelectorBtn.textContent = this.value;
                    selectedTypeDisplay.style.display = 'block';
                    selectedTypeDisplay.innerHTML = 'Selected: <span>' + this.value + ' <span class="reset-cross">&times;</span></span>';
                    hiddenInput.value = this.value; // Store selected product type in hidden input
                    accessoryTypesPanel.classList.remove('show');
                    typeSelectorBtn.classList.remove('active');

                    // Add event listener to the cross symbol for reset
                    document.querySelector('.reset-cross').addEventListener('click', resetSelection);
                }
            });
        });

        // Function to reset selection
        function resetSelection(event) {
            event.stopPropagation(); // Prevent event bubbling
            radioButtons.forEach(radio => radio.checked = false);
            typeSelectorBtn.textContent = 'Select Accessory Type';
            selectedTypeDisplay.style.display = 'none';
            selectedTypeDisplay.innerHTML = 'Selected: <span></span>';
            hiddenInput.value = ""; // Reset hidden input
        }

        // Close panel when clicking outside
        document.addEventListener('click', function(event) {
            if (!typeSelectorBtn.contains(event.target) && 
                !accessoryTypesPanel.contains(event.target) &&
                !selectedTypeDisplay.contains(event.target)) {
                accessoryTypesPanel.classList.remove('show');
                typeSelectorBtn.classList.remove('active');
            }
        });

        // Initial form setup based on URL or default state
        const initialFormType = new URLSearchParams(window.location.search).get('form_type') || 'product';
        toggleForm(initialFormType);
        
        // If editing a coupon, make sure coupon form is active
        <?php if (isset($edit_coupon)): ?>
            document.querySelector('input[name="form_type"][value="coupon"]').checked = true;
            toggleForm('coupon');
        <?php endif; ?>
    });

    function toggleForm(formType) {
        // Toggle form sections
        document.getElementById('product-form').classList.remove('active');
        document.getElementById('coupon-form').classList.remove('active');
        document.getElementById(formType + '-form').classList.add('active');
        
        // Show/hide coupon table
        const couponTableContainer = document.getElementById('coupon-table-container');
        if (formType === 'coupon') {
            couponTableContainer.style.display = 'block';
        } else {
            couponTableContainer.style.display = 'none';
        }
        
        // Update URL parameter
        const url = new URL(window.location);
        url.searchParams.set('form_type', formType);
        window.history.pushState({}, '', url);
    }
    </script>
</body>
</html>