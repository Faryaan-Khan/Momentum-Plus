<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'momentum_plus');

// Set timezone to your local timezone
date_default_timezone_set('Asia/Kuala_Lumpur'); // Change this to your timezone

// Create connection function
function getDbConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}

// Initialize session
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: index.php");
        exit();
    }
}

// Get current date
function getCurrentDate() {
    return date('Y-m-d');
}

// Prevent future date
function isFutureDate($date) {
    $current_date = getCurrentDate();
    return strtotime($date) > strtotime($current_date);
}
?>