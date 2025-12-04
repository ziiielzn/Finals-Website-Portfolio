<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        $delete_id = intval($_POST['delete_id']);
        $stmt = $conn->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = 'Feedback deleted successfully';
        } else {
            $error = 'Failed to delete feedback';
        }
        $stmt->close();
    } elseif (isset($_POST['toggle_status'])) {
        $feedback_id = intval($_POST['feedback_id']);
        $new_status = $_POST['new_status'] === 'approved' ? 'approved' : 'rejected';
        $stmt = $conn->prepare("UPDATE feedback SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $feedback_id);
        if ($stmt->execute()) {
            $success = $new_status === 'approved' ? 'Feedback approved and will be visible' : 'Feedback hidden';
        } else {
            $error = 'Failed to update feedback status';
        }
        $stmt->close();
    }
}

// Get all feedback
$all_feedback = $conn->query("SELECT * FROM feedback ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Feedback - Admin</title>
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
                        <a href="admin_contact.php" class="sidebar-card">
                            <i class="fa-solid fa-envelope"></i>
                            <span>Contact</span>
                        </a>
                        <a href="admin_feedback.php" class="sidebar-card active">
                            <i class="fa-solid fa-comments"></i>
                            <span>Feedback</span>
                        </a>
                    </div>
                </aside>
                <section class="admin-dashboard">
                    <div class="admin-header">
                        <h1>Manage Feedback</h1>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <?php if (empty($all_feedback)): ?>
                        <div class="form-container">
                            <p style="text-align: center; padding: 40px; color: var(--text-secondary);">
                                No feedback found.
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="data-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Rating</th>
                                        <th>Comment</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_feedback as $fb): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($fb['name']); ?></strong></td>
                                            <td>
                                                <div style="display: flex; gap: 3px;">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fa-solid fa-star" style="color: <?php echo $i <= $fb['rating'] ? '#ffc107' : '#ddd'; ?>; font-size: 0.9rem;"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </td>
                                            <td style="max-width: 300px;">
                                                <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($fb['comment']); ?>">
                                                    <?php echo htmlspecialchars(substr($fb['comment'], 0, 100)); ?>
                                                    <?php echo strlen($fb['comment']) > 100 ? '...' : ''; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span style="padding: 4px 10px; border-radius: 12px; font-size: 0.85rem; font-weight: 600; 
                                                    <?php if ($fb['status'] === 'approved'): ?>
                                                        background: rgba(63, 185, 80, 0.2); color: #3fb950;
                                                    <?php elseif ($fb['status'] === 'rejected'): ?>
                                                        background: rgba(248, 81, 73, 0.2); color: #f85149;
                                                    <?php else: ?>
                                                        background: rgba(210, 153, 34, 0.2); color: #d29922;
                                                    <?php endif; ?>">
                                                    <?php echo ucfirst($fb['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($fb['created_at'])); ?></td>
                                            <td>
                                                <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to <?php echo $fb['status'] === 'approved' ? 'hide' : 'show'; ?> this feedback?');">
                                                    <input type="hidden" name="feedback_id" value="<?php echo $fb['id']; ?>">
                                                    <input type="hidden" name="new_status" value="<?php echo $fb['status'] === 'approved' ? 'rejected' : 'approved'; ?>">
                                                    <button type="submit" name="toggle_status" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-<?php echo $fb['status'] === 'approved' ? 'eye-slash' : 'eye'; ?>"></i> 
                                                        <?php echo $fb['status'] === 'approved' ? 'Hide' : 'Show'; ?>
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline; margin-left: 5px;" onsubmit="return confirmDelete('Are you sure you want to delete this feedback? This action cannot be undone.');">
                                                    <input type="hidden" name="delete_id" value="<?php echo $fb['id']; ?>">
                                                    <button type="submit" name="delete" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
    <script src="admin_script.js"></script>
</body>
</html>

