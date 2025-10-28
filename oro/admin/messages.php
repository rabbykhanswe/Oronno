<?php
$page_title = 'View Messages';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

$message = '';
$message_type = 'info';

// --- Handle Mark as Read ---
if (isset($_GET['action']) && $_GET['action'] == 'mark_read' && isset($_GET['id'])) {
    $message_id = intval($_GET['id']);
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    $stmt->close();
    // No message needed, just redirect to clean the URL
    header("Location: messages.php");
    exit();
}

// --- Handle Delete ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $message_id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    if ($stmt->execute()) {
        $message = "Message deleted successfully.";
        $message_type = 'success';
    } else {
        $message = "Error deleting message.";
        $message_type = 'error';
    }
    $stmt->close();
}


// --- Fetch All Messages ---
// Show unread messages first, then by most recent
$sql = "SELECT id, name, email, message, created_at, is_read 
        FROM messages 
        ORDER BY is_read ASC, created_at DESC";
$result = $conn->query($sql);
$messages = $result->fetch_all(MYSQLI_ASSOC);

?>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?>
<div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<div class="messages-container">
    <?php if (empty($messages)): ?>
        <div class="cart-empty-message">
            <h2>No Messages Found</h2>
            <p>You have not received any messages from your contact form yet.</p>
        </div>
    <?php else: ?>
        <?php foreach ($messages as $msg): ?>
            <div class="message-card <?php echo ($msg['is_read'] == 0) ? 'unread' : 'read'; ?>">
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
                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                </div>
                <div class="message-actions">
                    <?php if ($msg['is_read'] == 0): ?>
                        <a href="messages.php?action=mark_read&id=<?php echo $msg['id']; ?>" class="admin-btn-secondary">Mark as Read</a>
                    <?php endif; ?>
                    <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="admin-btn-secondary">Reply</a>
                    <a href="messages.php?action=delete&id=<?php echo $msg['id']; ?>" class="admin-btn-danger" onclick="return confirm('Are you sure you want to delete this message?');">Delete</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'admin_footer.php'; ?>
