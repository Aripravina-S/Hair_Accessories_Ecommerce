<?php
include 'db.php';
$product_id = $_GET['product_id'] ?? '';
if (!$product_id) {
    die("Product ID is required.");
}

$sql = "SELECT * FROM add_product WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    die("Product not found.");
}

// Fetch product details
$category = $product['category'];
$product_name = $product['product_name'];
$brand = $product['brand'];
$price_mrp = $product['price_mrp'];
$year = $product['year'];
$image = $product['image'];
$image_hover = $product['image_hover'];
$description = $product['description'];
$product_type = $product['product_type'];
$color = $product['color'];
$material = $product['material'];

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $category = $_POST['category'];
    $product_name = $_POST['product_name'];
    $brand = $_POST['brand'];
    $price_mrp = $_POST['price_mrp'];
    $year = $_POST['year'];
    $description = $_POST['description'];
    $product_type = $_POST['product_type'];
    $color = $_POST['color'];
    $material = $_POST['material'];

    // Handle main image upload
    if ($_FILES['image']['name']) {
        // Define size limit (2MB)
        $max_size = 2 * 1024 * 1024; // 2MB in bytes

        // Check file size
        if ($_FILES['image']['size'] > $max_size) {
            echo "<script>alert('Error: Image size exceeds 2MB limit.');</script>";
        } else {
            $image = 'uploads/' . basename($_FILES['image']['name']);

            // Get image information
            $image_info = getimagesize($_FILES['image']['tmp_name']);
            $width = $image_info[0];
            $height = $image_info[1];

            // Set maximum dimensions
            $max_width = 1024;
            $max_height = 1024;

            if ($width > $max_width || $height > $max_height) {
                echo "<script>alert('Error: Image dimensions exceed maximum allowed size of 1024x1024 pixels.');</script>";
            } else {
                // Move the file only if it passes all validations
                move_uploaded_file($_FILES['image']['tmp_name'], $image);
            }
        }
    }

    // Handle hover image upload
    if ($_FILES['image_hover']['name']) {
        // Define size limit (2MB)
        $max_size = 2 * 1024 * 1024; // 2MB in bytes

        // Check file size
        if ($_FILES['image_hover']['size'] > $max_size) {
            echo "<script>alert('Error: Hover image size exceeds 2MB limit.');</script>";
        } else {
            $image_hover = 'uploads/' . basename($_FILES['image_hover']['name']);

            // Get image information
            $image_info = getimagesize($_FILES['image_hover']['tmp_name']);
            $width = $image_info[0];
            $height = $image_info[1];

            // Set maximum dimensions
            $max_width = 1024;
            $max_height = 1024;

            if ($width > $max_width || $height > $max_height) {
                echo "<script>alert('Error: Hover image dimensions exceed maximum allowed size of 1024x1024 pixels.');</script>";
            } else {
                // Move the file only if it passes all validations
                move_uploaded_file($_FILES['image_hover']['tmp_name'], $image_hover);
            }
        }
    }

    // Update product details in the database
    $sql_update = "UPDATE add_product SET category = ?, product_name = ?, brand = ?, price_mrp = ?, year = ?, image = ?, image_hover = ?, description = ?, product_type = ?, color = ?, material = ? WHERE product_id = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ssssssssssss", $category, $product_name, $brand, $price_mrp, $year, $image, $image_hover, $description, $product_type, $color, $material, $product_id);

    if ($stmt_update->execute()) {
        // Redirect to productT.php after successful update
        header("Location: productT.php");
        exit();
    } else {
        echo "Error updating product: " . $stmt_update->error;
    }

    $stmt_update->close();
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="edit.css">
    <title>Edit Product</title>
</head>

<body>
    <div class="container">
        <h2>Edit Product</h2>
        <form action="" method="post" enctype="multipart/form-data">
            <label>Product Category</label>
            <input type="text" id="category" name="category" value="<?php echo htmlspecialchars($category); ?>" required>

            <label>Product Id</label>
            <input type="text" id="product_id_display" placeholder="Product ID" value="<?php echo htmlspecialchars($product_id); ?>" readonly disabled>            <input type="hidden" name="product_id" value="<?php echo htmlspecialchars($product_id); ?>">

            <label>Product Name</label>
            <input type="text" id="product_name" name="product_name" value="<?php echo htmlspecialchars($product_name); ?>" required>

            <label>Product Brand</label>
            <input type="text" id="brand" name="brand" value="<?php echo htmlspecialchars($brand); ?>" required>

            <label>Product Price</label>
            <input type="text" id="price_mrp" name="price_mrp" value="<?php echo htmlspecialchars($price_mrp); ?>" required>

            <label>Year of Manufacturing</label><br><br>
            <input type="text" id="year" name="year" value="<?php echo htmlspecialchars($year); ?>" required>

            <label>Color</label>
            <input type="text" id="color" name="color" value="<?php echo htmlspecialchars($color); ?>" required>

            <label>Material</label>
            <input type="text" id="material" name="material" value="<?php echo htmlspecialchars($material); ?>" required>

            <?php if ($image): ?>
                <label>Current Image:</label><br>
                <img src="<?php echo htmlspecialchars($image); ?>" alt="Current Product Image"><br>
            <?php endif; ?>

            <label for="image">Choose New Image:</label>
            <input type="file" id="image" name="image" accept="image/*">

            <?php if ($image_hover): ?>
                <label>Current Hover Image:</label><br>
                <img src="<?php echo htmlspecialchars($image_hover); ?>" alt="Current Product Hover Image"><br>
            <?php endif; ?>

            <label for="image_hover">Choose New Hover Image:</label>
            <input type="file" id="image_hover" name="image_hover" accept="image/*">

            <label>Description</label>
            <textarea id="description" name="description" rows="3" required><?php echo htmlspecialchars($description); ?></textarea>

            <label>Product Type</label>

            <!-- New accessory type selector -->
            <div class="accessory-type-container">
                <button type="button" class="type-selector-btn" id="typeSelectorBtn">Select Accessory Type</button>
                <div class="accessory-types-panel" id="accessoryTypesPanel">
                    <div class="accessory-types-grid">
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair clips" <?php echo ($product_type == 'Hair clips') ? 'checked' : ''; ?>> Hair clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Bobby pins" <?php echo ($product_type == 'Bobby pins') ? 'checked' : ''; ?>> Bobby pins
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hairpins" <?php echo ($product_type == 'Hairpins') ? 'checked' : ''; ?>> Hairpins
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Elastic hair ties" <?php echo ($product_type == 'Elastic hair ties') ? 'checked' : ''; ?>> Elastic hair ties
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Scrunchies" <?php echo ($product_type == 'Scrunchies') ? 'checked' : ''; ?>> Scrunchies
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Headbands" <?php echo ($product_type == 'Headbands') ? 'checked' : ''; ?>> Headbands
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair combs" <?php echo ($product_type == 'Hair combs') ? 'checked' : ''; ?>> Hair combs
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair bows" <?php echo ($product_type == 'Hair bows') ? 'checked' : ''; ?>> Hair bows
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Ribbons" <?php echo ($product_type == 'Ribbons') ? 'checked' : ''; ?>> Ribbons
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Barrettes" <?php echo ($product_type == 'Barrettes') ? 'checked' : ''; ?>> Barrettes
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Jeweled hair pins" <?php echo ($product_type == 'Jeweled hair pins') ? 'checked' : ''; ?>> Jeweled hair pins
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair vines" <?php echo ($product_type == 'Hair vines') ? 'checked' : ''; ?>> Hair vines
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair chains" <?php echo ($product_type == 'Hair chains') ? 'checked' : ''; ?>> Hair chains
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Tiaras" <?php echo ($product_type == 'Tiaras') ? 'checked' : ''; ?>> Tiaras
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Crowns" <?php echo ($product_type == 'Crowns') ? 'checked' : ''; ?>> Crowns
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Flower clips" <?php echo ($product_type == 'Flower clips') ? 'checked' : ''; ?>> Flower clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Sectioning clips" <?php echo ($product_type == 'Sectioning clips') ? 'checked' : ''; ?>> Sectioning clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair donuts" <?php echo ($product_type == 'Hair donuts') ? 'checked' : ''; ?>> Hair donuts
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Bun makers" <?php echo ($product_type == 'Bun makers') ? 'checked' : ''; ?>> Bun makers
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair nets" <?php echo ($product_type == 'Hair nets') ? 'checked' : ''; ?>> Hair nets
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Spiral hair ties" <?php echo ($product_type == 'Spiral hair ties') ? 'checked' : ''; ?>> Spiral hair ties
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair sticks" <?php echo ($product_type == 'Hair sticks') ? 'checked' : ''; ?>> Hair sticks
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair forks" <?php echo ($product_type == 'Hair forks') ? 'checked' : ''; ?>> Hair forks
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Fascinators" <?php echo ($product_type == 'Fascinators') ? 'checked' : ''; ?>> Fascinators
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Decorative scarves" <?php echo ($product_type == 'Decorative scarves') ? 'checked' : ''; ?>> Decorative scarves
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair wraps" <?php echo ($product_type == 'Hair wraps') ? 'checked' : ''; ?>> Hair wraps
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Bridal veils" <?php echo ($product_type == 'Bridal veils') ? 'checked' : ''; ?>> Bridal veils
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Bridal combs" <?php echo ($product_type == 'Bridal combs') ? 'checked' : ''; ?>> Bridal combs
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Festival accessories" <?php echo ($product_type == 'Festival accessories') ? 'checked' : ''; ?>> Festival accessories
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Character clips" <?php echo ($product_type == 'Character clips') ? 'checked' : ''; ?>> Character clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Mini scrunchies" <?php echo ($product_type == 'Mini scrunchies') ? 'checked' : ''; ?>> Mini scrunchies
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Baby headbands" <?php echo ($product_type == 'Baby headbands') ? 'checked' : ''; ?>> Baby headbands
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Claw clips" <?php echo ($product_type == 'Claw clips') ? 'checked' : ''; ?>> Claw clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Snap clips" <?php echo ($product_type == 'Snap clips') ? 'checked' : ''; ?>> Snap clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Alligator clips" <?php echo ($product_type == 'Alligator clips') ? 'checked' : ''; ?>> Alligator clips
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Padded headbands" <?php echo ($product_type == 'Padded headbands') ? 'checked' : ''; ?>> Padded headbands
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Elastic headbands" <?php echo ($product_type == 'Elastic headbands') ? 'checked' : ''; ?>> Elastic headbands
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair coils" <?php echo ($product_type == 'Hair coils') ? 'checked' : ''; ?>> Hair coils
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair spirals" <?php echo ($product_type == 'Hair spirals') ? 'checked' : ''; ?>> Hair spirals
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair claws" <?php echo ($product_type == 'Hair claws') ? 'checked' : ''; ?>> Hair claws
                        </label>
                        <label class="accessory-type-option">
                            <input type="radio" name="product_type" value="Hair extensions" <?php echo ($product_type == 'Hair extensions') ? 'checked' : ''; ?>> Hair extensions
                        </label>
                    </div>
                </div>
                <div class="selected-type" id="selectedType">Selected: <span><?php echo htmlspecialchars($product_type); ?></span></div>
            </div>

            <br><br>
            <button type="submit">Update Product</button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const typeSelectorBtn = document.getElementById('typeSelectorBtn');
            const accessoryTypesPanel = document.getElementById('accessoryTypesPanel');
            const selectedTypeDisplay = document.getElementById('selectedType');
            const radioButtons = document.querySelectorAll('input[name="product_type"]');

            // Set initial button text if a product type is already selected
            const initialSelectedType = document.querySelector('input[name="product_type"]:checked');
            if (initialSelectedType) {
                typeSelectorBtn.textContent = initialSelectedType.value;
            }

            // Toggle the accessory types panel
            typeSelectorBtn.addEventListener('click', function () {
                this.classList.toggle('active');
                if (accessoryTypesPanel.classList.contains('show')) {
                    accessoryTypesPanel.classList.remove('show');
                } else {
                    accessoryTypesPanel.classList.add('show');
                }
            });

            // Update button text when an option is selected
            radioButtons.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (this.checked) {
                        typeSelectorBtn.textContent = this.value;
                        selectedTypeDisplay.style.display = 'block';
                        selectedTypeDisplay.querySelector('span').textContent = this.value;
                        accessoryTypesPanel.classList.remove('show');
                        typeSelectorBtn.classList.remove('active');
                    }
                });
            });

            // Close panel when clicking outside
            document.addEventListener('click', function (event) {
                if (!typeSelectorBtn.contains(event.target) &&
                    !accessoryTypesPanel.contains(event.target)) {
                    accessoryTypesPanel.classList.remove('show');
                    typeSelectorBtn.classList.remove('active');
                }
            });
        });
        document.getElementById('image').addEventListener('change', function () {
            const fileInput = this;
            const maxSize = 2 * 1024 * 1024; // 2MB

            if (fileInput.files && fileInput.files[0]) {
                // Check file size
                if (fileInput.files[0].size > maxSize) {
                    alert('Error: Image size exceeds 2MB limit.');
                    fileInput.value = ''; // Clear the input
                    return;
                }

                // Check dimensions
                const img = new Image();
                img.src = URL.createObjectURL(fileInput.files[0]);
                img.onload = function () {
                    URL.revokeObjectURL(this.src);
                    const maxWidth = 1024;
                    const maxHeight = 1024;

                    if (img.width > maxWidth || img.height > maxHeight) {
                        alert('Error: Image dimensions exceed maximum allowed size of 1024x1024 pixels.');
                        fileInput.value = ''; // Clear the input
                    }
                };
            }
        });
        document.getElementById('image_hover').addEventListener('change', function() {
            const fileInput = this;
            const maxSize = 2 * 1024 * 1024; // 2MB
            
            if (fileInput.files && fileInput.files[0]) {
                // Check file size
                if (fileInput.files[0].size > maxSize) {
                    alert('Error: Hover image size exceeds 2MB limit.');
                    fileInput.value = ''; // Clear the input
                    return;
                }
                
                // Check dimensions
                const img = new Image();
                img.src = URL.createObjectURL(fileInput.files[0]);
                img.onload = function() {
                    URL.revokeObjectURL(this.src);
                    const maxWidth = 1024;
                    const maxHeight = 1024;
                    
                    if (img.width > maxWidth || img.height > maxHeight) {
                        alert('Error: Hover image dimensions exceed maximum allowed size of 1024x1024 pixels.');
                        fileInput.value = ''; // Clear the input
                    }
                };
            }
        });
    </script>
</body>
</html>