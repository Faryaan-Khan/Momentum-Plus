<?php
// Usage: php tests/remember.php http://localhost:10000   (uses the database from the DB_ settings, adds one account)
chdir(__DIR__);
include '../config/db.php';

function check($ok, $what) {
    echo ($ok ? 'ok: ' : 'FAILED: ') . "$what\n";
    $ok || exit(1);
}

// Returns the login cookie and how many days the browser keeps it. 0 is until it closes, null is no cookie
function ask($page, $form = null, $id = '') {
    $http = ['header' => "Cookie: PHPSESSID=$id; tz=UTC\r\nX-Momentum: 1\r\nContent-Type: application/x-www-form-urlencoded", 'follow_location' => 0, 'ignore_errors' => true];
    if ($form) $http += ['method' => 'POST', 'content' => http_build_query($form)];
    file_get_contents($GLOBALS['argv'][1] . $page, false, stream_context_create(['http' => $http]));
    $found = [$id, null, $http_response_header[0]];
    foreach ($http_response_header as $line) {
        if (!preg_match('/^Set-Cookie: PHPSESSID=([^;]+)(?:.*Max-Age=(\d+))?/i', $line, $cookie)) continue;
        $found = [$cookie[1], round(($cookie[2] ?? 0) / 86400), $found[2]];
    }
    return $found;
}

$email = 'stay' . time() . '@example.com';
$me = ['email' => $email, 'pwd' => '123456'];
check(ask('/php/register.php', $me + ['fname' => 'Stay', 'dob' => '15/08/2000'])[1] == 30, 'after signing up the login stays');
check(ask('/php/login.php', $me)[1] === 0.0, 'without "Remember me" it ends with the browser');
[$id, $days] = ask('/php/login.php', $me + ['remember' => 'on']);
check($days == 30, 'with it, the login stays');

check(ask('/dashboard/', null, $id)[1] === null, 'the next page does not send the cookie again');
$key = hash('sha256', $id);
$conn->execute_query('UPDATE Sessions SET LastSeen = ? WHERE SessionID = ?', [time() - 29 * 86400, $key]);
[$same, $days, $answer] = ask('/dashboard/', null, $id);
check($same === $id && $days == 30 && str_contains($answer, '200'), 'a visit on day 29 starts the 30 days again');
check($conn->execute_query('SELECT LastSeen FROM Sessions WHERE SessionID = ?', [$key])->fetch_column() > time() - 60, 'in the database too');
[$new, $days] = ask('/dashboard/save.php', ['action' => 'password', 'password' => '123456', 'new' => '654321', 'repeat' => '654321'], $id);
check($new !== $id && $days == 30, 'after a new password the login still stays');
$conn->execute_query('UPDATE Sessions SET LastSeen = ? WHERE SessionID = ?', [time() - 31 * 86400, hash('sha256', $new)]);
check(str_contains(ask('/dashboard/', null, $new)[2], '302'), 'after 30 days without a visit it is over');
