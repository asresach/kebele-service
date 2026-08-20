<?php
session_start();

if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

include 'database/connection.php';

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function ensureVitalEventColumn($conn, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM vital_events LIKE '" . $conn->real_escape_string($column) . "'");
    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE vital_events ADD COLUMN `$column` $definition");
    }
}

function ensureIdApplicationsColumn($conn, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM id_applications LIKE '" . $conn->real_escape_string($column) . "'");
    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE id_applications ADD COLUMN `$column` $definition");
    }
}

function uploadMarriagePhoto($fieldName, $uploadDir) {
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

    $newFileName = 'marriage_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $targetPath = $uploadDir . '/' . $newFileName;
    if (move_uploaded_file($fileTmpPath, $targetPath)) {
        return 'uploads/' . $newFileName;
    }

    return '';
}

function normalizePhone($value) {
    $digits = preg_replace('/\D+/', '', (string) $value);
    return $digits;
}

function isValidEthiopianPhone($value) {
    $phone = normalizePhone($value);
    return preg_match('/^(09|07)\d{8}$/', $phone) === 1;
}

function isAdult($dob) {
    $dob = trim((string) $dob);
    if ($dob === '') {
        return false;
    }

    $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$dobDate) {
        return false;
    }

    $today = new DateTime('today');
    $age = $today->diff($dobDate)->y;
    return $age >= 18;
}

function hasExistingIdApplication($conn, $idNumber) {
    if ($idNumber === '') {
        return false;
    }

    ensureIdApplicationsColumn($conn, 'id_number', 'VARCHAR(100) NULL');

    $stmt = $conn->prepare('SELECT id FROM id_applications WHERE LOWER(TRIM(COALESCE(id_number, ""))) = LOWER(TRIM(?)) OR LOWER(TRIM(COALESCE(application_number, ""))) = LOWER(TRIM(?)) LIMIT 1');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ss', $idNumber, $idNumber);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

function findDuplicateMarriage($conn, $husbandName, $wifeName, $husbandPhone, $wifePhone) {
    if (empty($conn) || !method_exists($conn, 'query')) {
        return null;
    }

    $conditions = [];
    $values = [];
    $types = '';

    $nameChecks = array_filter([$husbandName, $wifeName]);
    foreach ($nameChecks as $name) {
        $value = trim((string) $name);
        if ($value !== '') {
            $conditions[] = "LOWER(person_name) = ?";
            $values[] = strtolower($value);
            $types .= 's';
        }
    }

    foreach ([$husbandPhone, $wifePhone] as $phone) {
        $value = trim((string) $phone);
        if ($value !== '') {
            $conditions[] = "phone = ?";
            $values[] = $value;
            $types .= 's';
        }
    }

    if ($conditions === []) {
        return null;
    }

    $sql = "SELECT id, tracking_id FROM vital_events WHERE (" . implode(' OR ', $conditions) . ") AND LOWER(status) NOT IN ('rejected','cancelled','canceled','declined','failed','completed','closed') ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: marriage_registration.php');
    exit();
}

$husbandName = trim((string)($_POST['husband_name'] ?? ''));
$husbandId = trim((string)($_POST['husband_id'] ?? ''));
$husbandPhone = trim((string)($_POST['husband_phone'] ?? ''));
$husbandDob = trim((string)($_POST['husband_dob'] ?? ''));
$wifeName = trim((string)($_POST['wife_name'] ?? ''));
$wifeId = trim((string)($_POST['wife_id'] ?? ''));
$wifePhone = trim((string)($_POST['wife_phone'] ?? ''));
$wifeDob = trim((string)($_POST['wife_dob'] ?? ''));
$marriageType = trim((string)($_POST['marriage_type'] ?? ''));
$marriageDate = trim((string)($_POST['marriage_date'] ?? ''));
$placeOfMarriage = trim((string)($_POST['place_kebele'] ?? $_POST['place_of_marriage'] ?? ''));
$kebeleWoreda = trim((string)($_POST['kebele_woreda'] ?? $_POST['place_kebele'] ?? ''));
$witness1Name = trim((string)($_POST['witness1_name'] ?? $_POST['husband_witness'] ?? ''));
$witness1Phone = trim((string)($_POST['witness1_phone'] ?? $_POST['husband_witness_phone'] ?? ''));
$witness1Id = trim((string)($_POST['witness1_id'] ?? ''));
$witness2Name = trim((string)($_POST['witness2_name'] ?? $_POST['wife_witness'] ?? ''));
$witness2Phone = trim((string)($_POST['witness2_phone'] ?? $_POST['wife_witness_phone'] ?? ''));
$witness2Id = trim((string)($_POST['witness2_id'] ?? ''));
$witness3Name = trim((string)($_POST['witness3_name'] ?? ''));
$witness3Phone = trim((string)($_POST['witness3_phone'] ?? ''));
$witness3Id = trim((string)($_POST['witness3_id'] ?? ''));
$userName = trim((string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? $_SESSION['name'] ?? ''));

$husbandPhotoPath = uploadMarriagePhoto('husband_photo', $uploadDir);
$wifePhotoPath = uploadMarriagePhoto('wife_photo', $uploadDir);
$marriageDocumentPath = uploadMarriagePhoto('marriage_certificate', $uploadDir);

if ($husbandPhotoPath === '' || $wifePhotoPath === '' || $marriageDocumentPath === '') {
    header('Location: marriage_registration.php?notice=validation&message=' . urlencode('Please upload the required husband photo, wife photo, and marriage certificate/photo.'));
    exit();
}

if ($husbandName === '' || $wifeName === '' || $husbandId === '' || $wifeId === '' || $husbandPhone === '' || $wifePhone === '' || $marriageType === '' || $marriageDate === '' || $placeOfMarriage === '' || $kebeleWoreda === '' || $witness1Name === '' || $witness1Phone === '' || $witness1Id === '' || $witness2Name === '' || $witness2Phone === '' || $witness2Id === '' || $witness3Name === '' || $witness3Phone === '' || $witness3Id === '') {
    header('Location: marriage_registration.php?notice=validation&message=' . urlencode('All marriage registration fields are required, including all three common witnesses. Please complete the form completely.'));
    exit();
}

if ($husbandId === $wifeId || normalizePhone($husbandPhone) === normalizePhone($wifePhone)) {
    header('Location: marriage_registration.php?notice=validation&message=' . urlencode('The husband and wife ID numbers or phone numbers cannot be the same. Please verify the records and try again.'));
    exit();
}

if (!isAdult($husbandDob) || !isAdult($wifeDob)) {
    header('Location: marriage_registration.php?notice=validation&message=' . urlencode('Both the husband and wife must be at least 18 years old.'));
    exit();
}

if (!isValidEthiopianPhone($husbandPhone) || !isValidEthiopianPhone($wifePhone) || !isValidEthiopianPhone($witness1Phone) || !isValidEthiopianPhone($witness2Phone) || !isValidEthiopianPhone($witness3Phone)) {
    header('Location: marriage_registration.php?notice=validation&message=' . urlencode('Phone numbers must be valid Ethiopian mobile numbers starting with 09 or 07 and containing 10 digits.'));
    exit();
}

if (hasExistingIdApplication($conn, $husbandId) || hasExistingIdApplication($conn, $wifeId)) {
    header('Location: marriage_registration.php?notice=validation&message=' . urlencode('One or both submitted ID numbers already exist in the system. Please verify them and try again.'));
    exit();
}

ensureVitalEventColumn($conn, 'tracking_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'application_number', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'status', 'VARCHAR(50) DEFAULT "Pending"');
ensureVitalEventColumn($conn, 'payment_status', 'VARCHAR(50) DEFAULT "Unpaid"');
ensureVitalEventColumn($conn, 'fee_amount', 'DECIMAL(10,2) DEFAULT 150.00');
ensureVitalEventColumn($conn, 'photo', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'husband_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'husband_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'husband_phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'husband_photo_path', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'wife_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'wife_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'wife_phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'wife_photo_path', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'marriage_type', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'kebele_woreda', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'husband_witness', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'wife_witness', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'witness1_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'witness1_phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'witness2_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'witness2_phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'witness3_name', 'VARCHAR(255)');
ensureVitalEventColumn($conn, 'witness3_phone', 'VARCHAR(50)');
ensureVitalEventColumn($conn, 'witness1_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'witness2_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'witness3_id', 'VARCHAR(100)');
ensureVitalEventColumn($conn, 'marriage_document_path', 'VARCHAR(255)');

$existing = findDuplicateMarriage($conn, $husbandName, $wifeName, $husbandPhone, $wifePhone);
if ($existing) {
    $trackingId = $existing['tracking_id'] ?? '';
    $redirectUrl = 'marriage_registration.php?notice=duplicate';
    if ($trackingId !== '') {
        $redirectUrl .= '&tracking_id=' . urlencode($trackingId);
    }
    header('Location: ' . $redirectUrl);
    exit();
}

$year = date('Y');
$insertId = 0;
$conn->query('START TRANSACTION');

$sql = 'INSERT INTO vital_events (
    user_name, event_type, person_name, event_date, place, phone, tracking_id, application_number, status, payment_status, fee_amount, photo,
    husband_name, husband_id, husband_phone, husband_photo_path, wife_name, wife_id, wife_phone, wife_photo_path, marriage_type, kebele_woreda,
    husband_witness, wife_witness, document, marriage_document_path, witness1_name, witness1_phone, witness1_id, witness2_name, witness2_phone, witness2_id, witness3_name, witness3_phone, witness3_id
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)' ;

$stmt = $conn->prepare($sql);
if ($stmt) {
    $trackingId = 'MARRIAGE-' . $year . '-' . str_pad((string)time(), 4, '0', STR_PAD_LEFT);
    $applicationNumber = 'MAR-' . $year . '-' . str_pad((string)time(), 4, '0', STR_PAD_LEFT);
    $status = 'Pending';
    $paymentStatus = 'Unpaid';
    $feeAmount = '150.00';

    $values = [
        $userName,
        'Marriage',
        $husbandName,
        $marriageDate,
        $placeOfMarriage,
        $husbandPhone,
        $trackingId,
        $applicationNumber,
        $status,
        $paymentStatus,
        $feeAmount,
        $marriageDocumentPath,
        $husbandName,
        $husbandId,
        $husbandPhone,
        $husbandPhotoPath,
        $wifeName,
        $wifeId,
        $wifePhone,
        $wifePhotoPath,
        $marriageType,
        $kebeleWoreda,
        $witness1Name,
        $witness2Name,
        $marriageDocumentPath,
        $marriageDocumentPath,
        $witness1Name,
        $witness1Phone,
        $witness1Id,
        $witness2Name,
        $witness2Phone,
        $witness2Id,
        $witness3Name,
        $witness3Phone,
        $witness3Id
    ];
    $types = str_repeat('s', count($values));
    $stmt->bind_param($types, ...$values);

    if ($stmt->execute()) {
        $insertId = $conn->insert_id;
        $trackingId = 'MARRIAGE-' . $year . '-' . str_pad((string)$insertId, 4, '0', STR_PAD_LEFT);
        $applicationNumber = 'MAR-' . $year . '-' . str_pad((string)$insertId, 4, '0', STR_PAD_LEFT);
        $updateSql = 'UPDATE vital_events SET tracking_id = ?, application_number = ? WHERE id = ?';
        $updateStmt = $conn->prepare($updateSql);
        if ($updateStmt) {
            $updateStmt->bind_param('ssi', $trackingId, $applicationNumber, $insertId);
            $updateStmt->execute();
            $updateStmt->close();
        }
        $conn->query('COMMIT');
        header('Location: marriage_registration.php?success=1&tracking_id=' . urlencode($trackingId) . '&application_number=' . urlencode($applicationNumber));
        exit();
    }

    $conn->query('ROLLBACK');
    $stmt->close();
    header('Location: marriage_registration.php?notice=error');
    exit();
}

$conn->close();
header('Location: marriage_registration.php?notice=error');
exit();
