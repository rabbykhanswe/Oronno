<?php
$page_title = 'Order Details';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

// 1. Check if an Order ID is provided
if (!isset($_GET['order_id'])) {
    header("Location: orders.php");
    exit();
}
$order_id = intval($_GET['order_id']);

// 2. Securely fetch the main order details
$sql_order = "SELECT o.id, o.total_amount, o.created_at, o.shipping_address, o.order_status, u.username, u.email, u.phone
              FROM orders o
              JOIN users u ON o.user_id = u.id
              WHERE o.id = ?";
$stmt_order = $conn->prepare($sql_order);
$stmt_order->bind_param("i", $order_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();

if ($result_order->num_rows == 0) {
    // Order not found
    header("Location: orders.php");
    exit();
}
$order = $result_order->fetch_assoc();
$stmt_order->close();

// 3. Fetch the items for this order
$sql_items = "
    SELECT oi.quantity, oi.price, p.name, p.image_url, p.id as product_id
    FROM order_items AS oi
    JOIN products AS p ON oi.product_id = p.id
    WHERE oi.order_id = ?
";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
$order_items = $result_items->fetch_all(MYSQLI_ASSOC);
$stmt_items->close();
$conn->close();

?>
<h1>Order Details #<?php echo $order['id']; ?></h1>
<a href="orders.php" class="admin-btn-secondary" style="margin-bottom: 20px;">&larr; Back to All Orders</a>

<div class="order-detail-container">
    <!-- Customer & Order Details Summary -->
    <div class="order-detail-summary">
        <div class="order-summary-box">
            <h3>Customer Details</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
            <p><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($order['email']); ?>"><?php echo htmlspecialchars($order['email']); ?></a></p>
            <p><strong>Phone:</strong> <a href="tel:<?php echo htmlspecialchars($order['phone']); ?>"><?php echo htmlspecialchars($order['phone']); ?></a></p>
        </div>
        <div class="order-summary-box">
            <h3>Shipping Address</h3>
            <p><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
        </div>
        <div class="order-summary-box">
            <h3>Order Status</h3>
            <p class="order-status-badge <?php echo strtolower(htmlspecialchars($order['order_status'])); ?>">
                <?php echo htmlspecialchars($order['order_status']); ?>
            </p>
        </div>
    </div>

    <!-- Items in this Order -->
    <div class="order-detail-items" style="margin-top: 20px;">
        <h2>Items in this Order (Total: ৳<?php echo number_format($order['total_amount'], 2); ?>)</h2>
        <table class="admin-table">
            <thead>
                <tr>
                    <th colspan="2">Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr>
                    <td class="admin-table-img">
                        <?php 
                        $image_path = !empty($item['image_url']) ? '../' . $item['image_url'] : '../Images/placeholder.png';
                        ?>
                        <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    </td>
                    <td>
                        <a href="../product_detail.php?id=<?php echo $item['product_id']; ?>" target="_blank">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </a>
                    </td>
                    <td>৳<?php echo number_format($item['price'], 2); ?></td>
                    <td>x <?php echo htmlspecialchars($item['quantity']); ?></td>
                    <td>৳<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'admin_footer.php'; ?>
