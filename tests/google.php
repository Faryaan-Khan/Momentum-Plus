<?php
// Usage: php tests/google.php   (uses the database from the DB_ settings, undoes its changes)
chdir(__DIR__);
session_start();
include '../php/functions.php';

function check($ok, $what) {
    echo ($ok ? 'ok: ' : 'FAILED: ') . "$what\n";
    $ok || exit(1);
}

$conn->begin_transaction();
$new = ['sub' => 'g-1', 'email' => 'google@example.com', 'given_name' => 'Ada'];
$id = googleUser($new);
check($id && getUserByID($id)['FirstName'] === 'Ada', 'a new Google user gets an account');
check(googleUser($new) == $id, 'the same Google user gets the same account');
check(googleUser(['email' => 'changed@example.com'] + $new) == $id, 'a changed Google email keeps the account');

$own = registerUser('Bob', '', 'bob@example.com', '123456', '15/08/2000');
$bob = ['sub' => 'g-2', 'email' => 'bob@example.com'];
check(googleUser($bob) === false, 'an account with a password does not open through Google');
$_SESSION['googleLink'] = ['id' => 'g-2', 'email' => 'someone@example.com'];
linkGoogle($own);
check(googleUser($bob) === false, 'another email does not connect');
$_SESSION['googleLink'] = ['id' => 'g-2', 'email' => 'bob@example.com'];
linkGoogle($own);
check(googleUser($bob) == $own, 'after the password, Google opens the account');
$conn->rollback();
