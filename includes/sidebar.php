<?php if (!isset($user_name)) { 
    $user_name = $_SESSION['user_name'] ?? 'User'; 
} ?>
<div class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-chart-line fa-2x" style="color: #FF6B35;"></i>
        <h2>Momentum+</h2>
    </div>
    
    <div class="user-info" style="padding: 20px; border-bottom: 1px solid #eee; margin-bottom: 20px;">
        <div class="user-avatar" style="width: 40px; height: 40px; font-size: 1.2rem;">
            <?php echo strtoupper(substr($user_name, 0, 1)); ?>
        </div>
        <div>
            <strong><?php echo htmlspecialchars($user_name); ?></strong>
            <small style="display: block; color: var(--gray);">Active User</small>
        </div>
    </div>
    
    <div class="sidebar-nav">
        <ul>
            <li><a href="../dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-home"></i> Dashboard
            </a></li>
            <li><a href="module1.php" <?php echo basename($_SERVER['PHP_SELF']) == 'module1.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-user-plus"></i> User & Habits
            </a></li>
            <li><a href="module2.php" <?php echo basename($_SERVER['PHP_SELF']) == 'module2.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-calendar-check"></i> Daily Logging
            </a></li>
            <li><a href="module3.php" <?php echo basename($_SERVER['PHP_SELF']) == 'module3.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-running"></i> Fitness Activity
            </a></li>
            <li><a href="module4.php" <?php echo basename($_SERVER['PHP_SELF']) == 'module4.php' ? 'class="active"' : ''; ?>>
                <i class="fas fa-trophy"></i> Rewards
            </a></li>
            <li><a href="../logout.php" style="color: var(--danger);">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a></li>
        </ul>
    </div>
    
    <div style="padding: 20px; margin-top: auto; font-size: 0.8rem; color: var(--gray); text-align: center;">
        <p>Momentum+ v1.0</p>
        <p>By Data-Vault Guardians</p>
    </div>
</div>