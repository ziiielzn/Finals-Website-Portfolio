<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

$error = '';
$success = '';

// Get current contact info
$contact = $conn->query("SELECT * FROM contact_content LIMIT 1")->fetch_assoc();
if (!$contact) {
    // Initialize if doesn't exist
    $conn->query("INSERT INTO contact_content (email, phone, location) VALUES ('', '', '')");
    $contact = $conn->query("SELECT * FROM contact_content LIMIT 1")->fetch_assoc();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    
    $stmt = $conn->prepare("UPDATE contact_content SET email = ?, phone = ?, location = ? WHERE id = ?");
    $stmt->bind_param("sssi", $email, $phone, $location, $contact['id']);
    
    if ($stmt->execute()) {
        $success = 'Contact information updated successfully';
        $contact = $conn->query("SELECT * FROM contact_content LIMIT 1")->fetch_assoc();
    } else {
        $error = 'Failed to update contact information';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Contact - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
    <link rel="stylesheet" href="admin_style.css">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Top Navigation Bar -->
        <div class="admin-top-nav">
            <div class="logo-section">
                <h2><i class="fa-solid fa-shield-halved"></i> Admin <span class="logo-accent">Panel</span></h2>
            </div>
            <div class="nav-actions">
                <div class="user-info">
                    <i class="fa-solid fa-user-circle"></i>
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                </div>
                <a href="index.php" class="btn btn-secondary" style="padding: 10px 20px;">
                    <i class="fa-solid fa-external-link"></i> View Site
                </a>
                <button class="theme-toggle" id="themeToggle" title="Toggle Dark/Light Mode">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <a href="admin_logout.php" class="btn btn-danger" style="padding: 10px 20px;">
                    <i class="fa-solid fa-sign-out"></i> Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="admin-content-layout">
                <aside class="admin-sidebar">
                    <h3>Manage Sections</h3>
                    <div class="sidebar-nav">
                        <a href="admin_dashboard.php" class="sidebar-card">
                            <i class="fa-solid fa-home"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="admin_home.php" class="sidebar-card">
                            <i class="fa-solid fa-house"></i>
                            <span>Home Section</span>
                        </a>
                        <a href="admin_about.php" class="sidebar-card">
                            <i class="fa-solid fa-user"></i>
                            <span>About</span>
                        </a>
                        <a href="admin_skills.php" class="sidebar-card">
                            <i class="fa-solid fa-code"></i>
                            <span>Skills</span>
                        </a>
                        <a href="admin_projects.php" class="sidebar-card">
                            <i class="fa-solid fa-folder"></i>
                            <span>Projects</span>
                        </a>
                        <a href="admin_education.php" class="sidebar-card">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span>Education</span>
                        </a>
                        <a href="admin_contact.php" class="sidebar-card active">
                            <i class="fa-solid fa-envelope"></i>
                            <span>Contact</span>
                        </a>
                        <a href="admin_feedback.php" class="sidebar-card">
                            <i class="fa-solid fa-comments"></i>
                            <span>Feedback</span>
                        </a>
                    </div>
                </aside>

                <section class="admin-dashboard">
                    <div class="admin-header">
                        <h1>Manage Contact Information</h1>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <div class="form-container">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label><i class="fa-solid fa-envelope"></i> Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($contact['email'] ?? ''); ?>" placeholder="your.email@example.com">
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-phone"></i> Phone</label>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($contact['phone'] ?? ''); ?>" placeholder="+63 912 345 6789">
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-location-dot"></i> Location</label>
                                <input type="text" name="location" value="<?php echo htmlspecialchars($contact['location'] ?? ''); ?>" placeholder="Naga City, Camarines Sur">
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-save"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script src="admin_script.js"></script>
</body>
</html>

