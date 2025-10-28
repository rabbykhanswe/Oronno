<?php
include 'db_connect.php'; // This already starts the session

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$message_type = 'info';

// --- Add to Cart Logic ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id_to_add = intval($_POST['product_id']);
    $quantity_to_add = intval($_POST['quantity_selected']);
    $product_name = $_POST['name'];
    $product_price = floatval($_POST['price']);
    $product_image = $_POST['image']; // This should be the primary image

    // Validate quantity
    if ($quantity_to_add > 0) {
        $stmt_stock = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt_stock->bind_param("i", $product_id_to_add);
        $stmt_stock->execute();
        $result_stock = $stmt_stock->get_result();
        $product_stock = $result_stock->fetch_assoc();

        $current_cart_quantity = isset($_SESSION['cart'][$product_id_to_add]['quantity']) ? $_SESSION['cart'][$product_id_to_add]['quantity'] : 0;
        $requested_total_quantity = $current_cart_quantity + $quantity_to_add;

        if ($product_stock && $requested_total_quantity <= $product_stock['quantity']) {
            if (isset($_SESSION['cart'][$product_id_to_add])) {
                $_SESSION['cart'][$product_id_to_add]['quantity'] += $quantity_to_add;
            } else {
                $_SESSION['cart'][$product_id_to_add] = [
                    'name' => $product_name,
                    'price' => $product_price,
                    'quantity' => $quantity_to_add,
                    'image' => $product_image // Store primary image in cart
                ];
            }
            $message = htmlspecialchars($product_name) . " added to cart successfully!";
            $message_type = 'success';
        } else {
             $available_stock = $product_stock ? $product_stock['quantity'] - $current_cart_quantity : 0;
             if ($available_stock < 0) $available_stock = 0;
             $message = "Sorry, only " . $available_stock . " more item(s) available in stock.";
             $message_type = 'error';
        }
        $stmt_stock->close();
    } else {
        $message = "Invalid quantity selected.";
        $message_type = 'error';
    }
}

// Redirect logic if product_id is missing (needs refinement)
if ($product_id == 0 && !(isset($_POST['add_to_cart']))) {
    header("Location: order_now.php"); exit();
} elseif ($product_id == 0 && isset($_POST['add_to_cart'])) {
    if ($message_type == 'error') { header("Location: order_now.php"); exit(); }
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    if ($product_id == 0) { header("Location: order_now.php"); exit(); }
}


// --- Handle Review Submission (with image) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $message = "You must be logged in to leave a review.";
        $message_type = 'error';
    } else {
        $user_id = $_SESSION['user_id'];
        $rating = intval($_POST['rating']);
        $comment = trim($_POST['comment']);
        $review_image_url = null;

        // --- Image Upload Handling ---
        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] == 0) {
            $target_dir = "uploads/reviews/";
            // Ensure the target directory exists and is writable
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true); // Create directory if it doesn't exist
            }
            if (!is_writable($target_dir)) {
                 $message = "Error: The upload directory is not writable.";
                 $message_type = 'error';
            } else {
                $filename = uniqid('review_', true) . '_' . basename($_FILES["review_image"]["name"]);
                $target_file = $target_dir . $filename;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];

                $check = getimagesize($_FILES["review_image"]["tmp_name"]);
                if($check === false) { $message = "File is not an image."; $message_type = 'error'; }
                elseif ($_FILES["review_image"]["size"] > 5000000) { $message = "Sorry, your file is too large (max 5MB)."; $message_type = 'error'; }
                elseif (!in_array($imageFileType, $allowed_types)) { $message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed."; $message_type = 'error'; }
                else {
                    if (move_uploaded_file($_FILES["review_image"]["tmp_name"], $target_file)) {
                        $review_image_url = $target_file;
                    } else { 
                        // Provide more specific error info if possible
                        $upload_error_code = $_FILES['review_image']['error'];
                        $message = "Sorry, there was an error uploading your file. Error code: $upload_error_code"; 
                        $message_type = 'error'; 
                    }
                }
            }
        } elseif (isset($_FILES['review_image']) && $_FILES['review_image']['error'] != UPLOAD_ERR_NO_FILE) {
             // Handle other specific upload errors
             $upload_error_code = $_FILES['review_image']['error'];
             $message = "An error occurred during file upload. Error code: $upload_error_code";
             $message_type = 'error';
        }


        // --- Insert Review into DB ---
        if ($message_type !== 'error') {
            if ($rating < 1 || $rating > 5) { $message = "Please select a valid rating (1-5 stars)."; $message_type = 'error'; }
            else if (empty($comment)) { $message = "Please write a comment for your review."; $message_type = 'error'; }
            else {
                $sql_insert_review = "INSERT INTO reviews (product_id, user_id, rating, comment, image_url) VALUES (?, ?, ?, ?, ?)";
                $stmt_insert = $conn->prepare($sql_insert_review);
                $stmt_insert->bind_param("iiiss", $product_id, $user_id, $rating, $comment, $review_image_url);
                if ($stmt_insert->execute()) { $message = "Thank you! Your review has been submitted for approval."; $message_type = 'success'; }
                else {
                    $message = "Error submitting review: " . $conn->error; $message_type = 'error';
                    if ($review_image_url && file_exists($review_image_url)) { unlink($review_image_url); }
                }
                $stmt_insert->close();
            }
        }
    }
}


// --- Fetch Product Details ---
$sql_product = "SELECT id, name, description, price, offer_price, quantity, image_url, care_suggestion, plant_info, category
                FROM products
                WHERE id = ?";
$stmt_product = $conn->prepare($sql_product);
$stmt_product->bind_param("i", $product_id);
$stmt_product->execute();
$result_product = $stmt_product->get_result();
if ($result_product->num_rows == 0) { header("Location: order_now.php"); exit(); }
$product = $result_product->fetch_assoc();
$stmt_product->close();

// --- Fetch ALL Product Images (NEW) ---
$sql_images = "SELECT image_url FROM product_images WHERE product_id = ? ORDER BY id";
$stmt_images = $conn->prepare($sql_images);
$stmt_images->bind_param("i", $product_id);
$stmt_images->execute();
$result_images = $stmt_images->get_result();
$product_images = $result_images->fetch_all(MYSQLI_ASSOC);
$stmt_images->close();


// --- Fetch Approved Reviews ---
$sql_reviews = "SELECT r.rating, r.comment, r.created_at, r.image_url, u.username
                FROM reviews r
                JOIN users u ON r.user_id = u.id
                WHERE r.product_id = ? AND r.is_approved = 1
                ORDER BY r.created_at DESC";
$stmt_reviews = $conn->prepare($sql_reviews);
$stmt_reviews->bind_param("i", $product_id);
$stmt_reviews->execute();
$result_reviews = $stmt_reviews->get_result();
$stmt_reviews->close();


// Determine the correct price to use
$display_price = (!empty($product['offer_price']) && $product['offer_price'] > 0) ? $product['offer_price'] : $product['price'];
// Use the primary image from the main products table first
$primary_image_path = !empty($product['image_url']) ? $product['image_url'] : 'Images/placeholder.png'; 
// If the main one is empty BUT there are images in product_images, use the first of those
if ($primary_image_path == 'Images/placeholder.png' && !empty($product_images)) {
    $primary_image_path = $product_images[0]['image_url'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($product['name']); ?> - Oronno Plants</title>
<link rel="stylesheet" href="style.css">
<link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<main class="container">

    <!-- Display Add to Cart / Review Message -->
    <?php if ($message): ?>
    <div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <div class="product-page">

        <!-- IMAGES -->
        <div class="product-images">
            <!-- Main Image Display -->
            <img src="<?php echo htmlspecialchars($primary_image_path); ?>" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                 class="main-img" id="mainImage">
            
            <!-- Thumbnails (NEW) -->
            <?php if (!empty($product_images)): ?>
            <div class="thumbnails">
                <?php foreach ($product_images as $img): ?>
                    <img src="<?php echo htmlspecialchars($img['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?> thumbnail" 
                         onclick="changeImage(this)">
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- INFO -->
        <div class="product-info">
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>

            <!-- Price Display -->
            <?php if (!empty($product['offer_price']) && $product['offer_price'] > 0): ?>
                <div class="price">
                    <span class="offer-price-lg">৳<?php echo number_format($product['offer_price'], 2); ?></span>
                    <span class="original-price-lg">৳<?php echo number_format($product['price'], 2); ?></span>
                </div>
            <?php else: ?>
                <div class="price">৳<?php echo number_format($product['price'], 2); ?></div>
            <?php endif; ?>

            <div class="stock"><?php echo ($product['quantity'] > 0) ? 'In Stock: ' . $product['quantity'] : 'Out of Stock'; ?></div>
            <div class="tags"><span><?php echo htmlspecialchars($product['category']); ?></span></div>

            <!-- WIDE DESCRIPTION -->
            <div class="description-wide">
                <?php echo nl2br(htmlspecialchars($product['description'])); ?>
            </div>

            <div class="details">
                <div class="detail-card"><h4>Plant Care</h4><p><?php echo htmlspecialchars($product['care_suggestion'] ?: 'Standard care'); ?></p></div>
                <div class="detail-card"><h4>Plant Info</h4><p><?php echo htmlspecialchars($product['plant_info'] ?: 'General plant'); ?></p></div>
            </div>

            <!-- Add to Cart Form -->
            <form action="product_detail.php?id=<?php echo $product_id; ?>" method="POST" class="quantity-add">
                <!-- Pass the PRIMARY image to the cart -->
                <input type="hidden" name="image" value="<?php echo htmlspecialchars($primary_image_path); ?>">
                
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                <input type="hidden" name="name" value="<?php echo htmlspecialchars($product['name']); ?>">
                <input type="hidden" name="price" value="<?php echo $display_price; ?>">

                <label for="quantity_selected" style="font-weight: 600;">Quantity:</label>
                <input type="number" id="quantity_selected" name="quantity_selected" min="1" max="<?php echo $product['quantity']; ?>" value="1" <?php echo ($product['quantity'] == 0) ? 'disabled' : ''; ?>>

                <button type="submit" name="add_to_cart" class="buy-now" <?php echo ($product['quantity'] == 0) ? 'disabled' : ''; ?>>
                     <i class="fas fa-cart-plus"></i> <?php echo ($product['quantity'] > 0) ? 'Add to Cart' : 'Out of Stock'; ?>
                </button>
            </form>

        </div>
    </div>

    <!-- REVIEWS -->
    <div class="reviews">
        <h3>Customer Reviews</h3>

         <!-- Review Form -->
        <div class="review-form">
            <?php if (isset($_SESSION['user_id'])): ?>
                <h4>Leave a Review</h4>
                <form action="product_detail.php?id=<?php echo $product_id; ?>" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="rating">Your Rating</label>
                        <select id="rating" name="rating" required>
                            <option value="">Select Rating</option>
                            <option value="5">★★★★★ (5 Stars)</option>
                            <option value="4">★★★★☆ (4 Stars)</option>
                            <option value="3">★★★☆☆ (3 Stars)</option>
                            <option value="2">★★☆☆☆ (2 Stars)</option>
                            <option value="1">★☆☆☆☆ (1 Star)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comment">Your Review</label>
                        <textarea id="comment" name="comment" placeholder="Write your review here..." rows="4" required></textarea>
                    </div>
                    <!-- New File Input -->
                    <div class="form-group">
                        <label for="review_image">Add a Photo (Optional)</label>
                        <input type="file" id="review_image" name="review_image" accept="image/jpeg, image/png, image/gif">
                        <small>Max file size: 5MB. Allowed types: JPG, PNG, GIF.</small>
                    </div>
                    <button type="submit" name="submit_review" class="auth-btn">Submit Review</button>
                </form>
            <?php else: ?>
                <div class="comment-login-prompt">
                    <p><a href="login.php?redirect=product_detail.php?id=<?php echo $product_id; ?>">Log in</a> to leave a review.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Existing Reviews List -->
         <div class="review-list">
             <?php if ($result_reviews && $result_reviews->num_rows > 0): ?>
                <?php while($review = $result_reviews->fetch_assoc()): ?>
                <div class="review-card">
                    <div class="review-card-header">
                        <div class="review-card-user">
                            <strong><?php echo htmlspecialchars($review['username']); ?></strong>
                            <span class="review-date"><?php echo date('F j, Y', strtotime($review['created_at'])); ?></span>
                        </div>
                        <div class="stars">
                            <?php echo str_repeat('★', $review['rating']); ?>
                            <?php echo str_repeat('☆', 5 - $review['rating']); ?>
                        </div>
                    </div>
                    <p class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                    
                    <!-- Display the review image if it exists -->
                    <?php if (!empty($review['image_url'])): ?>
                    <div class="review-image">
                        <img src="<?php echo htmlspecialchars($review['image_url']); ?>" alt="Review image" loading="lazy">
                    </div>
                    <?php endif; ?>

                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; margin-top: 20px;">No reviews yet for this product. Be the first!</p>
            <?php endif; ?>
         </div>

    </div>
</main>


<?php include 'footer.php'; ?>

<!-- Simple JavaScript to change the main image when a thumbnail is clicked -->
<script>
function changeImage(thumbnailElement) {
    document.getElementById('mainImage').src = thumbnailElement.src;
}
</script>

</body>
</html>

