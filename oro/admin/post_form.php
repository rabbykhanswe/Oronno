<?php
$page_title = 'Add/Edit Blog Post';
include 'auth.php'; // This connects to the db and checks for admin login
include 'admin_header.php';

// Include TinyMCE for the content editor
echo '<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>';
echo '<script>
  tinymce.init({
    selector: \'textarea#content\',
    plugins: \'lists link image media code help wordcount\',
    toolbar: \'undo redo | styles | bold italic | bullist numlist | link image | code\',
    height: 400
  });
</script>';

$message = '';
$message_type = '';
$edit_id = null;
$post = ['title' => '', 'content' => '', 'image_url' => ''];

// Check if this is an EDIT request
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $page_title = 'Edit Post';

    $stmt = $conn->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $post = $result->fetch_assoc();
    } else {
        $message = "Post not found.";
        $message_type = 'error';
        $edit_id = null; // Reset to "add new" mode
    }
    $stmt->close();
}

// Check if form is SUBMITTED
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Get data from POST
    $title = $_POST['title'];
    $content = $_POST['content'];
    $edit_id = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : null;
    $existing_image_url = $_POST['existing_image_url'];
    $upload_path = $existing_image_url; // Default to existing
    
    // ******************* THIS IS THE FIX *******************
    // We get the logged-in admin's ID from the session
    // This assumes 'admin_id' was set during admin login (in auth.php)
    $author_id = $_SESSION['admin_id'];
    // *******************************************************

    // 2. Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../uploads/"; // Go UP one level to the 'uploads' folder
        $filename = basename(time() . "_" . $_FILES["image"]["name"]);
        $target_file = $target_dir . $filename;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "gif") {
            $message = "Sorry, only JPG, JPEG, PNG & GIF files are allowed.";
            $message_type = 'error';
        } else {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $upload_path = "uploads/" . $filename; // Store the relative path
                
                if (!empty($existing_image_url) && $existing_image_url != $upload_path && file_exists('../' . $existing_image_url)) {
                    unlink('../' . $existing_image_url);
                }
            } else {
                $message = "Sorry, there was an error uploading your file.";
                $message_type = 'error';
            }
        }
    }

    // 3. Process database query IF no error so far
    if (empty($message)) {
        if ($edit_id) {
            // This is an UPDATE
            // ******************* THIS IS THE FIX *******************
            // Changed `author` to `author_id` and updated bind_param
            // *******************************************************
            $sql = "UPDATE blog_posts SET 
                        title = ?, 
                        content = ?, 
                        image_url = ?,
                        author_id = ?
                    WHERE id = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssii", $title, $content, $upload_path, $author_id, $edit_id);
            $action = 'updated';

        } else {
            // No edit_id, so this is an INSERT
            // ******************* THIS IS THE FIX *******************
            // Changed `author` to `author_id` and updated bind_param
            // *******************************************************
            $sql = "INSERT INTO blog_posts (title, content, author_id, image_url) 
                    VALUES (?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssis", $title, $content, $author_id, $upload_path);
            $action = 'added';
        }

        // 4. Execute and give feedback
        if ($stmt->execute()) {
            $message = "Blog post $action successfully.";
            $message_type = 'success';
            // If it was a new post, we reset the form
            if ($action == 'added') {
                $post = ['title' => '', 'content' => '', 'image_url' => ''];
                $edit_id = null;
            } else {
                // Refresh post data after update
                $post['title'] = $title;
                $post['content'] = $content;
                $post['image_url'] = $upload_path;
            }
        } else {
            $message = "Error: " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}
?>

<div class="admin-form-container">
    <h1><?php echo $page_title; ?></h1>

    <?php if ($message): ?>
    <div class="admin-form-message <?php echo $message_type; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>

    <form action="post_form.php<?php echo $edit_id ? '?edit=' . $edit_id : ''; ?>" method="POST" enctype="multipart/form-data">
        
        <!-- Hidden fields -->
        <?php if ($edit_id): ?>
            <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">
        <?php endif; ?>
        <input type="hidden" name="existing_image_url" value="<?php echo htmlspecialchars($post['image_url']); ?>">

        <div class="admin-form-group">
            <label for="title">Post Title</label>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
        </div>
        
        <div class="admin-form-group">
            <label for="content">Full Content</label>
            <textarea id="content" name="content" rows="15"><?php echo htmlspecialchars($post['content']); ?></textarea>
        </div>
        
        <div class="admin-form-group">
            <label for="image">Main Image</label>
            <input type="file" id="image" name="image" accept="image/*">
            <?php if ($post['image_url']): ?>
                <p style="font-size: 0.9em; margin-top: 5px;">Current image: <?php echo htmlspecialchars(basename($post['image_url'])); ?></p>
            <?php endif; ?>
        </div>
        
        <button type="submit" class="admin-btn-primary">
            <?php echo $edit_id ? 'Update Post' : 'Add Post'; ?>
        </button>
    </form>
</div>

<?php include 'admin_footer.php'; ?>

