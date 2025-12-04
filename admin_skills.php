<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        $delete_id = intval($_POST['delete_id']);
        $stmt = $conn->prepare("DELETE FROM skills_content WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = 'Skill deleted successfully';
        } else {
            $error = 'Failed to delete skill';
        }
        $stmt->close();
    } else {
        $skill_type = $_POST['skill_type'] ?? '';
        $skill_name = trim($_POST['skill_name'] ?? '');
        $skill_percent = intval($_POST['skill_percent'] ?? 0);
        $tool_icon = trim($_POST['tool_icon'] ?? '');
        
        if ($skill_type && $skill_name) {
            if ($id) {
                // Update - keep existing display_order
                $stmt = $conn->prepare("UPDATE skills_content SET skill_type = ?, skill_name = ?, skill_percent = ?, tool_icon = ? WHERE id = ?");
                $stmt->bind_param("ssisi", $skill_type, $skill_name, $skill_percent, $tool_icon, $id);
            } else {
                // Insert - auto-assign display_order based on highest order for this skill_type + 1
                $maxOrderResult = $conn->query("SELECT COALESCE(MAX(display_order), 0) + 1 as next_order FROM skills_content WHERE skill_type = '" . $conn->real_escape_string($skill_type) . "'");
                $maxOrder = $maxOrderResult->fetch_assoc()['next_order'];
                
                $stmt = $conn->prepare("INSERT INTO skills_content (skill_type, skill_name, skill_percent, tool_icon, display_order) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssisi", $skill_type, $skill_name, $skill_percent, $tool_icon, $maxOrder);
            }
            
            if ($stmt->execute()) {
                $success = $id ? 'Skill updated successfully' : 'Skill added successfully';
                $action = 'list';
            } else {
                $error = 'Failed to save skill';
            }
            $stmt->close();
        } else {
            $error = 'Please fill in all required fields';
        }
    }
}

// Get skill for editing
$skill = null;
if ($id && $action === 'edit') {
    $stmt = $conn->prepare("SELECT * FROM skills_content WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $skill = $result->fetch_assoc();
    $stmt->close();
}

// Get all skills for listing
$skills = [];
if ($action === 'list') {
    $result = $conn->query("SELECT * FROM skills_content ORDER BY skill_type, display_order ASC, id DESC");
    $skills = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Skills - Admin</title>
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
                        <a href="admin_skills.php" class="sidebar-card active">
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
                        <h1>Manage Skills</h1>
                        <?php if ($action === 'list'): ?>
                            <a href="?action=add" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add New Skill</a>
                        <?php else: ?>
                            <a href="admin_skills.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
                        <?php endif; ?>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <?php if ($action === 'list'): ?>
                        <div class="data-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Name</th>
                                        <th>Percentage</th>
                                        <th>Icon</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($skills)): ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 40px;">
                                                No skills found. <a href="?action=add">Add your first skill</a>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($skills as $sk): ?>
                                            <tr>
                                                <td><span style="text-transform: capitalize;"><?php echo htmlspecialchars($sk['skill_type']); ?></span></td>
                                                <td><strong><?php echo htmlspecialchars($sk['skill_name']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($sk['skill_percent']); ?>%</td>
                                                <td><?php echo htmlspecialchars($sk['tool_icon'] ?: 'N/A'); ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $sk['id']; ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-edit"></i> Edit
                                                    </a>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete();">
                                                        <input type="hidden" name="delete_id" value="<?php echo $sk['id']; ?>">
                                                        <button type="submit" name="delete" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.9rem;">
                                                            <i class="fa-solid fa-trash"></i> Delete
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="form-container">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label><i class="fa-solid fa-tag"></i> Category *</label>
                                    <select name="skill_type" required>
                                        <option value="hard" <?php echo ($skill['skill_type'] ?? '') === 'hard' ? 'selected' : ''; ?>>Hard Skills</option>
                                        <option value="soft" <?php echo ($skill['skill_type'] ?? '') === 'soft' ? 'selected' : ''; ?>>Soft Skills</option>
                                        <option value="tool" <?php echo ($skill['skill_type'] ?? '') === 'tool' ? 'selected' : ''; ?>>Tools</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-signature"></i> Skill Name *</label>
                                    <input type="text" name="skill_name" value="<?php echo htmlspecialchars($skill['skill_name'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-percent"></i> Percentage (0-100)</label>
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <input type="range" name="skill_percent" id="skill_percent_slider" value="<?php echo htmlspecialchars($skill['skill_percent'] ?? 0); ?>" min="0" max="100" step="1" style="flex: 1; height: 8px; border-radius: 5px; background: var(--card-border); outline: none; cursor: pointer; -webkit-appearance: none; appearance: none;">
                                        <span id="skill_percent_display" style="min-width: 50px; text-align: center; font-weight: 600; color: var(--accent-blue); font-size: 1.1rem;"><?php echo htmlspecialchars($skill['skill_percent'] ?? 0); ?>%</span>
                                    </div>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Leave 0 for tools</small>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-icons"></i> Tool Icon (for tools)</label>
                                    <input type="text" name="tool_icon" value="<?php echo htmlspecialchars($skill['tool_icon'] ?? ''); ?>" placeholder="e.g., devicon-github-original">
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">For Devicon classes (tools only)</small>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-save"></i> Save Skill
                                    </button>
                                    <a href="admin_skills.php" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
    <script src="admin_script.js"></script>
    <script>
        // Update percentage display when slider changes
        const slider = document.getElementById('skill_percent_slider');
        const display = document.getElementById('skill_percent_display');
        
        if (slider && display) {
            slider.addEventListener('input', function() {
                display.textContent = this.value + '%';
            });
        }
    </script>
</body>
</html>

