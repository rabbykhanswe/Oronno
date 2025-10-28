<?php
$page_title = 'Dashboard';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php'; // This includes $conn and $unread_count

// --- 1. Fetch Total Orders ---
$result_orders = $conn->query("SELECT COUNT(id) as total_orders FROM orders");
$total_orders = $result_orders->fetch_assoc()['total_orders'];

// --- 2. Fetch Pending Orders (NEW) ---
$result_pending = $conn->query("SELECT COUNT(id) as pending_orders FROM orders WHERE order_status = 'Pending'");
$pending_orders = $result_pending->fetch_assoc()['pending_orders'];

// --- 3. Fetch Delivered Orders (NEW) ---
$result_delivered = $conn->query("SELECT COUNT(id) as delivered_orders FROM orders WHERE order_status = 'Delivered'");
$delivered_orders = $result_delivered->fetch_assoc()['delivered_orders'];

// --- 4. Fetch Total Products ---
$result_products = $conn->query("SELECT COUNT(id) as total_products FROM products");
$total_products = $result_products->fetch_assoc()['total_products'];

// --- 5. Fetch Total Users ---
$result_users = $conn->query("SELECT COUNT(id) as total_users FROM users");
$total_users = $result_users->fetch_assoc()['total_users'];

// --- 6. Unread Messages Count ---
// $unread_count is already available from admin_header.php

// --- 7. Fetch 5 Most Recent Unread Messages ---
$sql_messages = "SELECT id, name, email, message, created_at 
                 FROM messages 
                 WHERE is_read = 0 
                 ORDER BY created_at DESC 
                 LIMIT 5";
$result_messages = $conn->query($sql_messages);
$recent_messages = $result_messages->fetch_all(MYSQLI_ASSOC);

?>

<!-- 1. Stat Cards Section (Now Dynamic) -->
<div class="dashboard-stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background: #eafaf1; color: var(--brand-color);"><i class="fas fa-shopping-cart"></i></div>
        <div class="stat-info">
            <p>Total Orders</p>
            <h3><?php echo $total_orders; ?></h3>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #fff8f0; color: #f39c12;"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <p>Pending Orders</p>
            <h3><?php echo $pending_orders; ?></h3>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #f0f7ff; color: #3498db;"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info">
            <p>Delivered Orders</p>
            <h3><?php echo $delivered_orders; ?></h3>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #eafaf1; color: #16a085;"><i class="fas fa-leaf"></i></div>
        <div class="stat-info">
            <p>Total Products</p>
            <h3><?php echo $total_products; ?></h3>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #f4f0ff; color: #8e44ad;"><i class="fas fa-users"></i></div>
        <div class="stat-info">
            <p>Total Users</p>
            <h3><?php echo $total_users; ?></h3>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background: #fff0f0; color: #e74c3c;"><i class="fas fa-envelope"></i></div>
        <div class="stat-info">
            <p>Unread Messages</p>
            <h3><?php echo $unread_count; ?></h3>
        </div>
    </div>
</div>

<!-- 2. Main Welcome Section -->
<div class="dashboard-welcome">
    <h2>Welcome to your Admin Panel</h2>
    <p>From here you can manage your products, view orders, and manage blog posts and messages.
        Use the navigation on the left to get started.</p>
</div>

<!-- 3. New "Recent Messages" Panel -->
<div class="dashboard-recent-messages">
    <div class="dashboard-panel-header">
        <h2>Recent Unread Messages</h2>
        <a href="messages.php" class="admin-btn-secondary">View All</a>
    </div>
    
    <div class="messages-container">
        <?php if (empty($recent_messages)): ?>
            <div class="cart-empty-message" style="padding: 20px; text-align: center;">
                <p style="font-size: 1rem; color: #555;">No unread messages. You're all caught up!</p>
            </div>
        <?php else: ?>
            <?php foreach ($recent_messages as $msg): ?>
                <!-- We re-use the message-card style from your admin_message_styles.css -->
                <div class="message-card unread" style="margin-bottom: 15px;">
                    <div class="message-header">
                        <div class="message-sender">
                            <strong>From:</strong> <?php echo htmlspecialchars($msg['name']); ?>
                            (<?php echo htmlspecialchars($msg['email']); ?>)
                        </div>
                        <div class="message-date">
                            <?php echo date('F j, Y, g:i a', strtotime($msg['created_at'])); ?>
                        </div>
                    </div>
                    <div class="message-body">
                        <?php echo nl2br(htmlspecialchars(substr($msg['message'], 0, 150))); // Show a snippet ?>...
                    </div>
                    <div class="message-actions">
                        <a href="messages.php?action=mark_read&id=<?php echo $msg['id']; ?>" class="admin-btn-secondary">Mark as Read</a>
                        <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="admin-btn-secondary">Reply</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>


<?php include 'admin_footer.php'; ?>

