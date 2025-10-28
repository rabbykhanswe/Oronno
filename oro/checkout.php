<?php
include 'db_connect.php'; // This already starts the session

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // User is not logged in. Redirect to login, but pass this page as the redirect target.
    $redirect_url = "checkout.php";
    header("Location: login.php?redirect=" . urlencode($redirect_url));
    exit();
}

// 2. Check if cart is empty
if (empty($_SESSION['cart'])) {
    // Cart is empty. Redirect to the cart page, which will show an "empty" message.
    header("Location: cart.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'];
$message = '';
$message_type = 'info';

// 3. Handle Order Placement (Form Submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_order'])) {
    
    // Get shipping details from form
    $shipping_address = trim($_POST['address']);
    $shipping_phone = trim($_POST['phone']);

    if (empty($shipping_address) || empty($shipping_phone)) {
        $message = "Please fill in both your address and phone number.";
        $message_type = 'error';
    } else {
        // --- All checks passed, start database transaction ---
        $conn->begin_transaction();
        
        try {
            // ******************* THIS IS THE NEW FIX (PART 1) *******************
            // Step A: Update the user's profile with the new address & phone
            // This saves their info for next time.
            $sql_update_user = "UPDATE users SET address = ?, phone = ? WHERE id = ?";
            $stmt_update_user = $conn->prepare($sql_update_user);
            $stmt_update_user->bind_param("ssi", $shipping_address, $shipping_phone, $user_id);
            $stmt_update_user->execute();
            $stmt_update_user->close();
            // ******************************************************************


            // --- Step B: Calculate total and check stock ---
            $total_amount = 0;
            $items_to_process = [];
            
            // We must lock the products table to safely check stock
            $product_ids = array_keys($cart);
            $id_placeholders = implode(',', array_fill(0, count($product_ids), '?'));
            $sql_check_stock = "SELECT id, quantity, price, offer_price FROM products WHERE id IN ($id_placeholders) FOR UPDATE";
            
            $stmt_check = $conn->prepare($sql_check_stock);
            $stmt_check->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);
            $stmt_check->execute();
            $products_in_db = $stmt_check->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_check->close();

            $stock_error = false;
            foreach ($products_in_db as $product_db) {
                $cart_quantity = $cart[$product_db['id']]['quantity'];
                
                if ($cart_quantity > $product_db['quantity']) {
                    $stock_error = true;
                    $message = "Sorry, " . $cart[$product_db['id']]['name'] . " only has " . $product_db['quantity'] . " items in stock.";
                    $message_type = 'error';
                    break; // Exit loop on first error
                }
                
                // Use offer price if available, otherwise regular price
                $price_to_use = (!empty($product_db['offer_price']) && $product_db['offer_price'] > 0) 
                                ? $product_db['offer_price'] 
                                : $product_db['price'];
                
                $total_amount += $price_to_use * $cart_quantity;
                
                // Store for later use in order_items and stock update
                $items_to_process[] = [
                    'id' => $product_db['id'],
                    'quantity' => $cart_quantity,
                    'price' => $price_to_use
                ];
            }

            if ($stock_error) {
                throw new Exception($message); // This will trigger the catch block and rollback
            }

            // ******************* THIS IS THE NEW FIX (PART 2) *******************
            // Step C: Insert into 'orders' table (REMOVED `phone`)
            $sql_order = "INSERT INTO orders (user_id, total_amount, order_status, shipping_address) VALUES (?, ?, 'Pending', ?)";
            $stmt_order = $conn->prepare($sql_order);
            // Updated bind_param from "idss" to "ids"
            $stmt_order->bind_param("ids", $user_id, $total_amount, $shipping_address);
            // ******************************************************************
            
            $stmt_order->execute();
            $new_order_id = $stmt_order->insert_id;
            $stmt_order->close();

            // --- Step D: Insert into 'order_items' table and update stock ---
            $sql_order_item = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $stmt_order_item = $conn->prepare($sql_order_item);
            
            $sql_update_stock = "UPDATE products SET quantity = quantity - ? WHERE id = ?";
            $stmt_update_stock = $conn->prepare($sql_update_stock);

            foreach ($items_to_process as $item) {
                // Insert into order_items
                $stmt_order_item->bind_param("iiid", $new_order_id, $item['id'], $item['quantity'], $item['price']);
                $stmt_order_item->execute();
                
                // Update product stock
                $stmt_update_stock->bind_param("ii", $item['quantity'], $item['id']);
                $stmt_update_stock->execute();
            }
            $stmt_order_item->close();
            $stmt_update_stock->close();
            
            // --- Step E: Commit the transaction ---
            $conn->commit();
            
            // --- Step F: Clear the cart and redirect to success ---
            unset($_SESSION['cart']);
            header("Location: order_success.php?order_id=" . $new_order_id);
            exit();

        } catch (Exception $e) {
            // An error occurred, rollback all changes
            $conn->rollback();
            // $message and $message_type are already set from the stock check
            if (empty($message)) {
                $message = "An error occurred while placing your order. Please try again. " . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}


// --- 4. Fetch User's Current Details for the Form ---
$sql_user = "SELECT username, email, phone, address FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$user_result = $stmt_user->get_result();
$user_details = $user_result->fetch_assoc();
$stmt_user->close();


// --- 5. Calculate Cart Totals for Summary Box ---
$subtotal = 0;
$total_items = 0;
foreach ($cart as $item) {
    $subtotal += $item['price'] * $item['quantity'];
    $total_items += $item['quantity'];
}
$total = $subtotal; // Add shipping/tax here if you have it

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Checkout</h1>

        <?php if ($message): ?>
        <div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <div class="checkout-container">
            
            <div class="checkout-form-container">
                <h2>Shipping Details</h2>
                <p>We will use this information to deliver your order.</p>
                <form action="checkout.php" method="POST">
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user_details['email']); ?>" disabled>
                        <small>Your order confirmation will be sent here.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="username">Name</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user_details['username']); ?>" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user_details['phone'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="address">Shipping Address</label>
                        <textarea id="address" name="address" rows="4" required><?php echo htmlspecialchars($user_details['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="confirm_order" class="auth-btn" style="width: 100%; text-align: center;">
                        <i class="fas fa-lock"></i> Confirm Order
                    </button>
                </form>
            </div>

            <!-- Order Summary Box (re-using cart-summary style) -->
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row">
                    <span>Subtotal (<?php echo $total_items; ?> items)</span>
                    <span>৳<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>*To be confirmed</span>
                </div>
                <hr>
                <div class="summary-total">
                    <span>Total</span>
                    <span>৳<?php echo number_format($total, 2); ?></span>
                </div>
                
                <hr>
                <h4>Items in your order:</h4>
                <?php foreach($cart as $item): ?>
                <div class="summary-row" style="font-size: 0.9em; margin-bottom: 5px;">
                    <span><?php echo htmlspecialchars($item['name']); ?> (x<?php echo $item['quantity']; ?>)</span>
                    <span>৳<?Lp; echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                </div>
                <?php endforeach; ?>
            </div>

        </div>

    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

