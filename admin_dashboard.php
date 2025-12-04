<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

// Get statistics
$stats = [
    'projects' => $conn->query("SELECT COUNT(*) as count FROM projects_content")->fetch_assoc()['count'],
    'skills' => $conn->query("SELECT COUNT(*) as count FROM skills_content")->fetch_assoc()['count'],
    'education' => $conn->query("SELECT COUNT(*) as count FROM education_content")->fetch_assoc()['count'],
    'feedback' => $conn->query("SELECT COUNT(*) as count FROM feedback")->fetch_assoc()['count'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Portfolio</title>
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
                        <a href="admin_dashboard.php" class="sidebar-card active">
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
                        <a href="admin_contact.php" class="sidebar-card">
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
                        <div>
                            <h1>Dashboard</h1>
                            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>! Manage your portfolio content here.</p>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fa-solid fa-folder"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $stats['projects']; ?></h3>
                                <p>Projects</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fa-solid fa-code"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $stats['skills']; ?></h3>
                                <p>Skills</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                            <div class="stat-info">
                                <h3><?php echo $stats['education']; ?></h3>
                                <p>Education Entries</p>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="quick-actions">
                        <h2>Quick Actions</h2>
                        <div class="action-grid">
                            <a href="admin_projects.php?action=add" class="action-card">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Project</span>
                            </a>
                            <a href="admin_skills.php?action=add" class="action-card">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Skill</span>
                            </a>
                            <a href="admin_education.php?action=add" class="action-card">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Education</span>
                            </a>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script src="admin_script.js"></script>
</body>
</html>

