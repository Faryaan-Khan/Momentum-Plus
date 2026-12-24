<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$conn = getDbConnection();

// Get user stats
$habits_count = $conn->query("SELECT COUNT(*) FROM USER_HABIT WHERE USER_ID = $user_id")->fetch_row()[0];
$logs_count = $conn->query("SELECT COUNT(*) FROM HABIT_LOG WHERE USER_HABIT_ID IN (SELECT USER_HABIT_ID FROM USER_HABIT WHERE USER_ID = $user_id)")->fetch_row()[0];
$rewards_count = $conn->query("SELECT COUNT(*) FROM USER_REWARD WHERE USER_ID = $user_id")->fetch_row()[0];
$streaks = $conn->query("SELECT MAX(CURRENT_STREAK) FROM STREAK WHERE USER_HABIT_ID IN (SELECT USER_HABIT_ID FROM USER_HABIT WHERE USER_ID = $user_id)")->fetch_row()[0];

// Get today's habits
$today = date('Y-m-d');
$today_habits = $conn->query("
    SELECT h.HABIT_NAME, uh.USER_HABIT_ID, hl.STATUS 
    FROM USER_HABIT uh
    JOIN HABIT h ON uh.HABIT_ID = h.HABIT_ID
    LEFT JOIN HABIT_LOG hl ON uh.USER_HABIT_ID = hl.USER_HABIT_ID AND hl.HABIT_LOG_DATE = '$today'
    WHERE uh.USER_ID = $user_id
    LIMIT 5
");

// Get recent activities
$recent_activities = $conn->query("
    SELECT a.ACTIVITY_NAME, al.DURATION, al.DATE 
    FROM ACTIVITY_LOG al
    JOIN ACTIVITY a ON al.ACTIVITY_ID = a.ACTIVITY_ID
    WHERE al.USER_ID = $user_id
    ORDER BY al.DATE DESC, al.ACTIVITY_LOG_ID DESC
    LIMIT 5
");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Momentum+</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/responsive_patch.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-chart-line fa-2x" style="color: #FF6B35;"></i>
                <h2>Momentum+</h2>
            </div>

            <div class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="modules/module1.php"><i class="fas fa-user-plus"></i> User & Habits</a></li>
                    <li><a href="modules/module2.php"><i class="fas fa-calendar-check"></i> Daily Logging</a></li>
                    <li><a href="modules/module3.php"><i class="fas fa-running"></i> Fitness Activity</a></li>
                    <li><a href="modules/module4.php"><i class="fas fa-trophy"></i> Rewards</a></li>
                    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                </ul>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <button class="hamburger"><i class="fas fa-bars"></i></button>
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
                    <div class="welcome-text">
                        <h1>Welcome back, <?php echo htmlspecialchars($user_name); ?>!</h1>
                        <p>Track your habits, build your momentum</p>
                    </div>
                </div>
                <div class="date-display">
                    <p><?php echo date('l, F j, Y'); ?></p>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-bullseye fa-2x" style="color: #FF6B35;"></i>
                    <div class="stat-number"><?php echo $habits_count; ?></div>
                    <div class="stat-label">Active Habits</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle fa-2x" style="color: #4ECDC4;"></i>
                    <div class="stat-number"><?php echo $logs_count; ?></div>
                    <div class="stat-label">Habits Logged</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-trophy fa-2x" style="color: #FFD700;"></i>
                    <div class="stat-number"><?php echo $rewards_count; ?></div>
                    <div class="stat-label">Rewards Earned</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-fire fa-2x" style="color: #FF6B35;"></i>
                    <div class="stat-number"><?php echo $streaks ?: 0; ?></div>
                    <div class="stat-label">Current Streak</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="cards-container">
                <div class="card">
                    <div class="card-header">
                        <h3>Today's Habits</h3>
                        <a href="modules/module1.php" class="btn btn-outline">View All</a>
                    </div>
                    <?php if ($today_habits->num_rows > 0): ?>
                        <ul style="list-style: none;">
                            <?php while ($habit = $today_habits->fetch_assoc()): ?>
                                <li
                                    style="padding: 10px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                                    <span><?php echo htmlspecialchars($habit['HABIT_NAME']); ?></span>
                                    <span
                                        class="badge <?php echo $habit['STATUS'] == 'Completed' ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo $habit['STATUS'] ?: 'Pending'; ?>
                                    </span>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p>No habits set for today. <a href="modules/module1.php">Add some habits!</a></p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Recent Activity</h3>
                        <a href="modules/module3.php" class="btn btn-outline">View All</a>
                    </div>
                    <?php if ($recent_activities->num_rows > 0): ?>
                        <ul style="list-style: none;">
                            <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                                <li style="padding: 10px 0; border-bottom: 1px solid #eee;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <strong><?php echo htmlspecialchars($activity['ACTIVITY_NAME']); ?></strong>
                                        <span><?php echo $activity['DURATION']; ?> min</span>
                                    </div>
                                    <small
                                        style="color: var(--gray);"><?php echo date('M j', strtotime($activity['DATE'])); ?></small>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <p>No recent activities. <a href="modules/module3.php">Log your first activity!</a></p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Quick Actions</h3>
                    </div>
                    <div style="display: grid; gap: 10px;">
                        <a href="modules/module2.php?action=log_mood" class="btn btn-primary">
                            <i class="fas fa-smile"></i> Log Today's Mood
                        </a>
                        <a href="modules/module2.php?action=log_water" class="btn btn-primary">
                            <i class="fas fa-tint"></i> Log Water Intake
                        </a>
                        <a href="modules/module3.php?action=log_steps" class="btn btn-primary">
                            <i class="fas fa-walking"></i> Log Daily Steps
                        </a>
                        <a href="modules/module1.php?action=add_habit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add New Habit
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Progress Overview</h3>
                    </div>
                    <p>Your consistency score: <strong>75%</strong></p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 75%;"></div>
                    </div>
                    <p style="margin-top: 20px;"><small>Keep going! You're doing great. Consistency is the key to
                            building lasting habits.</small></p>
                </div>
            </div>

            <!-- Module Cards -->
            <h2 style="margin: 40px 0 20px 0;">System Modules</h2>
            <div class="modules-grid">
                <a href="modules/module1.php" style="text-decoration: none;">
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h3>Module 1: User & Habit Setup</h3>
                        <p>Create and manage your habits. Add new habits, edit existing ones, or delete habits you no
                            longer track.</p>
                        <div style="margin-top: 15px; color: var(--primary); font-weight: 600;">
                            <i class="fas fa-arrow-right"></i> Access Module
                        </div>
                    </div>
                </a>

                <a href="modules/module2.php" style="text-decoration: none;">
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h3>Module 2: Daily Habit Logging</h3>
                        <p>Log your daily habits, mood, sleep, and water intake. View detailed reports of your progress
                            over time.</p>
                        <div style="margin-top: 15px; color: var(--primary); font-weight: 600;">
                            <i class="fas fa-arrow-right"></i> Access Module
                        </div>
                    </div>
                </a>

                <a href="modules/module3.php" style="text-decoration: none;">
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-running"></i>
                        </div>
                        <h3>Module 3: Fitness Activity</h3>
                        <p>Track your workouts, activities, and daily step counts. Monitor your physical fitness
                            progress.</p>
                        <div style="margin-top: 15px; color: var(--primary); font-weight: 600;">
                            <i class="fas fa-arrow-right"></i> Access Module
                        </div>
                    </div>
                </a>

                <a href="modules/module4.php" style="text-decoration: none;">
                    <div class="card">
                        <div class="card-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h3>Module 4: Rewards & Recommendations</h3>
                        <p>Earn badges for your achievements and get personalized recommendations based on your habits.
                        </p>
                        <div style="margin-top: 15px; color: var(--primary); font-weight: 600;">
                            <i class="fas fa-arrow-right"></i> Access Module
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
    <script src="js/mobile_toggle.js"></script>
</body>

</html>