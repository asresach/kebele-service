<?php
session_start();
require_once __DIR__ . '/db.php';

$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

if (isset($_GET['delete_id'])) {
    if (!$isAdmin) {
        header('Location: login.php');
        exit();
    }

    $del_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare('DELETE FROM feedback WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $del_id);
        $stmt->execute();
        $stmt->close();
    }
    header('Location: feedback.php');
    exit();
}

$message = '';

if (isset($_POST['submit_feedback'])) {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? ''));
    $messageText = trim((string)($_POST['message'] ?? ''));

    if ($name === '' || $email === '' || $subject === '' || $messageText === '') {
        $message = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare('INSERT INTO feedback (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())');
        if ($stmt) {
            $stmt->bind_param('ssss', $name, $email, $subject, $messageText);
            if ($stmt->execute()) {
                $message = 'Thank you! Your feedback has been received.';
            } else {
                $message = 'Unable to save feedback right now.';
            }
            $stmt->close();
        } else {
            $message = 'Feedback table is not ready yet. Please contact the admin directly.';
        }
    }
}

$feedbacks = $isAdmin ? $conn->query('SELECT * FROM feedback ORDER BY id DESC') : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback & Support - Online ID Card System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <nav class="bg-blue-950 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-xl font-bold tracking-tight">Online ID Card System</h1>
            <div class="space-x-6 text-sm font-medium hidden md:flex">
                <a href="index.php" class="hover:text-blue-300 transition">Home</a>
                <a href="apply_id.php" class="hover:text-blue-300 transition">Apply ID</a>
                <a href="renew_id.php" class="hover:text-blue-300 transition">Renew ID</a>
                <a href="feedback.php" class="text-blue-400 font-semibold">Support</a>
            </div>
        </div>
    </nav>

    <main class="max-w-2xl mx-auto px-6 py-12">
        <div class="bg-white shadow-lg rounded-2xl p-8 border border-slate-100">
            <div class="mb-8">
                <h2 class="text-2xl font-extrabold text-blue-950 tracking-tight">Feedback & Support</h2>
                <p class="text-slate-600 text-sm mt-1">Share issues, questions, or suggestions so we can improve the service.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="mb-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Your Name</label>
                    <input type="text" name="name" required class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Email Address</label>
                    <input type="email" name="email" required class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Subject</label>
                    <input type="text" name="subject" required class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none transition">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Message</label>
                    <textarea name="message" rows="5" required class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-blue-600 focus:outline-none transition"></textarea>
                </div>

                <div>
                    <button type="submit" name="submit_feedback" class="w-full bg-blue-600 text-white font-semibold py-3 px-6 rounded-lg hover:bg-blue-700 transition shadow-md">
                        Submit Message
                    </button>
                </div>
            </form>
        </div>
    </main>

    <footer class="bg-slate-900 text-slate-400 text-center py-6 mt-16 text-sm">
        <p>&copy; 2026 Online ID Card System. All Rights Reserved.</p>
    </footer>
</body>
</html>
