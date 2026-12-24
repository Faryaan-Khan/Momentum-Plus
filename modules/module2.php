<?php
require_once '../config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$conn = getDbConnection();

$message = '';
$message_type = '';

// Handle habit logging
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_habit'])) {
    $user_habit_ids = $_POST['user_habit_id'];
    $statuses = $_POST['status'];
    $date = $_POST['log_date'];

    // Check if date is in future
    if (isFutureDate($date)) {
        $message = "Cannot log habits for future dates!";
        $message_type = "error";
    } else {
        $newly_unlocked_rewards = array(); // Track newly unlocked rewards for notification

        foreach ($user_habit_ids as $index => $user_habit_id) {
            $status = $statuses[$index];

            // Skip if no status selected
            if (empty($status)) {
                continue;
            }

            // Check if log already exists for this date and get previous status
            $check_stmt = $conn->prepare("SELECT LOG_ID, STATUS FROM HABIT_LOG WHERE USER_HABIT_ID = ? AND HABIT_LOG_DATE = ?");
            $check_stmt->bind_param("is", $user_habit_id, $date);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $existing_log = $check_result->fetch_assoc();
            $previous_status = $existing_log ? $existing_log['STATUS'] : null;
            $check_stmt->close();

            // Prevent logging if already marked as "Completed" today
            if ($previous_status == 'Completed' && $status == 'Completed') {
                $message = "Habit already completed today. You can only complete a habit once per day.";
                $message_type = "error";
                continue;
            }

            if ($existing_log) {
                // Update existing log
                $update_stmt = $conn->prepare("UPDATE HABIT_LOG SET STATUS = ? WHERE USER_HABIT_ID = ? AND HABIT_LOG_DATE = ?");
                $update_stmt->bind_param("sis", $status, $user_habit_id, $date);
            } else {
                // Insert new log
                $update_stmt = $conn->prepare("INSERT INTO HABIT_LOG (USER_HABIT_ID, HABIT_LOG_DATE, STATUS) VALUES (?, ?, ?)");
                $update_stmt->bind_param("iss", $user_habit_id, $date, $status);
            }

            if ($update_stmt->execute()) {
                // Only update streak and check rewards if this is the FIRST completion today
                if ($status == 'Completed' && $previous_status != 'Completed') {
                    $update_date_stmt = $conn->prepare("UPDATE USER_HABIT SET LAST_COMPLETED_DATE = ? WHERE USER_HABIT_ID = ?");
                    $update_date_stmt->bind_param("si", $date, $user_habit_id);
                    $update_date_stmt->execute();
                    $update_date_stmt->close();

                    // Update streak
                    updateStreak($conn, $user_habit_id);

                    // Check for new rewards
                    $new_rewards = checkAndAwardRewards($conn, $_SESSION['user_id'], $user_habit_id);
                    if (!empty($new_rewards)) {
                        $newly_unlocked_rewards = array_merge($newly_unlocked_rewards, $new_rewards);
                    }
                }

                if (empty($message)) {
                    $message = "Habit logs saved successfully!";
                    $message_type = "success";
                }
            } else {
                $message = "Failed to log habit. Please try again.";
                $message_type = "error";
            }

            if (isset($update_stmt))
                $update_stmt->close();
        }

        // Store newly unlocked rewards in session for display
        if (!empty($newly_unlocked_rewards)) {
            $_SESSION['newly_unlocked_rewards'] = $newly_unlocked_rewards;
        }
    }
}

// Handle mood logging
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_mood'])) {
    $mood_level = $_POST['mood_level'];
    $mood_date = $_POST['mood_date'];
    $mood_time = date('H:i:s'); // Add current time
    $notes = $_POST['mood_notes'];

    // Check if date is in future
    if (isFutureDate($mood_date)) {
        $message = "Cannot log mood for future dates!";
        $message_type = "error";
    } else {
        $metric_stmt = $conn->prepare("INSERT INTO DAILY_METRIC (USER_ID, LOG_DATE) VALUES (?, ?)");
        $metric_stmt->bind_param("is", $user_id, $mood_date);

        if ($metric_stmt->execute()) {
            $metric_id = $metric_stmt->insert_id;

            // Insert into MOOD_LOG with time
            $mood_stmt = $conn->prepare("INSERT INTO MOOD_LOG (METRIC_ID, MOOD_LEVEL, MOOD_DATE, MOOD_TIME) VALUES (?, ?, ?, ?)");
            $mood_stmt->bind_param("isss", $metric_id, $mood_level, $mood_date, $mood_time);

            if ($mood_stmt->execute()) {
                $message = "Mood logged successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to log mood. Please try again.";
                $message_type = "error";
            }
            $mood_stmt->close();
        } else {
            $message = "Failed to create metric record. Please try again.";
            $message_type = "error";
        }
        $metric_stmt->close();
    }
}

// Handle sleep logging - only one per day
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_sleep'])) {
    $hours_slept = $_POST['hours_slept'];
    $sleep_date = $_POST['sleep_date'];
    $sleep_quality = $_POST['sleep_quality'];

    // Check if date is in future
    if (isFutureDate($sleep_date)) {
        $message = "Cannot log sleep for future dates!";
        $message_type = "error";
    } else {
        // Check if sleep already logged for today
        $check_sleep = $conn->prepare("
            SELECT sl.METRIC_ID 
            FROM SLEEP_LOG sl
            JOIN DAILY_METRIC dm ON sl.METRIC_ID = dm.METRIC_ID
            WHERE dm.USER_ID = ? AND sl.SLEEP_DATE = ?
        ");
        $check_sleep->bind_param("is", $user_id, $sleep_date);
        $check_sleep->execute();
        $check_sleep->store_result();

        if ($check_sleep->num_rows > 0) {
            $message = "Sleep already logged for today. You can only log sleep once per day.";
            $message_type = "error";
        } else {
            $metric_stmt = $conn->prepare("INSERT INTO DAILY_METRIC (USER_ID, LOG_DATE) VALUES (?, ?)");
            $metric_stmt->bind_param("is", $user_id, $sleep_date);

            if ($metric_stmt->execute()) {
                $metric_id = $metric_stmt->insert_id;

                $sleep_stmt = $conn->prepare("INSERT INTO SLEEP_LOG (METRIC_ID, HOURS_SLEPT, SLEEP_DATE) VALUES (?, ?, ?)");
                $sleep_stmt->bind_param("ids", $metric_id, $hours_slept, $sleep_date);

                if ($sleep_stmt->execute()) {
                    $message = "Sleep logged successfully!";
                    $message_type = "success";
                } else {
                    $message = "Failed to log sleep. Please try again.";
                    $message_type = "error";
                }
                $sleep_stmt->close();
            }
            $metric_stmt->close();
        }
        $check_sleep->close();
    }
}

// Handle water logging with time
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_water'])) {
    $liters = $_POST['liters'];
    $water_date = $_POST['water_date'];
    $water_time = date('H:i:s'); // Add current time

    // Check if date is in future
    if (isFutureDate($water_date)) {
        $message = "Cannot log water intake for future dates!";
        $message_type = "error";
    } else {
        $metric_stmt = $conn->prepare("INSERT INTO DAILY_METRIC (USER_ID, LOG_DATE) VALUES (?, ?)");
        $metric_stmt->bind_param("is", $user_id, $water_date);

        if ($metric_stmt->execute()) {
            $metric_id = $metric_stmt->insert_id;

            // Insert into WATER_LOG with time
            $water_stmt = $conn->prepare("INSERT INTO WATER_LOG (METRIC_ID, LITERS_CONSUMED, WATER_CONSUMED_DATE, WATER_TIME) VALUES (?, ?, ?, ?)");
            $water_stmt->bind_param("idss", $metric_id, $liters, $water_date, $water_time);

            if ($water_stmt->execute()) {
                $message = "Water intake logged successfully!";
                $message_type = "success";
            } else {
                $message = "Failed to log water intake. Please try again.";
                $message_type = "error";
            }
            $water_stmt->close();
        }
        $metric_stmt->close();
    }
}

// Get user's habits for logging
$user_habits = $conn->query("
    SELECT uh.USER_HABIT_ID, h.HABIT_NAME, c.CATEGORY_NAME,
           (SELECT STATUS FROM HABIT_LOG WHERE USER_HABIT_ID = uh.USER_HABIT_ID AND HABIT_LOG_DATE = CURDATE()) as today_status
    FROM USER_HABIT uh
    JOIN HABIT h ON uh.HABIT_ID = h.HABIT_ID
    JOIN HABIT_CATEGORY c ON h.CATEGORY_ID = c.CATEGORY_ID
    WHERE uh.USER_ID = $user_id
    ORDER BY c.CATEGORY_NAME, h.HABIT_NAME
");

// Get today's mood if logged
$today_mood = $conn->query("
    SELECT ml.MOOD_LEVEL, ml.MOOD_DATE, ml.MOOD_TIME 
    FROM MOOD_LOG ml
    JOIN DAILY_METRIC dm ON ml.METRIC_ID = dm.METRIC_ID
    WHERE dm.USER_ID = $user_id AND ml.MOOD_DATE = CURDATE()
    ORDER BY ml.MOOD_TIME DESC
    LIMIT 1
")->fetch_assoc();

// Get today's sleep if logged
$today_sleep = $conn->query("
    SELECT sl.HOURS_SLEPT, sl.SLEEP_DATE 
    FROM SLEEP_LOG sl
    JOIN DAILY_METRIC dm ON sl.METRIC_ID = dm.METRIC_ID
    WHERE dm.USER_ID = $user_id AND sl.SLEEP_DATE = CURDATE()
    LIMIT 1
")->fetch_assoc();

// Get today's water if logged
$today_water = $conn->query("
    SELECT wl.LITERS_CONSUMED, wl.WATER_CONSUMED_DATE, wl.WATER_TIME 
    FROM WATER_LOG wl
    JOIN DAILY_METRIC dm ON wl.METRIC_ID = dm.METRIC_ID
    WHERE dm.USER_ID = $user_id AND wl.WATER_CONSUMED_DATE = CURDATE()
    ORDER BY wl.WATER_TIME DESC
    LIMIT 1
")->fetch_assoc();

// Get mood history for report - ORDER BY most recent first
$mood_history = $conn->query("
    SELECT ml.MOOD_LEVEL, ml.MOOD_DATE, ml.MOOD_TIME 
    FROM MOOD_LOG ml
    JOIN DAILY_METRIC dm ON ml.METRIC_ID = dm.METRIC_ID
    WHERE dm.USER_ID = $user_id 
    ORDER BY ml.MOOD_DATE DESC, ml.MOOD_TIME DESC
    LIMIT 30
");

// Get sleep history for report - ORDER BY most recent first
$sleep_history = $conn->query("
    SELECT sl.HOURS_SLEPT, sl.SLEEP_DATE 
    FROM SLEEP_LOG sl
    JOIN DAILY_METRIC dm ON sl.METRIC_ID = dm.METRIC_ID
    WHERE dm.USER_ID = $user_id 
    ORDER BY sl.SLEEP_DATE DESC
    LIMIT 30
");

// Get water history for report - ORDER BY most recent first
$water_history = $conn->query("
    SELECT wl.LITERS_CONSUMED, wl.WATER_CONSUMED_DATE, wl.WATER_TIME 
    FROM WATER_LOG wl
    JOIN DAILY_METRIC dm ON wl.METRIC_ID = dm.METRIC_ID
    WHERE dm.USER_ID = $user_id 
    ORDER BY wl.WATER_CONSUMED_DATE DESC, wl.WATER_TIME DESC
    LIMIT 30
");

function updateStreak($conn, $user_habit_id)
{
    // This is a simplified streak calculation
    // In a real system, you'd want a more robust implementation
    $streak_check = $conn->prepare("
        SELECT STREAK_ID, CURRENT_STREAK, MAX_STREAK 
        FROM STREAK 
        WHERE USER_HABIT_ID = ?
    ");
    $streak_check->bind_param("i", $user_habit_id);
    $streak_check->execute();
    $streak_check->store_result();

    if ($streak_check->num_rows > 0) {
        $streak_check->bind_result($streak_id, $current_streak, $max_streak);
        $streak_check->fetch();
        $new_streak = $current_streak + 1;
        $new_max = max($max_streak, $new_streak);

        $update = $conn->prepare("UPDATE STREAK SET CURRENT_STREAK = ?, MAX_STREAK = ? WHERE STREAK_ID = ?");
        $update->bind_param("iii", $new_streak, $new_max, $streak_id);
        $update->execute();
        $update->close();
    } else {
        // We are creating a NEW streak record.
        // Logic: Start Current Streak at 1, Max Streak at 1.

        $insert = $conn->prepare("INSERT INTO STREAK (CURRENT_STREAK, MAX_STREAK, USER_HABIT_ID) VALUES (?, ?, ?)");

        // We need 3 integers: 1 (current), 1 (max), and the user_habit_id
        $initial_streak = 1;
        $initial_max = 1;

        // Bind all 3 parameters
        $insert->bind_param("iii", $initial_streak, $initial_max, $user_habit_id);

        $insert->execute();
        $insert->close();
    }
    $streak_check->close();
}

function checkAndAwardRewards($conn, $user_id, $user_habit_id)
{
    $newly_unlocked = array();

    // Get current streak for this habit
    $streak_query = $conn->prepare("
        SELECT CURRENT_STREAK 
        FROM STREAK 
        WHERE USER_HABIT_ID = ?
    ");
    $streak_query->bind_param("i", $user_habit_id);
    $streak_query->execute();
    $streak_result = $streak_query->get_result();
    $streak_data = $streak_result->fetch_assoc();
    $streak_query->close();

    if (!$streak_data) {
        return $newly_unlocked;
    }

    $current_streak = $streak_data['CURRENT_STREAK'];

    // Define reward thresholds and names
    $reward_tiers = [
        ['name' => 'Bronze Habit Master', 'threshold' => 7],
        ['name' => 'Silver Consistency', 'threshold' => 30],
        ['name' => 'Gold Consistency', 'threshold' => 90]
    ];

    foreach ($reward_tiers as $tier) {
        // Check if user has reached this threshold
        if ($current_streak >= $tier['threshold']) {
            // Check if reward already exists for this user
            $check_reward = $conn->prepare("
                SELECT ur.USER_REWARD_ID 
                FROM USER_REWARD ur
                JOIN REWARD r ON ur.REWARD_ID = r.REWARD_ID
                WHERE ur.USER_ID = ? AND r.REWARD_NAME = ?
            ");
            $check_reward->bind_param("is", $user_id, $tier['name']);
            $check_reward->execute();
            $check_result = $check_reward->get_result();
            $check_reward->close();

            if ($check_result->num_rows == 0) {
                // Get the reward ID
                $get_reward_id = $conn->prepare("
                    SELECT REWARD_ID 
                    FROM REWARD 
                    WHERE REWARD_NAME = ?
                ");
                $get_reward_id->bind_param("s", $tier['name']);
                $get_reward_id->execute();
                $reward_result = $get_reward_id->get_result();
                $reward_data = $reward_result->fetch_assoc();
                $get_reward_id->close();

                if ($reward_data) {
                    // Award the reward
                    $award_stmt = $conn->prepare("
                        INSERT INTO USER_REWARD (USER_ID, REWARD_ID, DATE_AWARDED) 
                        VALUES (?, ?, CURDATE())
                    ");
                    $award_stmt->bind_param("ii", $user_id, $reward_data['REWARD_ID']);

                    if ($award_stmt->execute()) {
                        $newly_unlocked[] = $tier['name'];
                    }
                    $award_stmt->close();
                }
            }
        }
    }

    return $newly_unlocked;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Habit Logging | Momentum+</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive_patch.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .mood-options {
            display: flex;
            gap: 10px;
            margin: 15px 0;
        }

        .mood-option {
            flex: 1;
            text-align: center;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .mood-option:hover {
            transform: translateY(-2px);
        }

        .mood-option.selected {
            border-color: var(--primary);
            background: #FFF5F0;
        }

        .mood-option i {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .mood-happy {
            color: #2ECC71;
        }

        .mood-neutral {
            color: #F39C12;
        }

        .mood-sad {
            color: #E74C3C;
        }

        .sleep-slider {
            width: 100%;
            margin: 20px 0;
        }

        .water-buttons {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 15px 0;
        }

        .water-button {
            padding: 15px;
            text-align: center;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            min-height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .water-button:hover {
            border-color: var(--primary);
        }

        .water-button.selected {
            border-color: var(--primary);
            background: #E3F2FD;
        }

        .report-tabs {
            display: flex;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
        }

        .report-tab {
            padding: 15px 25px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gray);
            border-bottom: 3px solid transparent;
        }

        .report-tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            font-weight: 600;
        }

        /* Well-being tracking boxes - equal height */
        .wellbeing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            align-items: stretch;
        }

        .wellbeing-box {
            border: 2px solid #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 400px;
        }

        .wellbeing-box h4 {
            margin-top: 0;
            margin-bottom: 15px;
        }

        .wellbeing-box form {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .wellbeing-box .form-group {
            margin-bottom: 15px;
        }

        .wellbeing-box .form-actions {
            margin-top: auto;
            padding-top: 15px;
        }

        /* Status badges */
        .badge-completed {
            background: #2ECC71;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        .badge-pending {
            background: #F39C12;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
        }

        .badge-missed {
            background: #E74C3C;
            color: white;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
        }
    </style>
</head>

<body>
    <div class="dashboard">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-bar">
                <button class="hamburger"><i class="fas fa-bars"></i></button>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <div class="welcome-text">
                        <h1>Daily Habit Logging</h1>
                        <p>Track your daily progress and well-being</p>
                    </div>
                </div>
                <div class="date-display">
                    <a href="../dashboard.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php
            // Display reward unlock notifications
            if (isset($_SESSION['newly_unlocked_rewards']) && !empty($_SESSION['newly_unlocked_rewards'])):
                ?>
                <div class="alert alert-success"
                    style="background: linear-gradient(135deg, #FFD700 0%, #FFA500 100%); border-color: #FFD700; color: #fff; font-weight: 600; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3); margin: 20px 0;">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <i class="fas fa-trophy fa-3x" style="color: #fff;"></i>
                        <div>
                            <h3 style="margin: 0 0 10px 0; color: #fff;">🎉 Congratulations! You've Unlocked New Rewards!
                            </h3>
                            <?php foreach ($_SESSION['newly_unlocked_rewards'] as $reward_name): ?>
                                <p style="margin: 5px 0; font-size: 1.1rem;">
                                    <i class="fas fa-star"></i> <strong><?php echo htmlspecialchars($reward_name); ?></strong>
                                </p>
                            <?php endforeach; ?>
                            <p style="margin: 10px 0 0 0; font-size: 0.95rem;">
                                <a href="module4.php" style="color: #fff; text-decoration: underline;">View your rewards
                                    →</a>
                            </p>
                        </div>
                    </div>
                </div>
                <?php
                // Clear the notification after displaying
                unset($_SESSION['newly_unlocked_rewards']);
                ?>
            <?php endif; ?>

            <div class="module-content">
                <!-- Quick Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <i class="fas fa-smile fa-2x mood-happy"></i>
                        <div class="stat-number"><?php echo $today_mood ? $today_mood['MOOD_LEVEL'] : '--'; ?></div>
                        <div class="stat-label">Today's Mood</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-moon fa-2x" style="color: #3498DB;"></i>
                        <div class="stat-number"><?php echo $today_sleep ? $today_sleep['HOURS_SLEPT'] : '--'; ?></div>
                        <div class="stat-label">Hours Slept</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-tint fa-2x" style="color: #3498DB;"></i>
                        <div class="stat-number"><?php echo $today_water ? $today_water['LITERS_CONSUMED'] : '--'; ?>L
                        </div>
                        <div class="stat-label">Water Intake</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-check-circle fa-2x" style="color: #2ECC71;"></i>
                        <div class="stat-number">
                            <?php
                            $completed = 0;
                            $total = 0;
                            while ($habit = $user_habits->fetch_assoc()) {
                                $total++;
                                if ($habit['today_status'] == 'Completed')
                                    $completed++;
                            }
                            $user_habits->data_seek(0);
                            echo $completed . '/' . $total;
                            ?>
                        </div>
                        <div class="stat-label">Habits Completed</div>
                    </div>
                </div>

                <!-- Today's Habits Logging -->
                <div class="form-section">
                    <h3><i class="fas fa-tasks"></i> Today's Habits (<?php echo date('F j, Y'); ?>)</h3>
                    <?php if ($user_habits->num_rows > 0): ?>
                        <?php
                        // Separate habits into pending and completed
                        $pending_habits = [];
                        $completed_habits = [];
                        while ($habit = $user_habits->fetch_assoc()) {
                            if ($habit['today_status'] == 'Completed') {
                                $completed_habits[] = $habit;
                            } else {
                                $pending_habits[] = $habit;
                            }
                        }
                        ?>

                        <!-- Pending Habits - Can be logged -->
                        <?php if (count($pending_habits) > 0): ?>
                            <h4 style="color: #F39C12; margin-top: 20px;"><i class="fas fa-clock"></i> Pending Habits</h4>
                            <form method="POST" action="">
                                <input type="hidden" name="log_date" value="<?php echo date('Y-m-d'); ?>">
                                <div class="table-container">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Habit</th>
                                                <th>Category</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pending_habits as $habit): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($habit['HABIT_NAME']); ?></strong></td>
                                                    <td>
                                                        <span class="badge" style="background: #FFF5F0; color: var(--primary);">
                                                            <?php echo htmlspecialchars($habit['CATEGORY_NAME']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge <?php
                                                        echo $habit['today_status'] == 'Missed' ? 'badge-missed' : 'badge-pending';
                                                        ?>">
                                                            <?php echo $habit['today_status'] ?: 'Pending'; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <input type="hidden" name="user_habit_id[]"
                                                            value="<?php echo $habit['USER_HABIT_ID']; ?>">
                                                        <select name="status[]"
                                                            style="padding: 5px 10px; border-radius: 5px; min-width: 120px;">
                                                            <option value="">Select</option>
                                                            <option value="Completed">Completed</option>
                                                            <option value="Missed" <?php echo $habit['today_status'] == 'Missed' ? 'selected' : ''; ?>>Missed</option>
                                                            <option value="Skipped" <?php echo $habit['today_status'] == 'Skipped' ? 'selected' : ''; ?>>Skipped</option>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <button type="submit" name="log_habit" class="btn btn-primary" style="margin-top: 20px;">
                                    <i class="fas fa-save"></i> Save Habit Logs
                                </button>
                            </form>
                        <?php else: ?>
                            <p style="color: #2ECC71; font-weight: 600;"><i class="fas fa-check-circle"></i> All habits
                                completed for today! Great job! 🎉</p>
                        <?php endif; ?>

                        <!-- Completed Habits - Display only -->
                        <?php if (count($completed_habits) > 0): ?>
                            <h4 style="color: #2ECC71; margin-top: 30px;"><i class="fas fa-check-circle"></i> Completed Today
                            </h4>
                            <div class="table-container">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Habit</th>
                                            <th>Category</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($completed_habits as $habit): ?>
                                            <tr style="background-color: #f0fff0;">
                                                <td><strong><?php echo htmlspecialchars($habit['HABIT_NAME']); ?></strong></td>
                                                <td>
                                                    <span class="badge" style="background: #FFF5F0; color: var(--primary);">
                                                        <?php echo htmlspecialchars($habit['CATEGORY_NAME']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-completed">
                                                        <i class="fas fa-check"></i> Completed
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>You haven't set up any habits yet. <a href="module1.php">Create some habits first!</a></p>
                    <?php endif; ?>
                </div>

                <!-- Mood, Sleep, Water Logging -->
                <div class="form-section">
                    <h3><i class="fas fa-heartbeat"></i> Well-being Tracking</h3>

                    <div class="wellbeing-grid">
                        <!-- Mood Logging -->
                        <div class="wellbeing-box">
                            <h4><i class="fas fa-smile mood-happy"></i> Mood</h4>
                            <form method="POST" action="">
                                <input type="hidden" name="mood_date" value="<?php echo date('Y-m-d'); ?>">

                                <div class="mood-options">
                                    <div class="mood-option" onclick="selectMood('Happy', this)">
                                        <i class="fas fa-smile-beam mood-happy"></i>
                                        <p>Happy</p>
                                    </div>
                                    <div class="mood-option" onclick="selectMood('Neutral', this)">
                                        <i class="fas fa-meh mood-neutral"></i>
                                        <p>Neutral</p>
                                    </div>
                                    <div class="mood-option" onclick="selectMood('Sad', this)">
                                        <i class="fas fa-frown mood-sad"></i>
                                        <p>Sad</p>
                                    </div>
                                </div>

                                <input type="hidden" name="mood_level" id="mood_level"
                                    value="<?php echo $today_mood ? $today_mood['MOOD_LEVEL'] : ''; ?>">

                                <div class="form-group">
                                    <label for="mood_notes">Notes (Optional)</label>
                                    <textarea id="mood_notes" name="mood_notes" rows="2"
                                        placeholder="How are you feeling today?"></textarea>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" name="log_mood" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Log Mood
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Sleep Logging -->
                        <div class="wellbeing-box">
                            <h4><i class="fas fa-moon" style="color: #3498DB;"></i> Sleep</h4>
                            <form method="POST" action="">
                                <input type="hidden" name="sleep_date" value="<?php echo date('Y-m-d'); ?>">

                                <div class="form-group">
                                    <label for="hours_slept">Hours Slept</label>
                                    <input type="number" id="hours_slept" name="hours_slept" min="0" max="24" step="0.5"
                                        value="<?php echo $today_sleep ? $today_sleep['HOURS_SLEPT'] : '7.5'; ?>"
                                        style="width: 100%;" required>
                                </div>

                                <div class="form-group">
                                    <label for="sleep_quality">Sleep Quality</label>
                                    <select id="sleep_quality" name="sleep_quality" style="width: 100%;">
                                        <option value="Excellent">Excellent</option>
                                        <option value="Good" selected>Good</option>
                                        <option value="Fair">Fair</option>
                                        <option value="Poor">Poor</option>
                                    </select>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" name="log_sleep" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Log Sleep
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Water Logging -->
                        <div class="wellbeing-box">
                            <h4><i class="fas fa-tint" style="color: #3498DB;"></i> Water Intake</h4>
                            <form method="POST" action="">
                                <input type="hidden" name="water_date" value="<?php echo date('Y-m-d'); ?>">

                                <p>Select amount:</p>
                                <div class="water-buttons">
                                    <div class="water-button" onclick="selectWater(0.5, this)">0.5L</div>
                                    <div class="water-button" onclick="selectWater(1, this)">1L</div>
                                    <div class="water-button" onclick="selectWater(1.5, this)">1.5L</div>
                                    <div class="water-button" onclick="selectWater(2, this)">2L</div>
                                </div>

                                <input type="hidden" name="liters" id="liters"
                                    value="<?php echo $today_water ? $today_water['LITERS_CONSUMED'] : '1.5'; ?>">

                                <div class="form-group">
                                    <label for="custom_liters">Or enter custom amount (Liters):</label>
                                    <input type="number" id="custom_liters" name="custom_liters" min="0" max="10"
                                        step="0.25"
                                        value="<?php echo $today_water ? $today_water['LITERS_CONSUMED'] : '1.5'; ?>"
                                        onchange="document.getElementById('liters').value = this.value;">
                                </div>

                                <div class="form-actions">
                                    <button type="submit" name="log_water" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Log Water Intake
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Reports Section -->
                <div class="form-section">
                    <h3><i class="fas fa-chart-line"></i> Reports & History</h3>

                    <div class="report-tabs">
                        <button class="report-tab active" onclick="openReport('mood')">Mood History</button>
                        <button class="report-tab" onclick="openReport('sleep')">Sleep History</button>
                        <button class="report-tab" onclick="openReport('water')">Water History</button>
                    </div>

                    <div id="mood-report" class="report-content">
                        <h4>Mood History (Last 30 Days)</h4>
                        <?php if ($mood_history->num_rows > 0): ?>
                            <div class="table-container">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Mood</th>
                                            <th>Icon</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($mood = $mood_history->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($mood['MOOD_DATE'])); ?></td>
                                                <td><?php echo date('h:i A', strtotime($mood['MOOD_TIME'])); ?></td>
                                                <td><?php echo htmlspecialchars($mood['MOOD_LEVEL']); ?></td>
                                                <td>
                                                    <?php
                                                    $icon = 'fa-meh';
                                                    $color = 'mood-neutral';
                                                    if ($mood['MOOD_LEVEL'] == 'Happy') {
                                                        $icon = 'fa-smile-beam';
                                                        $color = 'mood-happy';
                                                    } elseif ($mood['MOOD_LEVEL'] == 'Sad') {
                                                        $icon = 'fa-frown';
                                                        $color = 'mood-sad';
                                                    }
                                                    ?>
                                                    <i class="fas <?php echo $icon; ?> <?php echo $color; ?> fa-2x"></i>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>No mood data recorded yet. Start logging your mood above!</p>
                        <?php endif; ?>
                    </div>

                    <div id="sleep-report" class="report-content" style="display: none;">
                        <h4>Sleep History (Last 30 Days)</h4>
                        <?php if ($sleep_history->num_rows > 0): ?>
                            <div class="table-container">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Hours Slept</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($sleep = $sleep_history->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($sleep['SLEEP_DATE'])); ?></td>
                                                <td><?php echo $sleep['HOURS_SLEPT']; ?> hours</td>
                                                <td>
                                                    <?php
                                                    $status = 'Optimal';
                                                    $color = '#2ECC71';
                                                    if ($sleep['HOURS_SLEPT'] < 6) {
                                                        $status = 'Insufficient';
                                                        $color = '#E74C3C';
                                                    } elseif ($sleep['HOURS_SLEPT'] > 9) {
                                                        $status = 'Excessive';
                                                        $color = '#F39C12';
                                                    }
                                                    ?>
                                                    <span class="badge"
                                                        style="background: <?php echo $color; ?>; color: white;">
                                                        <?php echo $status; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>No sleep data recorded yet. Start logging your sleep above!</p>
                        <?php endif; ?>
                    </div>

                    <div id="water-report" class="report-content" style="display: none;">
                        <h4>Water Intake History (Last 30 Days)</h4>
                        <?php if ($water_history->num_rows > 0): ?>
                            <div class="table-container">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Time</th>
                                            <th>Liters Consumed</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($water = $water_history->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('M j, Y', strtotime($water['WATER_CONSUMED_DATE'])); ?></td>
                                                <td><?php echo date('h:i A', strtotime($water['WATER_TIME'])); ?></td>
                                                <td><?php echo $water['LITERS_CONSUMED']; ?> L</td>
                                                <td>
                                                    <?php
                                                    $status = 'Good';
                                                    $color = '#2ECC71';
                                                    if ($water['LITERS_CONSUMED'] < 1.5) {
                                                        $status = 'Low';
                                                        $color = '#E74C3C';
                                                    } elseif ($water['LITERS_CONSUMED'] > 3) {
                                                        $status = 'High';
                                                        $color = '#F39C12';
                                                    }
                                                    ?>
                                                    <span class="badge"
                                                        style="background: <?php echo $color; ?>; color: white;">
                                                        <?php echo $status; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p>No water intake data recorded yet. Start logging above!</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
    <script src="../js/mobile_toggle.js"></script>
    <script>
        // Mood selection
        function selectMood(mood, element) {
            document.getElementById('mood_level').value = mood;

            // Remove selected class from all options
            document.querySelectorAll('.mood-option').forEach(opt => {
                opt.classList.remove('selected');
            });

            // Add selected class to clicked option
            element.classList.add('selected');
        }

        // Water selection
        function selectWater(liters, element) {
            document.getElementById('liters').value = liters;
            document.getElementById('custom_liters').value = liters;

            // Remove selected class from all buttons
            document.querySelectorAll('.water-button').forEach(btn => {
                btn.classList.remove('selected');
            });

            // Add selected class to clicked button
            element.classList.add('selected');
        }

        // Report tabs
        function openReport(reportName) {
            // Hide all report contents
            document.querySelectorAll('.report-content').forEach(content => {
                content.style.display = 'none';
            });

            // Remove active class from all tabs
            document.querySelectorAll('.report-tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show selected report and activate tab
            document.getElementById(reportName + '-report').style.display = 'block';
            event.currentTarget.classList.add('active');
        }

        // Initialize with today's data if available
        document.addEventListener('DOMContentLoaded', function () {
            <?php if ($today_mood): ?>
                const moodLevel = '<?php echo $today_mood["MOOD_LEVEL"]; ?>';
                document.querySelectorAll('.mood-option').forEach(opt => {
                    if (opt.textContent.includes(moodLevel)) {
                        opt.classList.add('selected');
                    }
                });
            <?php endif; ?>

            <?php if ($today_water): ?>
                const waterAmount = <?php echo $today_water["LITERS_CONSUMED"]; ?>;
                document.querySelectorAll('.water-button').forEach(btn => {
                    if (parseFloat(btn.textContent) === waterAmount) {
                        btn.classList.add('selected');
                    }
                });
            <?php endif; ?>

            // Set max date for all date inputs to today
            const today = new Date().toISOString().split('T')[0];
            document.querySelectorAll('input[type="date"]').forEach(input => {
                input.max = today;
            });
        });
    </script>
</body>

</html>