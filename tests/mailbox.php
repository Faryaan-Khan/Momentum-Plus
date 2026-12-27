<?php
// A pretend mail service for tests/email.sh: keeps the last email in a file.
// Usage: MAILBOX=/tmp/mail.json php -S 127.0.0.1:9099 tests/mailbox.php
$mail = file_get_contents('php://input');
$ok = ($_SERVER['HTTP_API_KEY'] ?? '') === 'test' && !str_contains($mail, 'broken@');
if ($ok) {
    file_put_contents(getenv('MAILBOX'), $mail);
}
http_response_code($ok ? 201 : 400);
echo '{}';
