<?php
include 'db_connect.php'; // This already starts the session

$message = '';
$message_type = 'error';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit();
}

// **********************************
// ***** THIS IS THE NEW LOGIC *****
// **********************************
// If no explicit redirect is given, store the page they came from (the referer)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_GET['redirect'])) {
    if (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
        
        $referer_url = $_SERVER['HTTP_REFERER'];
        // Make sure $referer_host isn't null before comparing
        $referer_host = parse_url($referer_url, PHP_URL_HOST) ?? '';
        $server_host = $_SERVER['HTTP_HOST'];

        // Only store if it's from our site and not a login/register page
        if ($referer_host == $server_host && 
            !str_contains($referer_url, 'login.php') && 
            !str_contains($referer_url, 'register.php')) 
        {
            $_SESSION['login_referer_url'] = $referer_url;
        } else {
            // It's from login/register, so we don't want to redirect back
            unset($_SESSION['login_referer_url']);
        }
    } else {
        // No redirect and no referer, clear any old redirect
        unset($_SESSION['login_referer_url']);
    }
}
// **********************************
// ***** END OF NEW LOGIC *****
// **********************************


// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $message = "Please fill in all fields.";
    } else {
        // Find user by email
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $user['password_hash'])) {
                // Password is correct!
                
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['profile_pic'] = $user['profile_pic']; // Store profile pic in session

                // **********************************
                // ***** THIS IS THE FIX *****
                // **********************************
                
                $redirect_to = 'profile.php'; // Default

                // 1. Check for the explicit ?redirect= parameter (from product/blog pages)
                if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                    
                    $redirect_url = $_GET['redirect'];
                    // Simple security check to prevent redirecting to other websites
                    if (parse_url($redirect_url, PHP_URL_HOST) === NULL) {
                        $redirect_to = $redirect_url;
                    }

                // 2. Check for the referer URL stored in session (from navbar link)
                } else if (isset($_SESSION['login_referer_url']) && !empty($_SESSION['login_referer_url'])) {
                    
                    $redirect_to = $_SESSION['login_referer_url'];
                    unset($_SESSION['login_referer_url']); // Clear it after use
                }

                header("Location: " . $redirect_to);
                exit();
                // **********************************
                // ***** END OF FIX *****
                // **********************************

            } else {
                $message = "Invalid email or password.";
            }
        } else {
            $message = "Invalid email or password.";
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Oronno Plants</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>

    <?php include 'navbar.php'; ?>

    <main class="container">
        <div class="auth-container">
            <h1 class="section-title">Login</h1>
            
            <?php if ($message): ?>
            <div class="form-message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <!-- We must keep the ?redirect=... in the form action URL! -->
            <form action="login.php<?php echo isset($_GET['redirect']) ? '?redirect=' . htmlspecialchars($_GET['redirect']) : ''; ?>" method="POST">
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="auth-btn">Login</button>
            </form>
            
            <p class="auth-switch">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>


