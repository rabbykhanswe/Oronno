<?php
include 'db_connect.php'; // This already starts the session

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. Check if an Order ID is provided
if (!isset($_GET['order_id'])) {
    header("Location: order.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id']);

// 3. Securely fetch the main order details
$sql_order = "SELECT id, total_amount, created_at, shipping_address, order_status 
              FROM orders 
              WHERE id = ? AND user_id = ?";
$stmt_order = $conn->prepare($sql_order);
$stmt_order->bind_param("ii", $order_id, $user_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();

if ($result_order->num_rows == 0) {
    // Order not found or doesn't belong to this user
    header("Location: order.php");
    exit();
}
$order = $result_order->fetch_assoc();
$stmt_order->close();


// 4. Fetch the items for this order
// ******************* THIS IS THE FIX *******************
// Changed `p.image_path` to `p.image_url`
// *******************************************************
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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo $order_id; ?> - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Order Details</h1>
        <p class="order-detail-sub">Order ID: <strong>#<?php echo htmlspecialchars($order['id']); ?></strong> | Placed on: <strong><?php echo date('F j, Y', strtotime($order['created_at'])); ?></strong></p>

        <div class="order-detail-container">
            <!-- Order Details Summary -->
            <div class="order-detail-summary">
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
                <div class="order-summary-box">
                    <h3>Order Total</h3>
                    <p class="order-total-lg">৳<?php echo number_format($order['total_amount'], 2); ?></p>
                </div>
            </div>

            <!-- Items in this Order -->
            <div class="order-detail-items">
                <h2>Items in this Order</h2>
                <table class="cart-table">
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
                            <td class="cart-item-image">
                                <?php 
                                $image_path = !empty($item['image_url']) ? $item['image_url'] : 'Images/placeholder.png';
                                ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </td>
                            <td class="cart-item-name">
                                <a href="product_detail.php?id=<?php echo $item['product_id']; ?>">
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

        <a href="order.php" class="auth-btn-secondary" style="margin-top: 20px;">&larr; Back to Order History</a>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

