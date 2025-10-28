<?php
// Use ../ to go up one directory
include '../db_connect.php'; // This starts the session

// Unset all admin-specific session variables
unset($_SESSION['admin_loggedin']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);

// We don't destroy the whole session, in case the user
// is also logged in as a regular user (or has a shopping cart).
// session_destroy(); 

// Redirect to the admin login page
header("Location: login.php");
exit;
?>
