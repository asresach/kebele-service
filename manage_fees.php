<?php
session_start();
require_once __DIR__ . '/database/connection.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$msg = '';
if (isset($_POST['update_fee'])) {
    $service_type = trim((string)($_POST['service_type'] ?? ''));
    $new_amount = floatval($_POST['amount'] ?? 0);

    if ($service_type !== '' && $new_amount >= 0) {
        $stmt = $conn->prepare('UPDATE service_fees SET fee_amount = ? WHERE service_name = ?');
        if ($stmt) {
            $stmt->bind_param('ds', $new_amount, $service_type);
            if ($stmt->execute()) {
                $msg = "<div class='alert alert-success'>የአገልግሎት ክፍያው በስኬት ተስተካክሏል!</div>";
            } else {
                $msg = "<div class='alert alert-danger'>ክፍያ ማስተካከል አልተሳካም።</div>";
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Service Fees</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>💳 የአገልግሎት ክፍያ ማስተካከያ</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">ወደ Dashboard ተመለስ</a>
    </div>

    <?php echo $msg; ?>

    <div class="card p-4 shadow-sm" style="max-width: 500px; margin: 0 auto;">
        <form action="" method="POST">
            <div class="mb-3">
                <label class="form-label">የአገልግሎት ዓይነት</label>
                <select name="service_type" class="form-select">
                    <option value="New ID">አዲስ መታወቂያ (New ID)</option>
                    <option value="ID Renewal">መታወቂያ እድሳት (Renewal)</option>
                    <option value="Vital Event">ወሳኝ ኩነት (Vital Event)</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">አዲስ የክፍያ መጠን (ETB)</label>
                <input type="number" step="0.01" name="amount" class="form-control" placeholder="100.00" required>
            </div>

            <button type="submit" name="update_fee" class="btn btn-warning w-100 fw-bold">ክፍያውን አስተካክል</button>
        </form>
    </div>
</div>
</body>
</html>
