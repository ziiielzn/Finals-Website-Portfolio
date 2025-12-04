<?php
require_once 'config.php';

// Allow access if logged in (required for password change)
if (!isLoggedIn()) {
    header('Location: admin_login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    
    if ($new_password && $confirm_password) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                // Don't allow using default password
                if ($new_password === DEFAULT_PASSWORD) {
                    $error = 'You cannot use the default password. Please choose a different password.';
                } else {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $admin_id = $_SESSION['admin_id'];
                    
                    $stmt = $conn->prepare("UPDATE admin_users SET password = ?, password_changed = TRUE WHERE id = ?");
                    $stmt->bind_param("si", $hashed, $admin_id);
                    
                    if ($stmt->execute()) {
                        $success = 'Password changed successfully!';
                        // Small delay to show success message
                        sleep(1);
                        header('Location: admin_dashboard.php?password_changed=1');
                        exit;
                    } else {
                        $error = 'Failed to update password';
                    }
                    $stmt->close();
                }
            } else {
                $error = 'Password must be at least 6 characters';
            }
        } else {
            $error = 'Passwords do not match';
        }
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
    <title>Change Password - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <h1><i class="fa-solid fa-key"></i> Change Password</h1>
            <p class="change-password-note">You must change your default password before continuing.</p>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fa-solid fa-lock"></i> New Password</label>
                    <input type="password" name="new_password" required autofocus minlength="6">
                </div>
                <div class="form-group">
                    <label><i class="fa-solid fa-lock"></i> Confirm Password</label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary">Change Password</button>
            </form>
        </div>
    </div>
</body>
</html>


