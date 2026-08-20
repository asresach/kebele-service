<?php
session_start();
if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

include 'database/connection.php';

$msg = '';
$errorMsg = '';
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function uploadVitalFile($fieldName, $uploadDir) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $fileTmpPath = $_FILES[$fieldName]['tmp_name'];
    $originalName = basename($_FILES[$fieldName]['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($extension, $allowedExtensions, true)) {
        return '';
    }

    $newFileName = 'vital_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $targetPath = $uploadDir . '/' . $newFileName;
    if (move_uploaded_file($fileTmpPath, $targetPath)) {
        return 'uploads/' . $newFileName;
    }

    return '';
}

function hasColumn($conn, $column) {
    $res = $conn->query("SHOW COLUMNS FROM vital_events LIKE '" . $conn->real_escape_string($column) . "'");
    return $res && $res->num_rows > 0;
}

function generateVitalNumber($eventType, $conn) {
    switch (strtolower($eventType)) {
        case 'birth': $prefix = 'BIRTH'; break;
        case 'marriage': $prefix = 'MAR'; break;
        case 'divorce': $prefix = 'DIV'; break;
        case 'death': $prefix = 'DEA'; break;
        default: $prefix = 'VITAL';
    }

    $year = date('Y');
    $res = $conn->query('SELECT MAX(id) AS max_id FROM vital_events');
    $row = $res ? $res->fetch_assoc() : null;
    $nextId = ((int)($row['max_id'] ?? 0)) + 1;
    return sprintf('%s-%s-%04d', $prefix, $year, $nextId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userName = trim((string)($_POST['user_name'] ?? ''));
    $eventType = trim((string)($_POST['event_type'] ?? ''));
    $personName = trim((string)($_POST['person_name'] ?? ''));
    $eventDate = trim((string)($_POST['event_date'] ?? ''));
    $place = trim((string)($_POST['place'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));

    if ($userName === '' || $eventType === '' || $personName === '' || $eventDate === '' || $place === '' || $phone === '') {
        $errorMsg = 'User, event type, person name, event date, place, and phone are required.';
    }

    if ($errorMsg !== '') {
        $appNumber = '';
    } else {
        $appNumber = generateVitalNumber($eventType, $conn);
    }

    if ($errorMsg !== '') {
        $photoPath = '';
    } else {
        $photoPath = uploadVitalFile('event_photo', $uploadDir);
    }

    $columns = ['user_name', 'event_type', 'person_name', 'event_date', 'place', 'phone', 'application_number', 'status', 'payment_status', 'fee_amount'];
    $values = [$userName, $eventType, $personName, $eventDate, $place, $phone, $appNumber, 'Pending', 'Unpaid', 150];
    $insertColumns = [];
    $insertValues = [];
    $placeholders = [];
    $types = '';

    if ($photoPath !== '' && hasColumn($conn, 'photo')) {
        $insertColumns[] = 'photo';
        $insertValues[] = $photoPath;
        $placeholders[] = '?';
        $types .= 's';
    }

    foreach ($columns as $index => $column) {
        if ($column === 'status' || hasColumn($conn, $column)) {
            $insertColumns[] = $column;
            $insertValues[] = $values[$index];
            $placeholders[] = '?';
            $types .= 's';
        }
    }

    if ($errorMsg === '' && !empty($insertColumns)) {
        $sql = 'INSERT INTO vital_events (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param($types, ...$insertValues);
            if ($stmt->execute()) {
                $msg = '🎉 ክፍያው (150 ETB) በተሳካ ሁኔታ ተከፍሏል! የቪታል ኢቨንት ማመልከቻዎ ተመዝግቧል።';
            } else {
                $errorMsg = 'Error: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $errorMsg = 'Error preparing request: ' . $conn->error;
        }
    } else {
        $errorMsg = 'No valid fields were found for this submission.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vital Events Application - E-Kebele Service Portal</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <div class="logo"><h2>E-Kebele Service Portal</h2></div>
    <nav><a href="index.php">Home</a><a href="track.php">Track</a><a href="logout.php">Logout</a></nav>
</header>
<section class="form-section">
    <h2>Vital Events Application</h2>
    <?php if (!empty($msg)): ?><div class="feedback-alert" style="background:#d1e7dd;color:#0f5132;border:1px solid #badbcc;padding:15px;border-radius:8px;margin-bottom:20px;font-weight:bold;text-align:center;"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if (!empty($errorMsg)): ?><div class="feedback-alert" style="background:#fdecec;color:#b42318;border-color:#f5b7b1;"><?php echo htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <form action="" method="POST" enctype="multipart/form-data" class="feedback-form">
        <label>User Name</label>
        <input type="text" name="user_name" required>
        <label>Event Type</label>
        <select name="event_type" required>
            <option value="Birth">Birth</option>
            <option value="Marriage">Marriage</option>
            <option value="Divorce">Divorce</option>
            <option value="Death">Death</option>
        </select>
        <label>Person Name</label>
        <input type="text" name="person_name" required>
        <label>Event Date</label>
        <input type="date" name="event_date" required>
        <label>Place</label>
        <input type="text" name="place" required>
        <label>Phone</label>
        <input type="text" name="phone" required>
        <label>Event Photo</label>
        <input type="file" name="event_photo" accept="image/*,.pdf">
        <button type="submit" class="btn">Submit</button>
    </form>
</section>
</body>
</html>
