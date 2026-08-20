<?php
session_start();
require_once __DIR__ . '/../rbac.php';

if (!has_role('support')) {
    header("Location: ../login.php");
    exit();
}

// የዳታቤዝ ኮኔክሽን ማካተት
if (file_exists('../database/connection.php')) {
    include '../database/connection.php';
} else {
    include 'database/connection.php';
}

// አስተያየቶችን ወይም ጥያቄዎችን ከዳታቤዝ ማምጣት
$query = "SELECT * FROM feedback ORDER BY id DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Dashboard - E-Kebele</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 0; }
        .header { background: #17a2b8; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header a { color: white; text-decoration: none; font-weight: bold; }
        .container { max-width: 1100px; margin: 30px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; font-size: 14px; }
        th { background-color: #17a2b8; color: white; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <h2>E-Kebele - Support Dashboard</h2>
    </div>
    <div>
        <span>እንኳን ደህና መጡ, <strong><?php echo htmlspecialchars($_SESSION['user'] ?? 'Support Officer'); ?></strong></span> | 
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <h3>የተጠቃሚዎች ጥያቄዎች እና አስተያየቶች (Customer Feedback & Support)</h3>
    <p>ተጠቃሚዎች ሲስተሙን ሲጠቀሙ የላኩዋቸውን ቅሬታዎች እና ጥያቄዎች እዚህ ጋር ማየት ይችላሉ።</p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>ስም (Name)</th>
                <th>ኢሜይል (Email)</th>
                <th>መልእክት / ጥያቄ (Message)</th>
                <th>የተላከበት ቀን</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['name'] ?? $row['fullname'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['message'] ?? $row['feedback'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($row['created_at'] ?? 'N/A'); ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #777;">ምንም ጥያቄዎች ወይም አስተያየቶች አልተገኙም</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
