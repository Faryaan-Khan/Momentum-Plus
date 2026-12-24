<?php
session_start();
include '../config/db.php';
include 'functions.php';

// Set JSON header
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? null;
    $pwd = $_POST['pwd'] ?? null;
    
    // Validation
    if (!$email || !$pwd) {
        echo json_encode(['success' => false, 'error' => 'Email and password required!']);
        exit;
    }
    
    if (tooManyFailedLogins($email)) {
        echo json_encode(['success' => false, 'error' => 'Too many wrong passwords. Try again in 15 minutes.']);
        exit;
    }

    // Login user
    $userID = loginUser($email, $pwd);
    
    if ($userID) {
        // A fresh ID stops a session planted before login from being reused
        session_regenerate_id(true);
        $_SESSION['userID'] = $userID;
        $_SESSION['user'] = getUserByID($userID);
        
        // Return success JSON
        echo json_encode([
            'success' => true, 
            'redirect' => '../dashborard/demo.html'
        ]);
        exit;
    } else {
         // Return error JSON
         echo json_encode([
            'success' => false, 
            'error' => 'Invalid email or password!'
        ]);
        exit;
    }
}
?>
