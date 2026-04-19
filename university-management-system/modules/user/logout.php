<?php
/**
 * Logout Page
 * User Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';

// Logout the user
logoutUser();

// Redirect to login page
header("Location: /university-management-system/modules/user/login.php");
exit();
?>
