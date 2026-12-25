<?php
include 'start.php';
$photo = query('SELECT Photo FROM Users WHERE UserID = ?', $userID)->fetch_column();
if (!$photo) {
    http_response_code(404);
    exit;
}
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
// The address changes with the picture, so the browser can keep it
header('Cache-Control: private, max-age=31536000');
echo $photo;
