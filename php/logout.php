<?php
require_once __DIR__ . '/../config/session.php';

session_destroy();
setcookie(session_name(), '', ['expires' => 1, 'path' => '/']);

// Redirect to home page
header("Location: ../html/login.html");
exit;
?>
