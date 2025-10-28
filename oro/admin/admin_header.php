<?php
// This file assumes the session is already started by auth.php or db_connect.php
// We also need db_connect.php to be included by auth.php for $conn
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Should be started by auth.php
}
if (!isset($conn)) {
    // This is a failsafe in case auth.php wasn't included (e.g., direct access, though auth should prevent)
    // The path must be relative to *this* file (admin_header.php)
    // Use __DIR__ for robust path
    include_once __DIR__ . '/../db_connect.php'; 
}


// --- Fetch unread message count ---
$unread_count = 0;
if ($conn) {
    $sql_count = "SELECT COUNT(id) as unread_count FROM messages WHERE is_read = 0";
    $count_result = $conn->query($sql_count);
    if ($count_result) {
        $unread_count = $count_result->fetch_assoc()['unread_count'];
    } else {
        // Handle query error if necessary, for now $unread_count remains 0
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'Admin Panel'; ?> - Oronno Plants</title>
    <link rel="stylesheet" href="admin_style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

<!-- This wrapper div is essential for the layout -->
<div class="admin-layout-flex"> 
    
    <aside class="admin-sidebar">
        <div class="admin-sidebar-header">
            <h2><a href="index.php">Oronno Admin</a></h2>
        </div>
        <nav class="admin-nav">
            <ul>
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-leaf"></i> Manage Products</a></li>
                <li><a href="blog_posts.php"><i class="fas fa-pencil-alt"></i> Manage Blog</a></li>
                
                <!-- ******************* THIS IS THE NEW LINK ******************* -->
                <li>
                    <a href="messages.php">
                        <i class="fas fa-envelope"></i> View Messages
                        <?php if ($unread_count > 0): ?>
                            <span class="notification-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <!-- ********************************************************** -->

                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> View Orders</a></li>
                <li><a href="reviews.php"><i class="fas fa-comments"></i> Manage Reviews</a></li>
                <li><a href="../index.php" target="_blank"><i class="fas fa-eye"></i> View Public Site</a></li>
                <li><a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </nav>
    </aside>

    <div class="admin-main-content">
        <header class="admin-header">
            <h1><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
            <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong></span>
        </header>

        <main class="admin-content">
            <!-- Page content starts here -->

