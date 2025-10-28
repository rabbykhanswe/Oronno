<?php
// 1. Include auth and header
include 'auth.php'; 
$page_title = 'Manage Products';
include 'admin_header.php';

// 2. Fetch all products from the database
$sql = "SELECT id, name, price, stock, image_path FROM products ORDER BY created_at DESC";
$result = $conn->query($sql);
?>

<!-- 3. "Add New" Button -->
<div class="admin-actions">
    <a href="product_form.php" class="btn btn-add">Add New Product</a>
</div>

<!-- 4. Products Table -->
<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result->num_rows > 0) {
                // Loop through each product
                while($row = $result->fetch_assoc()) {
                    // Use a placeholder if image is missing
                    $image_path = !empty($row['image_path']) ? '../' . $row['image_path'] : '../Images/placeholder.png'; 
            ?>
                    <tr>
                        <td><img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="table-image"></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td>৳<?php echo htmlspecialchars($row['price']); ?></td>
                        <td><?php echo htmlspecialchars($row['stock']); ?></td>
                        <td>
                            <a href="product_form.php?id=<?php echo $row['id']; ?>" class="btn btn-edit">Edit</a>
                            <a href="product_form.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                        </td>
                    </tr>
            <?php
                }
            } else {
                echo "<tr><td colspan='5'>No products found.</td></tr>";
            }
            $conn->close();
            ?>
        </tbody>
    </table>
</div>

<?php
// 5. Include footer
include 'admin_footer.php';
?>
