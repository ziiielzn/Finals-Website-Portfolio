<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = '';
$success = '';

// Create uploads directory if it doesn't exist
$uploads_images_dir = __DIR__ . '/uploads/images';
if (!file_exists($uploads_images_dir)) {
    mkdir($uploads_images_dir, 0777, true);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        $delete_id = intval($_POST['delete_id']);
        $stmt = $conn->prepare("DELETE FROM projects_content WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = 'Project deleted successfully';
        } else {
            $error = 'Failed to delete project';
        }
        $stmt->close();
    } else {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $image_url = trim($_POST['image_url'] ?? '');
        $preview_url = trim($_POST['preview_url'] ?? '');
        $live_url = trim($_POST['live_url'] ?? '');
        
        // Get existing project data if updating
        $existing_project = null;
        $display_order = 0; // Default for new projects
        if ($id) {
            $stmt = $conn->prepare("SELECT image_url, display_order FROM projects_content WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $existing_project = $result->fetch_assoc();
            $display_order = $existing_project['display_order'] ?? 0; // Preserve existing display_order when editing
            $stmt->close();
        }
        
        // Handle project image upload
        if (isset($_FILES['project_image']) && !empty($_FILES['project_image']['name'])) {
            if ($_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['project_image'];
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $file_type = $file['type'];
                
                // Validate file type
                if (in_array($file_type, $allowed_types) || in_array($file_extension, $allowed_extensions)) {
                    // Validate file size (max 5MB)
                    if ($file['size'] <= 5 * 1024 * 1024) {
                        // Delete old image file if exists and it's in uploads folder
                        if ($id && !empty($existing_project['image_url']) && strpos($existing_project['image_url'], 'uploads/images/') === 0 && file_exists(__DIR__ . '/' . $existing_project['image_url'])) {
                            @unlink(__DIR__ . '/' . $existing_project['image_url']);
                        }
                        
                        // Generate unique filename
                        $new_filename = 'project_' . time() . '_' . uniqid() . '.' . $file_extension;
                        $upload_path = $uploads_images_dir . '/' . $new_filename;
                        
                        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                            $image_url = 'uploads/images/' . $new_filename;
                        } else {
                            $error = 'Failed to upload image file. Please check directory permissions.';
                        }
                    } else {
                        $error = 'Image file size must be less than 5MB';
                    }
                } else {
                    $error = 'Invalid file type. Only JPG, PNG, GIF, and WEBP images are allowed.';
                }
            } else {
                $error = 'Image upload error: ' . $_FILES['project_image']['error'];
            }
        } else {
            // If no new image uploaded and updating, keep existing image_url
            if ($id && !empty($existing_project['image_url'])) {
                $image_url = $existing_project['image_url'];
            }
        }
        
        if ($title && $description && empty($error)) {
            if ($id) {
                // Update
                $stmt = $conn->prepare("UPDATE projects_content SET title = ?, description = ?, image_url = ?, preview_url = ?, live_url = ?, display_order = ? WHERE id = ?");
                $stmt->bind_param("sssssii", $title, $description, $image_url, $preview_url, $live_url, $display_order, $id);
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO projects_content (title, description, image_url, preview_url, live_url, display_order) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssi", $title, $description, $image_url, $preview_url, $live_url, $display_order);
            }
            
            if ($stmt->execute()) {
                $success = $id ? 'Project updated successfully' : 'Project added successfully';
                $action = 'list';
            } else {
                $error = 'Failed to save project';
            }
            $stmt->close();
        } else {
            $error = 'Please fill in all required fields';
        }
    }
}

// Get project for editing
$project = null;
if ($id && $action === 'edit') {
    $stmt = $conn->prepare("SELECT * FROM projects_content WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $project = $result->fetch_assoc();
    $stmt->close();
}

// Get all projects for listing
$projects = [];
if ($action === 'list') {
    $result = $conn->query("SELECT * FROM projects_content ORDER BY display_order ASC, id DESC");
    $projects = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects - Admin</title>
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
                        <a href="admin_projects.php" class="sidebar-card active">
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
                        <h1>Manage Projects</h1>
                        <?php if ($action === 'list'): ?>
                            <a href="?action=add" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Add New Project</a>
                        <?php else: ?>
                            <a href="admin_projects.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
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
                                        <th>Order</th>
                                        <th>Title</th>
                                        <th>Image</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($projects)): ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; padding: 40px;">
                                                No projects found. <a href="?action=add">Add your first project</a>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($projects as $proj): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($proj['display_order']); ?></td>
                                                <td><strong><?php echo htmlspecialchars($proj['title']); ?></strong></td>
                                                <td>
                                                    <?php if ($proj['image_url']): ?>
                                                        <img src="<?php echo htmlspecialchars($proj['image_url']); ?>" alt="" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                                                    <?php else: ?>
                                                        <span style="color: var(--text-secondary);">No image</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars(substr($proj['description'], 0, 100)) . '...'; ?></td>
                                                <td>
                                                    <div style="display: flex; align-items: center; gap: 8px;">
                                                        <a href="?action=edit&id=<?php echo $proj['id']; ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem;">
                                                            <i class="fa-solid fa-edit"></i> Edit
                                                        </a>
                                                        <form method="POST" style="display: inline; margin: 0;" onsubmit="return confirmDelete('Are you sure you want to delete this project?');">
                                                            <input type="hidden" name="delete_id" value="<?php echo $proj['id']; ?>">
                                                            <button type="submit" name="delete" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.9rem;">
                                                                <i class="fa-solid fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="form-container">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label><i class="fa-solid fa-heading"></i> Title *</label>
                                    <input type="text" name="title" value="<?php echo htmlspecialchars($project['title'] ?? ''); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-align-left"></i> Description *</label>
                                    <textarea name="description" rows="5" required><?php echo htmlspecialchars($project['description'] ?? ''); ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-image"></i> Project Image</label>
                                    <?php if (!empty($project['image_url'])): ?>
                                        <div style="margin-bottom: 10px; padding: 12px; background: rgba(88, 166, 255, 0.1); border: 1px solid rgba(88, 166, 255, 0.3); border-radius: 8px;">
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <img src="<?php echo htmlspecialchars($project['image_url']); ?>" alt="Current project image" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 2px solid var(--card-border);">
                                                <div>
                                                    <div style="font-weight: 600; color: var(--text-primary);">Current Image: <?php echo htmlspecialchars(basename($project['image_url'])); ?></div>
                                                    <a href="<?php echo htmlspecialchars($project['image_url']); ?>" target="_blank" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-eye"></i> View
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Upload a new image to replace the current one, or leave empty to keep current</small>
                                    <?php else: ?>
                                        <small style="color: var(--text-secondary); margin-top: 4px; display: block;">No image uploaded yet</small>
                                    <?php endif; ?>
                                    <input type="file" name="project_image" accept="image/*" style="margin-top: 8px; padding: 10px; border: 2px solid var(--card-border); border-radius: 8px; background: rgba(255, 255, 255, 0.05); color: var(--text-primary); width: 100%;">
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Accepted formats: JPG, PNG, GIF, WEBP (Max 5MB). Or enter image URL below.</small>
                                    <input type="text" name="image_url" value="<?php echo htmlspecialchars($project['image_url'] ?? ''); ?>" placeholder="Or enter image URL/filename (e.g., campus.png)" style="margin-top: 8px;">
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">If you upload a file above, it will override this URL field</small>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-image"></i> Preview URL</label>
                                    <input type="text" name="preview_url" value="<?php echo htmlspecialchars($project['preview_url'] ?? ''); ?>" placeholder="e.g., main.png">
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Preview image for lightbox</small>
                                </div>
                                <div class="form-group">
                                    <label><i class="fa-solid fa-link"></i> Live URL</label>
                                    <input type="url" name="live_url" value="<?php echo htmlspecialchars($project['live_url'] ?? ''); ?>" placeholder="https://example.com">
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa-solid fa-save"></i> Save Project
                                    </button>
                                    <a href="admin_projects.php" class="btn btn-secondary">Cancel</a>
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

