<?php
require_once 'config.php';

$message = '';
$error = '';

// Check if admin user exists
$check = $conn->query("SELECT id FROM admin_users WHERE username = 'admin'");
$adminExists = $check->num_rows > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup'])) {
    // Delete existing admin if exists
    $conn->query("DELETE FROM admin_users WHERE username = 'admin'");
    
    // Insert new admin with default password
    $stmt = $conn->prepare("INSERT INTO admin_users (username, password, password_changed) VALUES (?, ?, FALSE)");
    $defaultUsername = 'admin';
    $defaultPassword = 'admin123';
    $stmt->bind_param("ss", $defaultUsername, $defaultPassword);
    
    if ($stmt->execute()) {
        $message = 'Admin user created successfully!<br>Username: <strong>admin</strong><br>Password: <strong>admin123</strong><br><br>You can now <a href="admin_login.php" style="color: var(--accent-blue); text-decoration: underline;">login here</a>.';
    } else {
        $error = 'Failed to create admin user: ' . $conn->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Setup - Portfolio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1><i class="fa-solid fa-user-shield"></i> Admin Setup</h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php else: ?>
                <?php if ($adminExists): ?>
                    <div class="alert alert-error">
                        <strong>Admin user already exists!</strong><br>
                        If you forgot your password, you can reset it here.
                    </div>
                <?php else: ?>
                    <div class="alert" style="background: rgba(88, 166, 255, 0.1); border: 1px solid var(--accent-blue); color: var(--text-primary); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <strong>No admin user found.</strong><br>
                        Click the button below to create the default admin account.
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="setup" value="1">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <i class="fa-solid fa-plus"></i> <?php echo $adminExists ? 'Reset Admin User' : 'Create Admin User'; ?>
                    </button>
                </form>
                
                <div style="margin-top: 20px; padding: 15px; background: rgba(210, 153, 34, 0.1); border: 1px solid rgba(210, 153, 34, 0.3); border-radius: 8px;">
                    <strong>Default Credentials:</strong><br>
                    Username: <code>admin</code><br>
                    Password: <code>admin123</code><br>
                    <small style="color: var(--text-secondary);">You will be required to change the password on first login.</small>
                </div>
            <?php endif; ?>
            
            <a href="admin_login.php" class="back-link" style="margin-top: 20px; display: block;">
                <i class="fa-solid fa-arrow-left"></i> Back to Login
            </a>
            <a href="index.php" class="back-link">
                <i class="fa-solid fa-home"></i> Back to Portfolio
            </a>
        </div>
    </div>
</body>
</html>

