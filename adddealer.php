<?php
// Handle form submission via AJAX
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"])) {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "hair";
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    if ($_POST["action"] === "add") {
        $dealer_id = $conn->real_escape_string($_POST["dealer_id"]);
        $dealer_name = $conn->real_escape_string($_POST["dealer_name"]);
        $contact_info = $conn->real_escape_string($_POST["contact_info"]);
        $address_line1 = $conn->real_escape_string($_POST["address_line1"]);
        $address_line2 = $conn->real_escape_string($_POST["address_line2"]);
        $city = $conn->real_escape_string($_POST["city"]);
        $state = $conn->real_escape_string($_POST["state"]);
        $zip_code = $conn->real_escape_string($_POST["zip_code"]);
        $country = $conn->real_escape_string($_POST["country"]);
        $address = "$address_line1, $address_line2, $city, $state, $zip_code, $country";

        $sql = "INSERT INTO dealer (dealer_id, dealer_name, contact_info, address) 
                VALUES ('$dealer_id', '$dealer_name', '$contact_info', '$address')";

        if ($conn->query($sql) === TRUE) {
            echo json_encode(["success" => true, "message" => "Dealer added successfully!"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $conn->error]);
        }
    } elseif ($_POST["action"] === "edit") {
        $dealer_id = $conn->real_escape_string($_POST["dealer_id"]);
        $dealer_name = $conn->real_escape_string($_POST["dealer_name"]);
        $contact_info = $conn->real_escape_string($_POST["contact_info"]);
        $address_line1 = $conn->real_escape_string($_POST["address_line1"]);
        $address_line2 = $conn->real_escape_string($_POST["address_line2"]);
        $city = $conn->real_escape_string($_POST["city"]);
        $state = $conn->real_escape_string($_POST["state"]);
        $zip_code = $conn->real_escape_string($_POST["zip_code"]);
        $country = $conn->real_escape_string($_POST["country"]);
        $address = "$address_line1, $address_line2, $city, $state, $zip_code, $country";

        $sql = "UPDATE dealer 
                SET dealer_name='$dealer_name', contact_info='$contact_info', address='$address'
                WHERE dealer_id='$dealer_id'";

        if ($conn->query($sql) === TRUE) {
            echo json_encode(["success" => true, "message" => "Dealer updated successfully!"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $conn->error]);
        }
    } elseif ($_POST["action"] === "get") {
        $search = isset($_POST["search"]) ? $conn->real_escape_string($_POST["search"]) : "";
        $sort = isset($_POST["sort"]) ? $conn->real_escape_string($_POST["sort"]) : "newest";

        $whereClause = "";
        if (!empty($search)) {
            $whereClause = "WHERE dealer_name LIKE '%$search%'";
        }
        $orderClause = "";
        switch ($sort) {
            case "newest":
                $orderClause = "ORDER BY dealer_id DESC";
                break;
            case "oldest":
                $orderClause = "ORDER BY dealer_id ASC";
                break;
            case "alphabet":
                $orderClause = "ORDER BY dealer_name ASC";
                break;
            default:
                $orderClause = "ORDER BY dealer_id DESC";
        }
        $sql = "SELECT * FROM dealer $whereClause $orderClause";
        $result = $conn->query($sql);

        $dealers = [];
        while ($row = $result->fetch_assoc()) {
            $dealers[] = $row;
        }
        echo json_encode($dealers);
    } elseif ($_POST["action"] === "delete") {
        $dealer_id = $conn->real_escape_string($_POST["dealer_id"]);

        $sql = "DELETE FROM dealer WHERE dealer_id='$dealer_id'";

        if ($conn->query($sql) === TRUE) {
            echo json_encode(["success" => true, "message" => "Dealer deleted successfully!"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $conn->error]);
        }
    } elseif ($_POST["action"] === "generateID") {
        // Generate sequential ID with prefix DLR-
        $prefix = "DLR-";
        // Get the latest dealer ID from database
        $result = $conn->query("SELECT dealer_id FROM dealer WHERE dealer_id LIKE 'DLR-%' ORDER BY CAST(SUBSTRING(dealer_id, 5) AS UNSIGNED) DESC LIMIT 1");
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $last_id = $row['dealer_id'];
            // Extract the numeric part and increment
            $last_num = intval(substr($last_id, 4));
            $new_num = $last_num + 1;
        } else {
            // If no existing IDs, start with 1
            $new_num = 1;
        }
        // Format with leading zeros (e.g., DLR-00001)
        $formatted_num = str_pad($new_num, 5, '0', STR_PAD_LEFT);
        $dealer_id = $prefix . $formatted_num;

        echo json_encode(["dealer_id" => $dealer_id]);
    }
    $conn->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dealer Management</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <link rel="stylesheet" href="adddealer.css">
    <style>
        /* Modern Filter Container with smaller width */
        .filter-container {
            background: linear-gradient(to right, #f9f4fc, #f5eef9);
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(155, 72, 191, 0.15);
            border: 1px solid rgba(155, 72, 191, 0.2);
            position: relative;
            overflow: hidden;
            max-width: 100%;
            /* Limiting the max width */
            margin-left: auto;
            margin-right: auto;
        }
        .filter-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: #9b48bf;
        }
        /* Search Container - reduced width */
        .search-container {
            position: relative;
            width: 60%;
            /* Reduced from 100% */
            margin: 0 auto;
        }
        .search-input-wrapper {
            display: flex;
            position: relative;
        }
        .search-input-wrapper .form-control {
            border: 2px solid #9b48bf;
            border-radius: 50px;
            padding: 10px 18px 10px 40px;
            font-size: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(155, 72, 191, 0.1);
            height: 45px;
        }
        .search-input-wrapper .form-control:focus {
            box-shadow: 0 0 0 4px rgba(155, 72, 191, 0.2);
            outline: none;
        }
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9b48bf;
            font-size: 16px;
            z-index: 10;
        }
        .sort-container {
            position: relative;
            width: 60%;
            margin: 0 auto;
        }
        .custom-select {
            appearance: none;
            border: 2px solid #9b48bf;
            border-radius: 50px;
            padding: 10px 35px 10px 15px;
            /* Reduced padding */
            width: 100%;
            background-color: white;
            font-size: 14px;
            /* Smaller font */
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(155, 72, 191, 0.1);
            height: 45px;
            /* Fixed height */
        }
        .custom-select:focus {
            box-shadow: 0 0 0 4px rgba(155, 72, 191, 0.2);
            outline: none;
        }
        .sort-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9b48bf;
            pointer-events: none;
        }
        .filter-label {
            display: block;
            margin-bottom: 6px;
            /* Reduced margin */
            color: #9b48bf;
            font-weight: 600;
            font-size: 13px;
            /* Smaller font */
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: center;
            /* Center align labels */
        }
        #dealerCount {
            background-color: rgba(155, 72, 191, 0.1);
            padding: 6px 12px;
            /* Reduced padding */
            border-radius: 50px;
            font-style: normal;
            color: #9b48bf;
            font-size: 0.85rem;
            /* Smaller font */
            font-weight: 500;
            display: inline-block;
            margin-top: 12px;
        }
        /* Responsive design with smaller widths */
        @media (max-width: 768px) {
            .filter-container {
                padding: 20px;
            }
            .filter-container .row>div {
                margin-bottom: 15px;
            }
            .filter-container .row>div:last-child {
                margin-bottom: 0;
            } }
        .clear-search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9b48bf;
            font-size: 18px;
            cursor: pointer;
            font-weight: bold;
            display: none;
            /* Hidden by default */
            z-index: 10;
            width: 20px;
            height: 20px;
            text-align: center;
            line-height: 18px;
            border-radius: 50%;
        }
        .clear-search-icon:hover {
            background-color: rgba(155, 72, 191, 0.1);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="page-title">Dealer Management</h1>
        <button class="btn btn-primary mb-3" data-toggle="modal" data-target="#addDealerModal">Add Dealer</button>
        <div class="filter-container">
            <div class="row align-items-end">
                <div class="col-lg-7 col-md-6">
                    <div class="search-container">
                        <label for="searchInput" class="filter-label">Find Dealers</label>
                        <div class="search-input-wrapper">
                            <span class="search-icon">🔍</span>
                            <input type="text" id="searchInput" class="form-control"
                                placeholder="Search by dealer name..." autocomplete="off">
                            <span id="clearSearchBtn" class="clear-search-icon" style="display: none;">×</span>
                        </div></div></div>
                <div class="col-lg-5 col-md-6">
                    <div class="sort-container">
                        <label for="sortSelect" class="filter-label">Sort Results By</label>
                        <div class="position-relative">
                            <select id="sortSelect" class="custom-select">
                                <option value="newest">Newest First</option>
                                <option value="oldest">Oldest First</option>
                                <option value="alphabet">A-Z by Name</option>
                            </select>
                            <span class="sort-icon">⌄</span>
                        </div></div></div></div>
            <div id="dealerCount" class="mt-3"></div></div>
        <!-- Dealer List -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="thead-dark">
                    <tr>
                        <th>Dealer ID</th>
                        <th>Dealer Name</th>
                        <th>Contact Info</th>
                        <th>Address</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="dealerList">
                    <!-- Dealers will be loaded here -->
                </tbody>
            </table>
        </div></div>
    <!-- Add Dealer Modal -->
    <div class="modal fade" id="addDealerModal" tabindex="-1" role="dialog" aria-labelledby="addDealerModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addDealerModalLabel">Add Dealer</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button> </div>
                <form id="dealerForm">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="dealer_id">Dealer ID</label>
                            <input type="text" class="form-control" id="dealer_id" name="dealer_id" required disabled>
                        </div>
                        <div class="form-group">
                            <label for="dealer_name">Dealer Name</label>
                            <input type="text" class="form-control" id="dealer_name" name="dealer_name" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_info">Contact Info</label>
                            <input type="text" class="form-control" id="contact_info" name="contact_info" required>
                        </div>
                        <div class="form-group">
                            <label for="address_line1">Address Line 1</label>
                            <input type="text" class="form-control" id="address_line1" name="address_line1" required>
                        </div>
                        <div class="form-group">
                            <label for="address_line2">Address Line 2</label>
                            <input type="text" class="form-control" id="address_line2" name="address_line2">
                        </div>
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" class="form-control" id="city" name="city" required>
                        </div>
                        <div class="form-group">
                            <label for="state">State</label>
                            <input type="text" class="form-control" id="state" name="state" required>
                        </div>
                        <div class="form-group">
                            <label for="zip_code">ZIP Code</label>
                            <input type="text" class="form-control" id="zip_code" name="zip_code" required>
                        </div>
                        <div class="form-group">
                            <label for="country">Country</label>
                            <input type="text" class="form-control" id="country" name="country" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Dealer</button>
                    </div> </form></div></div> </div>
    <script>
        let typingTimer;
        const doneTypingInterval = 300; // ms
        function loadDealers() {
            const searchTerm = $("#searchInput").val().trim();
            const sortOrder = $("#sortSelect").val();

            $.post("adddealer.php", {
                action: "get",
                search: searchTerm,
                sort: sortOrder
            }, function (data) {
                const dealers = JSON.parse(data);
                let rows = "";
                if (dealers.length === 0) {
                    rows = `<tr><td colspan="5" class="text-center">No dealers found. Try a different search term.</td></tr>`;
                    $("#dealerCount").text("No dealers found");
                } else {
                    dealers.forEach((dealer) => {
                        rows += `
                    <tr>
                        <td>${dealer.dealer_id}</td>
                        <td>${dealer.dealer_name}</td>
                        <td>${dealer.contact_info}</td>
                        <td>${dealer.address}</td>
                        <td>
                           <div class="action-buttons">                                 
                            <button class="btn btn-warning btn-sm edit-btn" data-id="${dealer.dealer_id}" 
                                data-name="${dealer.dealer_name}" data-contact="${dealer.contact_info}"                                      
                                data-address1="${dealer.address.split(", ")[0]}"                                      
                                data-address2="${dealer.address.split(", ")[1]}"                                      
                                data-city="${dealer.address.split(", ")[2]}"                                      
                                data-state="${dealer.address.split(", ")[3]}"                                      
                                data-zip="${dealer.address.split(", ")[4]}"                                      
                                data-country="${dealer.address.split(", ")[5]}">                                     
                                Edit                                 
                            </button>                                 
                            <button class="btn btn-danger btn-sm delete-btn" data-id="${dealer.dealer_id}">                                     
                                Delete                                  
                            </button>                             
                            </div>
                        </td>
                    </tr>`;
                    });
                    const plural = dealers.length === 1 ? "dealer" : "dealers";
                    $("#dealerCount").text(`Showing ${dealers.length} ${plural}${searchTerm ? ' for "' + searchTerm + '"' : ''}`);
                }
                $("#dealerList").html(rows);
            });}
        // Real-time search with debounce
        $("#searchInput").on("keyup", function () {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(loadDealers, doneTypingInterval);
        });
        $("#searchInput").on("keydown", function () {
            clearTimeout(typingTimer);
        });
        // Clear search button click event
        $("#clearSearch").on("click", function () {
            $("#searchInput").val("");
            loadDealers();
        });
        // Sort select change event
        $("#sortSelect").on("change", function () {
            const selectedSort = $(this).val();
            localStorage.setItem("dealerSortPreference", selectedSort);
            loadDealers();
        });
        $(document).ready(function () {
            const savedSort = localStorage.getItem("dealerSortPreference");
            if (savedSort) {
                $("#sortSelect").val(savedSort);
            }
            loadDealers();
        });
        $("#addDealerModal").on("show.bs.modal", function () {
            if ($("#dealerForm").data("action") !== "edit") {
                // Only generate new ID when adding, not editing
                generateDealerId();
                $("#dealerForm button[type='submit']").text("Add Dealer");
            } else {
                $("#dealerForm button[type='submit']").text("Update Dealer");
            }
        });
        // Function to generate dealer ID
        function generateDealerId() {
            $.post("adddealer.php", { action: "generateID" }, function (response) {
                const result = JSON.parse(response);
                $("#dealer_id").val(result.dealer_id);
            });
        }
        // Add/Edit dealer
        $("#dealerForm").on("submit", function (e) {
            e.preventDefault();
            const action = $("#dealerForm").data("action") || "add"; // Default action to "add"
            // Create a copy of the form data to enable the disabled field
            const formData = $(this).serialize() + `&action=${action}`;
            // Manually add the dealer_id since disabled fields aren't included in serialize
            const dealerId = $("#dealer_id").val();

            $.post("adddealer.php", formData + `&dealer_id=${dealerId}`, function (response) {
                const result = JSON.parse(response);
                alert(result.message);
                if (result.success) {
                    $("#addDealerModal").modal("hide");
                    loadDealers();
                }});});
        // Handle Edit Button Click
        $(document).on("click", ".edit-btn", function () {
            const dealer = $(this).data();
            $("#dealer_id").val(dealer.id).prop("disabled", true);
            $("#dealer_name").val(dealer.name);
            $("#contact_info").val(dealer.contact);
            $("#address_line1").val(dealer.address1);
            $("#address_line2").val(dealer.address2);
            $("#city").val(dealer.city);
            $("#state").val(dealer.state);
            $("#zip_code").val(dealer.zip);
            $("#country").val(dealer.country);

            $("#addDealerModalLabel").text("Edit Dealer");
            $("#dealerForm").data("action", "edit");
            $("#addDealerModal").modal("show");
        });
        // Handle Delete Button Click
        $(document).on("click", ".delete-btn", function () {
            const dealer_id = $(this).data("id");
            if (confirm("Are you sure you want to delete this dealer?")) {
                $.post("adddealer.php", { action: "delete", dealer_id: dealer_id }, function (response) {
                    const result = JSON.parse(response);
                    alert(result.message);
                    if (result.success) {
                        loadDealers();
                    } });  } });
        // Reset Modal on Close
        $("#addDealerModal").on("hidden.bs.modal", function () {
            $("#dealerForm")[0].reset();
            $("#dealer_id").prop("disabled", true);  // Keep it disabled but will generate new ID on next open
            $("#addDealerModalLabel").text("Add Dealer");
            $("#dealerForm").data("action", "add");
        });
        // Initial load
        loadDealers();
        // Add animation class when search is active
        $("#searchInput").on("focus", function () {
            $(".search-container").addClass("searching");
        }).on("blur", function () {
            if ($(this).val() === "") {
                $(".search-container").removeClass("searching");
            } });

        // Change the dealer count appearance based on results
        function updateDealerCountStyle(count) {
            const dealerCount = $("#dealerCount");
            if (count === 0) {
                dealerCount.css({
                    "background-color": "rgba(220, 53, 69, 0.1)",
                    "color": "#dc3545"
                });
            } else {
                dealerCount.css({
                    "background-color": "rgba(155, 72, 191, 0.1)",
                    "color": "#9b48bf"
                });}  }
        // Modify your existing loadDealers function
        const originalLoadDealers = loadDealers;
        loadDealers = function () {
            originalLoadDealers();
            // This will run after the original loadDealers
            setTimeout(() => {
                const dealerCount = $("#dealerList tr").length;
                updateDealerCountStyle(dealerCount);
            }, 300); };
        // Save sort preference when changed
        $("#sortSelect").on("change", function () {
            const selectedSort = $(this).val();
            localStorage.setItem("dealerSortPreference", selectedSort);
            loadDealers();
        });
        // When page loads, check for saved sort preference
        $(document).ready(function () {
            const savedSort = localStorage.getItem("dealerSortPreference");
            if (savedSort) {
                $("#sortSelect").val(savedSort);
            }
            loadDealers(); });
        // Show/hide clear button based on input content
        $("#searchInput").on("input", function () {
            if ($(this).val().length > 0) {
                $("#clearSearchBtn").show();
            } else {
                $("#clearSearchBtn").hide();
            }});
        // Clear search when x is clicked
        $("#clearSearchBtn").on("click", function () {
            $("#searchInput").val("");
            $(this).hide();
            loadDealers();});
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>