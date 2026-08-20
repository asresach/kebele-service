<?php
session_start();

if (file_exists('database/connection.php')) {
    include 'database/connection.php';
} elseif (file_exists('config.php')) {
    include 'config.php';
}

function ensureVitalEventColumn($conn, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM vital_events LIKE '$column'");
    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE vital_events ADD COLUMN `$column` $definition");
    }
}

function generateVitalApplicationNumber($conn, $prefix) {
    $year = date('Y');
    $result = $conn->query('SELECT MAX(id) AS max_id FROM vital_events');
    $row = $result ? $result->fetch_assoc() : null;
    $nextId = ((int)($row['max_id'] ?? 0)) + 1;
    return sprintf('%s-%s-%04d', $prefix, $year, $nextId);
}

function validateDateInput($value) {
    if (!is_string($value) || trim($value) === '') {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d', trim($value));
    return $date && $date->format('Y-m-d') === trim($value);
}

function uploadDeathDocument($fieldName) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $tmpName = $_FILES[$fieldName]['tmp_name'];
    $originalName = basename((string)$_FILES[$fieldName]['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

    if (!in_array($extension, $allowed, true)) {
        return '';
    }

    $targetDir = __DIR__ . '/uploads/documents';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = 'death_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $targetPath = $targetDir . '/' . $fileName;

    if (move_uploaded_file($tmpName, $targetPath)) {
        return 'uploads/documents/' . $fileName;
    }

    return '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: death_registration.php');
    exit;
}

$reporterName = trim((string)($_POST['reporter_name'] ?? ''));
$deceasedName = trim((string)($_POST['deceased_name'] ?? ''));
$eventDate = trim((string)($_POST['date_of_death'] ?? ''));
$placeOfDeath = trim((string)($_POST['place_of_death'] ?? ''));
$phone = trim((string)($_POST['phone_number'] ?? $_POST['phone'] ?? ''));
$deceasedIdNumber = trim((string)($_POST['deceased_id_number'] ?? $_POST['deceased_id'] ?? ''));
$deceasedDob = trim((string)($_POST['deceased_dob'] ?? $_POST['dob'] ?? ''));
$region = trim((string)($_POST['region'] ?? ''));
$zone = trim((string)($_POST['zone'] ?? ''));
$woreda = trim((string)($_POST['woreda'] ?? ''));
$kebele = trim((string)($_POST['kebele'] ?? ''));
$deathCertificatePath = uploadDeathDocument('death_certificate');

// Use the exact contract requested by the project: full_name stores the deceased name,
// while user_name stores the reporter name for the vital-events table.
$fullName = $deceasedName;
$userName = $reporterName;

$errors = [];

if ($reporterName === '') $errors[] = 'Reporter name is required.';
if ($deceasedName === '') $errors[] = 'Deceased name is required.';
if ($eventDate === '') $errors[] = 'Date of death is required.';
if ($placeOfDeath === '') $errors[] = 'Place of death is required.';
if ($phone === '') $errors[] = 'Phone number is required.';
if ($region === '') $errors[] = 'Region is required.';
if ($zone === '') $errors[] = 'Zone is required.';
if ($woreda === '') $errors[] = 'Woreda is required.';
if ($kebele === '') $errors[] = 'Kebele is required.';
if ($deathCertificatePath === '') $errors[] = 'Death certificate document is required.';
if (!validateDateInput($eventDate)) $errors[] = 'Please enter a valid date in YYYY-MM-DD format.';
if ($eventDate !== '' && validateDateInput($eventDate) && new DateTime($eventDate) > new DateTime('today')) {
    $errors[] = 'Date of death cannot be in the future.';
}

if (!empty($errors)) {
    $_SESSION['death_error'] = implode(' ', $errors);
    header('Location: death_registration.php');
    exit;
}

ensureVitalEventColumn($conn, 'full_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'event_type', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'event_date', 'DATE');
ensureVitalEventColumn($conn, 'place', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'tracking_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'application_number', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'status', 'VARCHAR(50) DEFAULT "Pending"');
ensureVitalEventColumn($conn, 'payment_status', 'VARCHAR(50) DEFAULT "Unpaid"');
ensureVitalEventColumn($conn, 'fee_amount', 'DECIMAL(10,2) DEFAULT 0.00');
ensureVitalEventColumn($conn, 'user_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'region', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'zone', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'woreda', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'kebele', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'deceased_id_number', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'deceased_dob', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'death_certificate_path', 'VARCHAR(255)');

$eventType = 'Death';
$status = 'Pending';
$paymentStatus = 'Unpaid';
$feeAmount = 0.00;
$trackingId = '';
$appNumber = generateVitalApplicationNumber($conn, 'DEA');

$sql = "INSERT INTO vital_events (
    user_name,
    event_type,
    full_name,
    event_date,
    place,
    phone,
    tracking_id,
    application_number,
    status,
    payment_status,
    fee_amount,
    region,
    zone,
    woreda,
    kebele,
    deceased_id_number,
    deceased_dob,
    death_certificate_path,
    created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    $_SESSION['death_error'] = 'Unable to prepare the death registration request.';
    header('Location: death_registration.php');
    exit;
}

$stmt->bind_param(
    'ssssssssssssssssss',
    $userName,
    $eventType,
    $fullName,
    $eventDate,
    $placeOfDeath,
    $phone,
    $trackingId,
    $appNumber,
    $status,
    $paymentStatus,
    $feeAmount,
    $region,
    $zone,
    $woreda,
    $kebele,
    $deceasedIdNumber,
    $deceasedDob,
    $deathCertificatePath
);

if ($stmt->execute()) {
    $insertId = $conn->insert_id;
    $trackingId = 'DTH-' . date('Y') . '-' . str_pad((string)$insertId, 4, '0', STR_PAD_LEFT);
    $appNumber = generateVitalApplicationNumber($conn, 'DEA');

    $updateStmt = $conn->prepare('UPDATE vital_events SET tracking_id = ?, application_number = ?, phone = ?, status = ?, payment_status = ?, fee_amount = ? WHERE id = ?');
    if ($updateStmt) {
        $updateStmt->bind_param('ssssssi', $trackingId, $appNumber, $phone, $status, $paymentStatus, $feeAmount, $insertId);
        $updateStmt->execute();
        $updateStmt->close();
    }

    $_SESSION['death_success'] = 'Death Registration Submitted Successfully!';
    header('Location: death_registration.php');
    exit;
}

$_SESSION['death_error'] = 'An error occurred while saving the death registration. Please try again.';
header('Location: death_registration.php');
exit;
