<?php
include 'start.php';
include '../php/mail.php';

// $field is the box that turns red
function refuse($message, $field = '') {
    http_response_code(400);
    header("X-Field: $field");
    exit($message);
}

// Other websites cannot send this header, so they cannot save things in a signed-in user's name.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SERVER['HTTP_X_MOMENTUM'])) {
    refuse('Not allowed.');
}
if (!onlyText($_POST)) {
    refuse('That did not save. Please try again.');
}

// The same check as login, so guessing here locks the account too
function check_password($user) {
    $found = loginUser($user['Email'], $_POST['password'] ?? '');
    if ($found === null) {
        refuse('Too many wrong passwords. Try again in 15 minutes.', 'password');
    }
    if (!$found) {
        refuse('Your current password is not right.', 'password');
    }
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
            if (query('SELECT COUNT(*) FROM Habits WHERE UserID = ?', $userID)->fetch_column() >= MOST_HABITS) {
                refuse('You have ' . MOST_HABITS . ' habits. Delete one to add another.');
            }
            query('INSERT INTO Habits (UserID, Name, Category, CreatedOn) VALUES (?, ?, ?, ?)', $userID, $name, $category, $today);
        }
        break;

    case 'delete_habit':
        query('DELETE FROM Habits WHERE HabitID = ? AND UserID = ?', $id, $userID);
        break;

    case 'log':
        if (!valid_day($day, $today, add_days($today, -LATE_DAYS))) {
            refuse('Habits can only be changed for the last ' . LATE_DAYS . ' days.');
        }
        if (in_array($value, ['done', 'skipped'], true)) {
            query('INSERT INTO HabitLogs (HabitID, Day, Status) SELECT HabitID, ?, ? FROM Habits WHERE HabitID = ? AND UserID = ? ON DUPLICATE KEY UPDATE Status = ?', $day, $value, $id, $userID, $value);
        } else {
            query('DELETE l FROM HabitLogs l JOIN Habits h USING (HabitID) WHERE l.HabitID = ? AND l.Day = ? AND h.UserID = ?', $id, $day, $userID);
        }
        break;

    case 'day':
        $field = $_POST['field'] ?? '';
        $problem = day_problem($field, $value);
        if ($problem) {
            refuse($problem);
        }
        $value = $value === '' ? null : $value;
        query("INSERT INTO DayLogs (UserID, Day, $field) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE $field = ?", $userID, $day, $value, $value);
        break;

    case 'activity':
        // As far back as the Fitness page shows
        if (!valid_day($day, $today, add_days($today, -29))) {
            refuse('Activities can be added for the last 30 days.');
        }
        $minutes = (int) ($_POST['minutes'] ?? 0);
        if ($name === '' || mb_strlen($name) > 50 || $minutes < 1 || $minutes > 1440) {
            refuse('Add an activity and between 1 and 1440 minutes.');
        }
        $logged = minutes_per_day(load_activities($userID, $day))[$day] ?? 0;
        if ($logged + $minutes > 1440) {
            refuse($logged < 1440 ? 'That day has ' . (1440 - $logged) . ' minutes left' : 'That day is already full', 'minutes');
        }
        query('INSERT INTO Activities (UserID, Day, Name, Minutes) VALUES (?, ?, ?, ?)', $userID, $day, $name, $minutes);
        break;

    case 'delete_activity':
        query('DELETE FROM Activities WHERE ActivityID = ? AND UserID = ?', $id, $userID);
        break;

    case 'profile':
        $last = trim($_POST['last'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $born = $_POST['dob'] ?? '';
        if ($name === '' || mb_strlen($name) > 50 || mb_strlen($last) > 50) {
            refuse('Add your first name. Names can have up to 50 letters.', 'name');
        }
        if (($gender !== '' && !in_array($gender, GENDERS, true)) || ($born !== '' && !valid_day($born, $today, add_days($today, -150 * 365)))) {
            refuse('That date of birth or gender does not look right.');
        }
        query('UPDATE Users SET FirstName = ?, LastName = ?, Gender = ?, DOB = ? WHERE UserID = ?', $name, $last, $gender ?: null, $born ?: null, $userID);
        break;

    case 'email':
        $email = cleanEmail($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            refuse('Please enter a valid email.', 'email');
        }
        check_password($user);
        if (query('SELECT 1 FROM Users WHERE Email = ? AND UserID <> ?', $email, $userID)->num_rows) {
            refuse('Another account already uses that email.', 'email');
        }
        if (canMail()) {
            if (tooManyMails($email)) {
                refuse('Too many emails. Try again in 15 minutes.', 'email');
            }
            if (!sendLink('email', $email, ['userID' => $userID, 'key' => accountKey($userID)], 'Confirm your new email', 'Confirm that this is your new email for Momentum+.', 'Confirm my email')) {
                refuse('The email could not be sent. Please try again later.', 'email');
            }
            break;
        }
        query('UPDATE Users SET Email = ? WHERE UserID = ?', $email, $userID);
        break;

    case 'password':
        $new = $_POST['new'] ?? '';
        if ($problem = passwordProblem($new)) {
            refuse($problem, 'new');
        }
        if ($new !== ($_POST['repeat'] ?? '')) {
            refuse('The new passwords do not match.', 'repeat');
        }
        if ($user['HasPassword']) {
            check_password($user);
        }
        query('UPDATE Users SET Password = ? WHERE UserID = ?', hashPassword($new), $userID);
        session_regenerate_id(true);
        keepLogin();
        rememberPassword($userID);
        break;

    case 'avatar':
        if (!isset(AVATARS[$value])) {
            refuse('Pick one of the pictures.');
        }
        query('UPDATE Users SET Avatar = ?, Photo = NULL WHERE UserID = ?', $value, $userID);
        break;

    case 'photo':
        // The browser already shrank it, so anything else did not come from the profile page
        $file = $_FILES['photo']['tmp_name'] ?? '';
        $size = is_uploaded_file($file) && filesize($file) <= 100000 ? getimagesize($file) : false;
        if (!$size || [$size[0], $size[1], $size[2]] !== [PHOTO_SIZE, PHOTO_SIZE, IMAGETYPE_JPEG]) {
            refuse('That picture did not work. Try a JPG or PNG.');
        }
        query("UPDATE Users SET Avatar = 'photo', Photo = ? WHERE UserID = ?", file_get_contents($file), $userID);
        break;

    case 'delete_account':
        if ($user['HasPassword']) {
            check_password($user);
        } elseif (cleanEmail($_POST['confirm'] ?? '') !== $user['Email']) {
            refuse('That is not the email of this account.', 'confirm');
        }
        $conn->begin_transaction();
        deleteUser($user);
        $conn->commit();
        session_destroy();
        setcookie(session_name(), '', ['expires' => 1, 'path' => '/']);
        header('Location: ../html/login.html?deleted');
        exit;

    default:
        refuse('Unknown action.');
}
