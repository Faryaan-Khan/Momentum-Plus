<?php
// Opens the account, or changes the email, after the link in the email was clicked
require_once __DIR__ . '/../config/session.php';
include 'functions.php';
include 'answers.php';
include 'mail.php';

const TOO_OLD = ['success' => false, 'old' => true, 'error' => 'This link is too old or was already used.'];

if (tooOften('link', 30)) {
    refuse('Too many tries. Try again in 15 minutes.');
}
$link = openLink($_POST['token'] ?? '', ['signup', 'email']);
if (!$link) {
    answer(TOO_OLD);
}
$data = $link['Data'];

if ($link['Purpose'] === 'email') {
    // Only in the account itself, so nobody can hand their own account to a stranger
    if (($_SESSION['userID'] ?? 0) !== $data['userID'] || ($_SESSION['passwordKey'] ?? '') !== (getUserByID($data['userID'])['PasswordKey'] ?? null)) {
        answer(['success' => false, 'login' => true, 'error' => 'Sign in on this device first. Then open the link in the email again.']);
    }
    if (!hash_equals((string) accountKey($data['userID']), $data['key']) || !useLink($link)) {
        answer(TOO_OLD);
    }
    try {
        $conn->execute_query('UPDATE Users SET Email = ? WHERE UserID = ?', [$link['Email'], $data['userID']]);
    } catch (mysqli_sql_exception $problem) {
        if ($problem->getCode() === 1062) {
            answer(['success' => false, 'old' => true, 'error' => 'Another account already uses that email.']);
        }
        throw $problem;
    }
    answer(['success' => true, 'redirect' => '../dashboard/profile.php']);
}

// In another browser the password is needed too. Someone may have signed up with an email that is not theirs,
// and its owner must not open an account with a password that a stranger knows
if (!hash_equals($link['Token'], $_SESSION['signUp'] ?? '')) {
    $pwd = $_POST['pwd'] ?? '';
    if ($pwd === '') {
        answer(['success' => false, 'password' => true]);
    }
    if (tooOften('confirm', 5, $link['Token'])) {
        refuse('Too many wrong passwords. Try again in 15 minutes.');
    }
    if (!verifyPassword($pwd, $data['password'])) {
        refuse('That is not the password you signed up with.');
    }
}
if (!useLink($link)) {
    answer(TOO_OLD);
}
$userID = addUser($data['fname'], $data['lname'], $link['Email'], $data['password'], $data['birthday']);
if (!$userID) {
    answer(['success' => false, 'old' => true, 'error' => 'This email already has an account. You can sign in.']);
}
$conn->execute_query("DELETE FROM EmailLinks WHERE Email = ? AND Purpose = 'signup'", [$link['Email']]);
unset($_SESSION['signUp']);
startUserSession($userID);
answer(['success' => true, 'redirect' => '../dashboard/']);
