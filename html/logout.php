<?php

 // Start session (if not already started)
 if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Destroy all session data
$_SESSION = []; // Clear the session array
session_unset(); // Unset all session variables
session_destroy(); // Destroy the session data on the server

header('Location: index.php');
exit();