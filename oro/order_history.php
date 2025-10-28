<?php
include 'db_connect.php'; // This already starts the session

// This page is for logged-in users only.
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch all orders for this user
$sql = "SELECT id, total_amount, order_status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Order History - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">My Order History</h1>

        <div class="order-history-container">
            <?php if ($result->num_rows > 0): ?>
                
                <?php while ($order = $result->fetch_assoc()): ?>
                    <div class="order-card">
                        <div class="order-card-header">
                            <h3>Order #<?php echo $order['id']; ?></h3>
                            <span>Status: <strong><?php echo htmlspecialchars($order['order_status']); ?></strong></span>
                        </div>
                        <div class="order-card-body">
                            <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                            <p><strong>Total:</strong> ৳<?php echo number_format($order['total_amount'], 2); ?></p>
                        </div>
                        <div class="order-card-footer">
                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="auth-btn auth-btn-secondary">View Details</a>
                        </div>
                    </div>
                <?php endwhile; ?>

            <?php else: ?>
                <div class="cart-empty-message">
                    <h2>You have no orders yet.</h2>
                    <p>Why not check out our <a href="order_now.php">latest plants</a>?</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

