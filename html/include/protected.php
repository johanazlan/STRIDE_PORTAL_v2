<?php
if (!isset($_SESSION['authenticated']) || $_SESSION['authenticated'] !== true) 
{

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
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

?>