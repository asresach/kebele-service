<?php
// Suppress PHP notices and warnings from appearing in the HTML output
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();
include "database/connection.php";
include_once __DIR__ . '/includes/workflow_helpers.php';

$id = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($id)) {
    die("<h2 style='color:red; text-align:center; margin-top:50px;'>Invalid Request! No ID provided.</h2>");
}

$record = null;
$table = 'vital_events';

// Search by Database Primary ID or Tracking ID/Application Number
$sql = "SELECT * FROM `$table` WHERE id = ? OR tracking_id = ? OR application_number = ? LIMIT 1";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param('iss', $id, $id, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $record = $result->fetch_assoc();
    }
    $stmt->close();
}

if (!$record) {
    die("<h2 style='color:red; text-align:center; margin-top:50px;'>Certificate Not Found!</h2>");
}

// Normalize status and payment info using the required workflow gate.
$status = $record['status'] ?? $record['application_status'] ?? 'Pending';
$paymentStatus = $record['payment_status'] ?? 'Unpaid';

$isDocumentReady = hasApprovedWorkflowStatus($status) && hasPaidWorkflowStatus($paymentStatus);
$isApproved = hasApprovedWorkflowStatus($status);
$isPaid = hasPaidWorkflowStatus($paymentStatus);

if (!$isDocumentReady) {
    echo '<h2 style="color:orange; text-align:center; margin-top:50px;">⚠️ This certificate is not available for printing yet.</h2>';
    echo '<p style="text-align:center;">Approval and payment are required before printing or downloading this document.</p>';
    echo '<p style="text-align:center;">Status: ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . ' | Payment: ' . htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p style="text-align:center;"><a href="track.php">Go back to Track Page</a></p>';
    exit();
}

$canPrintCertificate = true;

// Build a friendly full name when applicable
$childName = trim((string)($record['person_name'] ?? $record['first_name'] ?? ''));
$fatherName = trim((string)($record['father_name'] ?? $record['middle_name'] ?? ''));
$grandFatherName = trim((string)($record['grand_father_name'] ?? $record['last_name'] ?? ''));
$fullName = implode(' ', array_filter([$childName, $fatherName, $grandFatherName]));
if (empty(trim($fullName))) {
    $fullName = $record['full_name'] ?? $record['applicant_name'] ?? $record['husband_name'] ?? $record['wife_name'] ?? 'N/A';
}

$eventType = strtoupper($record['event_type'] ?? 'BIRTH');
$appNo = $record['tracking_id'] ?? $record['application_number'] ?? ('VE-' . str_pad($record['id'], 5, '0', STR_PAD_LEFT));
$eventDate = $record['event_date'] ?? $record['dob'] ?? $record['created_at'] ?? date('Y-m-d');
$place = $record['place_of_event'] ?? $record['place'] ?? $record['place_of_birth'] ?? 'Not Specified';
$issuedDate = $record['updated_at'] ?? date('Y-m-d H:i:s');

// Convert photos to Base64 data URIs to avoid CORS/file path issues
function convertPhotoToBase64($photoPath) {
    if (empty($photoPath)) return '';
    
    $candidates = [
        __DIR__ . '/uploads/' . ltrim($photoPath, '/\\'),
        __DIR__ . '/' . $photoPath,
        'uploads/' . ltrim($photoPath, '/\\'),
        $photoPath
    ];
    
    foreach ($candidates as $candidate) {
        if (file_exists($candidate)) {
            $imgData = @file_get_contents($candidate);
            if ($imgData !== false) {
                $imgMime = @mime_content_type($candidate);
                if ($imgMime === false) $imgMime = 'image/jpeg';
                return 'data:' . $imgMime . ';base64,' . base64_encode($imgData);
            }
        }
    }
    return '';
}

$flagDataUri = convertPhotoToBase64('images/ethiopia_flag.png');
$agencyLogoDataUri = convertPhotoToBase64('images/logo.svg');
$stampDataUri = convertPhotoToBase64('images/official_stamp.png');

$birthPhotoPath = trim((string)($record['photo'] ?? $record['child_photo'] ?? $record['birth_photo'] ?? ''));
$photoBase64 = convertPhotoToBase64($birthPhotoPath);
$photoHtml = '';
if ($photoBase64 !== '') {
    $photoHtml = '<div style="margin-top:20px;text-align:center;"><strong>Attached Photo:</strong><br><img src="' . htmlspecialchars($photoBase64, ENT_QUOTES, 'UTF-8') . '" alt="Event Photo" style="max-width:220px;max-height:220px;margin-top:8px;border:1px solid #ccc;border-radius:8px;"></div>';
}
$birthParentName = trim((string)($record['father_full_name'] ?? $record['husband_name'] ?? $record['father_name'] ?? $record['parent_name'] ?? $record['user_name'] ?? $record['applicant_name'] ?? ''));
$birthParentName = $birthParentName !== '' ? $birthParentName : 'Not provided';
$birthChildName = trim((string)($record['full_name'] ?? $record['person_name'] ?? $fullName));
$birthChildName = $birthChildName !== '' ? $birthChildName : 'Not provided';
$birthDate = trim((string)($record['dob'] ?? $record['event_date'] ?? $eventDate));
$birthPlace = trim((string)($record['place_of_birth'] ?? $record['place'] ?? $place));
$birthGender = trim((string)($record['gender'] ?? 'Not provided'));
$fatherNationality = trim((string)($record['father_nationality'] ?? 'Not provided'));
$motherName = trim((string)($record['mother_full_name'] ?? $record['wife_name'] ?? $record['mother_name'] ?? 'Not provided'));
$motherNationality = trim((string)($record['mother_nationality'] ?? 'Not provided'));
$birthAddress = implode(', ', array_filter([
    trim((string)($record['region'] ?? '')),
    trim((string)($record['zone'] ?? '')),
    trim((string)($record['woreda'] ?? '')),
    trim((string)($record['country'] ?? ''))
]));
$birthAddress = $birthAddress !== '' ? $birthAddress : 'Not provided';
$registrationDate = trim((string)($record['registration_date'] ?? $record['created_at'] ?? 'Not provided'));
$registrarName = trim((string)($record['registrar_name'] ?? $record['user_name'] ?? 'Not provided'));

$signatureHtml = '';
$signatureImage = '';
$possibleSignatures = glob(__DIR__ . '/uploads/signature*.png');
if ($possibleSignatures && count($possibleSignatures) > 0) {
    usort($possibleSignatures, function ($a, $b) {
        return filemtime($b) <=> filemtime($a);
    });
    $signatureImage = $possibleSignatures[0];
}

if ($signatureImage && file_exists($signatureImage)) {
    $signatureBase64 = convertPhotoToBase64(basename($signatureImage));
    if ($signatureBase64 !== '') {
        $signatureHtml = '<div style="margin-top:20px;text-align:center;"><img src="' . htmlspecialchars($signatureBase64, ENT_QUOTES, 'UTF-8') . '" alt="Authorized Officer Signature" style="max-width:240px;max-height:120px;margin-top:10px;"></div>';
    }
}

$husbandPhotoPath = trim((string)($record['husband_photo_path'] ?? $record['husband_photo'] ?? ''));
$husbandPhotoBase64 = $husbandPhotoPath !== '' ? convertPhotoToBase64($husbandPhotoPath) : '';
$wifePhotoPath = trim((string)($record['wife_photo_path'] ?? $record['wife_photo'] ?? ''));
$wifePhotoBase64 = $wifePhotoPath !== '' ? convertPhotoToBase64($wifePhotoPath) : '';
$husbandDisplayName = trim((string)($record['husband_name'] ?? ($record['husband_full_name'] ?? 'N/A')));
$wifeDisplayName = trim((string)($record['wife_name'] ?? ($record['wife_full_name'] ?? 'N/A')));
$husbandDisplayName = ucwords(strtolower($husbandDisplayName));
$wifeDisplayName = ucwords(strtolower($wifeDisplayName));
$husbandIdNo = trim((string)($record['husband_id'] ?? 'N/A'));
$wifeIdNo = trim((string)($record['wife_id'] ?? 'N/A'));
$husbandPhoneText = trim((string)($record['husband_phone'] ?? $record['husband_mobile'] ?? 'N/A'));
$wifePhoneText = trim((string)($record['wife_phone'] ?? $record['wife_mobile'] ?? 'N/A'));
$marriageTypeText = trim((string)($record['marriage_type'] ?? 'N/A'));
$kebeleWoredaText = trim((string)($record['kebele_woreda'] ?? $record['kebele'] ?? 'N/A'));
$paymentAmount = isset($record['fee_amount']) && trim((string)$record['fee_amount']) !== '' ? number_format((float)$record['fee_amount'], 2) . ' ETB' : 'N/A';
$issuedDate = date('Y-m-d');
$qrText = 'Reg No: ' . $appNo . ' | Husband: ' . $husbandDisplayName . ' | Wife: ' . $wifeDisplayName;
$qrCodeUrl = 'https://quickchart.io/qr?text=' . urlencode($qrText) . '&size=140';

$certificateTitle = strtoupper($eventType) . ' CERTIFICATE';
if (strcasecmp($eventType, 'BIRTH') === 0) {
    $certificateTitle = 'BIRTH CERTIFICATE / የልደት ማረጋገጫ';
} elseif (strcasecmp($eventType, 'MARRIAGE') === 0) {
    $certificateTitle = 'MARRIAGE CERTIFICATE / የጋብቻ ማረጋገጫ';
} elseif (strcasecmp($eventType, 'DEATH') === 0) {
    $certificateTitle = 'DEATH CERTIFICATE / የሞት ማረጋገጫ';
} elseif (strcasecmp($eventType, 'DIVORCE') === 0) {
    $certificateTitle = 'DIVORCE CERTIFICATE / የፍቺ ማረጋገጫ';
}

$divorceApplicantName = ucwords(strtolower(trim((string)($record['user_name'] ?? $record['applicant_name'] ?? 'N/A'))));
$divorceSpouseName = ucwords(strtolower(trim((string)($record['spouse_name'] ?? 'N/A'))));
$divorceEventDate = trim((string)($record['event_date'] ?? 'N/A'));
$divorcePlaceOfEvent = ucwords(strtolower(trim((string)($record['place'] ?? 'N/A'))));
$divorceKebeleWoreda = ucwords(strtolower(trim((string)($record['kebele_woreda'] ?? 'N/A'))));
$divorceRegNo = trim((string)($record['tracking_id'] ?? $record['application_number'] ?? 'DIV-' . sprintf('%04d', (int)($record['id'] ?? 0))));
$divorceIssuedDate = date('Y-m-d');
$divorceQrText = 'Divorce Reg No: ' . $divorceRegNo . ' | Applicant: ' . $divorceApplicantName;
$divorceQrCodeUrl = 'https://quickchart.io/qr?text=' . urlencode($divorceQrText) . '&size=140';
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($eventType); ?> Certificate - <?php echo htmlspecialchars($appNo); ?></title>
<style>
    @page { size: auto; margin: 0mm; }
    @media print {
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        .no-print { display: none !important; }
        body { background: none; margin: 20mm; padding: 0; }
        .certificate-container { border: 6px double #1a4314 !important; box-shadow: none !important; }
        .cert-card { box-shadow: none !important; margin: 0 auto !important; border: 3px solid #000 !important; width: 100% !important; }
    }

    body { font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f9; margin: 0; padding: 30px; }
    .certificate-container { max-width: 800px; margin: 0 auto; background: #fff; padding: 25px; border-radius: 6px; box-shadow: 0 6px 18px rgba(2,6,23,0.08); }
    .cert-header { text-align: center; border-bottom: 2px solid #e6eef6; padding-bottom: 12px; margin-bottom: 18px; }
    .certificate-heading { display:flex; align-items:center; justify-content:space-between; gap:16px; border-bottom:2px solid #f1c40f; padding-bottom:10px; }
    .certificate-heading-copy { flex:1; text-align:center; }
    .certificate-logo { width:60px; height:44px; flex:0 0 60px; display:flex; align-items:center; justify-content:center; background:#fff; border:1px solid #cbd5e1; border-radius:5px; overflow:hidden; }
    .certificate-logo img { display:block; width:100%; height:100%; object-fit:contain; padding:3px; }
    .flag-fallback { width:52px; height:34px; border:1px solid #94a3b8; background:linear-gradient(to bottom, #078930 0 33.33%, #fcd116 33.33% 66.66%, #da121a 66.66%); position:relative; }
    .flag-fallback::after { content:''; position:absolute; width:15px; height:15px; border-radius:50%; background:#0f47af; border:1px solid #fff; left:18px; top:8px; }
    .agency-fallback { width:34px; height:34px; border:2px solid #0f4c81; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#0f4c81; font-size:9px; font-weight:800; }
    .stamp-fallback { width:88px; height:88px; border:3px solid #198754; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#198754; font-size:10px; font-weight:800; text-align:center; transform:rotate(-10deg); }
    .cert-header h3 { margin: 0; font-size: 16px; color: #0f172a; }
    .cert-header h4 { margin: 4px 0; font-size: 14px; color: #334155; }
    .cert-title { font-size: 20px; color: #1e3a8a; margin-top: 6px; }
    .section-title { background-color: #f8fafc; padding: 6px 10px; border-left: 4px solid #0d6efd; font-weight: 700; margin-bottom: 12px; font-size: 13px; }
    .info-row { display: flex; justify-content: space-between; margin-bottom: 8px; padding-bottom: 4px; border-bottom: 1px dashed #e2e8f0; }
    .info-label { font-weight: 600; color: #475569; }
    .info-value { font-weight: 700; color: #0f172a; }

    .cert-body { font-size: 15px; color: #0f172a; }
    .birth-details-grid { display:grid; grid-template-columns:1fr 1fr; gap:0 24px; }
    @media (max-width: 640px) { .birth-details-grid { grid-template-columns:1fr; } }
    .child-photo-container { width:120px; height:140px; margin:0 auto 18px; border:2px solid #1e3a8a; border-radius:4px; overflow:hidden; display:flex; align-items:center; justify-content:center; background:#e2e8f0; }
    .child-photo-container img { display:block; width:100%; height:100%; object-fit:cover; object-position:center; }
    .certify-text { text-align: center; font-weight: 700; margin-bottom: 12px; }

    .people-row { display:flex; justify-content: space-around; text-align: center; margin-bottom: 18px; gap: 20px; }
    .person-card { flex:1; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e6eef6; }
    .person-card img { width:110px; height:110px; object-fit: cover; border-radius:6px; border:1px solid #cbd5e1; margin-bottom:8px; }
    .cert-details-table { width:100%; border-collapse: collapse; margin-top: 10px; }
    .cert-details-table td { padding: 8px 10px; font-size: 14px; border-bottom: 1px dashed #e6eef6; }
    .cert-details-table td.label { font-weight:700; width:35%; color:#0f172a; }

    .cert-footer { margin-top: 18px; display:flex; justify-content:space-between; align-items:center; }
    .btn-print { background:#0284c7; color:#fff; padding:10px 18px; border-radius:6px; border:none; cursor:pointer; font-weight:700; }

    .cert-card {
        width: 100%;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        padding: 40px;
        margin: 30px auto;
        border: 4px double #dc3545;
    }
    .cert-card-header { text-align: center; border-bottom: 2px solid #dc3545; padding-bottom: 15px; margin-bottom: 25px; }
    .cert-card-title { font-weight: bold; color: #dc3545; letter-spacing: 1px; margin-top: 10px; }
    .cert-card-section-title { background-color: #f8f9fa; padding: 5px 10px; border-left: 4px solid #dc3545; font-weight: bold; margin-bottom: 15px; font-size: 14px; }
    .cert-card-info-row { display: flex; justify-content: space-between; margin-bottom: 10px; border-bottom: 1px dashed #eee; padding-bottom: 6px; }
    .cert-card-info-label { font-size: 13px; color: #555; font-weight: 600; }
    .cert-card-info-value { font-size: 14px; color: #000; font-weight: bold; }
</style>
</head>
<body>

<?php if ($isApproved && $isPaid): ?>
    <div class="print-btn-container no-print" style="text-align:center;margin-bottom:18px;">
        <button onclick="window.print()" class="btn-print">🖨️ Print / Save as PDF Certificate</button>
    </div>
<?php else: ?>
    <div class="print-btn-container no-print" style="text-align:center;margin-bottom:18px; background:#fff4e5; color:#7a5200; padding:14px; border-radius:8px; border:1px solid #f5c17b;">
        <strong>Notice:</strong> Printing is only available after admin approval and completed payment.<br>
        Current Status: <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>, Payment Status: <?php echo htmlspecialchars($paymentStatus, ENT_QUOTES, 'UTF-8'); ?>.
    </div>
<?php endif; ?>

<div class="certificate-container">
    <?php if (strcasecmp(trim((string)($record['event_type'] ?? '')), 'Death') === 0): ?>
        <?php $death_doc = !empty($record['document'] ?? '') ? $record['document'] : (!empty($record['photo'] ?? '') ? $record['photo'] : 'uploads/default.png'); ?>
        <div style="margin-bottom: 15px; text-align: center;">
            <img src="<?php echo htmlspecialchars($death_doc, ENT_QUOTES, 'UTF-8'); ?>" alt="Death Document/Photo" width="120" height="120" style="object-fit: cover; border-radius: 50%; border: 3px solid #1e3a8a; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
        </div>
    <?php endif; ?>

    <div class="cert-header certificate-heading">
        <div class="certificate-logo" aria-label="Ethiopian flag">
            <?php if ($flagDataUri !== ''): ?>
                <img src="<?php echo htmlspecialchars($flagDataUri, ENT_QUOTES, 'UTF-8'); ?>" alt="Ethiopian flag">
            <?php else: ?>
                <span class="flag-fallback"></span>
            <?php endif; ?>
        </div>
        <div class="certificate-heading-copy">
            <h3>Federal Democratic Republic of Ethiopia</h3>
            <h4>Vital Events Registration Agency</h4>
            <div class="cert-title"><?php echo htmlspecialchars($certificateTitle, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
        <div class="certificate-logo" aria-label="Agency logo">
            <?php if ($agencyLogoDataUri !== ''): ?>
                <img src="<?php echo htmlspecialchars($agencyLogoDataUri, ENT_QUOTES, 'UTF-8'); ?>" alt="Agency logo">
            <?php else: ?>
                <span class="agency-fallback">ID</span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (strcasecmp(trim((string)($record['event_type'] ?? '')), 'Divorce') === 0): ?>
        <div class="cert-card">
            <div class="cert-card-header">
                <h5 class="fw-bold mb-1 text-dark">Federal Democratic Republic of Ethiopia</h5>
                <h6 class="text-secondary mb-2">Vital Events Registration Agency</h6>
                <h4 class="cert-card-title mb-0">DIVORCE CERTIFICATE / የፍቺ ማረጋገጫ</h4>
            </div>

            <div class="cert-body">
                <div class="cert-card-section-title">Divorce Details / የፍቺ ዝርዝር መረጃ</div>

                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Event Type:</span>
                    <span class="cert-card-info-value text-danger">DIVORCE</span>
                </div>
                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Applicant Name (አመልካች):</span>
                    <span class="cert-card-info-value"><?php echo htmlspecialchars(ucwords(strtolower($divorceApplicantName)), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Spouse Name (የትዳር አጋር):</span>
                    <span class="cert-card-info-value"><?php echo htmlspecialchars(ucwords(strtolower($divorceSpouseName)), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Event Date (የተፋቱበት ቀን):</span>
                    <span class="cert-card-info-value"><?php echo htmlspecialchars($divorceEventDate, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Court Name / Place (ፍርድ ቤት/ቦታ):</span>
                    <span class="cert-card-info-value"><?php echo htmlspecialchars($divorcePlaceOfEvent, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Kebele / Woreda (ቀበሌ/ወረዳ):</span>
                    <span class="cert-card-info-value"><?php echo htmlspecialchars($divorceKebeleWoreda, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="cert-card-info-row">
                    <span class="cert-card-info-label">Application / Reg No:</span>
                    <span class="cert-card-info-value text-dark"><?php echo htmlspecialchars($divorceRegNo, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <div class="row align-items-end mt-5 pt-3 border-top" style="display:flex; align-items:flex-end; justify-content:space-between; gap:20px;">
                <div style="flex:1;">
                    <p class="small text-dark fw-bold mb-1">Date Issued: <?php echo htmlspecialchars($divorceIssuedDate, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="small text-muted mb-4">Official Document Generated Electronically.</p>

                    <div style="border-bottom: 1px solid #333; width: 250px;" class="mb-1"></div>
                    <small class="fw-bold text-dark">Authorized Officer Signature</small>
                </div>
                <div style="text-align:right;">
                    <img src="<?php echo htmlspecialchars($divorceQrCodeUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="QR Code" style="width: 90px; height: 90px;">
                </div>
            </div>
        </div>
    <?php elseif (strcasecmp(trim((string)($record['event_type'] ?? '')), 'Marriage') === 0): ?>
        <div class="cert-body">
            <div class="certify-text">Marriage Registration Certificate / የጋብቻ ምስክር ወረቀት</div>

            <div class="people-row">
                <div class="person-card">
                    <h4 style="margin:6px 0; color:#334155;">Husband / ባል</h4>
                    <?php if (!empty($husbandPhotoBase64)): ?><img src="<?php echo htmlspecialchars($husbandPhotoBase64, ENT_QUOTES, 'UTF-8'); ?>" alt="Husband Photo" style="display:block;margin:0 auto 8px;width:120px;height:120px;object-fit:cover;"><?php else: ?><div style="display:block;margin:0 auto 8px;width:120px;height:120px;background:#e0e0e0;border-radius:4px;"></div><?php endif; ?>
                    <p style="margin:6px 0;"><strong>Name:</strong> <?php echo htmlspecialchars($husbandDisplayName, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p style="margin:4px 0;"><strong>Phone:</strong> <?php echo htmlspecialchars($husbandPhoneText, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>

                <div class="person-card">
                    <h4 style="margin:6px 0; color:#334155;">Wife / ሚስት</h4>
                    <?php if (!empty($wifePhotoBase64)): ?><img src="<?php echo htmlspecialchars($wifePhotoBase64, ENT_QUOTES, 'UTF-8'); ?>" alt="Wife Photo" style="display:block;margin:0 auto 8px;width:120px;height:120px;object-fit:cover;"><?php else: ?><div style="display:block;margin:0 auto 8px;width:120px;height:120px;background:#e0e0e0;border-radius:4px;"></div><?php endif; ?>
                    <p style="margin:6px 0;"><strong>Name:</strong> <?php echo htmlspecialchars($wifeDisplayName, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p style="margin:4px 0;"><strong>Phone:</strong> <?php echo htmlspecialchars($wifePhoneText, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>

            <div class="section-title">Marriage Details / የጋብቻው ዝርዝር</div>
            <div style="background:#f8fafc;padding:12px;border-radius:8px;font-size:14px;line-height:1.6;margin-top:6px;">
                <div class="info-row">
                    <span class="info-label">Marriage Type:</span>
                    <span class="info-value"><?php echo htmlspecialchars($marriageTypeText, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Event Date:</span>
                    <span class="info-value"><?php echo htmlspecialchars($record['event_date'] ?? $record['marriage_date'] ?? $eventDate, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Place of Event:</span>
                    <span class="info-value"><?php echo htmlspecialchars($record['place'] ?? $record['marriage_place'] ?? $place, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Kebele / Woreda:</span>
                    <span class="info-value"><?php echo htmlspecialchars($kebeleWoredaText, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Application / Reg No:</span>
                    <span class="info-value text-danger"><?php echo htmlspecialchars($appNo, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row mt-3">
                    <span class="info-label">Husband's Witness:</span>
                    <span class="info-value"><?php echo htmlspecialchars(($record['husband_witness'] ?? $record['witness1_name'] ?? 'N/A') . ' / ID: ' . ($record['witness1_id'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Wife's Witness:</span>
                    <span class="info-value"><?php echo htmlspecialchars(($record['wife_witness'] ?? $record['witness2_name'] ?? 'N/A') . ' / ID: ' . ($record['witness2_id'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Third Witness:</span>
                    <span class="info-value"><?php echo htmlspecialchars(($record['witness3_name'] ?? 'N/A') . ' / ID: ' . ($record['witness3_id'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>

            <div class="cert-footer" style="margin-top:20px; border-top:1px solid #e2e8f0; padding-top:14px; align-items:flex-end;">
                <div>
                    <p class="small text-dark fw-bold mb-1">Issued Date: <?php echo htmlspecialchars($issuedDate, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="small text-muted mb-3">Official Document Generated Electronically.</p>
                    <div style="border-bottom:1px solid #333; width:250px; margin-bottom:6px;"></div>
                    <small class="fw-bold text-dark">Authorized Officer Signature</small>
                </div>
                <div style="text-align:right;">
                    <img src="<?php echo htmlspecialchars($qrCodeUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="QR Code" style="width:90px;height:90px;">
                </div>
            </div>
        </div>
    <?php elseif (strcasecmp(trim((string)($record['event_type'] ?? '')), 'Birth') === 0): ?>
        <div class="cert-body" style="text-align:center;">
            <div class="child-photo-container">
                <?php if ($photoBase64 !== ''): ?>
                    <img src="<?php echo htmlspecialchars($photoBase64, ENT_QUOTES, 'UTF-8'); ?>" alt="Child Photo">
                <?php else: ?>
                    <div style="color:#475569;font-size:12px;text-align:center;">Child Photo<br>Not Provided</div>
                <?php endif; ?>
            </div>
            <div style="background:#f1f5f9;padding:20px;border-radius:8px;font-size:15px;line-height:1.8;text-align:left;max-width:500px;margin:0 auto;">
                <p><strong>Event Type (የአገልግሎት ዓይነት):</strong> <?php echo htmlspecialchars($record['event_type'] ?? 'Birth'); ?></p>
                <p><strong>Child Name (የሕፃኑ ስም):</strong> <?php echo htmlspecialchars($birthChildName, ENT_QUOTES, 'UTF-8'); ?></p>
                <div class="birth-details-grid">
                    <div>
                        <p><strong>Gender (ጾታ):</strong> <?php echo htmlspecialchars($birthGender, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Father's Name (የአባት ስም):</strong> <?php echo htmlspecialchars($birthParentName, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Father's Nationality (የአባት ዜግነት):</strong> <?php echo htmlspecialchars($fatherNationality, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Date of Birth (የተወለደበት ቀን):</strong> <?php echo htmlspecialchars($birthDate, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div>
                        <p><strong>Mother's Name (የእናት ስም):</strong> <?php echo htmlspecialchars($motherName, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Mother's Nationality (የእናት ዜግነት):</strong> <?php echo htmlspecialchars($motherNationality, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Place of Birth (የተወለደበት ቦታ):</strong> <?php echo htmlspecialchars($birthPlace, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p><strong>Address (አድራሻ):</strong> <?php echo htmlspecialchars($birthAddress, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                <p><strong>Date of Registration (የተመዘገበበት ቀን):</strong> <?php echo htmlspecialchars($registrationDate, ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Registrar Name (መዝጋቢው ስም):</strong> <?php echo htmlspecialchars($registrarName, ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Phone Number (ስልክ ቁጥር):</strong> <?php echo htmlspecialchars($record['phone'] ?? 'N/A'); ?></p>
                <p><strong>Application / Reg No (የመዝገብ ቁጥር):</strong> <?php echo htmlspecialchars($record['tracking_id'] ?? ($record['application_number'] ?? $appNo)); ?></p>
            </div>
        </div>
    <?php elseif (strcasecmp(trim((string)($record['event_type'] ?? '')), 'Death') === 0): ?>
        <div class="cert-body" style="text-align:center;">
            <div style="background:#f1f5f9;padding:20px;border-radius:8px;font-size:15px;line-height:1.8;text-align:left;max-width:500px;margin:0 auto;">
                <p><strong>Event Type (የአገልግሎት ዓይነት):</strong> <?php echo htmlspecialchars($record['event_type'] ?? 'Death'); ?></p>
                <p><strong>Deceased Name (የሟቹ ስም):</strong> <?php echo htmlspecialchars($record['person_name'] ?? $fullName ?? 'N/A'); ?></p>
                <p><strong>Reporter Name (ሪፖርት አድራጊው ስም):</strong> <?php echo htmlspecialchars($record['user_name'] ?? $record['applicant_name'] ?? 'N/A'); ?></p>
                <p><strong>Date of Death (የሞት ቀን):</strong> <?php echo htmlspecialchars($record['event_date'] ?? $eventDate); ?></p>
                <p><strong>Place of Death (የሞቱበት ቦታ):</strong> <?php echo htmlspecialchars($record['place'] ?? $place); ?></p>
                <p><strong>Phone Number (ስልክ ቁጥር):</strong> <?php echo htmlspecialchars($record['phone'] ?? 'N/A'); ?></p>
                <p><strong>Application / Reg No (የመዝገብ ቁጥር):</strong> <?php echo htmlspecialchars($record['tracking_id'] ?? ($record['application_number'] ?? $appNo)); ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="cert-body">
            <div class="certify-text">This is to certify that <span style="font-weight:700;"><?php echo htmlspecialchars($fullName); ?></span></div>
            <table class="cert-details-table">
                <tr><td class="label">Event Type:</td><td><?php echo htmlspecialchars($eventType); ?></td></tr>
                <tr><td class="label">Full Name:</td><td><?php echo htmlspecialchars($fullName); ?></td></tr>
                <tr><td class="label">Event Date:</td><td><?php echo htmlspecialchars($eventDate); ?></td></tr>
                <tr><td class="label">Place of Event:</td><td><?php echo htmlspecialchars($place); ?></td></tr>
                <tr><td class="label">Application / Reg No:</td><td><?php echo htmlspecialchars($appNo); ?></td></tr>
                <tr><td class="label">Date Issued:</td><td><?php echo htmlspecialchars($issuedDate); ?></td></tr>
            </table>
            <?php echo $photoHtml; ?>
        </div>
    <?php endif; ?>

    <div class="cert-footer">
        <div><small style="color:#666;">Official Document Generated Electronically.</small></div>
        <div style="text-align:right;">
            <p style="margin:0;">___________________________</p>
            <p style="margin:0;font-weight:700;">Authorized Officer Signature</p>
        </div>
        <div class="stamp-container" style="text-align:center;">
            <?php if ($stampDataUri !== ''): ?>
                <img src="<?php echo htmlspecialchars($stampDataUri, ENT_QUOTES, 'UTF-8'); ?>" alt="Official Stamp" style="width:100px;height:100px;object-fit:contain;">
            <?php else: ?>
                <span class="stamp-fallback">OFFICIAL<br>STAMP</span>
            <?php endif; ?>
        </div>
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