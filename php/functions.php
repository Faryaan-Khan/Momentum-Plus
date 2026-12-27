<?php
require_once __DIR__ . '/../config/db.php';

// ============ USER FUNCTIONS ============

function hashPassword($pwd) {
    return password_hash($pwd, PASSWORD_DEFAULT);
}

function verifyPassword($pwd, $hash) {
    return password_verify($pwd, $hash);
}

// Emails are saved in small letters, because not every database sees A@x.com and a@x.com as the same
function cleanEmail($email) {
    return mb_strtolower(trim($email));
}

// Says what is wrong with a new password, or nothing
function passwordProblem($pwd) {
    if (strlen($pwd) < 6 || preg_match('/[\s\0]/', $pwd)) {
        return 'Use at least 6 characters and no spaces.';
    }
    // The hash only looks at the first 72 bytes
    return strlen($pwd) > 72 ? 'Use a shorter password, up to 72 characters.' : '';
}

// Turns 15/08/2000 into 2000-08-15, or false when that day does not exist
function cleanBirthday($dob) {
    $date = DateTime::createFromFormat('!d/m/Y', $dob);
    return $date && $date->format('d/m/Y') === $dob ? $date->format('Y-m-d') : false;
}

// Forms only ever send plain text. Lists or broken letters come from someone poking at the site
function onlyText(array $values) {
    foreach ($values as $value) {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
            return false;
        }
    }
    return true;
}

// Another website cannot log someone in or sign them up here. Browsers that do not say where a request comes from are let through
function fromHere() {
    return in_array($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin', ['same-origin', 'none'], true);
}

// Counts how often this address did something in this quarter of an hour, and says when it is too often
// $who can be something else than the address, such as an email
function tooOften($what, $most, $who = null) {
    global $conn;

    // Render sits behind Cloudflare, which always writes this header itself
    $who ??= $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'];
    $quarter = intdiv(time(), 900);
    $who = hash('sha256', "$what $who $quarter");
    $conn->execute_query('INSERT INTO Tries (Who, Count, Ends) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE Count = Count + 1', [$who, ($quarter + 1) * 900]);
    return $conn->execute_query('SELECT Count FROM Tries WHERE Who = ?', [$who])->fetch_column() > $most;
}

// Expects a day like 15/08/2000. Returns false when the day is wrong or the email is taken
function registerUser($fname, $lname, $email, $pwd, $dob) {
    $birthday = cleanBirthday($dob);
    return $birthday ? addUser($fname, $lname, $email, hashPassword($pwd), $birthday) : false;
}

// Expects a hashed password and a day like 2000-08-15. Returns false when the email is taken
function addUser($fname, $lname, $email, $hash, $birthday) {
    global $conn;

    try {
        $conn->execute_query('INSERT INTO Users (FirstName, LastName, Email, Password, DOB) VALUES (?, ?, ?, ?, ?)', [$fname, $lname, cleanEmail($email), $hash, $birthday]);
    } catch (mysqli_sql_exception $problem) {
        // Someone else just took this email
        if ($problem->getCode() === 1062) {
            return false;
        }
        throw $problem;
    }
    return $conn->insert_id;
}

// The UserID, false for a wrong password, or null after 5 wrong ones in 15 minutes
function loginUser($email, $pwd) {
    global $conn;

    $email = cleanEmail($email);
    // Counts first and checks after, so many guesses at the same moment do not slip through
    $conn->execute_query('UPDATE Users SET FailedLogins = IF(LastFailedLogin > NOW() - INTERVAL 15 MINUTE, FailedLogins + 1, 1), LastFailedLogin = NOW()
        WHERE Email = ? AND (FailedLogins < 5 OR LastFailedLogin IS NULL OR LastFailedLogin <= NOW() - INTERVAL 15 MINUTE)', [$email]);
    $counted = $conn->affected_rows;
    $user = $conn->execute_query('SELECT UserID, Password FROM Users WHERE Email = ?', [$email])->fetch_assoc();
    if (!$user) {
        // Takes as long as a wrong password, so the time does not tell whether the account exists
        hashPassword($pwd);
        return false;
    }
    if (!$counted) {
        // So an attack shows up in the log of the live site
        error_log("Login refused: account $user[UserID] is locked after wrong passwords");
        return null;
    }
    if (!verifyPassword($pwd, $user['Password'])) {
        return false;
    }
    $conn->execute_query('UPDATE Users SET FailedLogins = 0 WHERE UserID = ?', [$user['UserID']]);
    return $user['UserID'];
}

function startUserSession($userID, $remember = false) {
    // A fresh ID stops a session planted before login from being reused
    session_regenerate_id(true);
    $_SESSION['userID'] = $userID;
    rememberPassword($userID);
    // Otherwise the login ends when the browser closes
    if ($remember) {
        $cookie = session_get_cookie_params();
        unset($cookie['lifetime']);
        setcookie(session_name(), session_id(), ['expires' => time() + DatabaseSessions::LIFETIME] + $cookie);
    }
}

// A login belongs to the password it was made with. A new password ends all the others
function rememberPassword($userID) {
    $_SESSION['passwordKey'] = getUserByID($userID)['PasswordKey'];
}

// Returns the UserID for a Google account, making a new user if needed.
// Returns false if the email already has a password: sign-up does not check who owns
// an email, so the password must be entered once before Google can open that account.
function googleUser($google) {
    global $conn;

    $user = $conn->execute_query("SELECT UserID FROM Users WHERE GoogleID = ?", [$google['sub']])->fetch_assoc();
    if ($user) {
        return $user['UserID'];
    }
    if ($conn->execute_query("SELECT 1 FROM Users WHERE Email = ?", [cleanEmail($google['email'])])->num_rows > 0) {
        return false;
    }

    // No password hash is ever empty, so this account only opens through Google
    $conn->execute_query("INSERT INTO Users (FirstName, LastName, Email, Password, GoogleID) VALUES (?, ?, ?, ?, ?)", [
        mb_substr($google['given_name'] ?? strtok($google['email'], '@'), 0, 50),
        mb_substr($google['family_name'] ?? '', 0, 50),
        cleanEmail($google['email']),
        '',
        $google['sub'],
    ]);
    return $conn->insert_id;
}

// Connects the Google account the user just chose, once their password was right
function linkGoogle($userID) {
    global $conn;

    if ($link = $_SESSION['googleLink'] ?? null) {
        $conn->execute_query("UPDATE Users SET GoogleID = ? WHERE UserID = ? AND Email = ?", [$link['id'], $userID, cleanEmail($link['email'])]);
        unset($_SESSION['googleLink']);
    }
}

// Removes someone and everything about them
function deleteUser($user) {
    global $conn;

    // Links in emails that nobody clicked yet. Without JSON_UNQUOTE, MySQL and TiDB never see the number as equal
    $conn->execute_query("DELETE FROM EmailLinks WHERE Email = ? OR JSON_UNQUOTE(JSON_EXTRACT(Data, '$.userID')) = ?", [$user['Email'], $user['UserID']]);
    // Every device that is logged in
    $conn->execute_query('DELETE FROM Sessions WHERE Data LIKE ?', ["%userID|i:$user[UserID];%"]);
    // The database removes the habits, days and activities with it
    $conn->execute_query('DELETE FROM Users WHERE UserID = ?', [$user['UserID']]);
}

function getUserByID($userID) {
    global $conn;
    $sql = "SELECT UserID, FirstName, LastName, Email, DOB, Gender, Avatar, CRC32(Photo) AS PhotoVersion, Password <> '' AS HasPassword, SHA2(Password, 256) AS PasswordKey FROM Users WHERE UserID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
