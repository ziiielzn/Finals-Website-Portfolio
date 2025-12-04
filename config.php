<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nacario_portfolio');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Default admin credentials
define('DEFAULT_USERNAME', 'admin');
define('DEFAULT_PASSWORD', 'admin123'); // Change this in production

// Default CV file path (fallback when no CV is uploaded)
define('DEFAULT_CV_PATH', 'uploads/cv/default_cv.pdf');

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Helper function to require login
function requireLogin() {
    if (!isLoggedIn()) {
        // Destroy any existing session
        session_destroy();
        header('Location: admin_login.php');
        exit;
    }
}

// Check if password change is required
function checkPasswordChange() {
    if (isLoggedIn()) {
        $admin_id = $_SESSION['admin_id'] ?? 0;
        global $conn;
        $stmt = $conn->prepare("SELECT password_changed FROM admin_users WHERE id = ?");
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (!$admin['password_changed']) {
                header('Location: admin_change_password.php');
                exit;
            }
        }
        $stmt->close();
    }
}
?>

