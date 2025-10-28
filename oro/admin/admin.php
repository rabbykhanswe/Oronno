<?php
include 'db_connect.php';

// --- Configuration ---
$admin_user = 'admin';
$admin_pass = 'admin123';
// ---------------------

// Hash the password
$password_hash = password_hash($admin_pass, PASSWORD_DEFAULT);

// Check if admin already exists
$sql_check = "SELECT id FROM admins WHERE username = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("s", $admin_user);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    echo "<h1>Admin user '$admin_user' already exists.</h1>";
    echo "<p>You can now delete this file.</p>";
    $stmt_check->close();
} else {
    // Insert new admin
    $sql_insert = "INSERT INTO admins (username, password_hash) VALUES (?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("ss", $admin_user, $password_hash);
    
    if ($stmt_insert->execute()) {
        echo "<h1>Admin user '$admin_user' created successfully!</h1>";
        echo "<p>Your password is: <strong>$admin_pass</strong></p>";
        echo "<p>Please <a href='admin/login.php'>login here</a>.</p>";
        echo "<p><strong>IMPORTANT:</strong> Delete this file (create_admin.php) from your server NOW.</p>";
    } else {
        echo "<h1>Error creating admin user:</h1>";
        echo "<p>" . $stmt_insert->error . "</p>";
    }
    $stmt_insert->close();
}

$conn->close();
?>
