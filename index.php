<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowedLangs = ['en', 'am'];
if (isset($_GET['lang']) && in_array($_GET['lang'], $allowedLangs, true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';
if (!in_array($lang, $allowedLangs, true)) {
    $lang = 'en';
}

include 'lang.php';
include 'database/connection.php';

if (!isset($translations[$lang])) {
    $lang = 'en';
}

function sanitizeStatCount($value)
{
    if (is_numeric($value)) {
        $number = (int)$value;
        return $number < 0 ? 0 : $number;
    }

    return 0;
}

$defaultTranslations = $translations['en'] ?? [];
foreach ($defaultTranslations as $key => $value) {
    if (!isset($translations[$lang][$key])) {
        $translations[$lang][$key] = $value;
    }
}

$t = $translations[$lang];

$applicationsCount = 0;
$renewalsCount = 0;
$vitalEventsCount = 0;
$serviceAvailability = 99;

if (!empty($conn) && !$conn->connect_error) {
    $applicationsResult = $conn->query("SELECT COUNT(*) AS total FROM id_applications");
    if ($applicationsResult) {
        $applicationsRow = $applicationsResult->fetch_assoc();
        $applicationsCount = sanitizeStatCount($applicationsRow['total'] ?? 0);
        $applicationsResult->free();
    }

    $renewalsResult = $conn->query("SELECT COUNT(*) AS total FROM id_renewals");
    if ($renewalsResult) {
        $renewalsRow = $renewalsResult->fetch_assoc();
        $renewalsCount = sanitizeStatCount($renewalsRow['total'] ?? 0);
        $renewalsResult->free();
    }

    $vitalEventsResult = $conn->query("SELECT COUNT(*) AS total FROM vital_events");
    if ($vitalEventsResult) {
        $vitalEventsRow = $vitalEventsResult->fetch_assoc();
        $vitalEventsCount = sanitizeStatCount($vitalEventsRow['total'] ?? 0);
        $vitalEventsResult->free();
    }
}

$searchQuery = trim((string)($_GET['search_query'] ?? ''));
$searchResults = [];
$searchMessage = '';

if ($searchQuery !== '') {
    if (!empty($conn) && !$conn->connect_error) {
        // Escape special wildcards for SQL LIKE clauses
        $escapedSearch = addcslashes($searchQuery, '%_');
        $likeQuery = '%' . $escapedSearch . '%';

        // 1. Search ID Applications
        $idStmt = $conn->prepare("SELECT id, application_number, status, created_at, CONCAT(first_name, ' ', middle_name, ' ', last_name) AS full_name, 'ID' AS service_type FROM id_applications WHERE application_number = ? OR phone = ? OR CONCAT(first_name, ' ', middle_name, ' ', last_name) LIKE ? ORDER BY id DESC LIMIT 10");
        if ($idStmt) {
            $idStmt->bind_param('sss', $searchQuery, $searchQuery, $likeQuery);
            $idStmt->execute();
            $idResult = $idStmt->get_result();
            while ($row = $idResult->fetch_assoc()) {
                $searchResults[] = $row;
            }
            $idStmt->close();
        }

        // 2. Search Vital Events
        $vitalStmt = $conn->prepare("SELECT id, application_number, status, created_at, person_name AS full_name, event_type AS service_type FROM vital_events WHERE application_number = ? OR phone = ? OR person_name LIKE ? OR user_name LIKE ? ORDER BY id DESC LIMIT 10");
        if ($vitalStmt) {
            $vitalStmt->bind_param('ssss', $searchQuery, $searchQuery, $likeQuery, $likeQuery);
            $vitalStmt->execute();
            $vitalResult = $vitalStmt->get_result();
            while ($row = $vitalResult->fetch_assoc()) {
                $searchResults[] = $row;
            }
            $vitalStmt->close();
        }

        if (empty($searchResults)) {
            $searchMessage = $t['search_no_results'] ?? 'No matching application found.';
        }
    } else {
        $searchMessage = $t['database_unavailable'] ?? 'Database connection is unavailable.';
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($lang, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($t['title'] ?? 'E-Kebele Portal', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <div class="logo">
        <h2><?php echo htmlspecialchars($t['title'] ?? 'E-Kebele', ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>

    <nav>
        <ul class="nav-links">
            <li><a href="index.php"><?php echo htmlspecialchars($t['home'] ?? 'Home', ENT_QUOTES, 'UTF-8'); ?></a></li>

            <?php if (isset($_SESSION['user']) || isset($_SESSION['user_id'])): ?>
                <!-- Login ካደረገ በቀጥታ ወደ ገጾቹ ይሄዳል -->
                <li><a href="apply.php"><?php echo htmlspecialchars($t['apply'] ?? 'Apply', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="renew.php"><?php echo htmlspecialchars($t['renew'] ?? 'Renew', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="vital_events.php"><?php echo htmlspecialchars($t['vital'] ?? 'Vital Events', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="track.php"><?php echo htmlspecialchars($t['track'] ?? 'Track', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="feedback.php"><?php echo htmlspecialchars($t['support'] ?? 'Support', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="about.php"><?php echo htmlspecialchars($t['about'] ?? 'About', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="contact.php"><?php echo htmlspecialchars($t['contact'] ?? 'Contact', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="logout.php"><?php echo htmlspecialchars($t['logout'] ?? 'Logout', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php else: ?>
                <!-- Login ካላደረገ ወደ login.php ይወስደዋል -->
                <li><a href="login.php"><?php echo htmlspecialchars($t['apply'] ?? 'Apply', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="login.php"><?php echo htmlspecialchars($t['renew'] ?? 'Renew', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="login.php"><?php echo htmlspecialchars($t['vital'] ?? 'Vital Events', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="login.php"><?php echo htmlspecialchars($t['track'] ?? 'Track', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="about.php"><?php echo htmlspecialchars($t['about'] ?? 'About', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="contact.php"><?php echo htmlspecialchars($t['contact'] ?? 'Contact', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="login.php"><?php echo htmlspecialchars($t['login'] ?? 'Login', ENT_QUOTES, 'UTF-8'); ?></a></li>
                <li><a href="register.php"><?php echo htmlspecialchars($t['register'] ?? 'Register', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <?php endif; ?>
        </ul>

        <div class="nav-extra">
            <form class="search-box" method="get" action="index.php">
                <input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="text" name="search_query" value="<?php echo htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars($t['search'] ?? 'Search...', ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="search-btn"><?php echo htmlspecialchars($t['search'] ?? 'Search', ENT_QUOTES, 'UTF-8'); ?></button>
            </form>
            <div class="nav-actions">
                <div class="language-switch">
                    <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?lang=en' . ($searchQuery !== '' ? '&search_query=' . urlencode($searchQuery) : ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($t['english'] ?? 'English', ENT_QUOTES, 'UTF-8'); ?></a> |
                    <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF'] . '?lang=am' . ($searchQuery !== '' ? '&search_query=' . urlencode($searchQuery) : ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($t['amharic'] ?? 'አማርኛ', ENT_QUOTES, 'UTF-8'); ?></a>
                </div>
                <button class="mode-toggle" id="mode-toggle">🌙 <?php echo htmlspecialchars($t['dark'] ?? 'Dark', ENT_QUOTES, 'UTF-8'); ?></button>
            </div>
        </div>
    </nav>
</header>

<section class="announcement maintenance">
    <div class="announcement-content">
        <p><?php echo htmlspecialchars($t['maintenance_notice'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        <h2><?php echo htmlspecialchars($t['maintenance_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>
</section>

<?php if ($searchQuery !== ''): ?>
<section class="search-results">
    <div class="search-results-card">
        <h2><?php echo htmlspecialchars($t['search_results'] ?? 'Search Results', ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if ($searchMessage !== ''): ?>
            <p class="search-message"><?php echo htmlspecialchars($searchMessage, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php else: ?>
            <table class="search-results-table">
                <thead>
                    <tr>
                        <th><?php echo htmlspecialchars($t['application_no'] ?? 'Application No.', ENT_QUOTES, 'UTF-8'); ?></th>
                        <th><?php echo htmlspecialchars($t['name'] ?? 'Name', ENT_QUOTES, 'UTF-8'); ?></th>
                        <th><?php echo htmlspecialchars($t['service'] ?? 'Service', ENT_QUOTES, 'UTF-8'); ?></th>
                        <th><?php echo htmlspecialchars($t['status'] ?? 'Status', ENT_QUOTES, 'UTF-8'); ?></th>
                        <th><?php echo htmlspecialchars($t['date'] ?? 'Date', ENT_QUOTES, 'UTF-8'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($searchResults as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string)($row['application_number'] ?? $row['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['full_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['service_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)($row['created_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="hero">
    <div class="hero-content">
        <div class="hero-copy">
            <p class="eyebrow"><?php echo htmlspecialchars($t['welcome'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            <h1><?php echo htmlspecialchars($t['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h1>
            <p><?php echo htmlspecialchars($t['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            <div class="hero-actions">
                <a href="<?php echo (isset($_SESSION['user']) || isset($_SESSION['user_id'])) ? 'apply.php' : 'login.php'; ?>" class="btn"><?php echo htmlspecialchars($t['apply_now'] ?? 'Apply Now', ENT_QUOTES, 'UTF-8'); ?></a>
                <a href="<?php echo (isset($_SESSION['user']) || isset($_SESSION['user_id'])) ? 'track.php' : 'login.php'; ?>" class="btn btn-secondary"><?php echo htmlspecialchars($t['track_application'] ?? 'Track Application', ENT_QUOTES, 'UTF-8'); ?></a>
                <?php if (!isset($_SESSION['user']) && !isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="btn btn-success"><?php echo htmlspecialchars($t['login'] ?? 'Login', ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-visual">
            <img src="images/hero-id-card.png" alt="<?php echo htmlspecialchars($t['hero_image_alt'] ?? 'Government ID Card Service', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
    </div>
</section>

<section class="journey-steps">
    <div class="section-heading">
        <p class="eyebrow"><?php echo htmlspecialchars($t['simple_journey'] ?? 'Simple application journey', ENT_QUOTES, 'UTF-8'); ?></p>
        <h2><?php echo htmlspecialchars($t['get_started'] ?? 'Get started in 4 simple steps', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p><?php echo htmlspecialchars($t['journey_description'] ?? 'Each step is designed to feel clear, guided, and easier for first-time users.', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="step-grid">
        <div class="step-card">
            <h3>1. <?php echo htmlspecialchars($t['step1_title'] ?? 'Create an account', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['step1_desc'] ?? 'Register quickly with your phone number or email.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="step-card">
            <h3>2. <?php echo htmlspecialchars($t['step2_title'] ?? 'Choose your service', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['step2_desc'] ?? 'Pick a service such as new ID, renewal, birth registration or more.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="step-card">
            <h3>3. <?php echo htmlspecialchars($t['step3_title'] ?? 'Fill the form', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['step3_desc'] ?? 'Complete the required details and upload the needed documents.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="step-card">
            <h3>4. <?php echo htmlspecialchars($t['step4_title'] ?? 'Track and collect', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['step4_desc'] ?? 'Track progress online and collect the final document when ready.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<section class="enhancements">
    <div class="enhancement-card">
        <p class="eyebrow"><?php echo htmlspecialchars($t['planned_improvements'] ?? 'Planned improvements', ENT_QUOTES, 'UTF-8'); ?></p>
        <h2><?php echo htmlspecialchars($t['improve_experience'] ?? 'More ways to improve the user experience', ENT_QUOTES, 'UTF-8'); ?></h2>
        <div class="enhancement-grid">
            <div class="enhancement-item">
                <h3><?php echo htmlspecialchars($t['live_support'] ?? 'Live support', ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><?php echo htmlspecialchars($t['support_description'] ?? 'A live chat and helpdesk channel will help users resolve issues quickly.', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="enhancement-item">
                <h3><?php echo htmlspecialchars($t['sms_email_alerts'] ?? 'SMS and email alerts', ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><?php echo htmlspecialchars($t['sms_email_alerts'] ?? 'Applicants will receive updates when their request is submitted, approved, or needs more documents.', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="enhancement-item">
                <h3><?php echo htmlspecialchars($t['digital_payments'] ?? 'Digital payments', ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><?php echo htmlspecialchars($t['digital_payments'] ?? 'Payment will be made easier through Telebirr, CBE Birr, and card options.', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <div class="enhancement-item">
                <h3><?php echo htmlspecialchars($t['qr_verification'] ?? 'QR verification', ENT_QUOTES, 'UTF-8'); ?></h3>
                <p><?php echo htmlspecialchars($t['qr_verification'] ?? 'Official documents will be verified quickly using QR code scanning.', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>
    </div>
    <div class="enhancement-card support-card">
        <p class="eyebrow"><?php echo htmlspecialchars($t['support'] ?? 'Support', ENT_QUOTES, 'UTF-8'); ?></p>
        <h2><?php echo htmlspecialchars($t['need_help'] ?? 'Need help right now?', ENT_QUOTES, 'UTF-8'); ?></h2>
        <p><?php echo htmlspecialchars($t['support_description'] ?? 'If you need help with an application or tracking status, contact the support team.', ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="support-actions">
            <a href="feedback.php" class="btn"><?php echo htmlspecialchars($t['request_support'] ?? 'Contact support', ENT_QUOTES, 'UTF-8'); ?></a>
            <a href="contact.php" class="btn btn-secondary"><?php echo htmlspecialchars($t['view_contact_info'] ?? 'View contact info', ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
    </div>
</section>

<section class="stats">
    <div class="stat-card">
        <h3><span class="stat-number" data-target="<?php echo (int)$applicationsCount; ?>"><?php echo (int)$applicationsCount; ?></span>+</h3>
        <p><?php echo htmlspecialchars($t['applications'] ?? 'Applications', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="stat-card">
        <h3><span class="stat-number" data-target="<?php echo (int)$renewalsCount; ?>"><?php echo (int)$renewalsCount; ?></span>+</h3>
        <p><?php echo htmlspecialchars($t['renewals'] ?? 'Renewals', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="stat-card">
        <h3><span class="stat-number" data-target="<?php echo (int)$vitalEventsCount; ?>"><?php echo (int)$vitalEventsCount; ?></span>+</h3>
        <p><?php echo htmlspecialchars($t['vital_events'] ?? 'Vital Events', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="stat-card">
        <h3><span class="stat-number" data-target="<?php echo (int)$serviceAvailability; ?>"><?php echo (int)$serviceAvailability; ?></span>%</h3>
        <p><?php echo htmlspecialchars($t['availability'] ?? 'Availability', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
</section>

<section class="services">
    <h2><?php echo htmlspecialchars($t['services'] ?? 'Our Services', ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="service-box">
        <div class="card">
            <h3><?php echo htmlspecialchars($t['new_id'] ?? 'New ID Card', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['new_id_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($t['renew_id'] ?? 'Renew ID Card', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['renew_id_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($t['birth_reg'] ?? 'Birth Registration', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['birth_reg'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($t['marriage'] ?? 'Marriage Registration', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['marriage'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($t['divorce'] ?? 'Divorce Registration', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['divorce'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="card">
            <h3><?php echo htmlspecialchars($t['death'] ?? 'Death Registration', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['death'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<section class="why-choose">
    <h2><?php echo htmlspecialchars($t['why'] ?? 'Why Choose Us', ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="choose-grid">
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($t['secure'] ?? 'Secure', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($t['fast'] ?? 'Fast', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($t['online'] ?? '100% Online', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($t['available'] ?? '24/7 Available', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($t['easy_application'] ?? 'Easy Application', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="choose-item">
            <span>✔</span>
            <p><?php echo htmlspecialchars($t['reliable_records'] ?? 'Reliable Records', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<section class="about">
    <h2><?php echo htmlspecialchars($t['about'] ?? 'About Us', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>
        <?php echo htmlspecialchars($t['about_description'] ?? 'The E-Kebele Service Portal is a modern digital service platform that helps citizens complete ID and vital event requests online without unnecessary office visits.', ENT_QUOTES, 'UTF-8'); ?>
    </p>
    <div class="about-container">
        <div class="about-box">
            <h3><?php echo htmlspecialchars($t['mission_title'] ?? 'Our Mission', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['mission_text'] ?? 'To make public services simple, transparent, and accessible for every citizen.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="about-box">
            <h3><?php echo htmlspecialchars($t['vision_title'] ?? 'Our Vision', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['vision_text'] ?? 'To build a reliable and modern digital civil registration system.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="about-box">
            <h3><?php echo htmlspecialchars($t['goal_title'] ?? 'Our Goal', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['goal_text'] ?? 'To reduce paperwork, save time, and improve service delivery through technology.', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<section class="downloads">
    <h2><?php echo htmlspecialchars($t['download_forms'] ?? 'Downloadable Forms', ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="download-list">
        <a class="download-item" href="downloads/application_guide.pdf" download>■ <?php echo htmlspecialchars($t['application_guide'] ?? 'Application Guide (PDF)', ENT_QUOTES, 'UTF-8'); ?></a>
        <a class="download-item" href="downloads/user_manual.pdf" download>■ <?php echo htmlspecialchars($t['user_manual'] ?? 'User Manual', ENT_QUOTES, 'UTF-8'); ?></a>
        <a class="download-item" href="downloads/requirements.pdf" download>■ <?php echo htmlspecialchars($t['requirements_doc'] ?? 'Requirements', ENT_QUOTES, 'UTF-8'); ?></a>
    </div>
</section>

<section class="testimonials">
    <h2><?php echo htmlspecialchars($t['testimonials'] ?? 'Testimonials', ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="testimonial-card">
        <div class="testimonial-rating">★★★★★</div>
        <p><?php echo htmlspecialchars($t['testimonial_quote'] ?? 'The online application saved me time.', ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="testimonial-author"><?php echo htmlspecialchars($t['testimonial_author'] ?? '— Citizen', ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
</section>

<section class="faq">
    <h2><?php echo htmlspecialchars($t['faq'] ?? 'Frequently Asked Questions', ENT_QUOTES, 'UTF-8'); ?></h2>
    <div class="faq-grid">
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($t['how_apply'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['how_apply_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($t['processing_time'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['processing_time_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($t['track_question'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['track_question_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="faq-item">
            <h3><?php echo htmlspecialchars($t['docs_required'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['docs_required_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="footer-content">
        <div class="footer-box">
            <h3><?php echo htmlspecialchars($t['footer_title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p>
                <?php echo htmlspecialchars($t['footer_description'] ?? 'Secure online platform for ID card application, renewal and vital events registration.', ENT_QUOTES, 'UTF-8'); ?>
            </p>
        </div>
        <div class="footer-box">
            <h3><?php echo htmlspecialchars($t['quick_links'] ?? 'Quick Links', ENT_QUOTES, 'UTF-8'); ?></h3>
            <a href="index.php"><?php echo htmlspecialchars($t['home'] ?? 'Home', ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="<?php echo (isset($_SESSION['user']) || isset($_SESSION['user_id'])) ? 'apply.php' : 'login.php'; ?>"><?php echo htmlspecialchars($t['apply'] ?? 'Apply', ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="<?php echo (isset($_SESSION['user']) || isset($_SESSION['user_id'])) ? 'renew.php' : 'login.php'; ?>"><?php echo htmlspecialchars($t['renew'] ?? 'Renew', ENT_QUOTES, 'UTF-8'); ?></a><br>
            <a href="feedback.php"><?php echo htmlspecialchars($t['support'] ?? 'Support', ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
        <div class="footer-box">
            <h3><?php echo htmlspecialchars($t['contact'] ?? 'Contact', ENT_QUOTES, 'UTF-8'); ?></h3>
            <p><?php echo htmlspecialchars($t['contact_us'] ?? 'Contact Us', ENT_QUOTES, 'UTF-8'); ?>: info@ekebele.gov.et</p>
            <p>Phone: +251-911-234567</p>
            <p>Kebele 01, City Administration, Ethiopia</p>
        </div>
        <div class="footer-box map-box">
            <h3><?php echo htmlspecialchars($t['office_location'] ?? 'Office Location', ENT_QUOTES, 'UTF-8'); ?></h3>
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3993.082771685286!2d37.40135721472851!3d11.593616490059636!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x163412ae479a2feb%3A0x855dca35f14d96b6!2sBahir%20Dar%20City%20Hall!5e0!3m2!1sen!2set!4v1700000000000!5m2!1sen!2set" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </div>
    <hr>
    <p class="copy">
        © <?php echo date('Y'); ?> E-Kebele Service Portal. All Rights Reserved.
    </p>
</footer>

<button id="back-to-top" class="back-to-top" title="<?php echo htmlspecialchars($t['back_to_top'] ?? 'Back to top', ENT_QUOTES, 'UTF-8'); ?>">↑</button>
<script src="js/script.js?v=20260806"></script>
</body>
</html>