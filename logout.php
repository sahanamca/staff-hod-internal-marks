<?php
session_start();
session_unset();    // Unset all session variables
session_destroy();  // Destroy the session

// Redirect to staff login page
header("Location: ../staff/login_staff.php");
exit();
?>
