<?php
include 'db_connect.php'; // This already starts the session

// Fetch all blog posts from the database
// We join with the 'admins' table to get the author's name
$sql = "
    SELECT 
        bp.id, 
        bp.title, 
        bp.content, 
        bp.image_url, 
        bp.created_at, 
        a.username as author_name
    FROM blog_posts bp
    JOIN admins a ON bp.author_id = a.id
    ORDER BY bp.created_at DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Oronno Plants Blog</h1>
        <p style="text-align: center; max-width: 600px; margin: -20px auto 40px auto; color: #555;">
            Plant care tips, home decoration ideas, and the latest news from our nursery.
        </p>

        <div class="blog-container">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($post = $result->fetch_assoc()): ?>
                    <article class="blog-post-card">
                        <div class="blog-card-image">
                            <a href="single_post.php?id=<?php echo $post['id']; ?>">
                                <?php 
                                // Use the correct image path. Images are in the /uploads/ folder.
                                $image_path = !empty($post['image_url']) ? $post['image_url'] : 'Images/placeholder.png'; // Assuming 'placeholder.png' is in your 'Images' folder
                                ?>
                                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                            </a>
                        </div>
                        <div class="blog-card-content">
                            <div class="blog-card-meta">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($post['author_name']); ?></span>
                                <span><i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($post['created_at'])); ?></span>
                            </div>
                            <h2 class="blog-card-title">
                                <a href="single_post.php?id=<?php echo $post['id']; ?>"><?php echo htmlspecialchars($post['title']); ?></a>
                            </h2>
                            <p class="blog-card-excerpt">
                                <?php
                                // Create a short excerpt (first 150 characters)
                                echo htmlspecialchars(substr(strip_tags($post['content']), 0, 150)) . '...';
                                ?>
                            </p>
                            <a href="single_post.php?id=<?php echo $post['id']; ?>" class="btn-read-more">Read More &rarr;</a>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="cart-empty-message">
                    <h2>No Blog Posts Yet</h2>
                    <p>We're working on new content. Please check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>
