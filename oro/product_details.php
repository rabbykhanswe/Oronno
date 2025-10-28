<?php
include 'db_connect.php';

// 1. Get Product ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // If no ID, redirect to the shop page
    header("Location: order_now.php");
    exit;
}
$product_id = (int)$_GET['id'];

// 2. Fetch the product from the database
$sql = "SELECT * FROM products WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    // If product not found, redirect
    echo "Product not found.";
    // You could redirect here as well
    // header("Location: order_now.php");
    exit;
}
$product = $result->fetch_assoc();
$stmt->close();

// (We will fetch reviews later when we build the review system)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <!-- This main tag uses styles from your original 'product-page' CSS -->
    <main class="container">
        <div class="product-page">

            <!-- IMAGES -->
            <div class="product-images">
                <?php 
                $image_path = !empty($product['image_path']) ? $product['image_path'] : 'Images/placeholder.png';
                ?>
                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="main-img" id="mainImage">
                
                <!-- Thumbnails (we can add more image uploads later) -->
                <!-- <div class="thumbnails">
                    <img src="<?php echo htmlspecialchars($image_path); ?>" alt="Plant thumb" onclick="changeImage(this)">
                </div> -->
            </div>

            <!-- INFO -->
            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="price">
                    <?php if (!empty($product['offer_price'])): ?>
                        <span style="text-decoration: line-through; color: #999; font-size: 0.8em;">৳<?php echo htmlspecialchars($product['price']); ?></span>
                        <strong>৳<?php echo htmlspecialchars($product['offer_price']); ?></strong>
                    <?php else: ?>
                        <strong>৳<?php echo htmlspecialchars($product['price']); ?></strong>
                    <?php endif; ?>
                </div>

                <div class="stock">
                    <?php if ($product['stock'] > 0): ?>
                        <span style="color: green; font-weight: 600;">In Stock: <?php echo $product['stock']; ?></span>
                    <?php else: ?>
                        <span style="color: red; font-weight: 600;">Out of Stock</span>
                    <?php endif; ?>
                </div>

                <!-- WIDE DESCRIPTION -->
                <div class="description-wide">
                    <?php echo nl2br(htmlspecialchars($product['description'])); // nl2br converts newlines to <br> tags ?>
                </div>

                <!-- DETAILS (from 'plant_info' field) -->
                <div class="details">
                    <?php 
                    // Simple parser for the 'plant_info' field
                    // e.g., "Size:60cm,Light:Indirect"
                    if (!empty($product['plant_info'])) {
                        $details = explode(',', $product['plant_info']);
                        foreach ($details as $detail) {
                            $parts = explode(':', $detail);
                            if (count($parts) == 2) {
                                echo '<div class="detail-card"><h4>' . htmlspecialchars(trim($parts[0])) . '</h4><p>' . htmlspecialchars(trim($parts[1])) . '</p></div>';
                            }
                        }
                    } else {
                        echo '<div class="detail-card"><h4>Details</h4><p>No additional info.</p></div>';
                    }
                    ?>
                </div>

                <!-- ADD TO CART FORM (We will make this work in the next step) -->
                <form action="cart.php" method="POST" class="quantity-add">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <input type="number" name="quantity" min="1" value="1" max="<?php echo $product['stock']; ?>">
                    <button type="submit" name="add_to_cart">Add to Cart</button>
                    <!-- <button class="buy-now">Buy Now</button> (We can add this later) -->
                </form>

            </div>
        </div>

        <!-- SECOND WIDE DESCRIPTION (from 'care_instructions') -->
        <?php if (!empty($product['care_instructions'])): ?>
        <div class="description-wide-secondary">
            <h3>Care Instructions</h3>
            <p><?php echo nl2br(htmlspecialchars($product['care_instructions'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- REVIEWS (We will build this in a later step) -->
        <div class="reviews">
            <h3>Customer Reviews</h3>
            
            <!-- Static review for now -->
            <div class="review-card">
                <div class="stars">★★★★★</div>
                <p>"Beautiful plant, arrived healthy and well-packed!"</p>
                <strong>- Alice</strong>
            </div>

            <!-- Review form (will be part of the blog/review step) -->
            <!-- 
            <div class="review-form">
                <h4>Leave a Review</h4>
                <input type="text" placeholder="Your Name">
                <textarea placeholder="Your Review"></textarea>
                <button>Submit Review</button>
            </div> 
            -->
        </div>
    </main>

    <script>
        // You can still keep your changeImage function if you add thumbnails
        function changeImage(el){
            document.getElementById('mainImage').src = el.src;
        }
    </script>

    <?php include 'footer.php'; ?>

</body>
</html>
