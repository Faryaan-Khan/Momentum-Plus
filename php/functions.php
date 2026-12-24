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
        return true;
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

function getUserByID($userID) {
    global $conn;
    $sql = "SELECT UserID, FirstName, LastName, Email, DOB FROM Users WHERE UserID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
