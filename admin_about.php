<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

$error = '';
$success = '';

// Check if image column exists, if not add it
$check_image = $conn->query("SHOW COLUMNS FROM about_content LIKE 'image'");
if ($check_image->num_rows == 0) {
    $conn->query("ALTER TABLE about_content ADD COLUMN image VARCHAR(255) NULL AFTER description");
}

// Create uploads directory if it doesn't exist
$uploads_images_dir = __DIR__ . '/uploads/images';
if (!file_exists($uploads_images_dir)) {
    mkdir($uploads_images_dir, 0777, true);
}

// Get current about content
$about = $conn->query("SELECT * FROM about_content LIMIT 1")->fetch_assoc();
if (!$about) {
    // Initialize if doesn't exist
    $conn->query("INSERT INTO about_content (description, image) VALUES ('', NULL)");
    $about = $conn->query("SELECT * FROM about_content LIMIT 1")->fetch_assoc();
}

// Handle social link deletion
if (isset($_POST['delete_social'])) {
    $delete_id = intval($_POST['delete_social_id']);
    $stmt = $conn->prepare("DELETE FROM social_links WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        // Redirect to show success message
        header('Location: admin_about.php?social_deleted=1');
        exit;
    } else {
        $error = 'Failed to delete social link';
    }
    $stmt->close();
}

// Check for success messages from GET parameters
if (isset($_GET['social_added']) && $_GET['social_added'] == '1') {
    $success = 'Social link added successfully';
}
if (isset($_GET['social_updated']) && $_GET['social_updated'] == '1') {
    $success = 'Social link updated successfully';
}
if (isset($_GET['social_deleted']) && $_GET['social_deleted'] == '1') {
    $success = 'Social link deleted successfully';
}

// Handle social link add/edit
if (isset($_POST['save_social'])) {
    $social_id = !empty($_POST['social_id']) ? intval($_POST['social_id']) : null;
    $platform = trim($_POST['platform'] ?? '');
    $url = trim($_POST['url'] ?? '');
    $icon_class = trim($_POST['icon_class'] ?? '');
    
    if ($platform && $url && $icon_class) {
        if ($social_id) {
            // Update existing - preserve existing display_order
            $existing_stmt = $conn->prepare("SELECT display_order FROM social_links WHERE id = ?");
            $existing_stmt->bind_param("i", $social_id);
            $existing_stmt->execute();
            $existing_result = $existing_stmt->get_result();
            $existing_data = $existing_result->fetch_assoc();
            $display_order = $existing_data['display_order'] ?? 0;
            $existing_stmt->close();
            
            $stmt = $conn->prepare("UPDATE social_links SET platform = ?, url = ?, icon_class = ? WHERE id = ?");
            $stmt->bind_param("sssi", $platform, $url, $icon_class, $social_id);
        } else {
            // Insert new - default display_order to 0
            $stmt = $conn->prepare("INSERT INTO social_links (platform, url, icon_class, display_order) VALUES (?, ?, ?, 0)");
            $stmt->bind_param("sss", $platform, $url, $icon_class);
        }
        
        if ($stmt->execute()) {
            // Redirect to remove edit/add parameters and show success message
            $message = $social_id ? 'updated' : 'added';
            header('Location: admin_about.php?social_' . $message . '=1');
            exit;
        } else {
            $error = 'Failed to save social link';
        }
        $stmt->close();
    } else {
        $error = 'Please fill in all required fields for social link';
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_about'])) {
    $description = trim($_POST['description'] ?? '');
    $image = $about['image'] ?? null; // Keep existing image if not uploading new one
    
    // Handle image file upload
    if (isset($_FILES['about_image']) && !empty($_FILES['about_image']['name'])) {
        if ($_FILES['about_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['about_image'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $file_type = $file['type'];
            
            // Validate file type
            if (in_array($file_type, $allowed_types) || in_array($file_extension, $allowed_extensions)) {
                // Validate file size (max 5MB)
                if ($file['size'] <= 5 * 1024 * 1024) {
                    // Delete old image file if exists
                    if (!empty($about['image']) && file_exists(__DIR__ . '/' . $about['image']) && $about['image'] !== 'peewee.png') {
                        @unlink(__DIR__ . '/' . $about['image']);
                    }
                    
                    // Generate unique filename
                    $new_filename = 'about_' . time() . '_' . uniqid() . '.' . $file_extension;
                    $upload_path = $uploads_images_dir . '/' . $new_filename;
                    
                    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                        $image = 'uploads/images/' . $new_filename;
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
            $error = 'Image upload error: ' . $_FILES['about_image']['error'];
        }
    }
    
    if (empty($error)) {
        // If image is null or empty and we're not uploading a new file, keep the existing value
        if (($image === null || $image === '') && !empty($about['image'])) {
            $image = $about['image'];
        }
        
        // Ensure image is not null for bind_param (use empty string if null and no existing value)
        if ($image === null) {
            $image = '';
        }
        
        $stmt = $conn->prepare("UPDATE about_content SET description = ?, image = ? WHERE id = ?");
        if (!$stmt) {
            $error = 'Database error: ' . $conn->error;
        } else {
            $stmt->bind_param("ssi", $description, $image, $about['id']);
            
            if ($stmt->execute()) {
                $success = 'About section updated successfully';
                $about = $conn->query("SELECT * FROM about_content LIMIT 1")->fetch_assoc();
            } else {
                $error = 'Failed to update about section: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Get all social links (after operations to ensure fresh data)
$social_links = [];
$result = $conn->query("SELECT * FROM social_links ORDER BY display_order ASC, id ASC");
if ($result && $result->num_rows > 0) {
    $social_links = $result->fetch_all(MYSQLI_ASSOC);
}

// Get social link for editing
$edit_social = null;
if (isset($_GET['edit_social'])) {
    $edit_id = intval($_GET['edit_social']);
    $stmt = $conn->prepare("SELECT * FROM social_links WHERE id = ?");
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_social = $result->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage About - Admin</title>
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
                        <a href="admin_about.php" class="sidebar-card active">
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
                        <h1>Manage About Section</h1>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <div class="form-container">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="update_about" value="1">
                            <div class="form-group">
                                <label><i class="fa-solid fa-image"></i> About Photo</label>
                                <?php if (!empty($about['image'])): ?>
                                    <div style="margin-bottom: 10px; padding: 12px; background: rgba(88, 166, 255, 0.1); border: 1px solid rgba(88, 166, 255, 0.3); border-radius: 8px;">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <img src="<?php echo htmlspecialchars($about['image']); ?>" alt="Current about photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 2px solid var(--card-border);">
                                            <div>
                                                <div style="font-weight: 600; color: var(--text-primary);">Current Image: <?php echo htmlspecialchars(basename($about['image'])); ?></div>
                                                <a href="<?php echo htmlspecialchars($about['image']); ?>" target="_blank" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem;">
                                                    <i class="fa-solid fa-eye"></i> View
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Upload a new image to replace the current one</small>
                                <?php else: ?>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">No image uploaded yet (using default: peewee.png)</small>
                                <?php endif; ?>
                                <input type="file" name="about_image" accept="image/*" style="margin-top: 8px; padding: 10px; border: 2px solid var(--card-border); border-radius: 8px; background: rgba(255, 255, 255, 0.05); color: var(--text-primary); width: 100%;">
                                <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Accepted formats: JPG, PNG, GIF, WEBP (Max 5MB)</small>
                            </div>
                            <div class="form-group">
                                <label><i class="fa-solid fa-align-left"></i> Description</label>
                                <textarea name="description" rows="8" placeholder="About me description..."><?php echo htmlspecialchars($about['description'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-save"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Social Links Management -->
                    <div class="form-container" style="margin-top: 30px;">
                        <h2 style="margin-bottom: 20px; color: var(--text-primary);">Social Links</h2>
                        
                        <!-- Add/Edit Social Link Form -->
                        <?php if (isset($_GET['edit_social']) || isset($_GET['add_social'])): ?>
                            <div style="margin-bottom: 20px; padding: 20px; background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 8px;">
                                <h3 style="margin-bottom: 15px; color: var(--text-primary);">
                                    <?php echo $edit_social ? 'Edit' : 'Add'; ?> Social Link
                                </h3>
                                <form method="POST" action="">
                                    <?php if ($edit_social): ?>
                                        <input type="hidden" name="social_id" value="<?php echo $edit_social['id']; ?>">
                                    <?php endif; ?>
                                    <div class="form-group">
                                        <label><i class="fa-solid fa-tag"></i> Platform Name</label>
                                        <input type="text" name="platform" value="<?php echo htmlspecialchars($edit_social['platform'] ?? ''); ?>" placeholder="e.g., Instagram, Facebook" required>
                                    </div>
                                    <div class="form-group">
                                        <label><i class="fa-solid fa-link"></i> URL</label>
                                        <input type="url" name="url" value="<?php echo htmlspecialchars($edit_social['url'] ?? ''); ?>" placeholder="https://..." required>
                                    </div>
                                    <div class="form-group">
                                        <label><i class="fa-solid fa-icons"></i> Icon Class</label>
                                        <input type="text" name="icon_class" value="<?php echo htmlspecialchars($edit_social['icon_class'] ?? ''); ?>" placeholder="e.g., fa-brands fa-square-instagram" required>
                                        <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Font Awesome icon class (e.g., fa-brands fa-facebook)</small>
                                    </div>
                                    <div class="form-actions">
                                        <button type="submit" name="save_social" class="btn btn-primary">
                                            <i class="fa-solid fa-save"></i> Save Social Link
                                        </button>
                                        <a href="admin_about.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>

                        <!-- Social Links List -->
                        <div style="margin-bottom: 20px;">
                            <a href="?add_social=1" class="btn btn-primary" style="margin-bottom: 15px;">
                                <i class="fa-solid fa-plus"></i> Add New Social Link
                            </a>
                        </div>

                        <?php if (empty($social_links)): ?>
                            <p style="color: var(--text-secondary); padding: 20px; text-align: center;">No social links added yet.</p>
                        <?php else: ?>
                            <div class="data-table" style="width: 100%; overflow-x: auto;">
                                <table style="width: 100%; min-width: 800px; table-layout: auto;">
                                    <thead>
                                        <tr>
                                            <th style="width: 15%; min-width: 120px;">Platform</th>
                                            <th style="width: 40%; min-width: 250px;">URL</th>
                                            <th style="width: 20%; min-width: 150px;">Icon</th>
                                            <th style="width: 25%; min-width: 180px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($social_links as $social): ?>
                                            <tr>
                                                <td style="word-break: break-word;"><strong><?php echo htmlspecialchars($social['platform']); ?></strong></td>
                                                <td style="word-break: break-all; max-width: 400px;"><a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" style="color: var(--accent-blue);"><?php echo htmlspecialchars($social['url']); ?></a></td>
                                                <td><i class="<?php echo htmlspecialchars($social['icon_class']); ?>"></i></td>
                                                <td style="white-space: nowrap;">
                                                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: nowrap;">
                                                        <a href="?edit_social=<?php echo $social['id']; ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.9rem; white-space: nowrap;">
                                                            <i class="fa-solid fa-edit"></i> Edit
                                                        </a>
                                                        <form method="POST" style="display: inline; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this social link?');">
                                                            <input type="hidden" name="delete_social_id" value="<?php echo $social['id']; ?>">
                                                            <button type="submit" name="delete_social" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.9rem; white-space: nowrap;">
                                                                <i class="fa-solid fa-trash"></i> Delete
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <script src="admin_script.js"></script>
</body>
</html>

