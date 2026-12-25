<?php
include 'start.php';

function refuse($message) {
    http_response_code(400);
    exit($message);
}

// Other websites cannot send this header, so they cannot save things in a signed-in user's name.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SERVER['HTTP_X_MOMENTUM'])) {
    refuse('Not allowed.');
}

$id = (int) ($_POST['id'] ?? 0);
$day = $_POST['day'] ?? $today;
$name = trim($_POST['name'] ?? '');
$value = $_POST['value'] ?? '';
if (!valid_day($day, $today)) {
    refuse('Pick today or an earlier day.');
}

switch ($_POST['action'] ?? '') {
    case 'habit':
        $category = $_POST['category'] ?? '';
        if ($name === '' || mb_strlen($name) > 100 || !isset(CATEGORIES[$category])) {
            refuse('Give the habit a name and a category.');
        }
        if ($id) {
            query('UPDATE Habits SET Name = ?, Category = ? WHERE HabitID = ? AND UserID = ?', $name, $category, $id, $userID);
        } else {
            query('INSERT INTO Habits (UserID, Name, Category, CreatedOn) VALUES (?, ?, ?, ?)', $userID, $name, $category, $today);
        }
        break;

    case 'delete_habit':
        query('DELETE FROM Habits WHERE HabitID = ? AND UserID = ?', $id, $userID);
        break;

    case 'log':
        query('DELETE l FROM HabitLogs l JOIN Habits h USING (HabitID) WHERE l.HabitID = ? AND l.Day = ? AND h.UserID = ?', $id, $day, $userID);
        if (in_array($value, ['done', 'skipped'], true)) {
            query('INSERT INTO HabitLogs (HabitID, Day, Status) SELECT HabitID, ?, ? FROM Habits WHERE HabitID = ? AND UserID = ?', $day, $value, $id, $userID);
        }
        break;

    case 'day':
        $limits = ['Mood' => 5, 'SleepHours' => 24, 'WaterLitres' => 10, 'Steps' => 100000];
        $field = $_POST['field'] ?? '';
        if (!isset($limits[$field]) || ($value !== '' && (!is_numeric($value) || $value < 0 || $value > $limits[$field]))) {
            refuse('That number does not look right.');
        }
        $value = $value === '' ? null : $value;
        query("INSERT INTO DayLogs (UserID, Day, $field) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE $field = ?", $userID, $day, $value, $value);
        break;

    case 'activity':
        $minutes = (int) ($_POST['minutes'] ?? 0);
        if ($name === '' || mb_strlen($name) > 50 || $minutes < 1 || $minutes > 1440) {
            refuse('Add an activity and between 1 and 1440 minutes.');
        }
        query('INSERT INTO Activities (UserID, Day, Name, Minutes) VALUES (?, ?, ?, ?)', $userID, $day, $name, $minutes);
        break;

    case 'delete_activity':
        query('DELETE FROM Activities WHERE ActivityID = ? AND UserID = ?', $id, $userID);
        break;

    default:
        refuse('Unknown action.');
}
