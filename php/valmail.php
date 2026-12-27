<?php
// Says if an email already has an account, for the login, the sign-up and the profile page
include 'functions.php';

header('Content-Type: application/json');

$email = json_decode(file_get_contents('php://input'), true)['email'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit(json_encode(['exists' => false]));
}
// The pages carry on without an answer, so this only stops someone who tries out a whole list
if (tooOften('valmail', 60)) {
    http_response_code(429);
    exit('{}');
}
$found = $conn->execute_query('SELECT 1 FROM Users WHERE Email = ?', [cleanEmail($email)])->num_rows > 0;
// Signed up, but the link in the email was not clicked yet
$waiting = !$found && $conn->execute_query("SELECT 1 FROM EmailLinks WHERE Email = ? AND Purpose = 'signup' AND Ends > ?", [cleanEmail($email), time()])->num_rows > 0;
echo json_encode(['exists' => $found, 'waiting' => $waiting, 'email' => $email]);
