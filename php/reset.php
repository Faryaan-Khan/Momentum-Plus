<?php
// Saves the new password that was chosen through a link in an email
require_once __DIR__ . '/../config/session.php';
include 'functions.php';
include 'answers.php';
include 'mail.php';

$pwd = $_POST['pwd'] ?? '';
if (tooOften('link', 30)) {
    refuse('Too many tries. Try again in 15 minutes.');
}
if ($problem = passwordProblem($pwd)) {
    refuse($problem);
}
$link = openLink($_POST['token'] ?? '', ['reset']);
if (!$link || !hash_equals((string) accountKey($link['Data']['userID']), $link['Data']['key']) || !useLink($link)) {
    answer(['success' => false, 'old' => true, 'error' => 'This link is too old or was already used.']);
}
// The new password also logs out every device
$conn->execute_query('UPDATE Users SET Password = ?, FailedLogins = 0 WHERE UserID = ?', [hashPassword($pwd), $link['Data']['userID']]);
answer(['success' => true, 'redirect' => 'login.html']);
