<?php
include '../config/db.php';

// Set JSON header
header('Content-Type: application/json');

// Only respond to POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get email from JSON POST data
$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';

// Basic validation
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['exists' => false]);
    exit;
}

// Check database
$stmt = $conn->prepare("SELECT UserID FROM Users WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

// Return result
echo json_encode([
    'exists' => $result->num_rows > 0,
    'email' => $email
]);

$stmt->close();
$conn->close();
exit;
?>