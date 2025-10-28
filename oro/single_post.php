<?php
include 'db_connect.php'; // This already starts the session

$post_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$message_type = '';

if ($post_id == 0) {
    header("Location: blog.php");
    exit();
}

// Handle Comment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    if (isset($_SESSION['user_id'])) {
        $comment = trim($_POST['comment']);
        $user_id = $_SESSION['user_id'];

        if (!empty($comment)) {
            
            // ******************* THIS IS THE FIX (1 of 2) *******************
            // Changed 'comments' to 'blog_comments'
            // *****************************************************************
            $sql_insert = "INSERT INTO blog_comments (post_id, user_id, comment) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            $stmt->bind_param("iis", $post_id, $user_id, $comment);
            
            if ($stmt->execute()) {
                $message = "Your comment has been posted!";
                $message_type = 'success';
            } else {
                $message = "Error posting comment: " . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        } else {
            $message = "Comment cannot be empty.";
            $message_type = 'error';
        }
    } else {
        $message = "You must be logged in to comment.";
        $message_type = 'error';
    }
}


// Fetch the main blog post
$sql_post = "
    SELECT 
        bp.id, 
        bp.title, 
        bp.content, 
        bp.image_url, 
        bp.created_at, 
        a.username as author_name
    FROM blog_posts bp
    JOIN admins a ON bp.author_id = a.id
    WHERE bp.id = ?
";
$stmt_post = $conn->prepare($sql_post);
$stmt_post->bind_param("i", $post_id);
$stmt_post->execute();
$result_post = $stmt_post->get_result();

if ($result_post->num_rows == 0) {
    header("Location: blog.php");
    exit();
}
$post = $result_post->fetch_assoc();

// Fetch comments for this post
// ******************* THIS IS THE FIX (2 of 2) *******************
// Changed 'comments' to 'blog_comments'
// *****************************************************************
$sql_comments = "
    SELECT 
        c.comment, c.created_at, u.username 
    FROM blog_comments AS c
    JOIN users AS u ON c.user_id = u.id
    WHERE c.post_id = ?
    ORDER BY c.created_at DESC
";
$stmt_comments = $conn->prepare($sql_comments);
$stmt_comments->bind_param("i", $post_id);
$stmt_comments->execute();
$result_comments = $stmt_comments->get_result();
$comments = $result_comments->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?> - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <div class="single-post-container">
            <article class="single-post-content">
                <h1 class="single-post-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                
                <div class="blog-card-meta">
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($post['author_name']); ?></span>
                    <span><i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y', strtotime($post['created_at'])); ?></span>
                </div>
                
                <?php if (!empty($post['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" class="single-post-image">
                <?php endif; ?>
                
                <div class="post-body">
                    <?php echo $post['content']; // This is from TinyMCE, so it's safe to output HTML ?>
                </div>
            </article>

            <hr class="post-divider">

            <!-- Comment Section -->
            <section class="comment-section">
                <h2 class="comment-title">Comments (<?php echo count($comments); ?>)</h2>

                <!-- Comment Form -->
                <div class="comment-form-container">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <h3>Leave a Comment</h3>
                        
                        <?php if ($message): ?>
                        <div class="form-message <?php echo $message_type; ?>">
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                        <?php endif; ?>

                        <form action="single_post.php?id=<?php echo $post_id; ?>" method="POST">
                            <div class="form-group">
                                <label for="comment">Your Comment</label>
                                <textarea id="comment" name="comment" rows="5" required></textarea>
                            </div>
                            <button type="submit" name="submit_comment" class="auth-btn">Post Comment</button>
                        </form>
                    <?php else: ?>
                        <div class="comment-login-prompt">
                            <p><a href="login.php?redirect=single_post.php?id=<?php echo $post_id; ?>">Log in</a> to post a comment.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Comment List -->
                <div class="comment-list">
                    <?php if (empty($comments)): ?>
                        <p>Be the first to comment on this post!</p>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="comment-card">
                                <div class="comment-author"><?php echo htmlspecialchars($comment['username']); ?></div>
                                <div class="comment-date"><?php echo date('F j, Y, g:i a', strtotime($comment['created_at'])); ?></div>
                                <p class="comment-body"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

