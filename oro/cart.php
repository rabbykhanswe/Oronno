<?php
include 'db_connect.php'; // This already starts the session

$message = '';
$message_type = 'info';

// --- Handle UPDATE Quantity Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $product_id = intval($_POST['product_id']);
    $new_quantity = intval($_POST['new_quantity']);

    if ($new_quantity > 0 && isset($_SESSION['cart'][$product_id])) {
        // Check against product stock
        $stmt_stock = $conn->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmt_stock->bind_param("i", $product_id);
        $stmt_stock->execute();
        $result_stock = $stmt_stock->get_result();
        $product_stock = $result_stock->fetch_assoc();

        if ($new_quantity <= $product_stock['quantity']) {
            $_SESSION['cart'][$product_id]['quantity'] = $new_quantity;
            $message = "Cart updated successfully.";
            $message_type = 'success';
        } else {
            $message = "Sorry, only " . $product_stock['quantity'] . " items are in stock.";
            $message_type = 'error';
        }
    } else {
        // If quantity is 0 or less, or product not in cart, do nothing or remove (optional)
        // For simplicity, we just check if it's in cart.
    }
}

// --- Handle REMOVE Item Request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_item'])) {
    $product_id = intval($_POST['product_id']);
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
        $message = "Item removed from cart.";
        $message_type = 'success';
    }
}

// Cart calculation
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$subtotal = 0;
$total_items = 0;

foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}
// You can add shipping/tax logic here if needed
$total = $subtotal; 

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Shopping Cart - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Your Shopping Cart</h1>

        <?php if ($message): ?>
        <div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>
            <div class="cart-empty-message">
                <h2>Your cart is empty.</h2>
                <p>Looks like you haven't added any plants yet.</p>
                <a href="order_now.php" class="auth-btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items-list">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th colspan="2">Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th>Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart as $product_id => $item): ?>
                                <tr>
                                    <td class="cart-item-image" data-label="Product">
                                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                    </td>
                                    <td class="cart-item-name" data-label="Name">
                                        <a href="product_detail.php?id=<?php echo $product_id; ?>">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </a>
                                    </td>
                                    <td data-label="Price">৳<?php echo number_format($item['price'], 2); ?></td>
                                    <td data-label="Quantity">
                                        <!-- Update Quantity Form -->
                                        <form action="cart.php" method="POST" class="cart-quantity-form">
                                            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                            <input type="number" name="new_quantity" value="<?php echo $item['quantity']; ?>" min="1" class="cart-quantity-input">
                                            <button type="submit" name="update_quantity" class="cart-update-btn">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td data-label="Total">৳<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                    <td data-label="Remove">
                                        <!-- Remove Item Form -->
                                        <form action="cart.php" method="POST">
                                            <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                            <button type="submit" name="remove_item" class="cart-remove-btn">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="cart-summary">
                    <h3>Order Summary</h3>
                    <div class="summary-row">
                        <span>Subtotal (<?php echo $total_items; ?> items)</span>
                        <span>৳<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>*Calculated at checkout</span>
                    </div>
                    <hr>
                    <div class="summary-total">
                        <span>Total</span>
                        <span>৳<?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    <!-- This is the updated, more attractive button -->
                    <a href="checkout.php" class="auth-btn checkout-btn">
                        <i class="fas fa-lock"></i>
                        Proceed to Checkout
                    </a>
                </div>
            </div>
        <?php endif; ?>

    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

