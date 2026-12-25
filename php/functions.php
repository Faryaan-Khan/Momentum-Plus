<?php
include '../config/db.php';

// ============ USER FUNCTIONS ============

function hashPassword($pwd) {
    return password_hash($pwd, PASSWORD_DEFAULT);
}

function verifyPassword($pwd, $hash) {
    return password_verify($pwd, $hash);
}

function registerUser($fname, $lname, $email, $pwd, $dob) {
    global $conn;

    $hashedPwd = hashPassword($pwd);

    // Check if $dob is empty
    if (empty($dob) || $dob === '') {
        error_log("ERROR: DOB is empty!");
        return false;
    }
    
    // PROPER CONVERSION: MM/DD/YYYY → YYYY-MM-DD
    $dateParts = explode('/', $dob);

    if (count($dateParts) == 3) {
        $day = $dateParts[0];
        $month = $dateParts[1];
        $year = $dateParts[2];

        // Validate numbers
        if (!is_numeric($month) || !is_numeric($day) || !is_numeric($year)) {
            error_log("ERROR: Date parts not numeric!");
            return false;
        }
        $dobFormatted = sprintf('%04d-%02d-%02d', $year, $month, $day);
    } else {
        error_log("ERROR: Wrong date format, expected MM/DD/YYYY");
        return false;
    }
    
    
    $sql = "INSERT INTO Users (FirstName, LastName, Email, Password, DOB) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $fname, $lname, $email, $hashedPwd, $dobFormatted);

    if ($stmt->execute()) {
        return $conn->insert_id;
    } else {
        error_log("SQL Error: " . $stmt->error);
        return false;
    }
}

function loginUser($email, $pwd) {
    global $conn;

    $stmt = $conn->prepare("SELECT UserID, Password FROM Users WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $ok = $user && verifyPassword($pwd, $user['Password']);

    $stmt = $conn->prepare($ok
        ? "UPDATE Users SET FailedLogins = 0 WHERE Email = ?"
        : "UPDATE Users SET FailedLogins = IF(LastFailedLogin > NOW() - INTERVAL 15 MINUTE, FailedLogins + 1, 1), LastFailedLogin = NOW() WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    return $ok ? $user['UserID'] : false;
}

function tooManyFailedLogins($email) {
    global $conn;

    $stmt = $conn->prepare("SELECT 1 FROM Users WHERE Email = ? AND FailedLogins >= 5 AND LastFailedLogin > NOW() - INTERVAL 15 MINUTE");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function startUserSession($userID) {
    // A fresh ID stops a session planted before login from being reused
    session_regenerate_id(true);
    $_SESSION['userID'] = $userID;
    $_SESSION['user'] = getUserByID($userID);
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
    if ($conn->execute_query("SELECT 1 FROM Users WHERE Email = ?", [$google['email']])->num_rows > 0) {
        return false;
    }

    // Nobody knows this password, so the account only opens through Google
    $conn->execute_query("INSERT INTO Users (FirstName, LastName, Email, Password, GoogleID) VALUES (?, ?, ?, ?, ?)", [
        mb_substr($google['given_name'] ?? strtok($google['email'], '@'), 0, 50),
        mb_substr($google['family_name'] ?? '', 0, 50),
        $google['email'],
        hashPassword(bin2hex(random_bytes(32))),
        $google['sub'],
    ]);
    return $conn->insert_id;
}

// Connects the Google account the user just chose, once their password was right
function linkGoogle($userID) {
    global $conn;

    if ($link = $_SESSION['googleLink'] ?? null) {
        $conn->execute_query("UPDATE Users SET GoogleID = ? WHERE UserID = ? AND Email = ?", [$link['id'], $userID, $link['email']]);
        unset($_SESSION['googleLink']);
    }
}

function getUserByID($userID) {
    global $conn;
    $sql = "SELECT UserID, FirstName, LastName, Email, DOB FROM Users WHERE UserID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
