-- Portfolio Admin Panel Database Schema

CREATE DATABASE IF NOT EXISTS nacario_portfolio;

USE nacario_portfolio;

-- Admin users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    password_changed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (username: admin, password: admin123)
-- Note: password_changed is FALSE by default, requiring password change on first login
INSERT INTO admin_users (username, password, password_changed) VALUES 
('admin', 'admin123', FALSE)
ON DUPLICATE KEY UPDATE username=username;

-- Home section content
CREATE TABLE IF NOT EXISTS home_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL DEFAULT '',
    typewriter_text TEXT,
    description TEXT,
    cv_file VARCHAR(500) NULL,
    image VARCHAR(500) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- About section content
CREATE TABLE IF NOT EXISTS about_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    description TEXT,
    image VARCHAR(255) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Social links table
CREATE TABLE IF NOT EXISTS social_links (
    id INT AUTO_INCREMENT PRIMARY KEY,
    platform VARCHAR(50) NOT NULL,
    url VARCHAR(255) NOT NULL,
    icon_class VARCHAR(100) NOT NULL,
    display_order INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Skills section content
CREATE TABLE IF NOT EXISTS skills_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    skill_type ENUM('hard', 'soft', 'tool') NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    skill_percent INT DEFAULT 0,
    tool_icon VARCHAR(100),
    display_order INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Projects section content
CREATE TABLE IF NOT EXISTS projects_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    preview_url VARCHAR(255),
    live_url VARCHAR(255),
    display_order INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Education section content
CREATE TABLE IF NOT EXISTS education_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    year_range VARCHAR(50) NOT NULL,
    course VARCHAR(200) NOT NULL,
    school VARCHAR(200) NOT NULL,
    address VARCHAR(200),
    display_order INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Contact section content
CREATE TABLE IF NOT EXISTS contact_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100),
    phone VARCHAR(50),
    location VARCHAR(200),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default content matching current portfolio

INSERT INTO home_content (name, typewriter_text, description) VALUES 
('Laarni Nacario', 'Developer,UI/UX Designer,Leader', 'Welcome to my portfolio website! Here, you''ll discover my projects, skills, and creative journey as an IT student specializing in design and development. Feel free to explore my work and see how I bring ideas to life through technology and creativity.')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO about_content (description) VALUES 
('Hi! I''m Laarni Nacario, a student pursuing a Bachelor of Science in Information Technology. I''m just starting my journey in web development and cybersecurity, learning how to build websites and understand how to keep them secure. Although I''m still at the beginning, I''m eager to keep learning, gain hands-on experience, and build a strong future in the tech industry.')
ON DUPLICATE KEY UPDATE description=description;

INSERT INTO social_links (platform, url, icon_class, display_order) VALUES
('Instagram', 'https://www.instagram.com/ziiielzn._/', 'fa-brands fa-square-instagram', 1),
('Facebook', 'https://www.facebook.com/ziiielzn', 'fa-brands fa-facebook', 2),
('LinkedIn', 'https://www.linkedin.com/in/laarni-it/', 'fa-brands fa-linkedin', 3),
('GitHub', 'https://github.com/ziiielzn', 'fa-brands fa-github', 4)
ON DUPLICATE KEY UPDATE platform=platform;

INSERT INTO skills_content (skill_type, skill_name, skill_percent, tool_icon, display_order) VALUES
('hard', 'UI/UX Design', 50, NULL, 1),
('hard', 'Networking', 50, NULL, 2),
('hard', 'Technical Writing Skills', 50, NULL, 3),
('soft', 'Communication', 90, NULL, 1),
('soft', 'Teamwork', 90, NULL, 2),
('soft', 'Conflict Resolution', 90, NULL, 3),
('soft', 'Work Ethic', 90, NULL, 4),
('tool', 'GitLab', 0, 'devicon-gitlab-plain', 1),
('tool', 'GitHub', 0, 'devicon-github-original', 2),
('tool', 'Figma', 0, 'devicon-figma-plain', 3),
('tool', 'VS Code', 0, 'devicon-vscode-plain', 4),
('tool', 'Expo Go', 0, 'devicon-expo-plain', 5)
ON DUPLICATE KEY UPDATE skill_name=skill_name;

INSERT INTO projects_content (title, description, image_url, preview_url, live_url, display_order) VALUES
('CSPC Campus Guide', 'This app serves as a campus guide for new students. It shows all buildings with pictures and Google Map links, and includes CSPC (Camarines Sur Polytechnic College) contact details. Pure UI/UX, no backend.', 'campus.png', 'main.png', 'https://snack.expo.dev/@laanacario/cspc_campusguide', 1),
('Visita Bicolandia', 'Visita Bicolandia is a travel blog that showcases the beauty and attractions of the Bicol Region in the Philippines. It highlights popular destinations, cultural experiences, and travel tips for exploring provinces like Albay, Camarines Sur, and Sorsogon.', 'bicolandia.png', 'main.png', 'https://visitabicolandiablog.wordpress.com/', 2),
('Cybertips', 'CyberTips Learning Hub is an interactive platform that teaches users essential cybersecurity concepts with engaging lessons and a built-in progress tracker. Note: The website is not hosted; the link redirects to its GitHub repository for source files and project details.', 'cybertips.png', 'main.png', 'https://github.com/ziiielzn/Cybertips', 3),
('Nabua Express', 'Nabua Express is a wireframe prototype of a navigation app that allows users to pinpoint destinations and view possible routes, transportation options, fares, and estimated travel times.', 'nabua.png', 'main.png', 'https://www.figma.com/proto/aHPiaGZ5I95SczY8jhvevT/Transportation-App?node-id=2-33&t=xppSj7hC60oK38YK-1&scaling=min-zoom&content-scaling=fixed&page-id=0%3A1', 4)
ON DUPLICATE KEY UPDATE title=title;

INSERT INTO education_content (year_range, course, school, address, display_order) VALUES
('2010 – 2017', 'Elementary', 'Sto.Nino Elementary School', 'Iriga City, Camarines Sur', 1),
('2017 – 2021', 'Junior High School', 'Sto.Nino National High School', 'Iriga City, Camarines Sur', 2),
('2021 – 2023', 'Senior High School', 'AMA Computer Learning Center', 'Iriga City, Camarines Sur', 3),
('2023 – Present', 'College', 'Camarines Sur Polytechnic College', 'Nabua, Camarines Sur', 4)
ON DUPLICATE KEY UPDATE year_range=year_range;

INSERT INTO contact_content (email, phone, location) VALUES
('laarniznacario97@example.com', '+63 9123 456 7890', 'Iriga City, Camarines Sur')
ON DUPLICATE KEY UPDATE email=email;

-- Feedback/Reviews table
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
