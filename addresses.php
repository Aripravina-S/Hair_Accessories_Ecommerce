<?php
ob_start();

require_once 'db.php';
include 'navbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle set default, edit, and delete actions
if (isset($_POST['set_default'])) {
    $address_id = $_POST['address_id'];
    $is_new_address = $_POST['is_new_address'];

    // Start transaction for atomic operations
    $conn->begin_transaction();

    try {
        // Reset all defaults to 0 first (both in users and newaddress tables)
        $conn->query("UPDATE users SET is_default = 0 WHERE id = $user_id");
        $conn->query("UPDATE newaddress SET is_default = 0 WHERE user_id = $user_id");

        // Set the selected address as default
        if ($is_new_address == '1') {
            // For new addresses
            $stmt = $conn->prepare("UPDATE newaddress SET is_default = 1 WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $address_id, $user_id);
            $stmt->execute();
            $stmt->close();
        } else {
            // For user's original address
            $stmt = $conn->prepare("UPDATE users SET is_default = 1 WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();
        
        // Clear any output buffering to ensure fresh page load
        ob_clean();
        
        // Force cache refresh with a unique query parameter
        header("Location: addresses.php?cache_bust=" . uniqid());
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        // Handle error (log it or show to user)
        die("Error updating default address: " . $e->getMessage());
    }
}

if (isset($_POST['delete_address'])) {
    $address_id = $_POST['address_id'];
    $is_new_address = $_POST['is_new_address'];

    // Start transaction
    $conn->begin_transaction();

    try {
        if ($is_new_address == '1') {
            // Check if the address being deleted is the default one
            $stmt = $conn->prepare("SELECT is_default FROM newaddress WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $address_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $was_default = false;
            
            if ($row = $result->fetch_assoc()) {
                $was_default = (bool)$row['is_default'];
            }
            $stmt->close();

            // Delete the address
            $stmt = $conn->prepare("DELETE FROM newaddress WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $address_id, $user_id);
            $stmt->execute();
            $stmt->close();

            // If the deleted address was the default, set the user's primary address as default
            if ($was_default) {
                $conn->query("UPDATE users SET is_default = 1 WHERE id = $user_id");
            }
        } else {
            // Cannot delete user's primary address, but we can clear the fields if needed
            // For now, we'll just ignore attempts to delete primary address
        }

        $conn->commit();
        
        // Clear any output buffering
        ob_clean();
        
        header("Location: addresses.php?cache_bust=" . uniqid());
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        die("Error deleting address: " . $e->getMessage());
    }
}

// Check if a filter is applied
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Now fetch all address details with their current default status
// Modified query to ensure we get the actual current default status
$query = "
    (SELECT 
        u.id, 
        u.address_name, 
        u.flat_no, 
        u.street1, 
        u.street2, 
        u.area, 
        u.city, 
        u.state, 
        u.landmark, 
        u.pincode, 
        u.phone, 
        u.is_default, 
        0 as is_new_address
     FROM users u 
     WHERE u.id = ?)
    UNION ALL
    (SELECT 
        n.id, 
        n.address_name, 
        n.flat_no, 
        n.street1, 
        n.street2, 
        n.area, 
        n.city, 
        n.state, 
        n.landmark, 
        n.pincode, 
        n.phone, 
        n.is_default, 
        1 as is_new_address
     FROM newaddress n 
     WHERE n.user_id = ?)
    ORDER BY is_default DESC, address_name ASC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$all_addresses = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Find the default address
$default_address = null;
foreach ($all_addresses as $address) {
    if ($address['is_default'] == 1) {
        $default_address = $address;
        break;
    }
}

// Filter addresses based on the selected filter (excluding the default address)
$filtered_addresses = [];
if ($filter === 'all') {
    $filtered_addresses = array_filter($all_addresses, function($addr) use ($default_address) {
        return $addr['id'] != $default_address['id'] || $addr['is_new_address'] != $default_address['is_new_address'];
    });
} else {
    foreach ($all_addresses as $address) {
        if (strtolower($address['address_name']) === strtolower($filter) && 
            ($address['id'] != $default_address['id'] || $address['is_new_address'] != $default_address['is_new_address'])) {
            $filtered_addresses[] = $address;
        }
    }
}

// Get unique address names for the filter dropdown
$address_names = ['all' => 'All Addresses'];
foreach ($all_addresses as $address) {
    $name = $address['address_name'];
    $address_names[strtolower($name)] = ucfirst($name);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Addresses</title>
    <link rel="stylesheet" href="addresse.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Enhanced cache control meta tags -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
</head>

<body>
    <div class="container">
        <a href="your_profile.php" style="" class="back-btn"><i class="fas fa-chevron-left"></i></a>
        <h1 style="font-size: 2.5rem; font-weight: 800; margin-bottom: 20px; color: #6a1b9a;">
            <i class="fas fa-map-marker-alt" style="margin-right:10px; color: #6a1b9a;"></i>
            Your Addresses
        </h1>
        
        <!-- Address Filter Dropdown -->
        <div class="address-filter" style="margin-bottom: 20px;">
            <label for="filter" style="margin-right: 10px; color: #6a1b9a; font-weight: 500;">Filter by:</label>
            <select id="filter" name="filter" onchange="window.location.href='addresses.php?filter='+this.value" style="padding: 8px 12px; border-radius: 6px; border: 1px solid #ce93d8; color: #6a1b9a; background-color: #fff; cursor: pointer;">
                <?php foreach ($address_names as $key => $name): ?>
                    <option value="<?= htmlspecialchars($key) ?>" <?= $filter === $key ? 'selected' : '' ?>>
                        <?= htmlspecialchars($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="address-grid">
            <!-- Always show the Add Address card first -->
            <a href="add_address.php" class="add-address-link">
                <div class="add-address-card">
                    <div class="add-icon"><i class="fas fa-plus-circle"></i></div>
                    <div class="add-text">Add New Address</div>
                </div>
            </a>

            <!-- Always show the default address card second -->
            <?php if ($default_address): ?>
                <div class="address-card">
                    <div class="default-badge">
                        <i class="fas fa-check-circle" style="margin-right:5px;"></i> Default Address
                    </div>

                    <div class="address-content">
                        <h3><?= htmlspecialchars($default_address['address_name']) ?></h3>
                        <p><?= htmlspecialchars($default_address['flat_no']) ?></p>
                        <p><?= htmlspecialchars($default_address['street1']) ?></p>
                        <?php if (!empty($default_address['street2'])): ?>
                            <p><?= htmlspecialchars($default_address['street2']) ?></p>
                        <?php endif; ?>
                        <p><?= htmlspecialchars($default_address['area']) ?></p>
                        <p><?= htmlspecialchars($default_address['city']) ?>, <?= htmlspecialchars($default_address['state']) ?>
                            <?= htmlspecialchars($default_address['pincode']) ?></p>
                        <p><i class="fas fa-globe-asia" style="color:#ce93d8;margin-right:5px;"></i>India</p>
                        <p><i class="fas fa-phone-alt" style="color:#ce93d8;margin-right:5px;"></i><?= htmlspecialchars($default_address['phone']) ?></p>
                        <p class="delivery-link"><i class="fas fa-info-circle" style="margin-right:5px;"></i>Add delivery instructions</p>
                    </div>

                    <div class="address-actions">
                        <a href="edit_address.php?id=<?= $default_address['id'] ?>&type=<?= ($default_address['is_new_address'] == 0) ? 'user' : 'new' ?>" class="action-link">
                            <i class="fas fa-edit" style="margin-right:3px;"></i> Edit
                        </a>
                        
                        <?php if ($default_address['is_new_address'] == 1): ?>
                            <span class="separator">•</span>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="address_id" value="<?= $default_address['id'] ?>">
                                <input type="hidden" name="is_new_address" value="1">
                                <button type="submit" name="delete_address" class="action-link" onclick="return confirm('Are you sure you want to delete this address?')">
                                    <i class="fas fa-trash-alt" style="margin-right:3px;"></i> Remove
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <span class="separator">•</span>
                        <button type="button" class="action-link default-active" disabled>
                            <i class="fas fa-star" style="margin-right:3px;"></i> Default
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Show filtered addresses after the fixed cards -->
            <?php foreach ($filtered_addresses as $address): ?>
                <div class="address-card">
                    <div class="address-content">
                        <h3><?= htmlspecialchars($address['address_name']) ?></h3>
                        <p><?= htmlspecialchars($address['flat_no']) ?></p>
                        <p><?= htmlspecialchars($address['street1']) ?></p>
                        <?php if (!empty($address['street2'])): ?>
                            <p><?= htmlspecialchars($address['street2']) ?></p>
                        <?php endif; ?>
                        <p><?= htmlspecialchars($address['area']) ?></p>
                        <p><?= htmlspecialchars($address['city']) ?>, <?= htmlspecialchars($address['state']) ?>
                            <?= htmlspecialchars($address['pincode']) ?></p>
                        <p><i class="fas fa-globe-asia" style="color:#ce93d8;margin-right:5px;"></i>India</p>
                        <p><i class="fas fa-phone-alt" style="color:#ce93d8;margin-right:5px;"></i><?= htmlspecialchars($address['phone']) ?></p>
                        <p class="delivery-link"><i class="fas fa-info-circle" style="margin-right:5px;"></i>Add delivery instructions</p>
                    </div>

                    <div class="address-actions">
                        <a href="edit_address.php?id=<?= $address['id'] ?>&type=<?= ($address['is_new_address'] == 0) ? 'user' : 'new' ?>" class="action-link">
                            <i class="fas fa-edit" style="margin-right:3px;"></i> Edit
                        </a>
                        
                        <?php if ($address['is_new_address'] == 1): ?>
                            <span class="separator">•</span>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="address_id" value="<?= $address['id'] ?>">
                                <input type="hidden" name="is_new_address" value="1">
                                <button type="submit" name="delete_address" class="action-link" onclick="return confirm('Are you sure you want to delete this address?')">
                                    <i class="fas fa-trash-alt" style="margin-right:3px;"></i> Remove
                                </button>
                            </form>
                        <?php endif; ?>
                        
                        <span class="separator">•</span>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="address_id" value="<?= $address['id'] ?>">
                            <input type="hidden" name="is_new_address" value="<?= $address['is_new_address'] ?>">
                            <button type="submit" name="set_default" class="action-link">
                                <i class="far fa-star" style="margin-right:3px;"></i> Set as Default
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php include 'footer.php'; ?>

</body>

</html>