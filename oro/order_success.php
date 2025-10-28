<?php
include 'db_connect.php'; // This already starts the session

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Not logged in, send to home
    header("Location: index.php");
    exit();
}

// 2. Check if an Order ID is provided
if (!isset($_GET['order_id'])) {
    // No order ID, send to home
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id']);

// 3. Securely fetch the order and verify it belongs to this user
$sql = "SELECT id, total_amount, created_at, shipping_address 
        FROM orders 
        WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Order not found, or it doesn't belong to this user. Send to home.
    header("Location: index.php");
    exit();
}

// All checks passed! Get the order details to display.
$order = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed! - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Specific styles for the success page */
        .success-container {
            max-width: 700px;
            margin: 40px auto;
            padding: 40px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            text-align: center;
            border-top: 5px solid var(--brand-color);
        }
        .success-icon {
            font-size: 60px;
            color: var(--brand-color);
            margin-bottom: 20px;
        }
        .success-container h1 {
            font-family: var(--font-heading);
            color: var(--dark-green);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        .success-container p {
            color: #555;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 25px;
        }
        .order-summary-box {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            text-align: left;
            margin-bottom: 30px;
        }
        .order-summary-box p {
            font-size: 1rem;
            margin-bottom: 10px;
        }
        .order-summary-box strong {
            color: var(--text-dark);
        }
    </style>
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <div class="success-container">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Order Placed Successfully!</h1>
            <p>Thank you for your purchase. Your order is being processed and will be shipped soon. An email confirmation has been sent to you.</p>
            
            <div class="order-summary-box">
                <p><strong>Order ID:</strong> #<?php echo htmlspecialchars($order['id']); ?></p>
                <p><strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                <p><strong>Total Amount:</strong> ৳<?php echo number_format($order['total_amount'], 2); ?></p>
                <p><strong>Shipping To:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?></p>
            </div>
            
            <a href="order_now.php" class="auth-btn" style="margin-right: 10px;">Continue Shopping</a>
            <a href="order.php" class="auth-btn-secondary">View Order History</a>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

