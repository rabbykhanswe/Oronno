<?php
$page_title = 'View All Orders';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

$message = '';
$message_type = 'info';

// --- Handle Order Status Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['new_status'];
    
    // Simple validation for status
    $allowed_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Canceled'];
    
    if (in_array($new_status, $allowed_statuses)) {
        $stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $order_id);
        
        if ($stmt->execute()) {
            $message = "Order #$order_id status updated to '$new_status'.";
            $message_type = 'success';
        } else {
            $message = "Error updating status: " . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    } else {
        $message = "Invalid status selected.";
        $message_type = 'error';
    }
}

// --- Fetch All Orders ---
// Join with 'users' table to get the customer's name
$sql = "SELECT o.id, o.user_id, o.total_amount, o.order_status, o.created_at, u.username 
        FROM orders o
        JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC";
$result = $conn->query($sql);
$orders = $result->fetch_all(MYSQLI_ASSOC);

?>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?>
<div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Total</th>
                <th>Status</th>
                <th>Update Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="7">No orders have been placed yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['username']); ?></td>
                    <td><?php echo date('F j, Y', strtotime($order['created_at'])); ?></td>
                    <td>৳<?php echo number_format($order['total_amount'], 2); ?></td>
                    <td>
                        <!-- Styled Status Badge -->
                        <span class="order-status-badge <?php echo strtolower(htmlspecialchars($order['order_status'])); ?>">
                            <?php echo htmlspecialchars($order['order_status']); ?>
                        </span>
                    </td>
                    <td>
                        <!-- Status Update Form -->
                        <form action="orders.php" method="POST" class="order-status-form">
                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                            <select name="new_status">
                                <option value="Pending" <?php echo ($order['order_status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                <option value="Processing" <?php echo ($order['order_status'] == 'Processing') ? 'selected' : ''; ?>>Processing</option>
                                <option value="Shipped" <?php echo ($order['order_status'] == 'Shipped') ? 'selected' : ''; ?>>Shipped</option>
                                <option value="Delivered" <?php echo ($order['order_status'] == 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
                                <option value="Canceled" <?php echo ($order['order_status'] == 'Canceled') ? 'selected' : ''; ?>>Canceled</option>
                            </select>
                            <button type="submit" name="update_status" class="admin-btn-secondary">Update</button>
                        </form>
                    </td>
                    <td class="admin-table-actions">
                        <a href="order_detail.php?order_id=<?php echo $order['id']; ?>" class="admin-btn-secondary">View Details</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'admin_footer.php'; ?>
