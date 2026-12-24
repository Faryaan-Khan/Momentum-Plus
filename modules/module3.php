<?php
require_once '../config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$conn = getDbConnection();

$message = '';
$message_type = '';

// Handle activity logging
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_activity'])) {
    $activity_id = $_POST['activity_id'];
    $duration = $_POST['duration'];
    $date = $_POST['activity_date'];
    $notes = $_POST['activity_notes'];
    
    // Check if date is in future
    if (isFutureDate($date)) {
        $message = "Cannot log activity for future dates!";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO ACTIVITY_LOG (USER_ID, ACTIVITY_ID, DATE, DURATION) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisi", $user_id, $activity_id, $date, $duration);
        
        if ($stmt->execute()) {
            $message = "Activity logged successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to log activity. Please try again.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Handle step logging
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['log_steps'])) {
    $steps = $_POST['steps'];
    $date = $_POST['step_date'];
    
    // Check if date is in future
    if (isFutureDate($date)) {
        $message = "Cannot log steps for future dates!";
        $message_type = "error";
    } else {
        // Check if steps already logged for today
        $check_stmt = $conn->prepare("SELECT STEP_ID FROM STEP_COUNTER WHERE USER_ID = ? AND DATE = ?");
        $check_stmt->bind_param("is", $user_id, $date);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            // Update existing
            $update_stmt = $conn->prepare("UPDATE STEP_COUNTER SET STEPS = ? WHERE USER_ID = ? AND DATE = ?");
            $update_stmt->bind_param("iis", $steps, $user_id, $date);
        } else {
            // Insert new
            $update_stmt = $conn->prepare("INSERT INTO STEP_COUNTER (USER_ID, DATE, STEPS) VALUES (?, ?, ?)");
            $update_stmt->bind_param("isi", $user_id, $date, $steps);
        }
        
        if ($update_stmt->execute()) {
            $message = "Steps logged successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to log steps. Please try again.";
            $message_type = "error";
        }
        
        if (isset($update_stmt)) $update_stmt->close();
        $check_stmt->close();
    }
}

// Handle custom activity creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_activity'])) {
    $activity_name = trim($_POST['new_activity_name']);
    
    if (empty($activity_name)) {
        $message = "Activity name cannot be empty!";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO ACTIVITY (ACTIVITY_NAME, IS_STANDARD, USER_ID) VALUES (?, 0, ?)");
        $stmt->bind_param("si", $activity_name, $user_id);
        
        if ($stmt->execute()) {
            $message = "Custom activity created successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to create activity. Please try again.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Get activities (standard + user's custom)
$activities = $conn->query("
    SELECT ACTIVITY_ID, ACTIVITY_NAME, IS_STANDARD 
    FROM ACTIVITY 
    WHERE IS_STANDARD = 1 OR USER_ID = $user_id
    ORDER BY IS_STANDARD DESC, ACTIVITY_NAME
");

// Get today's steps
$today_steps = $conn->query("
    SELECT STEPS FROM STEP_COUNTER 
    WHERE USER_ID = $user_id AND DATE = CURDATE()
    LIMIT 1
")->fetch_assoc();

// Get recent activities - ORDER BY most recent first
$recent_logs = $conn->query("
    SELECT al.DATE, a.ACTIVITY_NAME, al.DURATION 
    FROM ACTIVITY_LOG al
    JOIN ACTIVITY a ON al.ACTIVITY_ID = a.ACTIVITY_ID
    WHERE al.USER_ID = $user_id
    ORDER BY al.DATE DESC, al.ACTIVITY_LOG_ID DESC
    LIMIT 10
");

// Get step history - ORDER BY most recent first
$step_history = $conn->query("
    SELECT DATE, STEPS 
    FROM STEP_COUNTER 
    WHERE USER_ID = $user_id
    ORDER BY DATE DESC
    LIMIT 30
");

// Get weekly totals - ORDER BY most recent first
$weekly_totals = $conn->query("
    SELECT 
        DATE_FORMAT(DATE, '%Y-%u') as week,
        SUM(DURATION) as total_minutes,
        COUNT(*) as sessions
    FROM ACTIVITY_LOG
    WHERE USER_ID = $user_id
    GROUP BY week
    ORDER BY week DESC
    LIMIT 4
");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fitness Activity | Momentum+</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive_patch.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .activity-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .activity-card {
            padding: 20px;
            text-align: center;
            background: white;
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
        .activity-card:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
        }
        .activity-card.selected {
            border-color: var(--primary);
            background: #FFF5F0;
        }
        .activity-card i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: var(--primary);
        }
        
        .duration-input {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 20px 0;
        }
        .duration-input input {
            flex: 1;
        }
        .duration-unit {
            font-weight: 600;
            color: var(--dark);
        }
        
        .step-goal {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 20px 0;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 8px;
        }
        .step-goal h3 {
            margin: 0;
            color: white;
        }
        .step-progress {
            flex: 1;
            margin: 0 20px;
        }
        .step-count {
            font-size: 2rem;
            font-weight: 700;
        }
        
        /* Align the three report boxes */
        .reports-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            align-items: start;
        }
        .report-box {
            border: 2px solid #f0f0f0;
            padding: 20px;
            border-radius: 8px;
            background: white;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        .report-box h4 {
            margin-top: 0;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        .report-box .table-container {
            flex: 1;
            overflow-y: auto;
            max-height: 300px;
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
                        <h1>Fitness Activity Logging</h1>
                        <p>Track your workouts and physical activity</p>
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
            
            <div class="module-content">
                <!-- Step Counter -->
                <div class="form-section">
                    <h3><i class="fas fa-walking"></i> Daily Step Counter</h3>
                    
                    <div class="step-goal">
                        <div>
                            <h3>Today's Steps</h3>
                            <div class="step-count"><?php echo $today_steps ? number_format($today_steps['STEPS']) : '0'; ?></div>
                        </div>
                        <div class="step-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $today_steps ? min(($today_steps['STEPS'] / 10000) * 100, 100) : 0; ?>%;"></div>
                            </div>
                            <p style="margin-top: 5px; font-size: 0.9rem;">
                                Goal: 10,000 steps (<?php echo $today_steps ? round(($today_steps['STEPS'] / 10000) * 100) : 0; ?>%)
                            </p>
                        </div>
                        <div style="text-align: right;">
                            <button onclick="document.getElementById('step-form').style.display='block'" 
                                    class="btn btn-primary">
                                <i class="fas fa-edit"></i> Log Steps
                            </button>
                        </div>
                    </div>
                    
                    <div id="step-form" style="display: none; margin-top: 20px; padding: 20px; border: 2px dashed #e0e0e0; border-radius: 8px;">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="steps">Number of Steps</label>
                                <input type="number" id="steps" name="steps" min="0" max="100000" 
                                       value="<?php echo $today_steps ? $today_steps['STEPS'] : '0'; ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="step_date">Date</label>
                                <input type="date" id="step_date" name="step_date" 
                                       value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <button type="submit" name="log_steps" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Steps
                                </button>
                                <button type="button" onclick="document.getElementById('step-form').style.display='none'" 
                                        class="btn btn-outline">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Log Activity -->
                <div class="form-section">
                    <h3><i class="fas fa-running"></i> Log New Activity</h3>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Select Activity Type</label>
                            <div class="activity-cards">
                                <?php 
                                $activity_icons = [
                                    'Walking' => 'fa-walking',
                                    'Running' => 'fa-running',
                                    'Cycling' => 'fa-bicycle',
                                    'Gym Workout' => 'fa-dumbbell',
                                    'Swimming' => 'fa-swimmer',
                                    'Yoga' => 'fa-spa'
                                ];
                                
                                while($activity = $activities->fetch_assoc()): 
                                    $icon = 'fa-dumbbell';
                                    if (isset($activity_icons[$activity['ACTIVITY_NAME']])) {
                                        $icon = $activity_icons[$activity['ACTIVITY_NAME']];
                                    }
                                ?>
                                    <div class="activity-card" onclick="selectActivity(<?php echo $activity['ACTIVITY_ID']; ?>, '<?php echo addslashes($activity['ACTIVITY_NAME']); ?>', this)">
                                        <i class="fas <?php echo $icon; ?>"></i>
                                        <p><?php echo htmlspecialchars($activity['ACTIVITY_NAME']); ?></p>
                                        <?php if (!$activity['IS_STANDARD']): ?>
                                            <small style="color: var(--primary);">Custom</small>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <input type="hidden" id="activity_id" name="activity_id" required>
                            <input type="hidden" id="activity_name_display">
                        </div>
                        
                        <div class="form-group">
                            <label for="duration">Duration (minutes)</label>
                            <div class="duration-input">
                                <input type="number" id="duration" name="duration" min="1" max="1440" value="30" required>
                                <span class="duration-unit">minutes</span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="activity_date">Date</label>
                            <input type="date" id="activity_date" name="activity_date" 
                                   value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="activity_notes">Notes (Optional)</label>
                            <textarea id="activity_notes" name="activity_notes" rows="2" 
                                      placeholder="How did the activity feel? Any achievements?"></textarea>
                        </div>
                        
                        <button type="submit" name="log_activity" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Log Activity
                        </button>
                    </form>
                </div>
                
                <!-- Create Custom Activity -->
                <div class="form-section">
                    <h3><i class="fas fa-plus-circle"></i> Create Custom Activity</h3>
                    <form method="POST" action="" style="max-width: 400px;">
                        <div class="form-group">
                            <label for="new_activity_name">Activity Name</label>
                            <input type="text" id="new_activity_name" name="new_activity_name" 
                                   placeholder="e.g., Dancing, Basketball, Hiking" required>
                        </div>
                        <button type="submit" name="create_activity" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create Activity
                        </button>
                    </form>
                </div>
                
                <!-- Recent Activity & Reports -->
                <div class="form-section">
                    <h3><i class="fas fa-history"></i> Recent Activity & Reports</h3>
                    
                    <div class="reports-container">
                        <!-- Recent Logs -->
                        <div class="report-box">
                            <h4>Recent Activities</h4>
                            <?php if ($recent_logs->num_rows > 0): ?>
                                <div class="table-container">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Activity</th>
                                                <th>Duration</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($log = $recent_logs->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo date('M j', strtotime($log['DATE'])); ?></td>
                                                    <td><?php echo htmlspecialchars($log['ACTIVITY_NAME']); ?></td>
                                                    <td><?php echo $log['DURATION']; ?> min</td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p>No activities logged yet. Start logging above!</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Step History -->
                        <div class="report-box">
                            <h4>Step History (Last 30 Days)</h4>
                            <?php if ($step_history->num_rows > 0): ?>
                                <div class="table-container">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Steps</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($step = $step_history->fetch_assoc()): ?>
                                                <tr>
                                                    <td><?php echo date('M j, Y', strtotime($step['DATE'])); ?></td>
                                                    <td><?php echo number_format($step['STEPS']); ?></td>
                                                    <td>
                                                        <?php 
                                                        $status = 'Good';
                                                        $color = '#2ECC71';
                                                        if ($step['STEPS'] < 5000) {
                                                            $status = 'Low';
                                                            $color = '#E74C3C';
                                                        } elseif ($step['STEPS'] > 15000) {
                                                            $status = 'Excellent';
                                                            $color = '#9B59B6';
                                                        }
                                                        ?>
                                                        <span class="badge" style="background: <?php echo $color; ?>; color: white;">
                                                            <?php echo $status; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p>No step data recorded yet.</p>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Weekly Totals -->
                        <div class="report-box">
                            <h4>Weekly Activity Totals</h4>
                            <?php if ($weekly_totals->num_rows > 0): ?>
                                <div class="table-container">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Week</th>
                                                <th>Sessions</th>
                                                <th>Total Minutes</th>
                                                <th>Average/Day</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($week = $weekly_totals->fetch_assoc()): ?>
                                                <tr>
                                                    <td>Week <?php echo substr($week['week'], -2); ?></td>
                                                    <td><?php echo $week['sessions']; ?></td>
                                                    <td><?php echo $week['total_minutes']; ?> min</td>
                                                    <td><?php echo round($week['total_minutes'] / 7); ?> min/day</td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p>No weekly data available yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../js/script.js"></script>
<script src="../js/mobile_toggle.js"></script>
<script>
    // Activity selection
    function selectActivity(id, name, element) {
        document.getElementById('activity_id').value = id;
        document.getElementById('activity_name_display').value = name;
        
        // Remove selected class from all cards
        document.querySelectorAll('.activity-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Add selected class to clicked card
        element.classList.add('selected');
    }
    
    // Initialize with first activity selected
    document.addEventListener('DOMContentLoaded', function() {
        const firstCard = document.querySelector('.activity-card');
        if (firstCard) {
            const id = firstCard.getAttribute('onclick').match(/selectActivity\((\d+),/)[1];
            const name = firstCard.querySelector('p').textContent;
            selectActivity(id, name, firstCard);
        }
    });
</script>
</body>
</html>