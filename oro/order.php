<?php
include 'db_connect.php'; // This already starts the session

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Fetch all orders for this user
// ******************* THIS IS THE FIX *******************
// Changed `order_date` to `created_at`
// *******************************************************
$sql = "SELECT id, created_at, total_amount, order_status 
        FROM orders 
        WHERE user_id = ? 
        ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Order History - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display.swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Your Order History</h1>

        <?php if (empty($orders)): ?>
            <div class="cart-empty-message">
                <h2>You haven't placed any orders yet.</h2>
                <p>All your future orders will appear here.</p>
                <a href="order_now.php" class="auth-btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <!-- This is the new, styled table structure -->
            <table class="order-history-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?php echo htmlspecialchars($order['id']); ?></td>
                            <td><?php echo date('F j, Y', strtotime($order['created_at'])); ?></td>
                            <td>৳<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td>
                                <!-- New status badge -->
                                <span class="order-status-badge <?php echo strtolower(htmlspecialchars($order['order_status'])); ?>">
                                    <?php echo htmlspecialchars($order['order_status']); ?>
                                </span>
                            </td>
                            <td>
                                <!-- New styled button -->
                                <a href="order_detail.php?order_id=<?php echo $order['id']; ?>" class="auth-btn-secondary">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

