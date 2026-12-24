<?php
require_once 'config.php';

$error = '';
$success = '';

// Handle Signup
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['signup'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $dob = $_POST['dob'];
    
    $conn = getDbConnection();
    
    // Check if email exists
    $check_stmt = $conn->prepare("SELECT USER_ID FROM USER WHERE EMAIL = ?");
    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        $stmt = $conn->prepare("INSERT INTO USER (FIRST_NAME, LAST_NAME, EMAIL, USER_PASSWORD, DATE_OF_BIRTH, REGISTER_DATE) VALUES (?, ?, ?, ?, ?, CURDATE())");
        $stmt->bind_param("sssss", $first_name, $last_name, $email, $password, $dob);
        
        if ($stmt->execute()) {
            $success = "Registration successful! Please login.";
        } else {
            $error = "Registration failed. Please try again.";
        }
        $stmt->close();
    }
    $check_stmt->close();
    $conn->close();
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = $_POST['login_email'];
    $password = $_POST['login_password'];
    
    $conn = getDbConnection();
    $stmt = $conn->prepare("SELECT USER_ID, FIRST_NAME, USER_PASSWORD FROM USER WHERE EMAIL = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($user_id, $first_name, $hashed_password);
    
    if ($stmt->fetch() && password_verify($password, $hashed_password)) {
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $first_name;
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password!";
    }
    
    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Momentum+ | Habit Management System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <h1><i class="fas fa-chart-line"></i> Momentum+</h1>
            <p>Build Better Habits, Create Better Life</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="auth-tabs">
            <button class="tab-btn active" onclick="openTab('login')">Login</button>
            <button class="tab-btn" onclick="openTab('signup')">Sign Up</button>
        </div>
        
        <div id="login" class="tab-content active">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="login_email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="login_email" name="login_email" required>
                </div>
                <div class="form-group">
                    <label for="login_password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="login_password" name="login_password" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary">Login</button>
            </form>
        </div>
        
        <div id="signup" class="tab-content">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name"><i class="fas fa-user"></i> First Name</label>
                        <input type="text" id="first_name" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name">
                    </div>
                </div>
                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="dob"><i class="fas fa-birthday-cake"></i> Date of Birth</label>
                    <input type="date" id="dob" name="dob" required>
                </div>
                <button type="submit" name="signup" class="btn btn-primary">Create Account</button>
            </form>
        </div>
        
        <div class="auth-footer">
            <p>By Data-Vault Guardians &copy; 2026</p>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>