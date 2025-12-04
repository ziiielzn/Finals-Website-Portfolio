<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_destroy();

// If redirect parameter is set, go to login, otherwise go to portfolio
if (isset($_GET['redirect']) && $_GET['redirect'] === 'login') {
    header('Location: admin_login.php');
} else {
    header('Location: index.php');
}
exit;
?>


