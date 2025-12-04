<?php
// Always destroy session on login page to force fresh login
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_destroy();
session_start();

require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if ($username && $password) {
        $stmt = $conn->prepare("SELECT id, username, password, password_changed FROM admin_users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            
            $loginSuccess = false;
            
            // Check if password is plain text (default) or hashed
            $storedPassword = $admin['password'];
            $isPlainText = ($storedPassword === 'admin123' || strlen($storedPassword) < 60);
            
            if ($isPlainText) {
                // Plain text password (default) - direct comparison
                if ($password === $storedPassword && $username === DEFAULT_USERNAME) {
                    $loginSuccess = true;
                }
            } else {
                // Hashed password - verify it
                if (password_verify($password, $storedPassword)) {
                    $loginSuccess = true;
                }
            }
            
            // Also allow if username and password match defaults (for first-time setup)
            if (!$loginSuccess && $username === DEFAULT_USERNAME && $password === DEFAULT_PASSWORD) {
                $loginSuccess = true;
            }
            
            if ($loginSuccess) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                
                // Force password change if using default password or password not changed yet
                if (!$admin['password_changed'] || ($username === DEFAULT_USERNAME && $password === DEFAULT_PASSWORD)) {
                    header('Location: admin_change_password.php');
                    exit;
                }
                
                header('Location: admin_dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
        }
        $stmt->close();
    } else {
        $error = 'Please fill in all fields';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Portfolio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1><i class="fa-solid fa-lock"></i> Admin Login</h1>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fa-solid fa-user"></i> Username</label>
                    <input type="text" name="username" required autofocus>
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-key"></i> Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            <a href="index.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Portfolio</a>
        </div>
    </div>
</body>
</html>


