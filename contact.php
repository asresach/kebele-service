<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'am'], true)) {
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

// --- የዳታቤዝ ግንኙነት እና የመልዕክት ማስገቢያ ሎጂክ ---
$success_message = "";
$error_message = "";

include 'database/connection.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name !== '' && $email !== '' && $subject !== '' && $message !== '') {
        $stmt = $conn->prepare("INSERT INTO feedback (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("ssss", $name, $email, $subject, $message);
            if ($stmt->execute()) {
                $success_message = $translations[$lang]['message_sent_success'] ?? 'Message sent successfully!';
            } else {
                $error_message = $translations[$lang]['message_sent_error'] ?? 'Failed to send message. Please try again.';
            }
            $stmt->close();
        } else {
            $error_message = $translations[$lang]['message_sent_error'] ?? 'Failed to send message. Please try again.';
        }
    } else {
        $error_message = $translations[$lang]['fill_all_fields'] ?? 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'am' ? 'am' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($translations[$lang]['contact'] ?? 'Contact', ENT_QUOTES, 'UTF-8'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <header class="bg-blue-950 text-white shadow-sm">
        <nav class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between gap-4">
            <div class="text-xl font-bold tracking-tight"><a href="index.php">Ethiopia Digital ID</a></div>
            <ul class="hidden md:flex items-center gap-6 text-sm font-medium">
                <li><a href="index.php" class="hover:text-blue-300 transition">Home</a></li>
                <li><a href="apply.php" class="hover:text-blue-300 transition">Apply ID Card</a></li>
                <li><a href="renew.php" class="hover:text-blue-300 transition">Renew ID Card</a></li>
                <li><a href="vital_events.php" class="hover:text-blue-300 transition">Vital Events</a></li>
                <li><a href="track.php" class="hover:text-blue-300 transition">Track Application</a></li>
                <li><a href="about.php" class="hover:text-blue-300 transition">About</a></li>
                <li><a href="contact.php" class="text-blue-300 font-semibold">Contact</a></li>
            </ul>
            <ul class="flex items-center gap-3 text-sm">
                <li><a href="login.php" class="bg-blue-600 px-4 py-2 rounded-lg hover:bg-blue-700 transition">Login</a></li>
                <li><a href="register.php" class="bg-white text-blue-900 px-4 py-2 rounded-lg hover:bg-slate-100 transition">Register</a></li>
            </ul>
        </nav>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-12">
        <section class="text-center mb-10">
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-blue-700 mb-3">Contact Us</p>
            <h1 class="text-3xl md:text-4xl font-extrabold text-blue-950">Get in touch with the Kebele administration</h1>
            <p class="mt-4 text-lg text-slate-600 max-w-2xl mx-auto">We are here to help citizens with questions, support requests, and service-related concerns.</p>
        </section>

        <section class="grid lg:grid-cols-3 gap-8 mb-12">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition">
                <div class="flex items-center gap-3 mb-4">
                    <span class="bg-blue-100 text-blue-700 rounded-full p-3 text-xl">📍</span>
                    <h2 class="text-xl font-bold text-slate-900">Office Address</h2>
                </div>
                <p class="text-slate-700 leading-relaxed">
                    Kebele 01 Administration Office<br>
                    City Administration Office<br>
                    Bahir Dar, Amhara Region<br>
                    Ethiopia
                </p>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition">
                <div class="flex items-center gap-3 mb-4">
                    <span class="bg-green-100 text-green-700 rounded-full p-3 text-xl">📞</span>
                    <h2 class="text-xl font-bold text-slate-900">Phone Numbers</h2>
                </div>
                <ul class="space-y-2 text-slate-700">
                    <li><strong>Support Desk:</strong> +251-911-234567</li>
                    <li><strong>Office Hotline:</strong> +251-588-123456</li>
                    <li><strong>Working Hours:</strong> 8:30 AM - 5:30 PM</li>
                </ul>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm hover:shadow-md transition">
                <div class="flex items-center gap-3 mb-4">
                    <span class="bg-amber-100 text-amber-700 rounded-full p-3 text-xl">✉️</span>
                    <h2 class="text-xl font-bold text-slate-900">Email Address</h2>
                </div>
                <ul class="space-y-2 text-slate-700">
                    <li><strong>Support:</strong> support@ekebele.gov.et</li>
                    <li><strong>Office:</strong> info@ekebele.gov.et</li>
                </ul>
            </div>
        </section>

        <section class="grid lg:grid-cols-[1.1fr_1.4fr] gap-8 mb-12">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-5">
                    <span class="bg-violet-100 text-violet-700 rounded-full p-3 text-xl">🕒</span>
                    <h2 class="text-xl font-bold text-slate-900">Working Hours</h2>
                </div>
                <div class="space-y-3 text-slate-700">
                    <p><span class="font-semibold">Monday - Friday:</span> 8:30 AM - 5:30 PM</p>
                    <p><span class="font-semibold">Saturday:</span> 9:00 AM - 1:00 PM</p>
                    <p><span class="font-semibold">Sunday:</span> Closed for maintenance</p>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-3 mb-6">
                    <span class="bg-rose-100 text-rose-700 rounded-full p-3 text-xl">💬</span>
                    <h2 class="text-xl font-bold text-slate-900">Send a Message</h2>
                </div>

                <?php if (!empty($success_message)): ?>
                    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if (!empty($error_message)): ?>
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form action="contact.php" method="post" class="space-y-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                        <input type="text" id="name" name="name" required class="w-full rounded-lg border border-slate-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Your full name">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                        <input type="email" id="email" name="email" required class="w-full rounded-lg border border-slate-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="you@example.com">
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-medium text-slate-700 mb-1">Subject</label>
                        <input type="text" id="subject" name="subject" required class="w-full rounded-lg border border-slate-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="What do you need help with?">
                    </div>

                    <div>
                        <label for="message" class="block text-sm font-medium text-slate-700 mb-1">Message</label>
                        <textarea id="message" name="message" rows="5" required class="w-full rounded-lg border border-slate-300 px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Write your message here"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold px-5 py-3 rounded-lg transition shadow-sm">Send Message</button>
                </form>
            </div>
        </section>
    </main>

    <footer class="bg-slate-900 text-slate-400 text-center py-6 text-sm">
        <p>&copy; 2026 Ethiopia Digital ID System. All Rights Reserved.</p>
    </footer>
</body>
</html>
