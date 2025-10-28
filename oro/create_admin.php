<?php
include 'db_connect.php'; // Get the database connection

// --- THIS IS WHERE YOU SET THE CREDENTIALS ---
$admin_username = 'admin';
$admin_password = 'admin';
// ---

// Hash the password for security
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

echo "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'>";
echo "<title>Admin Setup</title><style>body{font-family: Arial, sans-serif; padding: 20px; line-height: 1.6;}</style></head><body>";
echo "<h1>Oronno Admin Account Setup</h1>";

// Check if admin user already exists
$stmt_check = $conn->prepare("SELECT id FROM admins WHERE username = ?");
$stmt_check->bind_param("s", $admin_username);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    echo "<p style='color: orange; font-weight: bold;'>An admin account with the username '{$admin_username}' already exists. No new account was created.</p>";
    echo "<p>You can log in at: <a href='admin/login.php'>admin/login.php</a></p>";
} else {
    // Create the new admin user
    // --- THIS IS THE FIXED LINE ---
    $stmt_create = $conn->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
    $stmt_create->bind_param("ss", $admin_username, $hashed_password);
    
    if ($stmt_create->execute()) {
        echo "<p style='color: green; font-weight: bold;'>Success! Your admin account has been created.</p>";
        echo "<p><strong>Username:</strong> " . htmlspecialchars($admin_username) . "</p>";
        echo "<p><strong>Password:</strong> " . htmlspecialchars($admin_password) . "</p>";
        echo "<p>You can now log in at: <a href='admin/login.php'>admin/login.php</a></S>";
        echo "<h2 style='color: red;'>VERY IMPORTANT: Please DELETE this file (create_admin.php) from your server right now!</h2>";
    } else {
        echo "<p style='color: red; font-weight: bold;'>Error: Could not create the admin account.</p>";
        echo "<p>Details: " . htmlspecialchars($stmt_create->error) . "</p>";
    }
    $stmt_create->close();
}
$stmt_check->close();
$conn->close();

echo "</body></html>";
?>

