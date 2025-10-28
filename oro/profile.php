<?php
include 'db_connect.php'; // This already starts the session

// This page is for logged-in users only.
if (!isset($_SESSION['user_id'])) {
    // Save the current page to redirect back to
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch current user data to display
$stmt_user = $conn->prepare("SELECT username, email, phone, address, profile_pic, created_at FROM users WHERE id = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows == 0) {
    // If user not found, something is wrong. Log them out.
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
    <title>My Profile - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <h1 class="section-title">My Profile</h1>
        
        <div class="profile-display-container">
            
            <div class="profile-card">
                <div class="profile-pic-large-container">
                    <img src="<?php echo htmlspecialchars(!empty($user['profile_pic']) ? $user['profile_pic'] : 'default.png'); ?>" alt="Profile Picture" class="profile-pic-large">
                </div>
                
                <div class="profile-info">
                    <h2 class="profile-username"><?php echo htmlspecialchars($user['username']); ?></h2>
                    
                    <div class="profile-info-item">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    
                    <div class="profile-info-item">
                        <i class="fas fa-phone"></i>
                        <span><?php echo htmlspecialchars(!empty($user['phone']) ? $user['phone'] : 'Not provided'); ?></span>
                    </div>
                    
                    <div class="profile-info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <p><?php echo htmlspecialchars(!empty($user['address']) ? $user['address'] : 'Not provided'); ?></p>
                    </div>
                    
                     <div class="profile-info-item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Member since: <?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>
                
                <div class="profile-actions">
                    <a href="profile_edit.php" class="auth-btn">Edit Profile & Password</a>
                    <a href="order.php" class="auth-btn auth-btn-secondary">View Order History</a>
                </div>
            </div>

        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>

