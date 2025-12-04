<?php
require_once 'config.php';
requireLogin();
checkPasswordChange();

$error = '';
$success = '';

// Create uploads directories if they don't exist
$uploads_cv_dir = __DIR__ . '/uploads/cv';
$uploads_images_dir = __DIR__ . '/uploads/images';
if (!file_exists($uploads_cv_dir)) {
    @mkdir($uploads_cv_dir, 0777, true);
}
if (!file_exists($uploads_images_dir)) {
    @mkdir($uploads_images_dir, 0777, true);
}
@chmod($uploads_cv_dir, 0777);
@chmod($uploads_images_dir, 0777);

// Ensure database table has all required columns
$conn->query("CREATE TABLE IF NOT EXISTS home_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL DEFAULT '',
    typewriter_text TEXT,
    description TEXT,
    cv_file VARCHAR(500) NULL,
    image VARCHAR(500) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Check and add missing columns
$columns = $conn->query("SHOW COLUMNS FROM home_content")->fetch_all(MYSQLI_ASSOC);
$column_names = array_column($columns, 'Field');

if (!in_array('cv_file', $column_names)) {
    $conn->query("ALTER TABLE home_content ADD COLUMN cv_file VARCHAR(500) NULL AFTER description");
}
if (!in_array('image', $column_names)) {
    $conn->query("ALTER TABLE home_content ADD COLUMN image VARCHAR(500) NULL AFTER cv_file");
}
if (!in_array('logo_text', $column_names)) {
    $conn->query("ALTER TABLE home_content ADD COLUMN logo_text VARCHAR(100) NULL DEFAULT 'L. Nacario' AFTER image");
}

// Get current home content
$home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
if (!$home) {
    $conn->query("INSERT INTO home_content (name, typewriter_text, description, cv_file, image) VALUES ('', '', '', NULL, NULL)");
    $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
}


// Handle CV deletion
if (isset($_POST['delete_cv'])) {
    if (!empty($home['cv_file']) && file_exists(__DIR__ . '/' . $home['cv_file'])) {
        @unlink(__DIR__ . '/' . $home['cv_file']);
    }
    $stmt = $conn->prepare("UPDATE home_content SET cv_file = NULL WHERE id = ?");
    $stmt->bind_param("i", $home['id']);
    if ($stmt->execute()) {
        $success = 'CV deleted successfully. Default CV will be used if available.';
        $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
    } else {
        $error = 'Failed to delete CV';
    }
    $stmt->close();
}

// Handle setting default CV
if (isset($_POST['use_default_cv'])) {
    if (defined('DEFAULT_CV_PATH') && file_exists(__DIR__ . '/' . DEFAULT_CV_PATH)) {
        // Set the default CV path in database
        $default_cv_path = DEFAULT_CV_PATH; // Assign constant to variable for bind_param
        $stmt = $conn->prepare("UPDATE home_content SET cv_file = ? WHERE id = ?");
        $stmt->bind_param("si", $default_cv_path, $home['id']);
        if ($stmt->execute()) {
            $success = 'Default CV is now active';
            $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
        } else {
            $error = 'Failed to set default CV: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = 'Default CV file not found. Please upload a CV file or place default_cv.pdf in uploads/cv/ directory.';
    }
}

// Handle image deletion
if (isset($_POST['delete_image'])) {
    if (!empty($home['image']) && file_exists(__DIR__ . '/' . $home['image'])) {
        @unlink(__DIR__ . '/' . $home['image']);
    }
    $stmt = $conn->prepare("UPDATE home_content SET image = NULL WHERE id = ?");
    $stmt->bind_param("i", $home['id']);
    if ($stmt->execute()) {
        $success = 'Image deleted successfully';
        $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
    } else {
        $error = 'Failed to delete image';
    }
    $stmt->close();
}

// Handle CV upload (separate form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_cv'])) {
    if (isset($_FILES['cv_file']) && !empty($_FILES['cv_file']['name'])) {
        $file = $_FILES['cv_file'];
        
        if ($file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']) && $file['size'] > 0) {
            $allowed_extensions = ['pdf', 'doc', 'docx'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_extensions)) {
                // Delete old CV if exists
                if (!empty($home['cv_file']) && file_exists(__DIR__ . '/' . $home['cv_file'])) {
                    @unlink(__DIR__ . '/' . $home['cv_file']);
                }
                
                // Ensure directory exists
                if (!is_dir($uploads_cv_dir)) {
                    @mkdir($uploads_cv_dir, 0777, true);
                    @chmod($uploads_cv_dir, 0777);
                }
                
                $new_filename = 'cv_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = $uploads_cv_dir . '/' . $new_filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    if (file_exists($upload_path) && filesize($upload_path) > 0) {
                        $cv_file = 'uploads/cv/' . $new_filename;
                        
                        // Ensure home record exists
                        if (empty($home['id'])) {
                            $conn->query("INSERT INTO home_content (cv_file) VALUES ('')");
                            $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
                        }
                        
                        // Update only CV file
                        $stmt = $conn->prepare("UPDATE home_content SET cv_file = ? WHERE id = ?");
                        $stmt->bind_param("si", $cv_file, $home['id']);
                        if ($stmt->execute()) {
                            $success = 'CV uploaded successfully';
                            $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
                        } else {
                            $error = 'Failed to update CV: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            } else {
                $error = 'Invalid file format. Please upload PDF, DOC, or DOCX files only.';
            }
        } else {
            $error = 'File upload failed. Please try again.';
        }
    } else {
        $error = 'Please select a CV file to upload.';
    }
}

// Handle image upload (separate form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_image'])) {
    if (isset($_FILES['home_image']) && !empty($_FILES['home_image']['name'])) {
        $file = $_FILES['home_image'];
        
        if ($file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']) && $file['size'] > 0) {
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (in_array($file_extension, $allowed_extensions)) {
                // Delete old image if exists
                if (!empty($home['image']) && file_exists(__DIR__ . '/' . $home['image'])) {
                    @unlink(__DIR__ . '/' . $home['image']);
                }
                
                // Ensure directory exists
                if (!is_dir($uploads_images_dir)) {
                    @mkdir($uploads_images_dir, 0777, true);
                    @chmod($uploads_images_dir, 0777);
                }
                
                $new_filename = 'home_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = $uploads_images_dir . '/' . $new_filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    if (file_exists($upload_path) && filesize($upload_path) > 0) {
                        $image = 'uploads/images/' . $new_filename;
                        
                        // Ensure home record exists
                        if (empty($home['id'])) {
                            $conn->query("INSERT INTO home_content (image) VALUES ('')");
                            $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
                        }
                        
                        // Update only image
                        $stmt = $conn->prepare("UPDATE home_content SET image = ? WHERE id = ?");
                        $stmt->bind_param("si", $image, $home['id']);
                        if ($stmt->execute()) {
                            $success = 'Image uploaded successfully';
                            $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
                        } else {
                            $error = 'Failed to update image: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            } else {
                $error = 'Invalid file format. Please upload JPG, PNG, GIF, or WEBP files only.';
            }
        } else {
            $error = 'File upload failed. Please try again.';
        }
    } else {
        $error = 'Please select an image file to upload.';
    }
}

// Handle text content form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_home'])) {
    $name = trim($_POST['name'] ?? '');
    $typewriter_text = trim($_POST['typewriter_text'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $logo_text = trim($_POST['logo_text'] ?? '');
    
    // Ensure logo_text has a default value if empty
    if (empty($logo_text)) {
        $logo_text = 'L. Nacario';
    }
    
    // Ensure home record exists
    if (empty($home['id'])) {
        $conn->query("INSERT INTO home_content (name, typewriter_text, description, logo_text) VALUES ('', '', '', 'L. Nacario')");
        $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
    }
    
    // Update text fields including logo_text
    $stmt = $conn->prepare("UPDATE home_content SET name = ?, typewriter_text = ?, description = ?, logo_text = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("ssssi", $name, $typewriter_text, $description, $logo_text, $home['id']);
        if ($stmt->execute()) {
            $success = 'Home section updated successfully';
            $home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
        } else {
            $error = 'Failed to update home section: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = 'Database error: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Home - Admin</title>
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
                        <a href="admin_home.php" class="sidebar-card active">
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
                        <h1>Manage Home Section</h1>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <!-- Text Content Form -->
                    <div class="form-container" style="margin-bottom: 30px;">
                        <h2 style="margin-bottom: 20px; color: var(--text-primary);">Home Content (Text)</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="update_home" value="1">
                            
                            <div class="form-group">
                                <label><i class="fa-solid fa-user"></i> Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($home['name'] ?? ''); ?>" placeholder="e.g., Laarni Nacario" required>
                            </div>

                            <div class="form-group">
                                <label><i class="fa-solid fa-keyboard"></i> Typewriter Text</label>
                                <input type="text" name="typewriter_text" value="<?php echo htmlspecialchars($home['typewriter_text'] ?? ''); ?>" placeholder="e.g., Developer,UI/UX Designer,Leader">
                                <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Comma-separated list of roles/titles</small>
                            </div>

                            <div class="form-group">
                                <label><i class="fa-solid fa-align-left"></i> Description</label>
                                <textarea name="description" rows="6" placeholder="Welcome message..."><?php echo htmlspecialchars($home['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label><i class="fa-solid fa-tag"></i> Logo Text</label>
                                <input type="text" name="logo_text" value="<?php echo htmlspecialchars($home['logo_text'] ?? 'L. Nacario'); ?>" placeholder="e.g., L. Nacario">
                                <small style="color: var(--text-secondary); margin-top: 4px; display: block;">This text appears in the navigation bar logo</small>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-save"></i> Save Text Changes
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- CV Upload Form (Separate) -->
                    <div class="form-container" style="margin-bottom: 30px;">
                        <h2 style="margin-bottom: 20px; color: var(--text-primary);">CV File Management</h2>
                        
                        <?php 
                        // Check if default CV exists
                        $default_cv_exists = defined('DEFAULT_CV_PATH') && file_exists(__DIR__ . '/' . DEFAULT_CV_PATH);
                        $is_using_default = !empty($home['cv_file']) && $home['cv_file'] === DEFAULT_CV_PATH;
                        $has_custom_cv = !empty($home['cv_file']) && !$is_using_default && file_exists(__DIR__ . '/' . $home['cv_file']);
                        ?>
                        
                        <!-- Default CV Information -->
                        <?php if ($default_cv_exists): ?>
                            <div style="margin-bottom: 20px; padding: 15px; background: rgba(88, 166, 255, 0.1); border: 1px solid rgba(88, 166, 255, 0.3); border-radius: 8px;">
                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 15px; flex-wrap: wrap;">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <i class="fa-solid fa-file-circle-info" style="color: var(--accent-blue); font-size: 1.5rem;"></i>
                                        <div>
                                            <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 5px;">Default CV Available</div>
                                            <div style="color: var(--text-secondary); font-size: 0.9rem;"><?php echo htmlspecialchars(basename(DEFAULT_CV_PATH)); ?></div>
                                            <?php if ($default_cv_exists): ?>
                                                <a href="<?php echo htmlspecialchars(DEFAULT_CV_PATH); ?>" target="_blank" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem; margin-top: 5px; display: inline-block;">
                                                    <i class="fa-solid fa-eye"></i> Preview Default CV
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if (!$is_using_default): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="use_default_cv" value="1">
                                            <button type="submit" class="btn" style="background: var(--accent-blue); color: white; padding: 8px 16px;">
                                                <i class="fa-solid fa-check"></i> Use Default CV
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="padding: 6px 12px; background: rgba(63, 185, 80, 0.2); color: var(--success); border-radius: 6px; font-size: 0.85rem; font-weight: 600;">
                                            <i class="fa-solid fa-check-circle"></i> Currently Active
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div style="margin-bottom: 20px; padding: 15px; background: rgba(255, 193, 7, 0.1); border: 1px solid rgba(255, 193, 7, 0.3); border-radius: 8px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fa-solid fa-triangle-exclamation" style="color: #ffc107; font-size: 1.2rem;"></i>
                                    <div>
                                        <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 3px;">Default CV Not Found</div>
                                        <div style="color: var(--text-secondary); font-size: 0.85rem;">Place a file named "default_cv.pdf" in the uploads/cv/ directory to enable default CV feature.</div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="upload_cv" value="1">
                            
                            <div class="form-group">
                                <label><i class="fa-solid fa-file-pdf"></i> Custom CV File</label>
                                <?php if ($has_custom_cv): ?>
                                    <div style="margin-bottom: 15px; padding: 15px; background: rgba(63, 185, 80, 0.1); border: 1px solid rgba(63, 185, 80, 0.3); border-radius: 8px;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 15px; flex-wrap: wrap;">
                                            <div style="display: flex; align-items: center; gap: 15px;">
                                                <i class="fa-solid fa-file-pdf" style="color: var(--success); font-size: 2rem;"></i>
                                                <div>
                                                    <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 5px;">Custom CV Active</div>
                                                    <div style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 8px;"><?php echo htmlspecialchars(basename($home['cv_file'])); ?></div>
                                                    <a href="<?php echo htmlspecialchars($home['cv_file']); ?>" target="_blank" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-download"></i> Download CV
                                                    </a>
                                                </div>
                                            </div>
                                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete the custom CV? The default CV will be used if available.');">
                                                <input type="hidden" name="delete_cv" value="1">
                                                <button type="submit" class="btn btn-danger" style="padding: 8px 16px;">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Upload a new file to replace the current custom CV</small>
                                <?php elseif ($is_using_default): ?>
                                    <div style="margin-bottom: 15px; padding: 12px; background: rgba(88, 166, 255, 0.1); border: 1px solid rgba(88, 166, 255, 0.3); border-radius: 8px;">
                                        <div style="color: var(--text-secondary); font-size: 0.9rem;">
                                            <i class="fa-solid fa-info-circle"></i> Currently using default CV. Upload a file to use a custom CV instead.
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">No custom CV uploaded. <?php echo $default_cv_exists ? 'Default CV is being used.' : 'Upload a CV file or use the default CV if available.'; ?></small>
                                <?php endif; ?>
                                <input type="file" name="cv_file" accept=".pdf,.doc,.docx" style="margin-top: 8px; padding: 10px; border: 2px solid var(--card-border); border-radius: 8px; background: rgba(255, 255, 255, 0.05); color: var(--text-primary); width: 100%;">
                                <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Accepted formats: PDF, DOC, DOCX. Uploading a custom CV will override the default CV.</small>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-upload"></i> Upload Custom CV
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Image Upload Form (Separate) -->
                    <div class="form-container">
                        <h2 style="margin-bottom: 20px; color: var(--text-primary);">Home Image Management</h2>
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="upload_image" value="1">
                            
                            <div class="form-group">
                                <label><i class="fa-solid fa-image"></i> Home Image</label>
                                <?php if (!empty($home['image'])): ?>
                                    <div style="margin-bottom: 15px; padding: 15px; background: rgba(88, 166, 255, 0.1); border: 1px solid rgba(88, 166, 255, 0.3); border-radius: 8px;">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 15px;">
                                            <div style="display: flex; align-items: center; gap: 15px;">
                                                <img src="<?php echo htmlspecialchars($home['image']); ?>" alt="Current home image" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 2px solid var(--card-border);">
                                                <div>
                                                    <div style="font-weight: 600; color: var(--text-primary); margin-bottom: 5px;">Current Image</div>
                                                    <div style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 8px;"><?php echo htmlspecialchars(basename($home['image'])); ?></div>
                                                    <a href="<?php echo htmlspecialchars($home['image']); ?>" target="_blank" style="color: var(--accent-blue); text-decoration: none; font-size: 0.9rem;">
                                                        <i class="fa-solid fa-eye"></i> View Image
                                                    </a>
                                                </div>
                                            </div>
                                            <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this image?');">
                                                <input type="hidden" name="delete_image" value="1">
                                                <button type="submit" class="btn btn-danger" style="padding: 8px 16px;">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Upload a new image to replace the current one</small>
                                <?php else: ?>
                                    <small style="color: var(--text-secondary); margin-top: 4px; display: block;">No image uploaded yet (using default: main1.png)</small>
                                <?php endif; ?>
                                <input type="file" name="home_image" accept="image/*" style="margin-top: 8px; padding: 10px; border: 2px solid var(--card-border); border-radius: 8px; background: rgba(255, 255, 255, 0.05); color: var(--text-primary); width: 100%;">
                                <small style="color: var(--text-secondary); margin-top: 4px; display: block;">Accepted formats: JPG, PNG, GIF, WEBP</small>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa-solid fa-upload"></i> Upload Image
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
