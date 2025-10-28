<?php
$page_title = 'Manage Blog Posts';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

$message = '';
$message_type = '';

// Handle Delete Request
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    // First, get the image URL to delete the file
    $stmt_select = $conn->prepare("SELECT image_url FROM blog_posts WHERE id = ?");
    $stmt_select->bind_param("i", $delete_id);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();
    
    if ($result_select->num_rows > 0) {
        $row = $result_select->fetch_assoc();
        $image_to_delete = $row['image_url'];

        // Now, delete the post from the database
        $stmt_delete = $conn->prepare("DELETE FROM blog_posts WHERE id = ?");
        $stmt_delete->bind_param("i", $delete_id);
        
        if ($stmt_delete->execute()) {
            // After successful DB delete, delete the image file
            if (!empty($image_to_delete) && file_exists('../' . $image_to_delete)) {
                unlink('../' . $image_to_delete);
            }
            $message = "Blog post deleted successfully.";
            $message_type = 'success';
        } else {
            $message = "Error deleting post: " . $conn->error;
            $message_type = 'error';
        }
        $stmt_delete->close();
    } else {
        $message = "Post not found.";
        $message_type = 'error';
    }
    $stmt_select->close();
}


// --- NEW SEARCH LOGIC ---
$search_term = '';
$sql_where = '';
$params = [];
$types = '';

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = trim($_GET['search']);
    // Use LIKE to find partial matches
    $sql_where = " WHERE bp.title LIKE ? ";
    // Add wildcards to the search term
    $search_like = '%' . $search_term . '%';
    $params[] = &$search_like; // Add by reference
    $types .= 's'; // 's' for string
}
// --- END NEW SEARCH LOGIC ---


$sql = "
    SELECT 
        bp.id, 
        bp.title, 
        bp.created_at, 
        bp.image_url,
        a.username AS author_name 
    FROM blog_posts AS bp
    JOIN admins AS a ON bp.author_id = a.id
    $sql_where  -- <-- ADDED THE WHERE CLAUSE HERE
    ORDER BY bp.created_at DESC
";

// --- MODIFIED QUERY EXECUTION ---
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    // Bind parameters dynamically
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
// --- END MODIFIED QUERY EXECUTION ---

?>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?>
<div class="admin-form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<!-- NEW SEARCH AND ADD CONTAINER -->
<div class="admin-search-container">
    <a href="post_form.php" class="admin-btn-primary" style="display: inline-block;">+ Add New Post</a>
    
    <form action="blog_posts.php" method="GET" class="admin-search-form">
        <input type="text" name="search" placeholder="Search by title..." value="<?php echo htmlspecialchars($search_term); ?>">
        <button type="submit" class="admin-btn-secondary">Search</button>
        <?php if (!empty($search_term)): ?>
            <a href="blog_posts.php" class="admin-btn-secondary" style="background-color: #f0f0f0;">Clear</a>
        <?php endif; ?>
    </form>
</div>


<div class="admin-table-container">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Author</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <!-- ******************* THIS IS THE FIX ******************* -->
                        <!-- 1. Added `../` to the path -->
                        <!-- 2. Used the correct `admin-table-img` class -->
                        <!-- ******************************************************* -->
                        <?php 
                        $image_path = !empty($row['image_url']) ? '../' . $row['image_url'] : '../Images/placeholder.png'; 
                        ?>
                        <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>" class="admin-table-img">
                    </td>
                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                    
                    <!-- ******************* THIS IS THE FIX ******************* -->
                    <!-- Changed from `author` to `author_name` -->
                    <!-- ******************************************************* -->
                    <td><?php echo htmlspecialchars($row['author_name']); ?></td>
                    
                    <td><?php echo date('F j, Y', strtotime($row['created_at'])); ?></td>
                    <td class="admin-table-actions">
                        <!-- These buttons will now be styled by the CSS -->
                        <a href="post_form.php?edit=<?php echo $row['id']; ?>" class="admin-btn-secondary">Edit</a>
                        <a href="blog_posts.php?delete=<?php echo $row['id']; ?>" class="admin-btn-danger" onclick="return confirm('Are you sure you want to delete this post?');">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <?php if (!empty($search_term)): ?>
                        <td colspan="5">No posts found matching "<?php echo htmlspecialchars($search_term); ?>".</td>
                    <?php else: ?>
                        <td colspan="5">No blog posts found. <a href="post_form.php">Add one now!</a></td>
                    <?php endif; ?>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include 'admin_footer.php'; ?>

