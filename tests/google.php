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

// Fills every table for both, then removes one
foreach ([$id, $own] as $user) {
    $conn->execute_query("INSERT INTO Habits (UserID, Name, Category, CreatedOn) VALUES (?, 'Run', 'Fitness', '2026-01-01')", [$user]);
    $conn->execute_query("INSERT INTO HabitLogs VALUES (?, '2026-01-01', 'done')", [$conn->insert_id]);
    $conn->execute_query("INSERT INTO DayLogs (UserID, Day, Mood) VALUES (?, '2026-01-01', 5)", [$user]);
    $conn->execute_query("INSERT INTO Activities (UserID, Day, Name, Minutes) VALUES (?, '2026-01-01', 'Yoga', 5)", [$user]);
    $conn->execute_query('INSERT INTO Sessions VALUES (?, ?, 1), (?, ?, 1)', ["a$user", "userID|i:$user;passwordKey|s:1:\"x\";", "b$user", "x|i:1;userID|i:$user;"]);
    $conn->execute_query("INSERT INTO EmailLinks VALUES (?, 'email', 'next@example.com', ?, 1), (?, 'reset', ?, '{}', 1)", ["a$user", json_encode(['userID' => $user, 'key' => 'x']), "b$user", getUserByID($user)['Email']]);
}
$count = fn() => array_map(fn($table) => $conn->query("SELECT COUNT(*) FROM $table")->fetch_column(), ['Users', 'Habits', 'HabitLogs', 'DayLogs', 'Activities', 'Sessions', 'EmailLinks']);
$before = $count();
deleteUser(getUserByID($id));
$gone = array_map(fn($then, $now) => $then - $now, $before, $count());
check($gone == [1, 1, 1, 1, 1, 2, 2], 'a deleted account takes all of its data along, and nothing of anyone else');
check(!getUserByID($id) && getUserByID($own), 'only the right account is gone');
$conn->rollback();
