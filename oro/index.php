<?php
include 'db_connect.php'; // This already starts the session

// --- Fetch 8 Indoor Plants ---
$indoor_sql = "SELECT id, name, price, offer_price, image_url FROM products 
               WHERE category = 'Indoor' 
               ORDER BY created_at DESC 
               LIMIT 8"; // Fetch more for scrolling
$indoor_result = $conn->query($indoor_sql);

// --- Fetch 8 Newest Plants (for Hot/Popular) ---
$newest_sql = "SELECT id, name, price, offer_price, image_url FROM products 
               ORDER BY created_at DESC 
               LIMIT 8"; // Fetch more for scrolling
$newest_result = $conn->query($newest_sql);

// --- Fetch 8 Outdoor Plants ---
$outdoor_sql = "SELECT id, name, price, offer_price, image_url FROM products 
                WHERE category = 'Outdoor' 
                ORDER BY created_at DESC 
                LIMIT 8"; // Fetch more for scrolling
$outdoor_result = $conn->query($outdoor_sql);

// --- Fetch 8 Tools & Pots ---
$tools_sql = "SELECT id, name, price, offer_price, image_url FROM products 
              WHERE category = 'Tools' OR category = 'Pots'
              ORDER BY created_at DESC 
              LIMIT 8"; // Fetch more for scrolling
$tools_result = $conn->query($tools_sql);

// --- Fetch 3 Latest Approved Reviews ---
$reviews_sql = "SELECT r.rating, r.comment, r.created_at, u.username 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.is_approved = 1
                ORDER BY r.created_at DESC 
                LIMIT 3";
$reviews_result = $conn->query($reviews_sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oronno Plants - Your Natural Nursery</title>
    <!-- Link to your one single CSS file -->
    <link rel="stylesheet" href="style.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

</head>
<body>

    <?php include 'navbar.php'; ?>

    <main>
        
        <!-- ============================================== -->
        <!-- ===== HERO SECTION (Full Screen Background) ==== -->
        <!-- ============================================== -->
        <section class="hero-section">
            <div class="hero-content">
                <h1>Welcome to Oronno Plants</h1>
                <p>Your personal deep forest in Bangladesh. Find plants that bring nature home.</p>
                <a href="order_now.php" class="hero-btn">Shop All Plants</a>
            </div>
            <!-- Optional: Add a subtle down arrow to indicate scrolling -->
            <a href="#categories" class="scroll-down-indicator">
                <i class="fas fa-chevron-down"></i>
            </a>
        </section>
        <!-- ============================================== -->
        <!-- ========= END HERO SECTION =================== -->
        <!-- ============================================== -->

        <!-- Anchor point for scroll-down indicator -->
        <section id="categories" class="container categories-section">
             <h2 class="section-title">Shop by Category</h2>
            <div class="category-grid">
                <a href="order_now.php?category=Indoor" class="category-card">
                    <img src="Images/indoor.JPG" alt="Indoor Plants" loading="lazy">
                    <h3>Indoor Plants</h3>
                </a>
                <a href="order_now.php?category=Outdoor" class="category-card">
                    <img src="Images/outdoor.jpg" alt="Outdoor Plants" loading="lazy">
                    <h3>Outdoor Plants</h3>
                </a>
                <a href="order_now.php?category=Seeds" class="category-card">
                    <img src="Images/seeds.jpg" alt="Seeds" loading="lazy">
                    <h3>Seeds & Bulbs</h3>
                </a>
                <a href="order_now.php?category=Tools" class="category-card">
                    <img src="Images/tools.jpg" alt="Tools & Pots" loading="lazy">
                    <h3>Tools & Pots</h3>
                </a>
            </div>
        </section>
        
        <!-- ---------- NEWEST ARRIVALS (c8 Card) ---------- -->
        <section class="container product-carousel">
            <div class="section-header">
                 <h2 class="section-title">Newest Arrivals</h2>
                 <a href="order_now.php" class="view-all-link">View All &rarr;</a>
            </div>
            <div class="carousel-wrapper">
                 <button class="scroll-btn left" aria-label="Scroll Left"><i class="fas fa-chevron-left"></i></button>
                 <div class="product-grid">
                     <?php if ($newest_result->num_rows > 0): ?>
                         <?php while ($product = $newest_result->fetch_assoc()): ?>
                             <div class="card c8">
                                 <?php $image_path = !empty($product['image_url']) ? $product['image_url'] : 'Images/placeholder.png'; ?>
                                 <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                 <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                 <?php if (!empty($product['offer_price']) && $product['offer_price'] > 0): ?>
                                     <p class="price">৳<?php echo number_format($product['offer_price'], 2); ?></p>
                                     <p class="oldprice"><del>৳<?php echo number_format($product['price'], 2); ?></del>
                                         <?php if ($product['price'] > 0) { $discount = (($product['price'] - $product['offer_price']) / $product['price']) * 100; echo ' (' . number_format($discount, 0) . '% off)'; } ?>
                                     </p>
                                 <?php else: ?>
                                     <p class="price">৳<?php echo number_format($product['price'], 2); ?></p>
                                     <p class="oldprice">&nbsp;</p>
                                 <?php endif; ?>
                                 <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="card-button-link"><button>View Details</button></a>
                             </div>
                         <?php endwhile; ?>
                     <?php else: ?>
                         <p class="carousel-empty-message">No new products added yet.</p>
                     <?php endif; ?>
                 </div>
                 <button class="scroll-btn right" aria-label="Scroll Right"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>

        <!-- ---------- INDOOR PLANTS LIST (c2 Card) ---------- -->
        <section class="container product-carousel">
             <div class="section-header">
                 <h2 class="section-title">Indoor Plants</h2>
                 <a href="order_now.php?category=Indoor" class="view-all-link">View All &rarr;</a>
             </div>
             <div class="carousel-wrapper">
                 <button class="scroll-btn left" aria-label="Scroll Left"><i class="fas fa-chevron-left"></i></button>
                 <div class="product-grid">
                    <?php if ($indoor_result->num_rows > 0): ?>
                        <?php while ($product = $indoor_result->fetch_assoc()): ?>
                            <div class="card c2">
                                <?php $image_path = !empty($product['image_url']) ? $product['image_url'] : 'Images/placeholder.png'; ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <?php if (!empty($product['offer_price']) && $product['offer_price'] > 0): ?>
                                     <p class="price">৳<?php echo number_format($product['offer_price'], 2); ?></p>
                                     <p class="oldprice"><del>৳<?php echo number_format($product['price'], 2); ?></del>
                                         <?php if ($product['price'] > 0) { $discount = (($product['price'] - $product['offer_price']) / $product['price']) * 100; echo ' (' . number_format($discount, 0) . '% off)'; } ?>
                                     </p>
                                 <?php else: ?>
                                     <p class="price">৳<?php echo number_format($product['price'], 2); ?></p>
                                     <p class="oldprice">&nbsp;</p>
                                 <?php endif; ?>
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="card-button-link"><button>View Details</button></a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                         <p class="carousel-empty-message">No 'Indoor' plants added yet.</p>
                    <?php endif; ?>
                 </div>
                  <button class="scroll-btn right" aria-label="Scroll Right"><i class="fas fa-chevron-right"></i></button>
             </div>
        </section>

        <!-- ---------- OUTDOOR PLANTS LIST (c14 Card) ---------- -->
        <section class="container product-carousel">
             <div class="section-header">
                 <h2 class="section-title">Outdoor Plants</h2>
                 <a href="order_now.php?category=Outdoor" class="view-all-link">View All &rarr;</a>
             </div>
             <div class="carousel-wrapper">
                 <button class="scroll-btn left" aria-label="Scroll Left"><i class="fas fa-chevron-left"></i></button>
                 <div class="product-grid">
                    <?php if ($outdoor_result->num_rows > 0): ?>
                        <?php while ($product = $outdoor_result->fetch_assoc()): ?>
                            <div class="card c14">
                                <?php $image_path = !empty($product['image_url']) ? $product['image_url'] : 'Images/placeholder.png'; ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <?php if (!empty($product['offer_price']) && $product['offer_price'] > 0): ?>
                                     <p class="price">৳<?php echo number_format($product['offer_price'], 2); ?></p>
                                     <p class="oldprice"><del>৳<?php echo number_format($product['price'], 2); ?></del>
                                         <?php if ($product['price'] > 0) { $discount = (($product['price'] - $product['offer_price']) / $product['price']) * 100; echo ' (' . number_format($discount, 0) . '% off)'; } ?>
                                     </p>
                                 <?php else: ?>
                                     <p class="price">৳<?php echo number_format($product['price'], 2); ?></p>
                                     <p class="oldprice">&nbsp;</p>
                                 <?php endif; ?>
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="card-button-link"><button>View Details</button></a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="carousel-empty-message">No 'Outdoor' plants added yet.</p>
                    <?php endif; ?>
                 </div>
                 <button class="scroll-btn right" aria-label="Scroll Right"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>
        
        <!-- ---------- TOOLS & POTS (NEW SECTION - c14 Card) ---------- -->
        <section class="container product-carousel">
             <div class="section-header">
                 <h2 class="section-title">Tools & Pots</h2>
                 <a href="order_now.php?category=Tools" class="view-all-link">View All &rarr;</a>
             </div>
              <div class="carousel-wrapper">
                 <button class="scroll-btn left" aria-label="Scroll Left"><i class="fas fa-chevron-left"></i></button>
                 <div class="product-grid">
                    <?php if ($tools_result->num_rows > 0): ?>
                        <?php while ($product = $tools_result->fetch_assoc()): ?>
                            <!-- Using c14 card style, same as Outdoor -->
                            <div class="card c14">
                                <?php $image_path = !empty($product['image_url']) ? $product['image_url'] : 'Images/placeholder.png'; ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy">
                                <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                                <?php if (!empty($product['offer_price']) && $product['offer_price'] > 0): ?>
                                     <p class="price">৳<?php echo number_format($product['offer_price'], 2); ?></p>
                                     <p class="oldprice"><del>৳<?php echo number_format($product['price'], 2); ?></del>
                                         <?php if ($product['price'] > 0) { $discount = (($product['price'] - $product['offer_price']) / $product['price']) * 100; echo ' (' . number_format($discount, 0) . '% off)'; } ?>
                                     </p>
                                 <?php else: ?>
                                     <p class="price">৳<?php echo number_format($product['price'], 2); ?></p>
                                     <p class="oldprice">&nbsp;</p>
                                 <?php endif; ?>
                                <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="card-button-link"><button>View Details</button></a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="carousel-empty-message">No 'Tools' or 'Pots' added yet.</p>
                    <?php endif; ?>
                 </div>
                 <button class="scroll-btn right" aria-label="Scroll Right"><i class="fas fa-chevron-right"></i></button>
            </div>
        </section>

        <!-- ---------- OUR SERVICES SECTION ---------- -->
        <section class="container services-section">
            <h2 class="section-title">Our Services in Bangladesh</h2>
            <div class="service-grid">
                <div class="service-card">
                    <h3>Full Decoration Service</h3>
                    <p>We design and decorate your home or corporate office with the perfect selection of plants, creating a vibrant, natural atmosphere.</p>
                </div>
                <div class="service-card">
                    <h3>Take Care Packages</h3>
                    <p>We offer weekly or monthly check-ups for your plants at home or the office, ensuring they stay healthy and beautiful.</p>
                </div>
                <div class="service-card">
                    <h3>Nationwide Home Delivery</h3>
                    <p>Order from home! We deliver plants safely all across Bangladesh.</p>
                </div>
                <div class="service-card">
                    <h3>Wholesale Available</h3>
                    <p>Special pricing for bulk orders, corporate clients, and other nurseries. Contact us for details.</p>
                </div>
            </div>
        </section>

        <!-- ---------- REVIEWS SECTION (DYNAMIC) ---------- -->
        <section class="container reviews-section">
            <h2 class="section-title">What Our Customers Say</h2>
            <div class="review-grid">
                <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                    <?php while ($review = $reviews_result->fetch_assoc()): ?>
                        <div class="review-card">
                            <div class="stars"><?php echo str_repeat('★', $review['rating']); ?><?php echo str_repeat('☆', 5 - $review['rating']); ?></div>
                            <p><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            <strong>- <?php echo htmlspecialchars($review['username']); ?></strong>
                             <span style="font-size: 0.9em; color: #777; margin-left: 5px; display: block; margin-top: 5px;">
                                <?php echo date('F j, Y', strtotime($review['created_at'])); ?>
                             </span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; width: 100%; color: #555;">No customer reviews yet. Be the first to <a href="order_now.php" style="color: var(--brand-color);">buy a plant</a> and leave a review!</p>
                <?php endif; ?>
            </div>
        </section>

    </main>

    <?php include 'footer.php'; ?>

    <!-- JavaScript for Carousel Buttons -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const carousels = document.querySelectorAll('.carousel-wrapper');

            carousels.forEach(carousel => {
                const productGrid = carousel.querySelector('.product-grid');
                const leftButton = carousel.querySelector('.scroll-btn.left');
                const rightButton = carousel.querySelector('.scroll-btn.right');
                // Calculate card width dynamically if possible, fallback to fixed
                let cardWidth = 280; // Default
                const firstCard = productGrid.querySelector('.card');
                if (firstCard) {
                    const cardStyle = window.getComputedStyle(firstCard);
                    const cardMargin = parseFloat(cardStyle.marginRight) || 0; // Or gap if using grid gap
                    cardWidth = firstCard.offsetWidth + cardMargin; 
                }
                const scrollAmount = cardWidth * 2; // Scroll by two cards worth

                leftButton.addEventListener('click', () => {
                    productGrid.scrollBy({ left: -scrollAmount, behavior: 'smooth' });
                });

                rightButton.addEventListener('click', () => {
                     productGrid.scrollBy({ left: scrollAmount, behavior: 'smooth' });
                });

                // Function to show/hide buttons based on scroll position
                function checkScrollButtons() {
                    const maxScrollLeft = productGrid.scrollWidth - productGrid.clientWidth;
                    // Need a tolerance because scrollLeft might not reach exact max
                    const tolerance = 5; 
                    
                    if (productGrid.scrollWidth <= productGrid.clientWidth + tolerance) { // Content doesn't overflow
                        leftButton.style.display = 'none';
                        rightButton.style.display = 'none';
                    } else {
                         leftButton.style.display = 'flex'; // Use flex to match original style
                         rightButton.style.display = 'flex';
                         
                         // Hide left if at the beginning
                         leftButton.style.visibility = productGrid.scrollLeft <= tolerance ? 'hidden' : 'visible';
                         // Hide right if at the end
                         rightButton.style.visibility = productGrid.scrollLeft >= maxScrollLeft - tolerance ? 'hidden' : 'visible';
                    }
                }

                // Check on load and on scroll
                 checkScrollButtons();
                 productGrid.addEventListener('scroll', checkScrollButtons);
                 // Also check on window resize
                 window.addEventListener('resize', checkScrollButtons); 
            });

             // Smooth scroll for the down arrow in hero
             const scrollDown = document.querySelector('.scroll-down-indicator');
             if (scrollDown) {
                 scrollDown.addEventListener('click', function(e) {
                     e.preventDefault();
                     const targetElement = document.querySelector(this.getAttribute('href'));
                     if (targetElement) {
                         targetElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
                     }
                 });
             }
        });
    </script>

</body>
</html>

