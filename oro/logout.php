<?php
// This must be at the very top
include 'db_connect.php'; // This starts the session

// Unset all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to the home page
header("Location: index.php");
exit;
?>
