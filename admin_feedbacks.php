<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/db.php';

$sql_feedback = "SELECT * FROM feedback ORDER BY created_at DESC";
$result_feedback = $conn->query($sql_feedback);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - User Feedbacks</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 antialiased">
    <nav class="bg-gray-900 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
            <h1 class="text-xl font-bold">E-Kebele Admin Dashboard</h1>
            <div class="space-x-4">
                <a href="admin_dashboard.php" class="bg-blue-600 px-4 py-2 rounded text-sm hover:bg-blue-700">⬅ Back to Dashboard</a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 my-8">
        <div class="bg-white shadow-md rounded-lg overflow-hidden border border-gray-200">
            <h2 class="text-lg font-semibold text-gray-800 p-5 bg-gray-100 border-b flex justify-between items-center">
                <span>💬 User Feedback & Support Messages</span>
                <span class="bg-blue-100 text-blue-800 text-xs px-3 py-1 rounded-full font-bold">
                    Total: <?= $result_feedback ? $result_feedback->num_rows : 0 ?>
                </span>
            </h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Subject</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result_feedback && $result_feedback->num_rows > 0): ?>
                            <?php while ($row = $result_feedback->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">#<?= (int)($row['id'] ?? 0) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold"><?= htmlspecialchars((string)($row['name'] ?? '')) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= htmlspecialchars((string)($row['email'] ?? '')) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600 font-semibold"><?= htmlspecialchars((string)($row['subject'] ?? '')) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-700 max-w-md break-words"><?= htmlspecialchars((string)($row['message'] ?? '')) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-400"><?= htmlspecialchars((string)($row['created_at'] ?? '')) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">No feedback messages found yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
