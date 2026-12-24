<?php
session_start();
include '../config/db.php';
include 'functions.php';

// Set JSON header
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fname = $_POST['fname'] ?? null;
    $lname = $_POST['lname'] ?? '';
    $email = $_POST['email'] ?? null;
    $pwd = $_POST['pwd'] ?? null;
    $dob = $_POST['dob'] ?? null;
    
    // Validation - Last Name is OPTIONAL
    if (!$fname || !$email || !$pwd || !$dob) {
        echo json_encode(['success' => false, 'error' => 'First Name, Email, Password, and Date of Birth are required!']);
        exit;
    }
    
    if (strlen($pwd) < 6) {
        echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters!']);
        exit;
    }

    // Check if email exists
    $checkEmail = $conn->prepare("SELECT UserID FROM Users WHERE Email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $result = $checkEmail->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Email already registered!']);
        exit;
    }
    // In register.php before calling registerUser(): date validation
    $dateObj = DateTime::createFromFormat('d/m/Y', $dob);
    $today = new DateTime();

    if (!$dateObj) {
        echo json_encode(['success' => false, 'error' => 'Invalid date format! Use MM/DD/YYYY']);
        exit;
    }
    // Check if date is in future
    if ($dateObj > $today) {
        echo json_encode(['success' => false, 'error' => 'Date of Birth cannot be in the future!']);
        exit;
    }

    // Optional: Check if too old (> 150 years)
    $minDate = new DateTime();
    $minDate->modify('-150 years');
    if ($dateObj < $minDate) {
        echo json_encode(['success' => false, 'error' => 'Please enter a valid date (not older than 150 years)']);
        exit;
    }

    // Register user
    if (registerUser($fname, $lname, $email, $pwd, $dob)) {
        echo json_encode([
            'success' => true, 
            'redirect' => '../html/login.html',
            'message' => 'Registration successful! Login now.'
        ]);
        exit;
    } else {
        echo json_encode(['success' => false, 'error' => 'Registration failed!']);
        exit;
    }
}
?>
