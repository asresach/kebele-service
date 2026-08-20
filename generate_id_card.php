<?php
// Suppress PHP notices and warnings from appearing in the HTML output
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('database/connection.php')) {
    include 'database/connection.php';
} elseif (file_exists('config.php')) {
    include 'config.php';
}
include_once __DIR__ . '/includes/workflow_helpers.php';

// UTF-8 output for Amharic Unicode labels
header('Content-Type: text/html; charset=utf-8');
if (isset($conn) && method_exists($conn, 'set_charset')) {
    $conn->set_charset('utf8mb4');
}

// Accept either numeric primary id or application code via ?id= or ?app_id=
$appInput = trim((string)($_GET['id'] ?? $_GET['app_id'] ?? ''));
if ($appInput === '') {
    die("Please provide a valid application ID.");
}

// Search approved new ID applications first, then approved renewals.
$idInt = 0;
if (ctype_digit($appInput)) {
    $idInt = (int)$appInput;
}

$row = null;
$isRenewal = false;
$stmt = $conn->prepare("SELECT * FROM id_applications WHERE (application_number = ? OR id = ?) LIMIT 1");
if ($stmt) {
    $stmt->bind_param('si', $appInput, $idInt);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
}

if (!$row) {
    $renewalStmt = $conn->prepare("SELECT * FROM id_renewals WHERE (id_number = ? OR id = ?) LIMIT 1");
    if ($renewalStmt) {
        $renewalStmt->bind_param('si', $appInput, $idInt);
        $renewalStmt->execute();
        $renewalResult = $renewalStmt->get_result();
        $row = $renewalResult->fetch_assoc();
        $renewalStmt->close();
        $isRenewal = $row !== null;
    }
}

if (!$row) {
    die("Application not found or not approved.");
}

if ($isRenewal) {
    $row['first_name'] = $row['firstname'] ?? '';
    $row['middle_name'] = $row['middlename'] ?? '';
    $row['last_name'] = $row['lastname'] ?? '';
    $row['date_of_birth'] = $row['dob'] ?? '';
    $row['passport_photo'] = $row['photo_doc'] ?? '';
    $row['application_number'] = $row['id_number'] ?? ('RENEWAL' . ($row['id'] ?? ''));
} else {
    // For new ID applications, ensure passport_photo is set from the appropriate column
    if (!isset($row['passport_photo']) || $row['passport_photo'] === '') {
        $row['passport_photo'] = $row['photo'] ?? $row['passport_photo'] ?? $row['photo_doc'] ?? '';
    }
}

$statusValue = trim((string)($row['status'] ?? ''));
$paymentValue = trim((string)($row['payment_status'] ?? ''));
$isDocumentReady = hasApprovedWorkflowStatus($statusValue) && hasPaidWorkflowStatus($paymentValue);

if (!$isDocumentReady) {
    $statusText = htmlspecialchars((string)($row['status'] ?? 'Pending'), ENT_QUOTES, 'UTF-8');
    die("<div style='text-align:center; padding:50px; font-family:sans-serif;'>\n            <h2 style='color:#d9534f;'>⚠️ ID Card Not Ready!</h2>\n            <p>የማመልከቻዎ ሁኔታ፡ <strong>" . $statusText . "</strong></p>\n            <p>ዲጂታል መታወቂያዎን ማውረድ የሚችሉት ከኦፊሰር አጸድቀ ከክፍያ ተከፍሎ ከሆነ ብቻ ነው.</p>\n            <a href='track.php'>← ተመልሰው ይከታተሉ</a>\n         </div>");
}

// Ensure $id refers to the numeric primary id for downstream uses
$id = isset($row['id']) ? intval($row['id']) : $idInt;

$fullName = trim(($row['first_name'] ?? '') . ' ' . ($row['middle_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
$idNumber = htmlspecialchars($row['application_number'] ?? ('APP' . str_pad($row['id'] ?? $id, 6, '0', STR_PAD_LEFT)), ENT_QUOTES, 'UTF-8');
$genderRaw = trim((string)($row['gender'] ?? $row['sex'] ?? $row['gender_value'] ?? 'Male'));
$genderRawLower = strtolower($genderRaw);
if ($genderRaw === '' || in_array($genderRawLower, ['home', 'house', 'house_number', 'address', 'kebele', 'null', 'none'], true)) {
    $genderRaw = 'Male';
}
$gender = htmlspecialchars($genderRaw, ENT_QUOTES, 'UTF-8');

$rawDob = trim((string)($row['date_of_birth'] ?? $row['birth_date'] ?? ''));
function normalizeDobValue(string $value): string {
    $value = trim(preg_replace('/\s+/', ' ', $value));
    if ($value === '' || strcasecmp($value, 'KNOCK') === 0) {
        return '';
    }
    if (preg_match('/\b\d{4}-\d{2}-\d{2}\b/', $value, $m)) return $m[0];
    if (preg_match('/\b\d{2}\/\d{2}\/\d{4}\b/', $value, $m)) {
        $d = DateTime::createFromFormat('m/d/Y', $m[0]); return $d ? $d->format('Y-m-d') : '';
    }
    if (preg_match('/\b\d{2}-\d{2}-\d{4}\b/', $value, $m)) {
        $d = DateTime::createFromFormat('d-m-Y', $m[0]); return $d ? $d->format('Y-m-d') : '';
    }
    if (preg_match('/\b\d{4}\/\d{2}\/\d{2}\b/', $value, $m)) {
        $d = DateTime::createFromFormat('Y/m/d', $m[0]); return $d ? $d->format('Y-m-d') : '';
    }
    return '';
}

$dob = normalizeDobValue($rawDob);
if ($dob === '') $dob = 'Not provided';
$dob = htmlspecialchars($dob, ENT_QUOTES, 'UTF-8');

$phoneRaw = trim((string)($row['phone'] ?? $row['contact'] ?? ''));
$phoneValue = htmlspecialchars($phoneRaw !== '' ? $phoneRaw : 'Not provided', ENT_QUOTES, 'UTF-8');
$occupationRaw = trim((string)($row['occupation'] ?? ''));
$occupation = htmlspecialchars($occupationRaw !== '' ? $occupationRaw : 'Resident', ENT_QUOTES, 'UTF-8');
$nationality = htmlspecialchars($row['nationality'] ?? 'Ethiopian', ENT_QUOTES, 'UTF-8');
$emergencyNameRaw = trim((string)($row['emergency_name'] ?? $row['emergency_contact_name'] ?? ''));
$emergencyRelationRaw = trim((string)($row['emergency_relation'] ?? $row['emergency_contact_relation'] ?? ''));
$emergencyPhoneRaw = trim((string)($row['emergency_phone'] ?? $row['emergency_contact_phone'] ?? ''));
$emergencyContact = implode(' | ', array_filter([
    $emergencyNameRaw !== '' ? $emergencyNameRaw : 'Not provided',
    $emergencyRelationRaw,
    $emergencyPhoneRaw !== '' ? $emergencyPhoneRaw : 'Not provided'
]));
$emergencyContact = htmlspecialchars($emergencyContact, ENT_QUOTES, 'UTF-8');
$issuerName = htmlspecialchars((string)($row['issuing_authority'] ?? 'Kebele Administration'), ENT_QUOTES, 'UTF-8');
$coatOfArmsDataUri = '';
$coatOfArmsPath = __DIR__ . '/images/ethiopia_coat_of_arms.png';
if (file_exists($coatOfArmsPath)) {
    $coatMime = function_exists('mime_content_type') ? mime_content_type($coatOfArmsPath) : 'image/png';
    $coatData = @file_get_contents($coatOfArmsPath);
    if ($coatData !== false) {
        $coatOfArmsDataUri = 'data:' . ($coatMime ?: 'image/png') . ';base64,' . base64_encode($coatData);
    }
}

$kebeleLogoDataUri = '';
$kebeleLogoPath = file_exists(__DIR__ . '/images/kebele_logo.png')
    ? __DIR__ . '/images/kebele_logo.png'
    : __DIR__ . '/images/logo.svg';
if (file_exists($kebeleLogoPath)) {
    $logoMime = strtolower((string)pathinfo($kebeleLogoPath, PATHINFO_EXTENSION)) === 'svg'
        ? 'image/svg+xml'
        : (function_exists('mime_content_type') ? mime_content_type($kebeleLogoPath) : 'image/png');
    $logoData = @file_get_contents($kebeleLogoPath);
    if ($logoData !== false) {
        $kebeleLogoDataUri = 'data:' . ($logoMime ?: 'image/png') . ';base64,' . base64_encode($logoData);
    }
}

$raw_address = implode(', ', array_filter([
    $row['region'] ?? '',
    $row['zone'] ?? '',
    $row['woreda'] ?? '',
    $row['kebele'] ?? ''
]));

$addressParts = array_map('trim', explode(',', $raw_address));
$addressParts = array_values(array_unique(array_filter($addressParts, static function ($part) {
    return $part !== '';
})));
$address = htmlspecialchars(implode(', ', $addressParts), ENT_QUOTES, 'UTF-8');

if ($address === '') {
    $address = htmlspecialchars((string)($row['address'] ?? 'Not provided'), ENT_QUOTES, 'UTF-8');
}

$issueDateRaw = trim((string)($row['application_date'] ?? $row['created_at'] ?? ''));
if ($issueDateRaw === '') {
    $issueDateRaw = date('Y-m-d');
}
$issueDate = date('Y-m-d', strtotime($issueDateRaw));
$expiryDate = date('Y-m-d', strtotime($issueDateRaw . ' +5 years'));

$photoFile = trim((string)($row['passport_photo'] ?? ''));
$base64Image = '';

if ($photoFile !== '') {
    // Remove any leading uploads/ or backslash path prefix to avoid duplicate values like
    // uploads/uploads/cam_... which would otherwise create a non-existent path.
    $cleanPhotoFile = preg_replace('/^uploads[\/\\\\]+/i', '', $photoFile);

    $photoFullPath = '';
    $candidates = [
        __DIR__ . '/uploads/' . $cleanPhotoFile,
        __DIR__ . '/' . ltrim($photoFile, '/\\'),
        $photoFile
    ];

    foreach ($candidates as $candidate) {
        if (!empty($candidate) && file_exists($candidate)) {
            $photoFullPath = $candidate;
            break;
        }
    }

    // Convert photo to Base64 data URI
    if ($photoFullPath !== '' && file_exists($photoFullPath)) {
        $imgData = @file_get_contents($photoFullPath);
        if ($imgData !== false) {
            $imgMime = @mime_content_type($photoFullPath);
            if ($imgMime === false) $imgMime = 'image/jpeg';
            $base64Image = 'data:' . $imgMime . ';base64,' . base64_encode($imgData);
        }
    }
}

$qrText = "ID:" . $idNumber . "|Name:" . $fullName . "|Phone:" . $phoneValue;
$qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qrText);
?>
<!DOCTYPE html>
<html lang="am" translate="no" class="notranslate">
<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <title>Digital ID Card - Print</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f0f2f5; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .action-btns { margin-bottom: 25px; display: flex; gap: 15px; }
        .btn { padding: 10px 22px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 14px; transition: 0.2s; }
        .btn-print { background: #198754; color: white; }
        .btn-back { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; }
        .id-card { width: 600px; height: 390px; background: #ffffff; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.15); position: relative; overflow: hidden; border: 1px solid #dcdcdc; }
        .card-header { background: linear-gradient(135deg, #0d6efd, #0b5ed7); color: white; min-height: 70px; padding: 10px 15px; display: flex; align-items: center; justify-content: space-between; gap: 15px; border-bottom: 3px solid #ffca28; }
        .header-copy { flex: 1; text-align: center; }
        .card-header h3 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.8px; font-weight: 700; }
        .card-header p { font-size: 10px; opacity: 0.9; margin-top: 2px; }
        .header-logo { width: 48px; height: 48px; flex: 0 0 48px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,0.8); border-radius: 6px; background: rgba(255,255,255,0.96); overflow: hidden; }
        .header-logo img { width: 100%; height: 100%; object-fit: contain; padding: 3px; }
        .flag-fallback { width: 40px; height: 28px; border: 1px solid #adb5bd; background: linear-gradient(to bottom, #078930 0 33.33%, #fcd116 33.33% 66.66%, #da121a 66.66%); position: relative; }
        .flag-fallback::after { content: ''; position: absolute; width: 13px; height: 13px; border-radius: 50%; background: #0f47af; border: 1px solid #fff; left: 12px; top: 6px; }
        .logo-fallback { width: 35px; height: 35px; border: 2px solid #0f4c81; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #0f4c81; font-size: 9px; font-weight: 800; }
        .card-body { display: flex; padding: 13px 15px; gap: 15px; height: calc(100% - 132px); }
        .left-col { width: 120px; display: flex; flex-direction: column; align-items: center; justify-content: space-between; }
        .photo-frame { width: 110px; height: 125px; border-radius: 6px; border: 2px solid #0d6efd; overflow: hidden; background: #e9ecef; }
        .photo-frame img { width: 100%; height: 100%; object-fit: cover; }
        .qr-box { width: 65px; height: 65px; }
        .qr-box img { width: 100%; height: 100%; }
        .right-col { flex: 1; display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px; font-size: 10px; align-content: start; }
        .info-group.full-width { grid-column: span 2; }
        .info-label { font-size: 8px; color: #6c757d; text-transform: uppercase; font-weight: 600; display: block; margin-bottom: 1px; }
        .info-val { font-weight: 700; color: #212529; word-break: break-word; }
        .info-val.highlight { color: #0d6efd; font-size: 12px; }
        .card-footer { position: absolute; bottom: 0; left: 0; right: 0; height: 62px; background: #f8f9fa; border-top: 1px dashed #dee2e6; display: flex; align-items: center; justify-content: space-between; padding: 5px 15px; font-size: 8px; color: #495057; }
        .issuer-block { text-align: center; min-width: 155px; }
        .issuer-name { display: block; font-weight: 700; color: #212529; margin-bottom: 2px; }
        .signature-line { display: block; border-bottom: 1px solid #495057; min-width: 105px; margin: 7px auto 2px; }
        .stamp-mark { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border: 2px solid #198754; border-radius: 50%; color: #198754; font-size: 7px; font-weight: 700; text-align: center; transform: rotate(-10deg); }
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: white; padding: 0; justify-content: flex-start; }
            .action-btns { display: none; }
            .id-card { box-shadow: none; border: 1px solid #999; margin: 20px auto; }
            .card-header, .header-logo, .flag-fallback, .logo-fallback { display: flex !important; visibility: visible !important; }
            .header-logo img { display: block !important; visibility: visible !important; width: 100% !important; height: 100% !important; }
        }
    </style>
</head>
<body>

    <div class="action-btns">
        <button class="btn btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
        <a href="track.php" class="btn btn-back">← Back</a>
    </div>

    <div class="id-card">
        <div class="card-header">
            <div class="header-logo" aria-label="Federal Democratic Republic of Ethiopia emblem">
                <?php if ($coatOfArmsDataUri !== ''): ?>
                    <img src="<?php echo htmlspecialchars($coatOfArmsDataUri, ENT_QUOTES, 'UTF-8'); ?>" alt="Ethiopian coat of arms">
                <?php else: ?>
                    <span class="flag-fallback" role="img" aria-label="Ethiopian flag"></span>
                <?php endif; ?>
            </div>
            <div class="header-copy">
                <h3 class="notranslate">Federal Democratic Republic of Ethiopia</h3>
                <p class="notranslate">National Digital ID Card / የብሔራዊ ዲጂታል መታወቂያ</p>
            </div>
            <div class="header-logo" aria-label="Kebele administration logo">
                <?php if ($kebeleLogoDataUri !== ''): ?>
                    <img src="<?php echo htmlspecialchars($kebeleLogoDataUri, ENT_QUOTES, 'UTF-8'); ?>" alt="Kebele administration logo">
                <?php else: ?>
                    <span class="logo-fallback">ID</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-body">
            <div class="left-col">
                <div class="photo-frame">
                    <?php if (!empty($base64Image)): ?>
                        <img src="<?php echo htmlspecialchars($base64Image, ENT_QUOTES, 'UTF-8'); ?>" alt="Applicant Photo" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#6c757d;font-size:11px;text-align:center;">No Photo</div>
                    <?php endif; ?>
                </div>
                <div class="qr-box">
                    <img src="<?php echo htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="QR">
                </div>
            </div>

            <div class="right-col">
                <div class="info-group full-width">
                    <span class="info-label notranslate">FULL NAME / ሙሉ ስም</span>
                    <span class="info-val" style="font-size:13px;"><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label notranslate">ID NUMBER / መታወቂያ ቁጥር</span>
                    <span class="info-val highlight"><?php echo $idNumber; ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label notranslate">GENDER / ጾታ</span>
                    <span class="info-val"><?php echo $gender; ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label notranslate">DATE OF BIRTH / የትውልድ ዘመን</span>
                    <span class="info-val"><?php echo $dob; ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label notranslate">PHONE / ስልክ ቁጥር</span>
                    <span class="info-val"><?php echo $phoneValue; ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label notranslate">OCCUPATION / ሙያ</span>
                    <span class="info-val"><?php echo $occupation; ?></span>
                </div>

                <div class="info-group">
                    <span class="info-label notranslate">NATIONALITY / ዜግነት</span>
                    <span class="info-val"><?php echo $nationality; ?></span>
                </div>

                <div class="info-group full-width">
                    <span class="info-label notranslate">ADDRESS / አድራሻ</span>
                    <span class="info-val"><?php echo $address; ?></span>
                </div>

                <div class="info-group full-width">
                    <span class="info-label notranslate">EMERGENCY CONTACT / የአደጋ ጊዜ ተጠሪ</span>
                    <span class="info-val"><?php echo $emergencyContact; ?></span>
                </div>
            </div>
        </div>

        <div class="card-footer">
            <div>
                <strong>Issued:</strong> <?php echo $issueDate; ?> | <strong>Expiry:</strong> <?php echo $expiryDate; ?>
                <span>(Digitally Signed)</span>
            </div>
            <div class="issuer-block">
                <span class="issuer-name"><?php echo $issuerName; ?></span>
                <span class="signature-line"></span>
                <span>Authorized Officer / የተፈራረመ ኦፊሰር</span>
            </div>
            <div class="stamp-mark">OFFICIAL<br>STAMP</div>
        </div>
    </div>

</body>
<style>
    /* Hide non-printable elements when printing */
    @media print {
        .no-print, button, .download-btn, .action-buttons {
            display: none !important;
        }
    }
</style>

<script>
    // Automatically open the print dialog when the document loads
    window.onload = function() {
        window.print();
    };
</script>
</html>
