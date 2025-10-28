<?php
// This file is included at the top of all protected admin pages
// It includes the main db_connect.php (which starts the session)
include_once '../db_connect.php';

// Check if the admin is logged in.
// If not, redirect them to the admin login page.
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

// We can also add other checks here later, like role-based access
?>
