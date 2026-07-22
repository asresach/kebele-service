<?php
session_start();

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'am'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';
include 'lang.php';
if (!isset($translations[$lang])) {
    $lang = 'en';
}

$defaultTranslations = $translations['en'] ?? [];
foreach ($defaultTranslations as $key => $value) {
    if (!isset($translations[$lang][$key])) {
        $translations[$lang][$key] = $value;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'am' ? 'am' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($translations[$lang]['title'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <div class="logo">
        <h2><?php echo htmlspecialchars($translations[$lang]['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>

    <nav>
        <ul class="nav-links">
            <li><a href="index.php"><?php echo htmlspecialchars($translations[$lang]['home'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="apply.php"><?php echo htmlspecialchars($translations[$lang]['apply'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="renew.php"><?php echo htmlspecialchars($translations[$lang]['renew'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="vital_events.php"><?php echo htmlspecialchars($translations[$lang]['vital'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="track.php"><?php echo htmlspecialchars($translations[$lang]['track'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php if (isset($_SESSION['user'])): ?>
                <li><a href="logout.php"><?php echo htmlspecialchars($translations[$lang]['logout'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php else: ?>
                <li><a href="about.php"><?php echo htmlspecialchars($translations[$lang]['about'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="contact.php"><?php echo htmlspecialchars($translations[$lang]['contact'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="login.php"><?php echo htmlspecialchars($translations[$lang]['login'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="register.php"><?php echo htmlspecialchars($translations[$lang]['register'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="admin/login.php"><?php echo htmlspecialchars($translations[$lang]['admin'], ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-extra">
            <div class="search-box">
                <input type="text" placeholder="<?php echo htmlspecialchars($translations[$lang]['search'], ENT_QUOTES, 'UTF-8'); ?>">
                <button class="search-btn"><?php echo htmlspecialchars($translations[$lang]['search'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
            <div class="nav-actions">
                <div class="language-switch">
                    <a href="?lang=en">English</a> |
                    <a href="?lang=am">አማርኛ</a>
                </div>
                <button class="mode-toggle" id="mode-toggle">🌙 <?php echo htmlspecialchars($translations[$lang]['dark'], ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </nav>
</header>

<section class="announcement maintenance">
    <div class="announcement-content">
        <p><?php echo htmlspecialchars($translations[$lang]['maintenance_notice'], ENT_QUOTES, 'UTF-8'); ?></p>
        <h2><?php echo htmlspecialchars($translations[$lang]['maintenance_text'], ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>
</section>

<section class="hero">
    <div class="hero-content">
        <div class="hero-copy">
            <p class="eyebrow"><?php echo htmlspecialchars($translations[$lang]['welcome'], ENT_QUOTES, 'UTF-8'); ?></p>
            <h1><?php echo htmlspecialchars($translations[$lang]['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo htmlspecialchars($translations[$lang]['description'], ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="hero-actions">
                <a href="apply.php" class="btn"><?php echo htmlspecialchars($translations[$lang]['apply_now'], ENT_QUOTES, 'UTF-8'); ?></a>
                <a href="track.php" class="btn btn-secondary"><?php echo htmlspecialchars($translations[$lang]['track_application'], ENT_QUOTES, 'UTF-8'); ?></a>
                <a href="login.php" class="btn btn-success"><?php echo htmlspecialchars($translations[$lang]['login'], ENT_QUOTES, 'UTF-8'); ?></a>
                <a href="admin/login.php" class="btn btn-danger"><?php echo htmlspecialchars($translations[$lang]['admin'], ENT_QUOTES, 'UTF-8'); ?></a>
            </div>
        </div>
        <div class="hero-visual">
            <img src="images/hero-id-card.png" alt="Government ID Card Service">
        </div>
    </div>
</section>

<section class="stats">
    <div class="stat-card">
        <h3><span class="stat-number" data-target="50000">0</span>+</h3>
        <p><?php echo htmlspecialchars($translations[$lang]['applications'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="stat-card">
        <h3><span class="stat-number" data-target="10000">0</span>+</h3>
        <p><?php echo htmlspecialchars($translations[$lang]['renewals'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="stat-card">
        <h3><span class="stat-number" data-target="5000">0</span>+</h3>
        <p><?php echo htmlspecialchars($translations[$lang]['birth'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="stat-card">
        <h3><span class="stat-number" data-target="99">0</span>%</h3>
        <p><?php echo htmlspecialchars($translations[$lang]['availability'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
</section>

<section class="services">
    <h2><?php echo htmlspecialchars($translations[$lang]['services'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="service-box">
        <div class="card">
            <h3><?php echo htmlspecialchars($translations[$lang]['new_id'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['new_id_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($translations[$lang]['renew_id'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['renew_id_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($translations[$lang]['birth_reg'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['birth_reg'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($translations[$lang]['marriage'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['marriage'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($translations[$lang]['divorce'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['divorce'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($translations[$lang]['death'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['death'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<section class="why-choose">
    <h2><?php echo htmlspecialchars($translations[$lang]['why'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="choose-grid">
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($translations[$lang]['secure'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($translations[$lang]['fast'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($translations[$lang]['online'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($translations[$lang]['available'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p>Easy Application</p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p>Reliable Records</p>
        </div>
    </div>
</section>

<section class="about">
    <h2><?php echo htmlspecialchars($translations[$lang]['about'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>
        The Online ID Card Application, Renewal, and Vital Events Registration
        System is a web-based platform designed to provide fast, secure, and
        convenient public services. Citizens can apply for a new ID card,
        renew an existing ID card, and register vital events such as birth,
        marriage, divorce, and death online without visiting government offices.
    </p>
    <div class="about-container">
        <div class="about-box">
            <h3>Our Mission</h3>
            <p>
                To provide efficient, transparent, and accessible digital
                government services for all citizens.
            </p>
        </div>
        <div class="about-box">
            <h3>Our Vision</h3>
            <p>
                To build a modern and reliable online civil registration
                and identification system.
            </p>
        </div>
        <div class="about-box">
            <h3>Our Goal</h3>
            <p>
                To reduce paperwork, save citizens' time, and improve
                service delivery through technology.
            </p>
        </div>
    </div>
</section>

<section class="downloads">
    <h2><?php echo htmlspecialchars($translations[$lang]['download_forms'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="download-list">
        <a class="download-item" href="downloads/application_guide.pdf" download>■ Application Guide (PDF)</a>
        <a class="download-item" href="downloads/user_manual.pdf" download>■ User Manual</a>
        <a class="download-item" href="downloads/requirements.pdf" download>■ Requirements</a>
    </div>
</section>

<section class="testimonials">
    <h2><?php echo htmlspecialchars($translations[$lang]['testimonials'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="testimonial-card">
        <div class="testimonial-rating">★★★★★</div>
        <p>“The online application saved me time.”</p>
        <p class="testimonial-author">— Citizen</p>
    </div>
</section>

<section class="faq">
    <h2><?php echo htmlspecialchars($translations[$lang]['faq'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="faq-grid">
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($translations[$lang]['how_apply'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['how_apply_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($translations[$lang]['processing_time'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['processing_time_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($translations[$lang]['track_question'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['track_question_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($translations[$lang]['docs_required'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($translations[$lang]['docs_required_desc'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="footer-content">
        <div class="footer-box">
            <h3><?php echo htmlspecialchars($translations[$lang]['footer_title'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p>
                Secure online platform for ID card application,
                renewal and vital events registration.
            </p>
        </div>
        <div class="footer-box">
            <h3><?php echo htmlspecialchars($translations[$lang]['quick_links'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <a href="index.php"><?php echo htmlspecialchars($translations[$lang]['home'], ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="apply.php"><?php echo htmlspecialchars($translations[$lang]['apply'], ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="renew.php"><?php echo htmlspecialchars($translations[$lang]['renew'], ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="track.php"><?php echo htmlspecialchars($translations[$lang]['track'], ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="login.php"><?php echo htmlspecialchars($translations[$lang]['login'], ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="admin/login.php"><?php echo htmlspecialchars($translations[$lang]['admin'], ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
        <div class="footer-box">
            <h3><?php echo htmlspecialchars($translations[$lang]['contact'], ENT_QUOTES, 'UTF-8'); ?></h3>
            <p>Email: info@idsystem.gov.et</p>
            <p>Phone: +251-911-234567</p>
            <p>Bahir Dar, Ethiopia</p>
        </div>
        <div class="footer-box map-box">
            <h3>Office Location</h3>
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3993.082771685286!2d37.40135721472851!3d11.593616490059636!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x163412ae479a2feb%3A0x855dca35f14d96b6!2sBahir%20Dar%20City%20Hall!5e0!3m2!1sen!2set!4v1700000000000!5m2!1sen!2set" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
    <hr>
    <div class="footer-box">
        <h3><?php echo htmlspecialchars($translations[$lang]['follow_us'], ENT_QUOTES, 'UTF-8'); ?></h3>
        <a href="#">Facebook</a><br>
        <a href="#">Telegram</a><br>
        <a href="#">YouTube</a><br>
        <a href="#">X (Twitter)</a>
    </div>
    <hr>
    <p class="copy">
        © 2026 Online ID Card Application, Renewal and Vital Events Registration System
    </p>
</footer>

<button id="back-to-top" class="back-to-top" title="Back to top">↑</button>
<script src="js/script.js"></script>
</body>
</html>
