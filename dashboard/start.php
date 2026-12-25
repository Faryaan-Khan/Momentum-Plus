<?php
session_start();
if (!isset($_SESSION['userID'])) {
    header('Location: ../html/login.html');
    exit;
}
include '../php/functions.php';
include 'data.php';

// The browser sends its time zone, so a day starts at the user's midnight and not the server's.
if (in_array($_COOKIE['tz'] ?? '', timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)) {
    date_default_timezone_set($_COOKIE['tz']);
}
$today = date('Y-m-d');
$userID = $_SESSION['userID'];
$user = getUserByID($userID);
if (!$user) {
    header('Location: ../php/logout.php');
    exit;
}
