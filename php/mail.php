<?php
// Emails with a link in them, sent through Brevo. Render's free plan blocks normal mail servers, but not this.
// Without BREVO_API_KEY, MAIL_FROM and the address of the site there are no emails, and sign-up works without them.

const LINK_PAGES = ['signup' => 'confirm', 'email' => 'confirm', 'reset' => 'reset'];
const LINK_MINUTES = ['signup' => 24 * 60, 'email' => 24 * 60, 'reset' => 30];

// Never taken from the request: an attacker could then put their own website in the emails of other people
function siteAddress() {
    return rtrim(getenv('SITE_URL') ?: getenv('RENDER_EXTERNAL_URL') ?: '', '/');
}

function canMail() {
    return getenv('BREVO_API_KEY') && getenv('MAIL_FROM') && siteAddress();
}

// Changes with the password and the email, so a link made before that stops working
function accountKey($userID) {
    global $conn;
    return $conn->execute_query('SELECT SHA2(CONCAT(Password, Email), 256) FROM Users WHERE UserID = ?', [$userID])->fetch_column();
}

// Nobody can fill the mailbox of someone else, also not from many addresses
function tooManyMails($email) {
    return tooOften('mail', 10) || tooOften('mail to', 3, $email);
}

// Saves a new link and sends it. Returns the token, or false when the email could not be sent
function sendLink($purpose, $email, $data, $subject, $text, $button) {
    global $conn;

    $token = bin2hex(random_bytes(32));
    $conn->execute_query('DELETE FROM EmailLinks WHERE Ends <= ?', [time()]);
    $conn->execute_query('INSERT INTO EmailLinks (Token, Purpose, Email, Data, Ends) VALUES (?, ?, ?, ?, ?)', [hash('sha256', $token), $purpose, $email, json_encode($data), time() + LINK_MINUTES[$purpose] * 60]);

    // What follows # is never sent to a server, so the token does not end up in a log
    $link = siteAddress() . '/html/' . LINK_PAGES[$purpose] . ".html#$token";
    $time = $purpose === 'reset' ? '30 minutes' : '24 hours';
    $after = "The link works for $time. If this was not you, ignore this email and nothing changes.";
    $request = curl_init(getenv('MAIL_API') ?: 'https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['api-key: ' . getenv('BREVO_API_KEY'), 'Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'sender' => ['name' => 'Momentum+', 'email' => getenv('MAIL_FROM')],
            'to' => [['email' => $email]],
            'subject' => $subject,
            'textContent' => "$text\n\n$link\n\n$after",
            'htmlContent' => '<!DOCTYPE html><html lang="en"><body style="margin:0;padding:32px 16px;background:#e0e5ec;font-family:Arial,sans-serif;color:#3d4468">'
                . '<div style="max-width:440px;margin:auto;padding:32px;border-radius:24px;background:#eef1f6;text-align:center">'
                . "<h1 style=\"margin:0 0 16px;font-size:22px\">Momentum+</h1><p style=\"font-size:15px;line-height:1.5\">$text</p>"
                . "<p style=\"margin:28px 0\"><a href=\"$link\" style=\"display:inline-block;padding:14px 28px;border-radius:14px;background:#3d4468;color:#ffffff;font-weight:bold;text-decoration:none\">$button</a></p>"
                . "<p style=\"font-size:12px;line-height:1.5;color:#6c7293\">$after</p></div></body></html>",
        ]),
    ]);
    $reply = curl_exec($request);
    if (curl_getinfo($request, CURLINFO_RESPONSE_CODE) === 201) {
        return $token;
    }
    error_log('Email not sent: ' . (curl_error($request) ?: $reply));
    $conn->execute_query('DELETE FROM EmailLinks WHERE Token = ?', [hash('sha256', $token)]);
    return false;
}

// The link behind a token, or null when it is unknown, used or too old
function openLink($token, array $purposes) {
    global $conn;

    $link = $conn->execute_query('SELECT Token, Purpose, Email, Data FROM EmailLinks WHERE Token = ? AND Ends > ?', [hash('sha256', $token), time()])->fetch_assoc();
    if (!$link || !in_array($link['Purpose'], $purposes, true)) {
        return null;
    }
    $link['Data'] = json_decode($link['Data'], true);
    return $link;
}

// Each link works once. False when another request was faster
function useLink($link) {
    global $conn;
    $conn->execute_query('DELETE FROM EmailLinks WHERE Token = ?', [$link['Token']]);
    return $conn->affected_rows === 1;
}
