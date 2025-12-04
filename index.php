<?php
require_once 'config.php';

// Feedback form handler - POST-REDIRECT-GET pattern to prevent resubmission
$feedbackStatus = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['feedback_form'])) {
    $name = trim($_POST['name'] ?? '');
    $rating = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($name && $rating >= 1 && $rating <= 5 && $comment) {
        $stmt = $conn->prepare("INSERT INTO feedback (name, rating, comment, status) VALUES (?, ?, ?, 'approved')");
        $stmt->bind_param("sis", $name, $rating, $comment);
        if ($stmt->execute()) {
            $stmt->close();
            // Redirect to prevent form resubmission on refresh
            header('Location: ' . $_SERVER['PHP_SELF'] . '?feedback=success#contact');
            exit;
        } else {
            $feedbackStatus = 'error';
        }
        $stmt->close();
    } else {
        $feedbackStatus = 'invalid';
    }
}

// Check for success message from GET parameter
if (isset($_GET['feedback']) && $_GET['feedback'] === 'success') {
    $feedbackStatus = 'success';
}

// Fetch approved feedback
$feedbacks = $conn->query("SELECT * FROM feedback WHERE status = 'approved' ORDER BY created_at DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);

// Fetch data from database
$home = $conn->query("SELECT * FROM home_content LIMIT 1")->fetch_assoc();
$about = $conn->query("SELECT * FROM about_content LIMIT 1")->fetch_assoc();
$skills = $conn->query("SELECT * FROM skills_content ORDER BY skill_type, display_order ASC")->fetch_all(MYSQLI_ASSOC);
$projects = $conn->query("SELECT * FROM projects_content ORDER BY display_order ASC")->fetch_all(MYSQLI_ASSOC);
$education = $conn->query("SELECT * FROM education_content ORDER BY display_order ASC")->fetch_all(MYSQLI_ASSOC);
$contact = $conn->query("SELECT * FROM contact_content LIMIT 1")->fetch_assoc();
// Fetch social links
$social_links = [];
$social_result = $conn->query("SELECT * FROM social_links ORDER BY display_order ASC, id ASC");
if ($social_result) {
    $social_links = $social_result->fetch_all(MYSQLI_ASSOC);
}

// Parse typewriter text
$typewriterWords = [];
if (!empty($home['typewriter_text'])) {
    $typewriterWords = array_map('trim', explode(',', $home['typewriter_text']));
}

// Organize skills by type
$hardSkills = array_filter($skills, fn($s) => $s['skill_type'] === 'hard');
$softSkills = array_filter($skills, fn($s) => $s['skill_type'] === 'soft');
$tools = array_filter($skills, fn($s) => $s['skill_type'] === 'tool');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
    <title>Laarni Portfolio</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/devicons/devicon@latest/devicon.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
</head>
<body>
    <nav>
        <div class="nav-container">
            <div class="logo" data-aos="zoom-in" data-aos-duration="1000">
                <span><?php echo htmlspecialchars($home['logo_text'] ?? 'L. Nacario'); ?></span>
            </div>
            <div class="links">
                <div class="link" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="100"><a href="#home">Home</a></div>
                <div class="link" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="200"><a href="#about">About</a></div>
                <div class="link" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="300"><a href="#skills">Skills</a></div>
                <div class="link" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="400"><a href="#projects">Projects</a></div>
                <div class="link" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="400"><a href="#education">Educational Background</a></div>
                <div class="link" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="500"><a href="#feedback">Feedback</a></div>
                <div class="link contact-btn" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="600"><a href="#contact">Contact Us</a></div>
                <div class="link admin-btn" data-aos="fade-up" data-aos-duration="1000" data-aos-delay="600"><a href="admin_logout.php?redirect=login"><i class="fa-solid fa-shield-halved"></i> Admin</a></div>
            </div>
            <i class="fa-solid fa-bars hamburg" onclick="hamburg()"></i>
        </div>
        <div class="dropdown">
            <div class="links">
                <a href="#home">Home</a>
                <a href="#about">About Me</a>
                <a href="#skills">Skills</a>
                <a href="#projects">Projects</a>
                <a href="#education">Educational Background</a>
                <a href="#feedback">Feedback</a>
                <a href="#contact">Contact Us</a>
                <a href="admin_login.php">Admin</a>
                <i class="fa-solid fa-xmark cancel" onclick="cancel()"></i>
            </div>
        </div>
    </nav>
        <section id="home">
            <div class="main-container">
                <div class="image" data-aos="zoom-in-right" data-aos-duration="2500">
                    <img src="<?php echo !empty($home['image']) ? htmlspecialchars($home['image']) : 'main1.png'; ?>" alt="">
                </div>
                <div class="content">
                    <h1 data-aos="fade-left" data-aos-duration="1000" data-aos-delay="800"><?php echo htmlspecialchars($home['name'] ?? 'Laarni Nacario'); ?> <span>| Student</span></h1>
                    <?php if (!empty($typewriterWords)): ?>
                        <div class="typewriter" data-aos="flip-up" data-aos-duration="1000" data-aos-delay="900" id="tw"></div>
                    <?php endif; ?>
                    <p data-aos="flip-up" data-aos-duration="1000" data-aos-delay="1000"><?php echo htmlspecialchars($home['description'] ?? 'Welcome to my portfolio website!'); ?></p>
                    <div class="btn-group" data-aos="zoom-out-left" data-aos-duration="1000" data-aos-delay="1200">
                        <?php 
                        // Use custom CV if available, otherwise use default CV
                        $cv_file = null;
                        if (!empty($home['cv_file']) && file_exists($home['cv_file'])) {
                            $cv_file = $home['cv_file'];
                        } elseif (defined('DEFAULT_CV_PATH') && file_exists(DEFAULT_CV_PATH)) {
                            $cv_file = DEFAULT_CV_PATH;
                        }
                        ?>
                        <?php if ($cv_file): ?>
                            <a href="<?php echo htmlspecialchars($cv_file); ?>" target="_blank" download style="text-decoration: none; flex: 1; min-width: 140px;">
                                <button style="width: 100%;">Download CV</button>
                            </a>
                        <?php else: ?>
                            <button onclick="alert('CV not available yet. Please contact the administrator.')">Download CV</button>
                        <?php endif; ?>
                        <button class="explore-btn" onclick="document.getElementById('about').scrollIntoView({behavior: 'smooth'})">Explore</button>
                    </div>
                </div>
            </div>
        </section>
        <section id="about">
            <div class="content about-content" data-aos="fade-up" data-aos-duration="1000">
                    <h2>About Me</h2>
                <div class="about-grid">
                    <div class="about-photo" data-aos="zoom-in" data-aos-duration="800" data-aos-delay="100">
                        <img src="<?php echo !empty($about['image']) ? htmlspecialchars($about['image']) : 'peewee.png'; ?>" alt="Portrait of Laarni" />
                    </div>
                    <div class="about-text" data-aos="fade-left" data-aos-duration="800" data-aos-delay="200">
                        <p>
                        <?php echo nl2br(htmlspecialchars($about['description'] ?? 'Hi! I\'m Laarni Nacario, a student pursuing a Bachelor of Science in Information Technology.')); ?>
                        </p>
                        <?php if (!empty($social_links)): ?>
                            <div class="social-links" data-aos="flip-down" data-aos-duration="1000" data-aos-delay="300">
                                <?php foreach ($social_links as $social): ?>
                                    <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" rel="noopener">
                                        <i class="<?php echo htmlspecialchars($social['icon_class']); ?>"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <section id="skills">
            <div class="main-container">
                <div class="content" data-aos="fade-up" data-aos-duration="1000">
                    <h2>Skills</h2>
                    <div class="skills-container">
                        <?php if (!empty($hardSkills)): ?>
                        <div class="skills-group" data-aos="fade-up" data-aos-duration="800" data-aos-delay="0">
                            <h3>Hard Skills</h3>
                            <?php foreach ($hardSkills as $skill): ?>
                            <div class="skill">
                                <span class="skill-label"><?php echo htmlspecialchars($skill['skill_name']); ?></span>
                                <div class="skill-bar"><span class="skill-fill" data-percent="<?php echo $skill['skill_percent']; ?>%"></span></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($softSkills)): ?>
                        <div class="skills-group" data-aos="fade-up" data-aos-duration="800" data-aos-delay="100">
                            <h3>Soft Skills</h3>
                            <?php foreach ($softSkills as $skill): ?>
                            <div class="skill">
                                <span class="skill-label"><?php echo htmlspecialchars($skill['skill_name']); ?></span>
                                <div class="skill-bar"><span class="skill-fill" data-percent="<?php echo $skill['skill_percent']; ?>%"></span></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($tools)): ?>
                        <div class="skills-group tools-group" data-aos="fade-up" data-aos-duration="800" data-aos-delay="200">
                            <h3>Tools</h3>
                            <div class="tools-logos">
                                <?php foreach ($tools as $tool): ?>
                                    <?php if (!empty($tool['tool_icon'])): ?>
                                        <i class="<?php echo htmlspecialchars($tool['tool_icon']); ?> colored" title="<?php echo htmlspecialchars($tool['skill_name']); ?>"></i>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <section id="projects">
            <div class="main-container">
                <div class="content" data-aos="fade-up" data-aos-duration="1000">
                    <h2>Projects</h2>
                    <div class="projects-grid">
                        <?php foreach ($projects as $index => $project): ?>
                        <div class="project-card" data-aos="zoom-in" data-aos-duration="800" data-aos-delay="<?php echo $index * 100; ?>">
                            <div class="project-thumb" data-preview="<?php echo htmlspecialchars($project['preview_url'] ?? 'main.png'); ?>">
                                <img src="<?php echo htmlspecialchars($project['image_url'] ?? 'campus.png'); ?>" alt="<?php echo htmlspecialchars($project['title']); ?> thumbnail">
                                <?php if (!empty($project['live_url'])): ?>
                                <div class="project-overlay">
                                    <a class="btn-link" href="<?php echo htmlspecialchars($project['live_url']); ?>" target="_blank" rel="noopener">Open Live</a>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="project-info">
                                <h3><?php echo htmlspecialchars($project['title']); ?></h3>
                                <p><?php echo htmlspecialchars($project['description']); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <section id="education">
            <div class="main-container">
                <div class="content" data-aos="fade-up" data-aos-duration="1000">
                    <h2>Educational Background</h2>
                    <div class="edu-stack">
                        <?php foreach ($education as $index => $edu): ?>
                        <div class="edu-group" data-aos="fade-up" data-aos-duration="700" data-aos-delay="<?php echo ($index + 1) * 100; ?>">
                            <div class="edu-year"><?php echo htmlspecialchars($edu['year_range']); ?></div>
                            <div class="edu-card">
                                <div class="edu-course"><?php echo htmlspecialchars($edu['course']); ?></div>
                                <div class="edu-school"><?php echo htmlspecialchars($edu['school']); ?></div>
                                <?php if (!empty($edu['address'])): ?>
                                <div class="edu-address"><?php echo htmlspecialchars($edu['address']); ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
        <!-- Lightbox for project previews -->
        <div class="lightbox" id="lightbox">
            <span class="close" id="lightboxClose">✕</span>
            <img id="lightboxImg" src="" alt="Preview">
        </div>
        <section id="contact">
            <div class="main-container">
                <div class="content" data-aos="fade-up" data-aos-duration="1000">
                    <h2>Contact</h2>
                    <div class="contact-grid">
                        <div class="contact-details contact-card" data-aos="fade-right" data-aos-duration="800">
                            <h3>Get in touch</h3>
                            <?php if (!empty($contact['email'])): ?>
                            <p class="contact-item"><i class="fa-solid fa-envelope"></i><span class="label">Email</span><span class="value"><?php echo htmlspecialchars($contact['email']); ?></span></p>
                            <?php endif; ?>
                            <?php if (!empty($contact['phone'])): ?>
                            <p class="contact-item"><i class="fa-solid fa-phone"></i><span class="label">Phone</span><span class="value"><?php echo htmlspecialchars($contact['phone']); ?></span></p>
                            <?php endif; ?>
                            <?php if (!empty($contact['location'])): ?>
                            <p class="contact-item"><i class="fa-solid fa-location-dot"></i><span class="label">Location</span><span class="value"><?php echo htmlspecialchars($contact['location']); ?></span></p>
                            <?php endif; ?>
                            <div class="contact-socials">
                                <a href="https://www.facebook.com/ziiielzn" aria-label="Facebook"><i class="fa-brands fa-facebook"></i></a>
                                <a href="https://www.linkedin.com/in/laarni-it/" aria-label="LinkedIn"><i class="fa-brands fa-linkedin"></i></a>
                                <a href="https://www.instagram.com/ziiielzn._/" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                            </div>
                        </div>
                        <form class="contact-form" method="post" action="#contact">
                            <input type="hidden" name="feedback_form" value="1">
                            <div class="form-row">
                                <input type="text" name="name" placeholder="Your Name" required>
                            </div>
                            <div class="form-row">
                                <label style="display: block; margin-bottom: 8px; color: #000; font-weight: 600;">Rate Your Experience</label>
                                <div class="star-rating">
                                    <input type="radio" id="star5" name="rating" value="5" required>
                                    <label for="star5" class="star"><i class="fa-solid fa-star"></i></label>
                                    <input type="radio" id="star4" name="rating" value="4">
                                    <label for="star4" class="star"><i class="fa-solid fa-star"></i></label>
                                    <input type="radio" id="star3" name="rating" value="3">
                                    <label for="star3" class="star"><i class="fa-solid fa-star"></i></label>
                                    <input type="radio" id="star2" name="rating" value="2">
                                    <label for="star2" class="star"><i class="fa-solid fa-star"></i></label>
                                    <input type="radio" id="star1" name="rating" value="1">
                                    <label for="star1" class="star"><i class="fa-solid fa-star"></i></label>
                                </div>
                            </div>
                            <div class="form-row">
                                <textarea name="comment" rows="5" placeholder="Your Comment" required></textarea>
                            </div>
                            <button type="submit">Submit Feedback</button>
                        </form>
                        <?php if ($feedbackStatus === 'success'): ?>
                            <div class="contact-alert success">Thank you! Your feedback has been submitted.</div>
                        <?php elseif ($feedbackStatus === 'error'): ?>
                            <div class="contact-alert error">Sorry, something went wrong. Please try again later.</div>
                        <?php elseif ($feedbackStatus === 'invalid'): ?>
                            <div class="contact-alert error">Please fill in all fields and select a rating.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
        <section id="feedback">
            <div class="main-container">
                <div class="content" data-aos="fade-up" data-aos-duration="1000">
                    <h2>Talk of the Town</h2>
                    <?php if (empty($feedbacks)): ?>
                        <p style="text-align: center; color: var(--text-secondary);">No feedback yet. Be the first to share your thoughts!</p>
                    <?php else: ?>
                        <div class="feedback-grid">
                            <?php foreach ($feedbacks as $index => $feedback): ?>
                                <div class="feedback-card" data-aos="fade-up" data-aos-duration="600" data-aos-delay="<?php echo $index * 100; ?>">
                                    <div class="feedback-header">
                                        <div class="feedback-name"><?php echo htmlspecialchars($feedback['name']); ?></div>
                                        <div class="feedback-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fa-solid fa-star <?php echo $i <= $feedback['rating'] ? 'active' : ''; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="feedback-comment"><?php echo nl2br(htmlspecialchars($feedback['comment'])); ?></div>
                                    <div class="feedback-date"><?php echo date('M d, Y', strtotime($feedback['created_at'])); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
        <script>
          AOS.init({offset:0});
        </script>
        <style>
            /* Cursor trail dots */
            .trail-dot{ position: fixed; width:10px; height:10px; border-radius:50%; pointer-events:none; z-index:0; background: rgba(255,255,255,0.7); box-shadow: 0 0 10px rgba(88,166,255,0.6); }
            /* Keep nav fixed; only lift sections above trail */
            section, .lightbox { position: relative; z-index: 1; }
        </style>
        <script>
            function hamburg(){
                const navbar = document.querySelector(".dropdown")
                navbar.style.transform = "translateY(0px)"
            }
            function cancel(){
                const navbar = document.querySelector(".dropdown")
                navbar.style.transform = "translateY(-500px)"
            }
        </script>
        <script>
            // Animate skill bars when #skills enters viewport; fallback for older browsers
            function fillSkillBars(){
                document.querySelectorAll('#skills .skill-fill').forEach(el => {
                    const pct = el.getAttribute('data-percent') || '0%';
                    el.style.width = pct;
                });
            }

            const skillsSection = document.querySelector('#skills');
            if('IntersectionObserver' in window && skillsSection){
                const skillObserver = new IntersectionObserver((entries, obs) => {
                    entries.forEach(entry => {
                        if(entry.isIntersecting){
                            fillSkillBars();
                            obs.disconnect();
                        }
                    });
                }, { threshold: 0.3 });
                skillObserver.observe(skillsSection);
            } else {
                // Fallback: fill after load + slight delay
                window.addEventListener('load', () => setTimeout(fillSkillBars, 300));
            }
        </script>
        <script>
            // Close dropdown when a menu link is clicked (mobile)
            document.querySelectorAll('.dropdown .links a').forEach(a => {
                a.addEventListener('click', () => {
                    const navbar = document.querySelector('.dropdown');
                    navbar.style.transform = 'translateY(-500px)';
                });
            });
        </script>
        <script>
            // Scrollspy: highlight active nav link based on visible section
            (function(){
                const sectionIds = ['home','about','skills','projects','education','feedback','contact'];
                const links = Array.from(document.querySelectorAll('nav .links a, .dropdown .links a'));
                const idToLinks = new Map();
                links.forEach(a => {
                    const hash = a.getAttribute('href') || '';
                    if(hash.startsWith('#')){
                        const id = hash.slice(1);
                        if(!idToLinks.has(id)) idToLinks.set(id, []);
                        idToLinks.get(id).push(a);
                    }
                });
                function setActive(id){
                    links.forEach(a => a.classList.remove('active'));
                    (idToLinks.get(id) || []).forEach(a => a.classList.add('active'));
                }
                const observer = new IntersectionObserver((entries) => {
                    // pick the most visible entry
                    let top = null;
                    entries.forEach(e => {
                        if(e.isIntersecting){
                            if(top === null || e.intersectionRatio > top.intersectionRatio){ top = e; }
                        }
                    });
                    if(top && top.target && top.target.id){ setActive(top.target.id); }
                }, { rootMargin: '-20% 0px -70% 0px', threshold: [0.25, 0.5, 0.75] });
                sectionIds.forEach(id => { const el = document.getElementById(id); if(el) observer.observe(el); });
                // Also set active on click
                links.forEach(a => a.addEventListener('click', () => {
                    const hash = a.getAttribute('href') || '';
                    if(hash.startsWith('#')) setActive(hash.slice(1));
                }));
            })();
        </script>
        <script>
            // Simple lightbox for project thumbnails
            (function(){
                const lightbox = document.getElementById('lightbox');
                const img = document.getElementById('lightboxImg');
                const close = document.getElementById('lightboxClose');
                function openLightbox(src){ img.src = src; lightbox.classList.add('open'); }
                function closeLightbox(){ lightbox.classList.remove('open'); img.src = ''; }
                document.querySelectorAll('.project-thumb .btn-preview, .project-thumb img').forEach(el => {
                    el.addEventListener('click', (e) => {
                        const card = e.currentTarget.closest('.project-thumb');
                        const src = card?.getAttribute('data-preview') || card?.querySelector('img')?.src;
                        if(src) openLightbox(src);
                    });
                });
                close.addEventListener('click', closeLightbox);
                lightbox.addEventListener('click', (e) => { if(e.target === lightbox) closeLightbox(); });
                document.addEventListener('keydown', (e) => { if(e.key === 'Escape') closeLightbox(); });
            })();
        </script>
        <script>
            <?php if (!empty($typewriterWords)): ?>
            const words = <?php echo json_encode($typewriterWords); ?>;
            const twEl = document.getElementById("tw");
            if(twEl && words.length > 0){
                let wordIndex = 0;
                let charCount = 0;
                let deleting = false;

                function typeTick(){
                    const current = words[wordIndex];
                    if(!deleting){
                        charCount++;
                        twEl.textContent = current.slice(0, charCount);
                        if(charCount === current.length){
                            setTimeout(()=>{ deleting = true; }, 800);
                        }
                    } else {
                        charCount--;
                        twEl.textContent = current.slice(0, charCount);
                        if(charCount === 0){
                            deleting = false;
                            wordIndex = (wordIndex + 1) % words.length;
                        }
                    }
                    const delay = deleting ? 60 : 100;
                    setTimeout(typeTick, delay);
                }
                typeTick();
            }
            <?php endif; ?>
        </script>
        <script>
            // Cursor trail (non-glow spotlight replacement)
            (function(){
                const maxDots = 12; // short trail
                const dots = [];
                function createDot(){
                    const d = document.createElement('div');
                    d.className = 'trail-dot';
                    document.body.appendChild(d);
                    return d;
                }
                for(let i=0;i<maxDots;i++){ dots.push(createDot()); }
                let mouseX = 0, mouseY = 0; let raf = null;
                const positions = Array.from({length:maxDots}, () => ({x:0,y:0}));
                function animate(){
                    positions[0].x += (mouseX - positions[0].x) * 0.25;
                    positions[0].y += (mouseY - positions[0].y) * 0.25;
                    for(let i=1;i<maxDots;i++){
                        positions[i].x += (positions[i-1].x - positions[i].x) * 0.25;
                        positions[i].y += (positions[i-1].y - positions[i].y) * 0.25;
                    }
                    dots.forEach((d,i) => {
                        const p = positions[i];
                        d.style.transform = `translate(${p.x-5}px, ${p.y-5}px)`;
                        d.style.opacity = String(1 - i/maxDots);
                    });
                    raf = requestAnimationFrame(animate);
                }
                window.addEventListener('mousemove', e => { mouseX = e.clientX; mouseY = e.clientY; if(!raf) raf = requestAnimationFrame(animate); });
                window.addEventListener('mouseleave', () => { cancelAnimationFrame(raf); raf = null; dots.forEach(d => d.style.opacity = '0'); });
            })();
        </script>
    <footer>
        <div class="footer-content">
            <p>&copy; Laarni Nacario. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>