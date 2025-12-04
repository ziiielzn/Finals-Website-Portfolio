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
        $stmt = $conn->prepare("DELETE FROM education_content WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = 'Education entry deleted successfully';
        } else {
            $error = 'Failed to delete education entry';
        }
        $stmt->close();
    } else {
        $year_range = trim($_POST['year_range'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $school = trim($_POST['school'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $display_order = intval($_POST['display_order'] ?? 0);
        
        if ($year_range && $course && $school) {
            if ($id) {
                // Update
                $stmt = $conn->prepare("UPDATE education_content SET year_range = ?, course = ?, school = ?, address = ?, display_order = ? WHERE id = ?");
                $stmt->bind_param("ssssii", $year_range, $course, $school, $address, $display_order, $id);
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO education_content (year_range, course, school, address, display_order) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $year_range, $course, $school, $address, $display_order);
            }
            
            if ($stmt->execute()) {
                $success = $id ? 'Education entry updated successfully' : 'Education entry added successfully';
                $action = 'list';
            } else {
                $error = 'Failed to save education entry';
            }
            $stmt->close();
        } else {
            $error = 'Please fill in all required fields';
        }
    }
}

// Get education entry for editing
$education = null;
if ($id && $action === 'edit') {
    $stmt = $conn->prepare("SELECT * FROM education_content WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $education = $result->fetch_assoc();
    $stmt->close();
}

// Get all education entries for listing
$educations = [];
if ($action === 'list') {
    $result = $conn->query("SELECT * FROM education_content ORDER BY display_order ASC, id DESC");
    $educations = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Education - Admin</title>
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
                        <a href="admin_education.php" class="sidebar-card active">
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
                        <h1>Manage Education</h1>
                        <?php if ($action === 'list'): ?>
                            <a href="?action=add" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add New Entry</a>
                        <?php else: ?>
                            <a href="admin_education.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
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
                                        <th>Year Range</th>
                                        <th>Course</th>
                                        <th>School</th>
                                        <th>Address</th>
                                        <th>Order</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($educations)): ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; padding: 40px;">
                                                No education entries found. <a href="?action=add">Add your first entry</a>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($educations as $edu): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($edu['year_range']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($edu['course']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($edu['school']); ?></td>
                                                <td><?php echo htmlspecialchars($edu['address']); ?></td>
                                                <td><?php echo htmlspecialchars($edu['display_order']); ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $edu['id']; ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-edit"></i> Edit
                                                    </a>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete();">
                                                        <input type="hidden" name="delete_id" value="<?php echo $edu['id']; ?>">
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
                                    <label><i class="fa-solid fa-calendar"></i> Year Range *</label>
                                    <input type="text" name="year_range" value="<?php echo htmlspecialchars($education['year_range'] ?? ''); ?>" required placeholder="e.g., 2023 – Present">
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-book"></i> Course/Level *</label>
                                    <input type="text" name="course" value="<?php echo htmlspecialchars($education['course'] ?? ''); ?>" required placeholder="e.g., College">
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-school"></i> School *</label>
                                    <input type="text" name="school" value="<?php echo htmlspecialchars($education['school'] ?? ''); ?>" required placeholder="e.g., Camarines Sur Polytechnic College">
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-location-dot"></i> Address</label>
                                    <input type="text" name="address" value="<?php echo htmlspecialchars($education['address'] ?? ''); ?>" placeholder="e.g., Nabua, Camarines Sur">
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-sort"></i> Display Order</label>
                                    <input type="number" name="display_order" value="<?php echo htmlspecialchars($education['display_order'] ?? 0); ?>" min="0">
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-save"></i> Save Entry
                                    </button>
                                    <a href="admin_education.php" class="btn btn-secondary">Cancel</a>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </main>
    </div>
    <script src="admin_script.js"></script>
</body>
</html>

