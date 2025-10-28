<?php
$page_title = 'Manage Products';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

$message = '';
$message_type = '';

// Handle Delete Request
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // First, get the image URL to delete the file
    $stmt_select = $conn->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt_select->bind_param("i", $delete_id);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();
    
    if ($result_select->num_rows > 0) {
        $row = $result_select->fetch_assoc();
        $image_to_delete = $row['image_url'];

        // Now, delete the product from the database
        $stmt_delete = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt_delete->bind_param("i", $delete_id);
        
        if ($stmt_delete->execute()) {
            // After successful DB delete, delete the image file
            if (!empty($image_to_delete) && file_exists('../' . $image_to_delete)) {
                unlink('../' . $image_to_delete);
            }
            $message = "Product deleted successfully.";
            $message_type = 'success';
        } else {
            $message = "Error deleting product: " . $conn->error;
            $message_type = 'error';
        }
        $stmt_delete->close();
    } else {
        $message = "Product not found.";
        $message_type = 'error';
    }
    $stmt_select->close();
}


// ******************* THIS IS THE FIX *******************
// 1. Selected `quantity` (not `stock_quantity`)
// 2. Added `offer_price` to the query
// *******************************************************
$sql = "SELECT id, name, price, offer_price, quantity, category FROM products ORDER BY name";
$result = $conn->query($sql);

?>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?>
<div class="admin-form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<a href="product_form.php" class="admin-btn-primary" style="margin-bottom: 20px; display: inline-block;">+ Add New Product</a>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Price</th>
                <th>Offer Price</th> <!-- <-- ADDED THIS HEADER -->
                <th>Quantity</th>    <!-- <-- FIXED THIS HEADER -->
                <th>Category</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php 
                        $image_path = !empty($row['image_url']) ? '../' . $row['image_url'] : '../Images/placeholder.png'; 
                        ?>
                        <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="admin-table-img">
                    </td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td>৳<?php echo htmlspecialchars($row['price']); ?></td>
                    
                    <!-- ******************* THIS IS THE FIX ******************* -->
                    <!-- Added cell for Offer Price -->
                    <td>
                        <?php 
                        if (!empty($row['offer_price'])) {
                            echo '৳' . htmlspecialchars($row['offer_price']);
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </td>
                    
                    <!-- ******************* THIS IS THE FIX ******************* -->
                    <!-- Changed from 'stock_quantity' to 'quantity' -->
                    <td><?php echo htmlspecialchars($row['quantity']); ?></td>

                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="admin-table-actions">
                        <a href="product_form.php?edit=<?php echo $row['id']; ?>" class="admin-btn-secondary">Edit</a>
                        <a href="products.php?delete=<?php echo $row['id']; ?>" class="admin-btn-danger" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">No products found. <a href="product_form.php">Add one now!</a></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'admin_footer.php'; ?>

