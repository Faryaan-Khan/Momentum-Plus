<?php
// Google login: sends the user to Google, then Google sends them back here with a code
require_once __DIR__ . '/../config/session.php';
include 'functions.php';

function backToLogin($reason = '') {
    header('Location: ../html/login.html' . ($reason ? "?google=$reason" : ''));
    exit;
}

$clientID = getenv('GOOGLE_CLIENT_ID');
$secret = getenv('GOOGLE_CLIENT_SECRET');
if (!$clientID || !$secret) {
    backToLogin('off');
}

// The live site sits behind a proxy that handles https
$scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? 'http';
$here = "$scheme://{$_SERVER['HTTP_HOST']}{$_SERVER['SCRIPT_NAME']}";

if (!isset($_GET['code']) && !isset($_GET['error'])) {
    if (tooOften('google', 30)) {
        backToLogin('failed');
    }
    $_SESSION['googleState'] = bin2hex(random_bytes(16));
    // "Remember me" was off
    $_SESSION['googleOnce'] = isset($_GET['once']);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $clientID,
        'redirect_uri' => $here,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $_SESSION['googleState'],
        'prompt' => 'select_account',
    ]));
    exit;
}

// The state proves this reply belongs to a login started in this browser
$state = $_SESSION['googleState'] ?? '';
$once = !empty($_SESSION['googleOnce']);
unset($_SESSION['googleState'], $_SESSION['googleOnce']);
if (!$state || !hash_equals($state, (string) ($_GET['state'] ?? ''))) {
    backToLogin('failed');
}
if (isset($_GET['error'])) {
    backToLogin($_GET['error'] === 'access_denied' ? '' : 'failed');
}

$request = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($request, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $_GET['code'],
        'client_id' => $clientID,
        'client_secret' => $secret,
        'redirect_uri' => $here,
        'grant_type' => 'authorization_code',
    ]),
]);
$reply = json_decode((string) curl_exec($request), true);

// The token comes straight from Google over https, so its signature needs no extra check
$payload = explode('.', $reply['id_token'] ?? '')[1] ?? '';
$google = json_decode(base64_decode(strtr($payload, '-_', '+/')), true);
if (($google['aud'] ?? '') !== $clientID || empty($google['email_verified'])) {
    error_log('Google login failed: ' . ($reply['error'] ?? curl_error($request)));
    backToLogin('failed');
}

$userID = googleUser($google);
if (!$userID) {
    $_SESSION['googleLink'] = ['id' => $google['sub'], 'email' => $google['email']];
    backToLogin('link');
}
startUserSession($userID, !$once);
header('Location: ../dashboard/');
