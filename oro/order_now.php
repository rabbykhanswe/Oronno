<?php
include 'db_connect.php'; // This already starts the session

// --- 1. Fetch categories for the filter dropdown ---
$category_result = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
$categories = [];
while ($row = $category_result->fetch_assoc()) {
    $categories[] = $row['category'];
}

// --- 2. Get search and filter parameters ---
$selected_category = isset($_GET['category']) ? $_GET['category'] : 'all';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

// --- 3. Build the dynamic SQL query ---
$sql_params = [];
$sql_types = '';

// --- THIS QUERY IS NOW CORRECT ---
$sql = "SELECT id, name, price, offer_price, image_url, category FROM products WHERE 1=1";

if ($selected_category != 'all') {
    $sql .= " AND category = ?";
    $sql_params[] = $selected_category;
    $sql_types .= 's';
}

// --- THIS IS THE FIX FOR THE SEARCH BAR ---
if (!empty($search_term)) {
    $sql .= " AND name LIKE ?";
    $sql_params[] = "%" . $search_term . "%";
    $sql_types .= 's';
}

$sql .= " ORDER BY name ASC";

$stmt = $conn->prepare($sql);
if (!empty($sql_params)) {
    $stmt->bind_param($sql_types, ...$sql_params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop All Plants - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Order Now</h1>
        <p style="text-align: center; max-width: 600px; margin: -20px auto 40px auto; color: #555;">
            Browse our full collection of indoor and outdoor plants.
        </p>

        <!-- Filter and Search Bar -->
        <form action="order_now.php" method="GET" class="shop-filters">
            <div class="form-group">
                <label for="search">Search by Name</label>
                <input type="search" id="search" name="search" placeholder="e.g., Fiddle Leaf" value="<?php echo htmlspecialchars($search_term); ?>">
            </div>
            <div class="form-group">
                <label for="category">Filter by Category</label>
                <select id="category" name="category">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category); ?>" <?php echo ($selected_category == $category) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="auth-btn">Apply Filters</button>
        </form>

        <!-- Product Grid -->
        <div class="shop-grid">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($product = $result->fetch_assoc()): ?>
                    <!-- Using the same product-card style from home page -->
                    <div class="product-card">
                        
                        <?php 
                        $image_path = !empty($product['image_url']) ? $product['image_url'] : 'Images/placeholder.png';
                        ?>
                        <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        
                        <div class="product-card-info">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            
                            <!-- Show Offer Price if available -->
                            <?php if (!empty($product['offer_price']) && $product['offer_price'] > 0): ?>
                                <p class="product-card-price">
                                    <span class="offer-price">৳<?php echo number_format($product['offer_price'], 2); ?></span>
                                    <span class="original-price">৳<?php echo number_format($product['price'], 2); ?></span>
                                </p>
                            <?php else: ?>
                                <p class="product-card-price">৳<?php echo number_format($product['price'], 2); ?></p>
                            <?php endif; ?>

                            <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="product-card-btn">View Details</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="cart-empty-message" style="grid-column: 1 / -1;">
                    <h2>No Products Found</h2>
                    <p>Sorry, we couldn't find any products matching your search. Try adjusting your filters.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

