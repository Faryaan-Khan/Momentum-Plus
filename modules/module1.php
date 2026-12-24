<?php
require_once '../config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$conn = getDbConnection();

// Handle form submissions
$message = '';
$message_type = '';

// Clear messages if coming from delete
if (isset($_GET['delete_habit']) && !isset($_POST['add_habit'])) {
    $message = '';
    $message_type = '';
}

// Add new habit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_habit'])) {
    $habit_name = trim($_POST['habit_name']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'];
    
    if (empty($habit_name)) {
        $message = "Habit name cannot be empty!";
        $message_type = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO HABIT (HABIT_NAME, HABIT_DESCRIPTION, CATEGORY_ID) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $habit_name, $description, $category_id);
        
        if ($stmt->execute()) {
            $habit_id = $stmt->insert_id;
            
            // Assign habit to user
            $assign_stmt = $conn->prepare("INSERT INTO USER_HABIT (USER_ID, HABIT_ID, START_DATE) VALUES (?, ?, CURDATE())");
            $assign_stmt->bind_param("ii", $user_id, $habit_id);
            
            if ($assign_stmt->execute()) {
                $message = "Habit added successfully and assigned to you!";
                $message_type = "success";
            } else {
                $message = "Failed to assign habit. Please try again.";
                $message_type = "error";
            }
            $assign_stmt->close();
        } else {
            $message = "Failed to add habit. Please try again.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Update habit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_habit'])) {
    $habit_id = $_POST['habit_id'];
    $habit_name = trim($_POST['habit_name']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'];
    
    $stmt = $conn->prepare("UPDATE HABIT SET HABIT_NAME = ?, HABIT_DESCRIPTION = ?, CATEGORY_ID = ? WHERE HABIT_ID = ?");
    $stmt->bind_param("ssii", $habit_name, $description, $category_id, $habit_id);
    
    if ($stmt->execute()) {
        $message = "Habit updated successfully!";
        $message_type = "success";
    } else {
        $message = "Failed to update habit. Please try again.";
        $message_type = "error";
    }
    $stmt->close();
}

// Delete habit
if (isset($_GET['delete_habit'])) {
    $habit_id = $_GET['delete_habit'];
    
    // Check if habit belongs to user
    $check_stmt = $conn->prepare("SELECT uh.USER_HABIT_ID FROM USER_HABIT uh WHERE uh.HABIT_ID = ? AND uh.USER_ID = ?");
    $check_stmt->bind_param("ii", $habit_id, $user_id);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        // First delete from USER_HABIT
        $delete_user_habit = $conn->prepare("DELETE FROM USER_HABIT WHERE HABIT_ID = ? AND USER_ID = ?");
        $delete_user_habit->bind_param("ii", $habit_id, $user_id);
        $delete_user_habit->execute();
        $delete_user_habit->close();
        
        // Then delete from HABIT
        $delete_stmt = $conn->prepare("DELETE FROM HABIT WHERE HABIT_ID = ?");
        $delete_stmt->bind_param("i", $habit_id);
        
        if ($delete_stmt->execute()) {
            $message = "Habit deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Failed to delete habit. Please try again.";
            $message_type = "error";
        }
        $delete_stmt->close();
    } else {
        $message = "You cannot delete this habit.";
        $message_type = "error";
    }
    $check_stmt->close();
}

// Get user's habits - ORDER BY most recent first
$user_habits = $conn->query("
    SELECT h.HABIT_ID, h.HABIT_NAME, h.HABIT_DESCRIPTION, c.CATEGORY_NAME, uh.START_DATE, uh.LAST_COMPLETED_DATE
    FROM USER_HABIT uh
    JOIN HABIT h ON uh.HABIT_ID = h.HABIT_ID
    JOIN HABIT_CATEGORY c ON h.CATEGORY_ID = c.CATEGORY_ID
    WHERE uh.USER_ID = $user_id
    ORDER BY uh.START_DATE DESC, uh.USER_HABIT_ID DESC
");

// Get all categories
$categories = $conn->query("SELECT * FROM HABIT_CATEGORY ORDER BY CATEGORY_NAME");

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User & Habit Setup | Momentum+</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/responsive_patch.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Custom Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 25px;
            border-radius: 12px;
            width: 80%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        .delete-btn {
            background: #E74C3C;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        .delete-btn:hover {
            background: #C0392B;
        }
        .cancel-btn {
            background: #95A5A6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        .cancel-btn:hover {
            background: #7F8C8D;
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
                        <h1>User & Habit Setup</h1>
                        <p>Create and manage your habits</p>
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
                <!-- Add New Habit Form -->
                <div class="form-section">
                    <h3><i class="fas fa-plus-circle"></i> Add New Habit</h3>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group" style="flex: 2;">
                                <label for="habit_name">Habit Name *</label>
                                <input type="text" id="habit_name" name="habit_name" required 
                                       placeholder="e.g., Drink 2 liters of water daily">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label for="category_id">Category *</label>
                                <select id="category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php while($cat = $categories->fetch_assoc()): ?>
                                        <option value="<?php echo $cat['CATEGORY_ID']; ?>">
                                            <?php echo htmlspecialchars($cat['CATEGORY_NAME']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" rows="3" 
                                      placeholder="Describe your habit and why it's important to you"></textarea>
                        </div>
                        <button type="submit" name="add_habit" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Habit
                        </button>
                    </form>
                </div>
                
                <!-- User's Habits List -->
                <div class="form-section">
                    <h3><i class="fas fa-list"></i> Your Habits</h3>
                    <?php if ($user_habits->num_rows > 0): ?>
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Habit Name</th>
                                        <th>Description</th>
                                        <th>Category</th>
                                        <th>Start Date</th>
                                        <th>Last Completed</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Reset categories pointer
                                    $categories->data_seek(0);
                                    $categories_array = [];
                                    while($cat = $categories->fetch_assoc()) {
                                        $categories_array[$cat['CATEGORY_ID']] = $cat['CATEGORY_NAME'];
                                    }
                                    
                                    while($habit = $user_habits->fetch_assoc()): 
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($habit['HABIT_NAME']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($habit['HABIT_DESCRIPTION']); ?></td>
                                            <td>
                                                <span class="badge" style="background: #FFF5F0; color: var(--primary);">
                                                    <?php echo htmlspecialchars($habit['CATEGORY_NAME']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($habit['START_DATE'])); ?></td>
                                            <td>
                                                <?php echo $habit['LAST_COMPLETED_DATE'] ? 
                                                    date('M j, Y', strtotime($habit['LAST_COMPLETED_DATE'])) : 'Never'; ?>
                                            </td>
                                            <td>
                                                <a href="module1.php?edit=<?php echo $habit['HABIT_ID']; ?>" 
                                                   class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.9rem;">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button class="btn btn-danger delete-trigger" style="padding: 5px 10px; font-size: 0.9rem;"
                                                        data-habit-id="<?php echo $habit['HABIT_ID']; ?>"
                                                        data-habit-name="<?php echo htmlspecialchars($habit['HABIT_NAME']); ?>">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>You haven't created any habits yet. Start by adding your first habit above!</p>
                    <?php endif; ?>
                </div>
                
                <!-- Edit Habit Form (hidden by default, shown when editing) -->
                <?php if (isset($_GET['edit'])): 
                    $edit_id = $_GET['edit'];
                    $conn = getDbConnection();
                    $edit_stmt = $conn->prepare("SELECT * FROM HABIT WHERE HABIT_ID = ?");
                    $edit_stmt->bind_param("i", $edit_id);
                    $edit_stmt->execute();
                    $edit_result = $edit_stmt->get_result();
                    $edit_habit = $edit_result->fetch_assoc();
                    $edit_stmt->close();
                    $conn->close();
                    
                    if ($edit_habit):
                ?>
                <div class="form-section" style="background: #FFF5F0; padding: 20px; border-radius: 8px;">
                    <h3><i class="fas fa-edit"></i> Edit Habit</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="habit_id" value="<?php echo $edit_habit['HABIT_ID']; ?>">
                        <div class="form-row">
                            <div class="form-group" style="flex: 2;">
                                <label for="edit_habit_name">Habit Name *</label>
                                <input type="text" id="edit_habit_name" name="habit_name" 
                                       value="<?php echo htmlspecialchars($edit_habit['HABIT_NAME']); ?>" required>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label for="edit_category_id">Category *</label>
                                <select id="edit_category_id" name="category_id" required>
                                    <?php 
                                    $conn = getDbConnection();
                                    $edit_cats = $conn->query("SELECT * FROM HABIT_CATEGORY ORDER BY CATEGORY_NAME");
                                    while($cat = $edit_cats->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $cat['CATEGORY_ID']; ?>" 
                                            <?php echo $cat['CATEGORY_ID'] == $edit_habit['CATEGORY_ID'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['CATEGORY_NAME']); ?>
                                        </option>
                                    <?php endwhile; 
                                    $conn->close();
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="edit_description">Description</label>
                            <textarea id="edit_description" name="description" rows="3"><?php echo htmlspecialchars($edit_habit['HABIT_DESCRIPTION']); ?></textarea>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" name="update_habit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Habit
                            </button>
                            <a href="module1.php" class="btn btn-outline">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
                <?php endif; endif; ?>
                
                <!-- Statistics -->
                <div class="form-section">
                    <h3><i class="fas fa-chart-bar"></i> Habit Statistics</h3>
                    <?php
                    $conn = getDbConnection();
                    $stats_stmt = $conn->prepare("
                        SELECT 
                            COUNT(*) as total_habits,
                            COUNT(CASE WHEN uh.LAST_COMPLETED_DATE = CURDATE() THEN 1 END) as completed_today,
                            COUNT(CASE WHEN uh.LAST_COMPLETED_DATE = CURDATE() - INTERVAL 1 DAY THEN 1 END) as completed_yesterday
                        FROM USER_HABIT uh
                        WHERE uh.USER_ID = ?
                    ");
                    $stats_stmt->bind_param("i", $user_id);
                    $stats_stmt->execute();
                    $stats = $stats_stmt->get_result()->fetch_assoc();
                    $stats_stmt->close();
                    $conn->close();
                    ?>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <i class="fas fa-bullseye fa-2x" style="color: #FF6B35;"></i>
                            <div class="stat-number"><?php echo $stats['total_habits']; ?></div>
                            <div class="stat-label">Total Habits</div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-check-circle fa-2x" style="color: #2ECC71;"></i>
                            <div class="stat-number"><?php echo $stats['completed_today']; ?></div>
                            <div class="stat-label">Completed Today</div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-calendar-day fa-2x" style="color: #3498DB;"></i>
                            <div class="stat-number"><?php echo $stats['completed_yesterday']; ?></div>
                            <div class="stat-label">Completed Yesterday</div>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-percentage fa-2x" style="color: #9B59B6;"></i>
                            <div class="stat-number">
                                <?php echo $stats['total_habits'] > 0 ? 
                                    round(($stats['completed_today'] / $stats['total_habits']) * 100) : 0; ?>%
                            </div>
                            <div class="stat-label">Today's Completion Rate</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Delete Habit</h3>
            <p>Are you sure you want to delete the habit "<span id="habitNameToDelete"></span>"? This action cannot be undone.</p>
            <div class="modal-actions">
                <button class="cancel-btn" onclick="hideDeleteModal()">Cancel</button>
                <button class="delete-btn" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
    
    <script src="../js/script.js"></script>
    <script src="../js/script.js"></script>
    <script src="../js/mobile_toggle.js"></script>
    <script>
        // Delete modal functionality
        let habitToDelete = null;
        
        document.querySelectorAll('.delete-trigger').forEach(btn => {
            btn.addEventListener('click', function() {
                const habitId = this.getAttribute('data-habit-id');
                const habitName = this.getAttribute('data-habit-name');
                habitToDelete = habitId;
                document.getElementById('habitNameToDelete').textContent = habitName;
                document.getElementById('deleteModal').style.display = 'block';
            });
        });
        
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (habitToDelete) {
                window.location.href = 'module1.php?delete_habit=' + habitToDelete;
            }
        });
        
        function hideDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            habitToDelete = null;
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                hideDeleteModal();
            }
        });
    </script>
</body>
</html>