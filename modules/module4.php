<?php
require_once '../config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$conn = getDbConnection();

// Get user rewards
$user_rewards = $conn->query("
    SELECT ur.DATE_AWARDED, r.REWARD_NAME, r.REWARD_DESCRIPTION, r.REWARD_TYPE
    FROM USER_REWARD ur
    JOIN REWARD r ON ur.REWARD_ID = r.REWARD_ID
    WHERE ur.USER_ID = $user_id
    ORDER BY ur.DATE_AWARDED DESC
");

// Get user streaks
$user_streaks = $conn->query("
    SELECT s.CURRENT_STREAK, s.MAX_STREAK, h.HABIT_NAME
    FROM STREAK s
    JOIN USER_HABIT uh ON s.USER_HABIT_ID = uh.USER_HABIT_ID
    JOIN HABIT h ON uh.HABIT_ID = h.HABIT_ID
    WHERE uh.USER_ID = $user_id
    ORDER BY s.CURRENT_STREAK DESC
");

// Check for new rewards (Gold - 90 days)
while ($streak = $user_streaks->fetch_assoc()) {
    if ($streak['CURRENT_STREAK'] >= 90) {
        // Check if gold reward already awarded
        $check_gold = $conn->query("
            SELECT ur.USER_REWARD_ID 
            FROM USER_REWARD ur
            JOIN REWARD r ON ur.REWARD_ID = r.REWARD_ID
            WHERE ur.USER_ID = $user_id AND r.REWARD_NAME = 'Gold Consistency'
        ");

        if ($check_gold->num_rows == 0) {
            // Award gold reward
            $gold_reward_id = 4; // Assuming Gold reward has ID 4
            $award_stmt = $conn->prepare("INSERT INTO USER_REWARD (USER_ID, REWARD_ID, DATE_AWARDED) VALUES (?, ?, CURDATE())");
            $award_stmt->bind_param("ii", $user_id, $gold_reward_id);
            $award_stmt->execute();
            $award_stmt->close();
        }
    }
}
$user_streaks->data_seek(0); // Reset pointer

// Get recommendations based on user's habit categories
$recommendations = $conn->query("
    SELECT DISTINCT r.REC_TEXT, c.CATEGORY_NAME
    FROM RECOMMENDATION r
    JOIN HABIT_CATEGORY c ON r.CATEGORY_ID = c.CATEGORY_ID
    WHERE c.CATEGORY_ID IN (
        SELECT DISTINCT h.CATEGORY_ID
        FROM USER_HABIT uh
        JOIN HABIT h ON uh.HABIT_ID = h.HABIT_ID
        WHERE uh.USER_ID = $user_id
    )
    ORDER BY RAND()
    LIMIT 5
");

// Get total statistics
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM USER_REWARD WHERE USER_ID = $user_id) as total_rewards,
        (SELECT COUNT(*) FROM STREAK WHERE USER_HABIT_ID IN (
            SELECT USER_HABIT_ID FROM USER_HABIT WHERE USER_ID = $user_id
        )) as total_streaks,
        (SELECT COUNT(DISTINCT CATEGORY_ID) FROM HABIT WHERE HABIT_ID IN (
            SELECT HABIT_ID FROM USER_HABIT WHERE USER_ID = $user_id
        )) as categories_used
")->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards & Recommendations | Momentum+</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive_patch.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .reward-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .reward-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: all 0.3s;
            border: 3px solid transparent;
            min-height: 220px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .reward-card:hover {
            transform: translateY(-5px);
        }

        .reward-card.bronze {
            border-color: #CD7F32;
            background: linear-gradient(135deg, #FFF8E1 0%, #FFECB3 100%);
        }

        .reward-card.silver {
            border-color: #C0C0C0;
            background: linear-gradient(135deg, #F5F5F5 0%, #E0E0E0 100%);
        }

        .reward-card.gold {
            border-color: #FFD700;
            background: linear-gradient(135deg, #FFFDE7 0%, #FFF59D 100%);
        }

        /* Unlocked rewards - brighter and more vibrant */
        .reward-card.unlocked {
            box-shadow: 0 0 20px rgba(46, 204, 113, 0.3);
            border-width: 3px;
        }

        .reward-card.bronze.unlocked {
            border-color: #CD7F32;
            background: linear-gradient(135deg, #FFE0B2 0%, #FFCC80 100%);
        }

        .reward-card.silver.unlocked {
            border-color: #C0C0C0;
            background: linear-gradient(135deg, #ECEFF1 0%, #CFD8DC 100%);
        }

        .reward-card.gold.unlocked {
            border-color: #FFD700;
            background: linear-gradient(135deg, #FFF9C4 0%, #FFE082 100%);
        }

        .reward-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }

        .reward-card.bronze .reward-icon {
            color: #CD7F32;
        }

        .reward-card.silver .reward-icon {
            color: #C0C0C0;
        }

        .reward-card.gold .reward-icon {
            color: #FFD700;
        }

        .streak-display {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: linear-gradient(135deg, #FF6B35 0%, #FF8E53 100%);
            color: white;
            border-radius: 12px;
            margin: 20px 0;
        }

        .streak-fire {
            font-size: 3rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }

            100% {
                transform: scale(1);
            }
        }

        .streak-info h3 {
            color: white;
            margin: 0;
        }

        .streak-count {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
        }

        .recommendation-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin: 15px 0;
            border-left: 5px solid var(--primary);
            box-shadow: var(--shadow);
        }

        .recommendation-category {
            display: inline-block;
            padding: 5px 15px;
            background: #FFF5F0;
            color: var(--primary);
            border-radius: 20px;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        /* Progress indicators for upcoming rewards */
        .progress-indicator {
            margin: 15px 0;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 0.9rem;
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
                        <h1>Rewards & Recommendations</h1>
                        <p>Your achievements and personalized tips</p>
                    </div>
                </div>
                <div class="date-display">
                    <a href="../dashboard.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <div class="module-content">
                <!-- Current Streak Display -->
                <div class="streak-display">
                    <div class="streak-fire">
                        <i class="fas fa-fire"></i>
                    </div>
                    <div class="streak-info">
                        <h3>Current Longest Streak</h3>
                        <?php
                        $longest_streak = 0;
                        $streak_habit = '';
                        if ($user_streaks->num_rows > 0) {
                            $user_streaks->data_seek(0);
                            while ($streak = $user_streaks->fetch_assoc()) {
                                if ($streak['CURRENT_STREAK'] > $longest_streak) {
                                    $longest_streak = $streak['CURRENT_STREAK'];
                                    $streak_habit = $streak['HABIT_NAME'];
                                }
                            }
                            $user_streaks->data_seek(0);
                        }
                        ?>
                        <div class="streak-count"><?php echo $longest_streak; ?> days</div>
                        <p><?php echo $streak_habit ? "with \"$streak_habit\"" : "Start building your streak!"; ?></p>
                    </div>
                </div>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <i class="fas fa-trophy fa-2x" style="color: #FFD700;"></i>
                        <div class="stat-number"><?php echo $stats['total_rewards']; ?></div>
                        <div class="stat-label">Rewards Earned</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-fire fa-2x" style="color: #FF6B35;"></i>
                        <div class="stat-number"><?php echo $stats['total_streaks']; ?></div>
                        <div class="stat-label">Active Streaks</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-star fa-2x" style="color: #9B59B6;"></i>
                        <div class="stat-number"><?php echo $stats['categories_used']; ?></div>
                        <div class="stat-label">Habit Categories</div>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-medal fa-2x" style="color: #2ECC71;"></i>
                        <div class="stat-number">
                            <?php
                            $completion_rate = $stats['total_streaks'] > 0 ?
                                min(round(($longest_streak / 100) * 100), 100) : 0;
                            echo $completion_rate;
                            ?>%
                        </div>
                        <div class="stat-label">Consistency Rate</div>
                    </div>
                </div>

                <!-- Earned Rewards -->
                <div class="form-section">
                    <h3><i class="fas fa-trophy"></i> Your Earned Rewards</h3>

                    <?php if ($user_rewards->num_rows > 0): ?>
                        <div class="reward-cards">
                            <?php while ($reward = $user_rewards->fetch_assoc()):
                                // Determine reward type based on name or type
                                $reward_class = '';
                                $reward_icon = 'fa-trophy';

                                if (stripos($reward['REWARD_NAME'], 'bronze') !== false || $reward['REWARD_TYPE'] == 'bronze') {
                                    $reward_class = 'bronze';
                                    $reward_icon = 'fa-medal';
                                } elseif (stripos($reward['REWARD_NAME'], 'silver') !== false || $reward['REWARD_TYPE'] == 'silver') {
                                    $reward_class = 'silver';
                                    $reward_icon = 'fa-medal';
                                } elseif (stripos($reward['REWARD_NAME'], 'gold') !== false || $reward['REWARD_TYPE'] == 'gold') {
                                    $reward_class = 'gold';
                                    $reward_icon = 'fa-crown';
                                } elseif (stripos($reward['REWARD_NAME'], 'fitness') !== false) {
                                    $reward_icon = 'fa-running';
                                } elseif (stripos($reward['REWARD_NAME'], 'hydration') !== false) {
                                    $reward_icon = 'fa-tint';
                                } elseif (stripos($reward['REWARD_NAME'], 'sleep') !== false) {
                                    $reward_icon = 'fa-moon';
                                }
                                ?>
                                <div class="reward-card <?php echo $reward_class; ?>">
                                    <div class="reward-icon">
                                        <i class="fas <?php echo $reward_icon; ?>"></i>
                                    </div>
                                    <h4><?php echo htmlspecialchars($reward['REWARD_NAME']); ?></h4>
                                    <p><?php echo htmlspecialchars($reward['REWARD_DESCRIPTION']); ?></p>
                                    <small style="color: var(--gray);">
                                        Earned on <?php echo date('M j, Y', strtotime($reward['DATE_AWARDED'])); ?>
                                    </small>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <?php
                        // Check user's best streak to determine which rewards should be unlocked
                        $user_streaks->data_seek(0);
                        $best_streak = 0;
                        while ($streak_data = $user_streaks->fetch_assoc()) {
                            if ($streak_data['CURRENT_STREAK'] > $best_streak) {
                                $best_streak = $streak_data['CURRENT_STREAK'];
                            }
                        }
                        $user_streaks->data_seek(0);

                        $bronze_unlocked = $best_streak >= 7;
                        $silver_unlocked = $best_streak >= 30;
                        $gold_unlocked = $best_streak >= 90;
                        ?>

                        <p>Work towards earning rewards by maintaining habit streaks!</p>
                        <div class="reward-cards">
                            <div class="reward-card bronze <?php echo $bronze_unlocked ? 'unlocked' : ''; ?>">
                                <div class="reward-icon">
                                    <i class="fas fa-medal"></i>
                                </div>
                                <h4>Bronze Habit Master</h4>
                                <p>Complete a habit for 7 consecutive days to earn this badge!</p>
                                <?php if ($bronze_unlocked): ?>
                                    <small style="color: #2ECC71; font-weight: bold;">
                                        <i class="fas fa-check-circle"></i> Unlocked! (<?php echo $best_streak; ?> day streak)
                                    </small>
                                <?php else: ?>
                                    <small style="color: #CD7F32;">
                                        <i class="fas fa-lock"></i> <?php echo $best_streak; ?>/7 days
                                    </small>
                                <?php endif; ?>
                            </div>
                            <div class="reward-card silver <?php echo $silver_unlocked ? 'unlocked' : ''; ?>">
                                <div class="reward-icon">
                                    <i class="fas fa-medal"></i>
                                </div>
                                <h4>Silver Consistency</h4>
                                <p>Maintain a habit for 30 consecutive days to earn this badge!</p>
                                <?php if ($silver_unlocked): ?>
                                    <small style="color: #2ECC71; font-weight: bold;">
                                        <i class="fas fa-check-circle"></i> Unlocked! (<?php echo $best_streak; ?> day streak)
                                    </small>
                                <?php else: ?>
                                    <small style="color: #C0C0C0;">
                                        <i class="fas fa-lock"></i> <?php echo $best_streak; ?>/30 days
                                    </small>
                                <?php endif; ?>
                            </div>
                            <div class="reward-card gold <?php echo $gold_unlocked ? 'unlocked' : ''; ?>">
                                <div class="reward-icon">
                                    <i class="fas fa-crown"></i>
                                </div>
                                <h4>Gold Legend</h4>
                                <p>Maintain a habit for 90 consecutive days to earn this badge!</p>
                                <?php if ($gold_unlocked): ?>
                                    <small style="color: #2ECC71; font-weight: bold;">
                                        <i class="fas fa-check-circle"></i> Unlocked! (<?php echo $best_streak; ?> day streak)
                                    </small>
                                <?php else: ?>
                                    <small style="color: #FFD700;">
                                        <i class="fas fa-lock"></i> <?php echo $best_streak; ?>/90 days
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Current Streaks -->
                <div class="form-section">
                    <h3><i class="fas fa-fire"></i> Your Current Streaks</h3>

                    <?php if ($user_streaks->num_rows > 0): ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Habit</th>
                                        <th>Current Streak</th>
                                        <th>Longest Streak</th>
                                        <th>Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($streak = $user_streaks->fetch_assoc()):
                                        $progress = min(($streak['CURRENT_STREAK'] / 100) * 100, 100);
                                        $next_milestone = 7;
                                        $reward_type = 'Bronze';
                                        if ($streak['CURRENT_STREAK'] >= 7) {
                                            $next_milestone = 30;
                                            $reward_type = 'Silver';
                                        }
                                        if ($streak['CURRENT_STREAK'] >= 30) {
                                            $next_milestone = 90;
                                            $reward_type = 'Gold';
                                        }
                                        if ($streak['CURRENT_STREAK'] >= 90) {
                                            $next_milestone = 'Max';
                                            $reward_type = 'Max';
                                        }
                                        ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($streak['HABIT_NAME']); ?></strong></td>
                                            <td>
                                                <span class="badge" style="background: #FF6B35; color: white;">
                                                    <?php echo $streak['CURRENT_STREAK']; ?> days
                                                </span>
                                            </td>
                                            <td><?php echo $streak['MAX_STREAK']; ?> days</td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <div class="progress-bar" style="flex: 1;">
                                                        <div class="progress-fill" style="width: <?php echo $progress; ?>%;">
                                                        </div>
                                                    </div>
                                                    <small>
                                                        <?php if ($next_milestone == 'Max'): ?>
                                                            All rewards earned!
                                                        <?php else: ?>
                                                            <?php echo $next_milestone - $streak['CURRENT_STREAK']; ?> to
                                                            <?php echo $reward_type; ?>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No active streaks yet. Complete your habits consistently to start building streaks!</p>
                    <?php endif; ?>
                </div>

                <!-- Personalized Recommendations -->
                <div class="form-section">
                    <h3><i class="fas fa-lightbulb"></i> Personalized Recommendations</h3>
                    <p>Based on your habit categories, here are some tips for you:</p>

                    <?php if ($recommendations->num_rows > 0): ?>
                        <div style="margin-top: 20px;">
                            <?php while ($rec = $recommendations->fetch_assoc()): ?>
                                <div class="recommendation-card">
                                    <span class="recommendation-category">
                                        <i class="fas fa-tag"></i> <?php echo $rec['CATEGORY_NAME']; ?>
                                    </span>
                                    <p><?php echo htmlspecialchars($rec['REC_TEXT']); ?></p>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p>Start adding habits in different categories to get personalized recommendations!</p>

                        <div class="recommendation-card">
                            <span class="recommendation-category">
                                <i class="fas fa-tag"></i> General Tip
                            </span>
                            <p>Consistency is key to building lasting habits. Start with small, achievable goals and
                                gradually increase them.</p>
                        </div>
                        <div class="recommendation-card">
                            <span class="recommendation-category">
                                <i class="fas fa-tag"></i> General Tip
                            </span>
                            <p>Track your progress daily to stay motivated and identify patterns in your behavior.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Upcoming Rewards -->
                <div class="form-section">
                    <h3><i class="fas fa-gem"></i> Next Rewards to Earn</h3>
                    <div class="reward-cards">
                        <div class="reward-card" style="border: 2px dashed #e0e0e0; opacity: 0.7;">
                            <div class="reward-icon">
                                <i class="fas fa-medal" style="color: #CD7F32;"></i>
                            </div>
                            <h4>Bronze Habit Master</h4>
                            <p>Complete any habit for 7 consecutive days</p>
                            <div class="progress-indicator">
                                <div class="progress-label">
                                    <span>Progress</span>
                                    <span><?php echo min($longest_streak, 7); ?>/7 days</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill"
                                        style="width: <?php echo min(($longest_streak / 7) * 100, 100); ?>%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="reward-card" style="border: 2px dashed #e0e0e0; opacity: 0.7;">
                            <div class="reward-icon">
                                <i class="fas fa-medal" style="color: #C0C0C0;"></i>
                            </div>
                            <h4>Silver Consistency</h4>
                            <p>Maintain a habit for 30 consecutive days</p>
                            <div class="progress-indicator">
                                <div class="progress-label">
                                    <span>Progress</span>
                                    <span><?php echo min($longest_streak, 30); ?>/30 days</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill"
                                        style="width: <?php echo min(($longest_streak / 30) * 100, 100); ?>%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="reward-card" style="border: 2px dashed #e0e0e0; opacity: 0.7;">
                            <div class="reward-icon">
                                <i class="fas fa-crown" style="color: #FFD700;"></i>
                            </div>
                            <h4>Gold Legend</h4>
                            <p>Maintain a habit for 90 consecutive days</p>
                            <div class="progress-indicator">
                                <div class="progress-label">
                                    <span>Progress</span>
                                    <span><?php echo min($longest_streak, 90); ?>/90 days</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill"
                                        style="width: <?php echo min(($longest_streak / 90) * 100, 100); ?>%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
    <script src="../js/mobile_toggle.js"></script>
</body>

</html>