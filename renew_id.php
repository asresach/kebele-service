<?php
session_start();
if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

include 'database/connection.php';

$msg = '';
$errorMsg = '';

function hasColumn($conn, $column) {
    $res = $conn->query("SHOW COLUMNS FROM id_applications LIKE '" . $conn->real_escape_string($column) . "'");
    return $res && $res->num_rows > 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $previousId = trim((string)($_POST['previous_id'] ?? ''));
    $reason = trim((string)($_POST['reason'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $serviceType = 'ID Renewal';
    $feeAmount = 100;
    $paymentStatus = 'Unpaid';
    $status = 'Pending';

    $year = date('Y');
    $res = $conn->query('SELECT MAX(id) AS max_id FROM id_applications');
    $row = $res ? $res->fetch_assoc() : null;
    $nextId = ((int)($row['max_id'] ?? 0)) + 1;
    $applicationNumber = sprintf('REN-%s-%04d', $year, $nextId);

    $columns = ['user_id','application_number','service_type','fee_amount','payment_status','notification_msg','full_name','phone','address','status'];
    $values = [$userId, $applicationNumber, $serviceType, $feeAmount, $paymentStatus, '', $fullName, $phone, $reason, $status];
    $insertColumns = [];
    $insertValues = [];
    $placeholders = [];
    $types = '';

    foreach ($columns as $index => $column) {
        if ($column === 'status' || hasColumn($conn, $column)) {
            $insertColumns[] = $column;
            $insertValues[] = $values[$index];
            $placeholders[] = '?';
            $types .= 's';
        }
    }

    $sql = 'INSERT INTO id_applications (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$insertValues);
        if ($stmt->execute()) {
            $msg = 'የእድሳት ማመልከቻዎ ተመዝግቧል። ከአስተዳዳሪ ማጽደቅ በኋላ ክፍያውን ማጠናቀቅ እና ዲጂታል መታወቂያዎን ማውረድ ይችላሉ።';
        } else {
            $errorMsg = 'Error: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $errorMsg = 'Error preparing request: ' . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Renew ID - E-Kebele Service Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <div class="logo"><h2>E-Kebele Service Portal</h2></div>
    <nav><a href="index.php">Home</a><a href="track.php">Track</a><a href="logout.php">Logout</a></nav>
</header>
<section class="form-section">
    <h2>Renew ID</h2>
    <?php if (!empty($msg)): ?><div class="feedback-alert" style="background:#d1e7dd;color:#0f5132;border:1px solid #badbcc;padding:15px;border-radius:8px;margin-bottom:20px;font-weight:bold;text-align:center;"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if (!empty($errorMsg)): ?><div class="feedback-alert" style="background:#fdecec;color:#b42318;border-color:#f5b7b1;"><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form action="" method="POST" class="feedback-form">
        <label>Full Name</label>
        <input type="text" name="full_name" required>
        <label>Previous ID Number</label>
        <input type="text" name="previous_id">
        <label>Reason for Renewal</label>
        <textarea name="reason" rows="2" required></textarea>
        <label>Phone Number</label>
        <input type="text" name="phone" required>
        <div style="background-color: #e7f1ff; color: #0c4a6e; padding: 12px; border-radius: 6px; margin-bottom: 15px; font-weight: bold;">
            💳 Service Fee: 100 ETB (የአገልግሎት ክፍያ፡ 100 ብር)
        </div>
        <button type="submit" class="btn">Submit Renewal</button>
    </form>
</section>
</body>
</html>
