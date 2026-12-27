<?php
// Sends a link for a new password
require_once __DIR__ . '/../config/session.php';
include 'functions.php';
include 'answers.php';
include 'mail.php';

$email = cleanEmail($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
    refuse('Please enter a valid email.');
}
if (!canMail()) {
    refuse('Emails are not set up yet.');
}
if (tooManyMails($email)) {
    refuse('Too many emails. Try again in 15 minutes.');
}
$userID = $conn->execute_query('SELECT UserID FROM Users WHERE Email = ?', [$email])->fetch_column();
if ($userID && !sendLink('reset', $email, ['userID' => $userID, 'key' => accountKey($userID)], 'Choose a new password', 'You asked for a new password for Momentum+.', 'Choose a new password')) {
    refuse('The email could not be sent. Please try again later.');
}
// The same answer for everyone
answer(['success' => true]);
