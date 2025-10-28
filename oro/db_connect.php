<?php
// Start the session on all pages
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Your MySQL username
define('DB_PASSWORD', ''); // Your MySQL password
define('DB_NAME', 'oronno_plants_db'); // The database name you created

// Create connection
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for full character support
$conn->set_charset("utf8mb4");

?>
