<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 🔴 ተጠቃሚው Login ካላደረገ የመጣበትን ገጽ መዝግቦ ወደ login.php ይልከዋል
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['redirect_after_login'] = 'vital_events.php';
    header("Location: login.php?error=please_login");
    exit();
}

// የቋንቋ ቅንብር (Language Switcher)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'am'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';

include 'lang.php';

if (!isset($translations[$lang])) {
    $lang = 'en';
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'am' ? 'am' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($translations[$lang]['vital'] ?? 'Vital Events - E-Kebele', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 0; padding: 0; }
        
        .container { max-width: 800px; margin: 50px auto; padding: 20px; text-align: center; }
        .event-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-top: 30px; }
        .event-card { background: white; padding: 30px 20px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); text-decoration: none; color: #333; font-weight: bold; font-size: 18px; transition: all 0.3s ease; border: 1px solid #e1e4e8; display: flex; flex-direction: column; align-items: center; gap: 10px; }
        .event-card:hover { background-color: #1a4314; color: white; transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <h2><?php echo htmlspecialchars($translations[$lang]['title'] ?? 'E-Kebele Portal', ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>

    <nav>
        <ul class="nav-links">
            <li><a href="index.php"><?php echo htmlspecialchars($translations[$lang]['home'] ?? 'Home', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="apply.php"><?php echo htmlspecialchars($translations[$lang]['apply'] ?? 'Apply', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="renew.php"><?php echo htmlspecialchars($translations[$lang]['renew'] ?? 'Renew', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="vital_events.php"><?php echo htmlspecialchars($translations[$lang]['vital'] ?? 'Vital Events', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="track.php"><?php echo htmlspecialchars($translations[$lang]['track'] ?? 'Track', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="feedback.php">Support</a></li>
            <li><a href="logout.php"><?php echo htmlspecialchars($translations[$lang]['logout'] ?? 'Logout', ENT_QUOTES, 'UTF-8'); ?></a></li>
        </ul>

        <div class="nav-extra">
            <div class="language-switch">
                <a href="?lang=en">English</a> |
                <a href="?lang=am">አማርኛ</a>
            </div>
            <button class="mode-toggle" id="mode-toggle">🌙 <?php echo htmlspecialchars($translations[$lang]['dark'] ?? 'Dark', ENT_QUOTES, 'UTF-8'); ?></button>
        </div>
    </nav>
</header>

<div class="container">
    <h2><?php echo htmlspecialchars($lang === 'am' ? 'የወደፊት እና የህይወት ኩነቶች ምዝገባ' : 'Select Vital Event Service', ENT_QUOTES, 'UTF-8'); ?></h2>
    <p><?php echo htmlspecialchars($lang === 'am' ? 'እባክዎን መመዝገብ የሚፈልጉትን የኩነት ዓይነት ይምረጡ' : 'Please select the type of event you wish to register', ENT_QUOTES, 'UTF-8'); ?></p>

    <div class="event-grid">
        <a href="marriage_registration.php" class="event-card">
            <span>💍</span>
            <span><?php echo htmlspecialchars($lang === 'am' ? 'የጋብቻ ምዝገባ' : 'Marriage Registration', ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
        <a href="birth_registration.php" class="event-card">
            <span>👶</span>
            <span><?php echo htmlspecialchars($lang === 'am' ? 'የትውልድ ምዝገባ' : 'Birth Registration', ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
        <a href="divorce_registration.php" class="event-card">
            <span>📜</span>
            <span><?php echo htmlspecialchars($lang === 'am' ? 'የፍቺ ምዝገባ' : 'Divorce Registration', ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
        <a href="death_registration.php" class="event-card">
            <span>🕊️</span>
            <span><?php echo htmlspecialchars($lang === 'am' ? 'የሞት ምዝገባ' : 'Death Registration', ENT_QUOTES, 'UTF-8'); ?></span>
        </a>
    </div>
</div>

<script src="js/script.js"></script>
</body>
</html>