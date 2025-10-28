<?php
// Session should be started by the including page (e.g., index.php)
if (session_status() === PHP_SESSION_NONE) {
     session_start(); // Start session if not already started
}

// Calculate cart count
$cart_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }
}

// Define $current_page if not set by including page (defaults to empty)
if (!isset($current_page)) {
    $current_page = ''; // Default to no active page
}
?>
<header>
    <div class="nav-container">

        <!-- ===== LEFT SECTION (Logo + Name + Search) ===== -->
        <div class="nav-left">
            <a href="index.php" style="display: flex; align-items: center; text-decoration: none; gap: 10px; flex-shrink: 0;"> <!-- Added flex-shrink: 0 -->
                <img src="Images/logo.PNG" alt="Oronno Plants Logo">
                <h1>Oronno Plants</h1>
            </a>
            <!-- Search Bar Moved Here -->
            <form action="order_now.php" method="GET" class="search">
                <input name="search" placeholder="Search plants..." aria-label="Search">
                <button type="submit">Search</button>
            </form>
        </div>

        <!-- ===== CENTER SECTION (Nav Links) ===== -->
        <div class="nav-center">
            <div class="nav-links">
                <a href="index.php" class="<?php echo ($current_page == 'home') ? 'active' : ''; ?>">Home</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="profile.php" class="<?php echo ($current_page == 'profile') ? 'active' : ''; ?>">Profile</a>
                    <a href="order.php" class="<?php echo ($current_page == 'order') ? 'active' : ''; ?>">Order</a>
                <?php endif; ?>
                <a href="blog.php" class="<?php echo ($current_page == 'blog') ? 'active' : ''; ?>">Blog</a>
                <a href="contact.php" class="<?php echo ($current_page == 'contact') ? 'active' : ''; ?>">Contact</a>
                <a href="order_now.php" class="cta">Order Now</a>
            </div>
        </div>

        <!-- ===== RIGHT SECTION (Auth + Cart) ===== -->
        <div class="nav-right">
            <!-- Auth Buttons Logic -->
            <div class="nav-auth">
                 <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Logged In -->
                    <a href="profile.php" class="auth-btn profile">
                        <img src="<?php echo htmlspecialchars($_SESSION['profile_pic'] ?? 'uploads/default.png'); ?>" alt="Profile">
                        <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    </a>
                    <a href="logout.php" class="auth-btn logout">Logout</a>
                 <?php else: ?>
                    <!-- Logged Out -->
                    <a href="login.php" class="auth-btn">Login</a>
                    <a href="register.php" class="auth-btn register">Register</a>
                 <?php endif; ?>
            </div>

            <!-- Cart Button -->
            <button class="cart-btn" onclick="window.location.href='cart.php'">
                <i class="fas fa-shopping-cart"></i> Cart
                <?php if ($cart_count > 0): ?>
                    <span class='cart-count'><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </button>
        </div>

    </div>
</header>

