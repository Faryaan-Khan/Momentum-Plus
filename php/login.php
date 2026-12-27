<?php
require_once __DIR__ . '/../config/session.php';
include 'functions.php';

header('Content-Type: application/json');

function answer($values) {
    exit(json_encode($values));
}

function refuse($error) {
    answer(['success' => false, 'error' => $error]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !onlyText($_POST) || !fromHere()) {
    refuse('Not allowed!');
}
$email = $_POST['email'] ?? '';
$pwd = $_POST['pwd'] ?? '';
if ($email === '' || $pwd === '') {
    refuse('Email and password required!');
}
if (tooOften('login', 60)) {
    refuse('Too many tries. Try again in 15 minutes.');
}

$userID = loginUser($email, $pwd);
if ($userID === null) {
    refuse('Too many wrong passwords. Try again in 15 minutes.');
}
if (!$userID) {
    refuse('Invalid email or password!');
}
startUserSession($userID, isset($_POST['remember']));
linkGoogle($userID);
answer(['success' => true, 'redirect' => '../dashboard/']);
