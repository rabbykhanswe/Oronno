<?php
$page_title = 'Add/Edit Product';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

$message = '';
$message_type = 'info';
$edit_id = null;
$product = [
    'name' => '',
    'description' => '',
    'price' => '',
    'offer_price' => '',
    'quantity' => '',
    'category' => '',
    'image_url' => '',
    'care_suggestion' => '',
    'plant_info' => ''
];
$existing_images = []; // To store additional images for editing
$existing_categories = []; // To store existing categories for datalist

// --- Fetch existing categories ---
$cat_result = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $existing_categories[] = $row['category'];
    }
}


// --- Handle Deletion of an existing image ---
if (isset($_GET['delete_image']) && isset($_GET['product_id'])) {
    $image_id_to_delete = intval($_GET['delete_image']);
    $product_id_for_redirect = intval($_GET['product_id']);

    // Get image URL to delete file
    $stmt_get_img = $conn->prepare("SELECT image_url FROM product_images WHERE id = ? AND product_id = ?");
    $stmt_get_img->bind_param("ii", $image_id_to_delete, $product_id_for_redirect);
    $stmt_get_img->execute();
    $result_img = $stmt_get_img->get_result();
    if ($img_row = $result_img->fetch_assoc()) {
        $image_file_to_delete = '../' . $img_row['image_url']; // Path relative to admin folder

        // Delete from DB
        $stmt_delete_img = $conn->prepare("DELETE FROM product_images WHERE id = ?");
        $stmt_delete_img->bind_param("i", $image_id_to_delete);
        if ($stmt_delete_img->execute()) {
            // Delete file if DB deletion successful
            if (file_exists($image_file_to_delete)) {
                unlink($image_file_to_delete);
            }
            $_SESSION['form_message'] = "Image deleted successfully.";
            $_SESSION['form_message_type'] = 'success';
        } else {
            $_SESSION['form_message'] = "Error deleting image from database.";
            $_SESSION['form_message_type'] = 'error';
        }
        $stmt_delete_img->close();
    } else {
        $_SESSION['form_message'] = "Image not found or does not belong to this product.";
        $_SESSION['form_message_type'] = 'error';
    }
    $stmt_get_img->close();

    // Redirect back to the edit form for the same product
    header("Location: product_form.php?edit=" . $product_id_for_redirect);
    exit();
}


// --- Check if this is an EDIT request ---
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $page_title = 'Edit Product';

    // Fetch main product data
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();

        // Fetch additional images
        $stmt_images = $conn->prepare("SELECT id, image_url FROM product_images WHERE product_id = ? ORDER BY id");
        $stmt_images->bind_param("i", $edit_id);
        $stmt_images->execute();
        $result_images = $stmt_images->get_result();
        $existing_images = $result_images->fetch_all(MYSQLI_ASSOC);
        $stmt_images->close();

    } else {
        $message = "Product not found.";
        $message_type = 'error';
        $edit_id = null; // Reset to "add new" mode
    }
    $stmt->close();
}

// Display messages passed via session (e.g., after image deletion or save)
if (isset($_SESSION['form_message'])) {
    $message = $_SESSION['form_message'];
    $message_type = $_SESSION['form_message_type'];
    unset($_SESSION['form_message'], $_SESSION['form_message_type']);
}

// --- Check if form is SUBMITTED ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Get data from POST
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $offer_price = !empty($_POST['offer_price']) ? $_POST['offer_price'] : null;
    $quantity = intval($_POST['quantity']);
    $category = trim($_POST['category']); // Still get the value from the input
    $care_suggestion = trim($_POST['care_suggestion']);
    $plant_info = trim($_POST['plant_info']);
    $edit_id = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : null;
    $existing_primary_image = $_POST['existing_image_url']; // Primary image
    $primary_image_path = $existing_primary_image; // Default to existing if not changed

    $uploaded_image_paths = []; // To store paths of newly uploaded images

    // --- 2. Handle Multiple Image Upload ---
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $target_dir = "../uploads/"; // Go UP one level to the 'uploads' folder
        // Ensure the target directory exists and is writable
        if (!is_dir($target_dir)) {
            if (!mkdir($target_dir, 0755, true)) {
                 $message = "Error: Failed to create upload directory.";
                 $message_type = 'error';
            }
        }
        // Check writability only if directory exists or was just created
        if (is_dir($target_dir) && !is_writable($target_dir)) {
            $message = "Error: The main upload directory ('../uploads/') is not writable.";
            $message_type = 'error';
        } elseif ($message_type !== 'error') { // Proceed only if no directory error
            $image_count = count($_FILES['images']['name']);

            for ($i = 0; $i < $image_count; $i++) {
                if ($_FILES['images']['error'][$i] == 0) {
                    $filename = basename(time() . "_" . $i . "_" . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $_FILES["images"]["name"][$i])); // Sanitize filename
                    $target_file = $target_dir . $filename;
                    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

                    if (!in_array($imageFileType, $allowed_types)) {
                        $message = "Error: File '" . htmlspecialchars($_FILES["images"]["name"][$i]) . "' is not an allowed image type (JPG, JPEG, PNG, GIF).";
                        $message_type = 'error';
                        break; // Stop processing further files on error
                    } elseif ($_FILES["images"]["size"][$i] > 5000000) { // 5MB limit per image
                         $message = "Error: File '" . htmlspecialchars($_FILES["images"]["name"][$i]) . "' is too large (max 5MB).";
                         $message_type = 'error';
                         break;
                    } else {
                        if (move_uploaded_file($_FILES["images"]["tmp_name"][$i], $target_file)) {
                            $uploaded_image_paths[] = "uploads/" . $filename; // Store relative path
                        } else {
                             $upload_error_code = $_FILES['images']['error'][$i];
                             $message = "Error uploading file '" . htmlspecialchars($_FILES["images"]["name"][$i]) . "'. Check folder permissions or PHP settings. Error code: $upload_error_code";
                             $message_type = 'error';
                             break;
                        }
                    }
                } elseif ($_FILES['images']['error'][$i] != UPLOAD_ERR_NO_FILE) {
                     $upload_error_code = $_FILES['images']['error'][$i];
                     $message = "Error occurred during upload of file '" . htmlspecialchars($_FILES["images"]["name"][$i]) . "'. Error code: $upload_error_code";
                     $message_type = 'error';
                    break;
                }
            } // end for loop

            // If new images were uploaded successfully, set the first one as primary
            if (!empty($uploaded_image_paths) && $message_type !== 'error') {
                $primary_image_path = $uploaded_image_paths[0];
                 // If updating and a new primary image is set, delete the old primary image file
                if ($edit_id && !empty($existing_primary_image) && $existing_primary_image != 'Images/placeholder.png' && $existing_primary_image != $primary_image_path && file_exists('../' . $existing_primary_image)) {
                     unlink('../' . $existing_primary_image);
                }
            }
        } // end check if upload dir is writable
    } // end image upload handling


    // --- 3. Process database query IF no error so far ---
    if ($message_type !== 'error') {
        $conn->begin_transaction(); // Start transaction
        try {
            if ($edit_id) {
                // This is an UPDATE
                $sql = "UPDATE products SET
                            name = ?,
                            description = ?,
                            price = ?,
                            offer_price = ?,
                            quantity = ?,
                            category = ?,
                            image_url = ?,
                            care_suggestion = ?,
                            plant_info = ?
                        WHERE id = ?";
                $stmt = $conn->prepare($sql);
                // Correct type string: ssd dissssi (10 params)
                $stmt->bind_param("ssddissssi",
                    $name, $description, $price, $offer_price, $quantity, $category,
                    $primary_image_path, $care_suggestion, $plant_info, $edit_id
                );
                $product_id = $edit_id; // Use existing ID
                $action = 'updated';

            } else {
                // No edit_id, so this is an INSERT
                 if (empty($primary_image_path)) {
                    $primary_image_path = 'Images/placeholder.png';
                 }
                $sql = "INSERT INTO products (name, description, price, offer_price, quantity, category, image_url, care_suggestion, plant_info)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                 // Correct type string: ssd dissss (9 params)
                $stmt->bind_param("ssddissss",
                    $name, $description, $price, $offer_price, $quantity, $category,
                    $primary_image_path, $care_suggestion, $plant_info
                );
                $action = 'added';
            }

            // Execute INSERT or UPDATE for the main product
            if (!$stmt->execute()) {
                 throw new Exception("Error saving product details: " . $stmt->error);
            }
            if ($action == 'added') {
                $product_id = $stmt->insert_id; // Get the ID of the newly inserted product
            }
            $stmt->close();

            // Insert new additional images into product_images table
            if (!empty($uploaded_image_paths)) {
                $sql_img = "INSERT INTO product_images (product_id, image_url) VALUES (?, ?)";
                $stmt_img = $conn->prepare($sql_img);
                foreach ($uploaded_image_paths as $img_path) {
                    $stmt_img->bind_param("is", $product_id, $img_path);
                    if (!$stmt_img->execute()) {
                         error_log("Error saving image path '$img_path': " . $stmt_img->error);
                         throw new Exception("Error saving image path '$img_path': " . $stmt_img->error);
                    }
                }
                $stmt_img->close();
            }

            // If we reached here without errors, commit the transaction
            $conn->commit();

            // Set session message for redirect
            $_SESSION['form_message'] = "Product $action successfully.";
            $_SESSION['form_message_type'] = 'success';

            // Redirect back to the edit page after saving
            header("Location: product_form.php?edit=" . $product_id);
            exit();

        } catch (Exception $e) {
            $conn->rollback(); // Rollback changes on error
            $message = "Database error: " . $e->getMessage();
            $message_type = 'error';
            // If upload happened but DB failed, try to delete uploaded files
            foreach ($uploaded_image_paths as $failed_path) {
                if (file_exists('../' . $failed_path)) {
                    unlink('../' . $failed_path);
                }
            }
        }
    } // end database processing
} // end form submission check

// Fetch again if redirected after save OR if it's an initial edit request
// Use session message if available from redirect
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
     // Check session message first, only fetch if not already fetched this request
    if (isset($_SESSION['form_message']) && (!isset($product) || $product['id'] != $edit_id) ) {
         $message = $_SESSION['form_message'];
         $message_type = $_SESSION['form_message_type'];
         unset($_SESSION['form_message'], $_SESSION['form_message_type']);
    }
    
    // Fetch product data if we don't have it or if the ID changed
    if (!isset($product) || !is_array($product) || !isset($product['id']) || $product['id'] != $edit_id) { 
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $edit_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $product = $result->fetch_assoc();
            // Fetch additional images again
            $stmt_images = $conn->prepare("SELECT id, image_url FROM product_images WHERE product_id = ? ORDER BY id");
            $stmt_images->bind_param("i", $edit_id);
            $stmt_images->execute();
            $result_images = $stmt_images->get_result();
            $existing_images = $result_images->fetch_all(MYSQLI_ASSOC);
            $stmt_images->close();
        } else {
             // If product not found even on refetch, set error and nullify edit_id
             if (empty($message)) { // Don't overwrite existing error
                 $message = "Product not found."; $message_type = 'error'; 
             }
             $edit_id = null;
             $product = [ /* Reset product array */
                'name' => '', 'description' => '', 'price' => '', 'offer_price' => '',
                'quantity' => '', 'category' => '', 'image_url' => '',
                'care_suggestion' => '', 'plant_info' => ''
            ];
            $existing_images = [];
        }
        $stmt->close();
    }
}


?>

<div class="admin-form-container">
    <h1><?php echo $page_title; ?></h1>

    <?php if ($message): ?>
    <div class="admin-form-message <?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <form action="product_form.php<?php echo $edit_id ? '?edit=' . $edit_id : ''; ?>" method="POST" enctype="multipart/form-data">

        <!-- Hidden fields -->
        <?php if ($edit_id): ?>
            <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">
        <?php endif; ?>
        <input type="hidden" name="existing_image_url" value="<?php echo htmlspecialchars($product['image_url'] ?? ''); ?>">

        <div class="admin-form-group">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required>
        </div>

        <div class="admin-form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="5" required><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label for="price">Price (৳)</label>
                <input type="number" step="0.01" id="price" name="price" value="<?php echo htmlspecialchars($product['price'] ?? ''); ?>" required>
            </div>

            <div class="admin-form-group">
                <label for="offer_price">Offer Price (৳) (Optional)</label>
                <input type="number" step="0.01" id="offer_price" name="offer_price" value="<?php echo htmlspecialchars($product['offer_price'] ?? ''); ?>">
            </div>

            <div class="admin-form-group">
                <label for="quantity">Stock Quantity</label>
                <input type="number" id="quantity" name="quantity" value="<?php echo htmlspecialchars($product['quantity'] ?? ''); ?>" required>
            </div>

            <!-- ******************* THIS IS THE FIX ******************* -->
            <!-- Changed to input with datalist -->
            <!-- ******************************************************* -->
            <div class="admin-form-group">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" list="category-list" value="<?php echo htmlspecialchars($product['category'] ?? ''); ?>" placeholder="Select or type new category">
                <datalist id="category-list">
                    <?php foreach ($existing_categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>
            <!-- ******************************************************* -->

        </div>

        <div class="admin-form-group">
            <label for="care_suggestion">Plant Care Suggestions</label>
            <textarea id="care_suggestion" name="care_suggestion" rows="3"><?php echo htmlspecialchars($product['care_suggestion'] ?? ''); ?></textarea>
        </div>

        <div class="admin-form-group">
            <label for="plant_info">Additional Plant Info</label>
            <textarea id="plant_info" name="plant_info" rows="3"><?php echo htmlspecialchars($product['plant_info'] ?? ''); ?></textarea>
        </div>

        <div class="admin-form-group">
            <label for="images">Product Images</label>
            <input type="file" id="images" name="images[]" accept="image/*" multiple>
            <?php if (!empty($product['image_url']) && $product['image_url'] != 'Images/placeholder.png'): ?>
                <p style="font-size: 0.9em; margin-top: 5px;">
                    Current primary image: <?php echo htmlspecialchars(basename($product['image_url'])); ?>
                </p>
            <?php elseif ($edit_id): ?>
                 <p style="font-size: 0.9em; margin-top: 5px;">No primary image set (will use placeholder).</p>
            <?php endif; ?>
             <small>You can upload multiple images. The first image uploaded will become the primary image.</small>
        </div>

        <!-- Section to manage existing additional images (only shows when editing) -->
        <?php if ($edit_id && !empty($existing_images)): ?>
        <div class="admin-form-group existing-images-section">
            <label>Manage Existing Images</label>
            <div class="existing-images-grid">
                <?php foreach ($existing_images as $img): ?>
                    <div class="existing-image-item">
                        <img src="../<?php echo htmlspecialchars($img['image_url']); ?>" alt="Existing Image">
                        <a href="product_form.php?delete_image=<?php echo $img['id']; ?>&product_id=<?php echo $edit_id; ?>"
                           class="delete-image-btn"
                           onclick="return confirm('Are you sure you want to delete this image? This cannot be undone.');">
                           &times; Delete
                        </a>
                        <!-- Add logic here if you want to set one as primary -->
                    </div>
                <?php endforeach; ?>
            </div>
             <small>Note: Deleting an image here removes it permanently.</small>
        </div>
        <?php endif; ?>


        <button type="submit" class="admin-btn-primary">
            <?php echo $edit_id ? 'Update Product' : 'Add Product'; ?>
        </button>
         <?php if ($edit_id): ?>
             <a href="products.php" class="admin-btn-secondary" style="margin-left: 10px;">Done</a>
         <?php endif; ?>
    </form>
</div>

<?php include 'admin_footer.php'; ?>

