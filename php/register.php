<?php
require_once __DIR__ . '/../config/session.php';
include 'functions.php';
include 'answers.php';
include 'mail.php';

$fname = trim($_POST['fname'] ?? '');
$lname = trim($_POST['lname'] ?? '');
$email = trim($_POST['email'] ?? '');
$pwd = $_POST['pwd'] ?? '';
$dob = $_POST['dob'] ?? '';

// Last Name is optional
if ($fname === '' || $email === '' || $pwd === '' || $dob === '') {
    refuse('First Name, Email, Password, and Date of Birth are required!');
}
if (mb_strlen($fname) > 50 || mb_strlen($lname) > 50) {
    refuse('Names can have up to 50 letters.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    refuse('Please enter a valid email.');
}
if ($problem = passwordProblem($pwd)) {
    refuse($problem);
}
$birthday = cleanBirthday($dob);
if (!$birthday || $birthday > date('Y-m-d') || $birthday < date('Y-m-d', strtotime('-150 years'))) {
    refuse('Please enter a real date of birth, like 31/12/2000.');
}
if (tooOften('register', 30)) {
    refuse('Too many new accounts from here. Try again in 15 minutes.');
}

// With emails switched on, the account only opens after the link in the email was clicked
if (canMail()) {
    $email = cleanEmail($email);
    if ($conn->execute_query('SELECT 1 FROM Users WHERE Email = ?', [$email])->num_rows) {
        refuse('Email already registered!');
    }
    if (tooManyMails($email)) {
        refuse('Too many emails. Try again in 15 minutes.');
    }
    $token = sendLink('signup', $email, ['fname' => $fname, 'lname' => $lname, 'password' => hashPassword($pwd), 'birthday' => $birthday], 'Confirm your email', 'Welcome to Momentum+! Confirm your email to open your account.', 'Confirm my email');
    if (!$token) {
        refuse('The email could not be sent. Please try again later.');
    }
    $_SESSION['signUp'] = hash('sha256', $token);
    answer(['success' => true, 'redirect' => 'confirm.html', 'message' => 'One last step...']);
}

$userID = registerUser($fname, $lname, $email, $pwd, $dob);
if (!$userID) {
    refuse('Email already registered!');
}
startUserSession($userID);
answer(['success' => true, 'redirect' => '../dashboard/']);
