<?php
include 'db_connect.php'; // This already starts the session

// This page is for logged-in users only.
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// 1. Handle Profile Update
if (isset($_POST['update_profile'])) {
    
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Get existing image
    $stmt_img = $conn->prepare("SELECT profile_pic FROM users WHERE id = ?");
    $stmt_img->bind_param("i", $user_id);
    $stmt_img->execute();
    $result_img = $stmt_img->get_result();
    $user_data = $result_img->fetch_assoc();
    $upload_path = $user_data['profile_pic']; // Default to existing
    $stmt_img->close();

    // Basic validation
    if (empty($username) || empty($email)) {
        $message = "Username and Email cannot be empty.";
        $message_type = 'error';
    } else {
        // Check if email already exists for ANOTHER user
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt_check->bind_param("si", $email, $user_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $message = "This email address is already in use by another account.";
            $message_type = 'error';
        } else {
            // Handle new profile picture upload
            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
                $target_dir = "uploads/profiles/";
                // Ensure the directory exists
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                
                $filename = basename(time() . "_" . $_FILES["profile_pic"]["name"]);
                $target_file = $target_dir . $filename;
                $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                // Check if image file is a actual image or fake image
                if(getimagesize($_FILES["profile_pic"]["tmp_name"]) === false) {
                    $message = "File is not an image.";
                    $message_type = 'error';
                } elseif ($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg") {
                    $message = "Sorry, only JPG, JPEG, & PNG files are allowed.";
                    $message_type = 'error';
                } else {
                    if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                        $upload_path = $target_file; // Store the new path
                        
                        // Delete old picture if it's not the default
                        if ($user_data['profile_pic'] != 'default.png' && file_exists($user_data['profile_pic'])) {
                            unlink($user_data['profile_pic']);
                        }
                    } else {
                        $message = "Sorry, there was an error uploading your file.";
                        $message_type = 'error';
                    }
                }
            }

            // If no error during upload, proceed with database update
            if (empty($message)) {
                $stmt_update = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ?, address = ?, profile_pic = ? WHERE id = ?");
                $stmt_update->bind_param("sssssi", $username, $email, $phone, $address, $upload_path, $user_id);
                
                if ($stmt_update->execute()) {
                    $message = "Profile updated successfully! <a href='profile.php'>View Profile</a>";
                    $message_type = 'success';
                    // Update session variable as well
                    $_SESSION['username'] = $username;
                } else {
                    $message = "Error updating profile: " . $conn->error;
                    $message_type = 'error';
                }
                $stmt_update->close();
            }
        }
        $stmt_check->close();
    }
}

// 2. Handle Password Change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = "All password fields are required.";
        $message_type = 'error';
    } elseif ($new_password !== $confirm_password) {
        $message = "New password and confirm password do not match.";
        $message_type = 'error';
    } else {
        $stmt_pass = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt_pass->bind_param("i", $user_id);
        $stmt_pass->execute();
        $result_pass = $stmt_pass->get_result();
        $user_data_pass = $result_pass->fetch_assoc();
        
        if ($user_data_pass && password_verify($current_password, $user_data_pass['password_hash'])) {
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $stmt_update_pass = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt_update_pass->bind_param("si", $new_password_hash, $user_id);
            
            if ($stmt_update_pass->execute()) {
                $message = "Password changed successfully!";
                $message_type = 'success';
            } else {
                $message = "Error changing password: " . $conn->error;
            }
            $stmt_update_pass->close();
        } else {
            $message = "Incorrect current password.";
            $message_type = 'error';
        }
        $stmt_pass->close();
    }
}

// 3. Fetch current user data to display in the form
$stmt_user = $conn->prepare("SELECT username, email, phone, address, profile_pic FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows == 0) {
    session_destroy();
    header("Location: login.php");
    exit();
}
$user = $result_user->fetch_assoc();
$stmt_user->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit My Profile - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">Edit Profile</h1>
        
        <div class="profile-container">
            
            <!-- Message Area -->
            <?php if ($message): ?>
            <div class="form-message <?php echo $message_type; ?>" style="margin-bottom: 20px;">
                <?php echo $message; // Allow HTML for the "View Profile" link ?>
            </div>
            <?php endif; ?>

            <!-- Form 1: Update Profile Details -->
            <div class="auth-form-container profile-form">
                <h2>Update Your Details</h2>
                <!-- We need enctype for file uploads -->
                <form action="profile_edit.php" method="POST" enctype="multipart/form-data">
                    
                    <!-- New Profile Picture Section -->
                    <div class="profile-pic-uploader">
                        <label for="profile_pic">
                            <img src="<?php echo htmlspecialchars(!empty($user['profile_pic']) ? $user['profile_pic'] : 'default.png'); ?>" alt="Profile Picture" class="profile-pic-preview">
                            <span>Click to change profile picture</span>
                        </label>
                        <input type="file" id="profile_pic" name="profile_pic" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="4"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="auth-btn">Update Profile</button>
                </form>
            </div>

            <!-- Form 2: Change Password -->
            <div class="auth-form-container profile-form">
                <h2>Change Password</h2>
                <form action="profile_edit.php" method="POST">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                    <button type="submit" name="change_password" class="auth-btn">Change Password</button>
                </form>
            </div>
        </div>
    </main>
    
    <!-- Script to show image preview -->
    <script>
        document.getElementById('profile_pic').onchange = function (evt) {
            var reader = new FileReader();
            reader.onload = function (e) {
                // get the preview image tag and update its src
                document.querySelector('.profile-pic-preview').src = e.target.result;
            };
            // read the input file as a data URL
            reader.readAsDataURL(this.files[0]);
        };
    </script>

    <?php include 'footer.php'; ?>

</body>
</html>

