<?php
$page_title = 'Manage Reviews';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

$message = '';
$message_type = 'info';

// --- Handle Approve ---
if (isset($_GET['action']) && $_GET['action'] == 'approve' && isset($_GET['id'])) {
    $review_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?");
    $stmt->bind_param("i", $review_id);
    $stmt->execute();
    $stmt->close();
    $message = "Review approved successfully.";
    $message_type = 'success';
}

// --- Handle Delete ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $review_id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->bind_param("i", $review_id);
    if ($stmt->execute()) {
        $message = "Review deleted successfully.";
        $message_type = 'success';
    } else {
        $message = "Error deleting review.";
        $message_type = 'error';
    }
    $stmt->close();
}


// --- Fetch All Reviews ---
// Join with users and products to get names
$sql = "SELECT r.id, r.rating, r.comment, r.created_at, r.is_approved, 
               u.username, p.name as product_name, p.id as product_id
        FROM reviews r
        JOIN users u ON r.user_id = u.id
        JOIN products p ON r.product_id = p.id
        ORDER BY r.is_approved ASC, r.created_at DESC";
$result = $conn->query($sql);
$reviews = $result->fetch_all(MYSQLI_ASSOC);

?>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?>
<div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<div class="reviews-container">
    <?php if (empty($reviews)): ?>
        <div class="cart-empty-message">
            <h2>No Reviews Found</h2>
            <p>Your customers have not left any reviews yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($reviews as $review): ?>
            <!-- We can re-use the message-card style for this -->
            <div class="message-card <?php echo ($review['is_approved'] == 0) ? 'unread' : 'read'; ?>">
                <div class="message-header">
                    <div class="message-sender">
                        <strong>Product:</strong> 
                        <a href="../product_detail.php?id=<?php echo $review['product_id']; ?>" target="_blank">
                            <?php echo htmlspecialchars($review['product_name']); ?>
                        </a>
                    </div>
                    <div class="message-date">
                        <?php echo date('F j, Y, g:i a', strtotime($review['created_at'])); ?>
                    </div>
                </div>
                
                <div class="review-card-admin-body">
                    <div class="review-rating-admin">
                        <strong>User:</strong> <?php echo htmlspecialchars($review['username']); ?><br>
                        <strong>Rating:</strong> 
                        <span class="stars" style="color: #f39c12; font-size: 1.1rem;">
                            <?php echo str_repeat('★', $review['rating']); ?><?php echo str_repeat('☆', 5 - $review['rating']); ?>
                        </span>
                    </div>
                    <div class="message-body" style="padding-top: 0;">
                        <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                    </div>
                </div>

                <div class="message-actions">
                    <?php if ($review['is_approved'] == 0): ?>
                        <a href="reviews.php?action=approve&id=<?php echo $review['id']; ?>" class="admin-btn-secondary" style="background-color: var(--brand-color); color: white;">Approve</a>
                    <?php endif; ?>
                    <a href="reviews.php?action=delete&id=<?php echo $review['id']; ?>" class="admin-btn-danger" onclick="return confirm('Are you sure you want to delete this review?');">Delete</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'admin_footer.php'; ?>
