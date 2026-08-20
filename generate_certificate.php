<?php
session_start();
include 'database/connection.php';

$row = null;
$lookupValue = '';

if (isset($_GET['app']) && trim($_GET['app']) !== '') {
    $lookupValue = trim($_GET['app']);
} elseif (isset($_GET['id']) && trim($_GET['id']) !== '') {
    $lookupValue = trim($_GET['id']);
}

if ($lookupValue !== '') {
    $stmt = $conn->prepare("SELECT * FROM vital_events WHERE tracking_id = ? OR application_number = ? OR id = ? LIMIT 1");
    if ($stmt) {
        $numericId = ctype_digit($lookupValue) ? (int)$lookupValue : 0;
        $stmt->bind_param('ssi', $lookupValue, $lookupValue, $numericId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
        }
        $stmt->close();
    }
}

if (!$row) {
    header('HTTP/1.1 404 Not Found');
    echo '<p>Certificate not found.</p>';
    exit;
}

$status = strtolower((string)($row['status'] ?? 'Pending'));
if ($status !== 'approved') {
    echo '<p>Certificate is not available yet because this application has not been approved.</p>';
    exit;
}

$appNumberDisplay = htmlspecialchars($row['tracking_id'] ?? $row['application_number'] ?? $row['application_no'] ?? $row['app_number'] ?? $row['id'], ENT_QUOTES, 'UTF-8');
$fullName = trim((string)($row['user_name'] ?? '') . ' ' . (string)($row['person_name'] ?? ''));
if ($fullName === '') {
    $fullName = (string)($row['fullname'] ?? $row['name'] ?? 'Applicant');
}
$fullName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
$eventType = htmlspecialchars($row['event_type'] ?? 'Identity', ENT_QUOTES, 'UTF-8');
$createdAt = htmlspecialchars($row['created_at'] ?? date('Y-m-d'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate</title>
    <style>
        body { background: #eef2f7; font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .certificate-box { max-width: 850px; margin: 0 auto; background: #ffffff; padding: 40px; border: 10px solid #003366; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .certificate-box h2, .certificate-box h3, .certificate-box h1 { margin: 0; }
        .certificate-box h2 { font-size: 24px; color: #003366; }
        .certificate-box h3 { font-size: 20px; color: #003366; margin-top: 10px; }
        .certificate-box h1 { font-size: 32px; margin: 30px 0 20px; letter-spacing: 1px; }
        .cert-body { font-size: 18px; line-height: 1.8; color: #333; }
        .cert-body strong { color: #000; }
        .footer-signature { margin-top: 50px; text-align: center; }
        .footer-signature p { margin: 6px 0; }
        .no-print { display: inline-block; margin-top: 30px; padding: 12px 20px; background: #003366; color: #fff; border-radius: 8px; text-decoration: none; }
        @media print { .no-print { display: none; } body { background: #fff; } }
    </style>
</head>
<body>
<div class="certificate-box">
    <h2>FEDERAL DEMOCRATIC REPUBLIC OF ETHIOPIA</h2>
    <h3>Vital Events Registration Agency</h3>
    <hr style="border:none;border-top:3px solid #003366;margin:24px 0;">
    <h1><?php echo strtoupper($eventType); ?> CERTIFICATE</h1>
    <div class="cert-body">
        <p>This is to certify that <strong><?php echo $fullName; ?></strong></p>
        <p>Application Number: <strong><?php echo $appNumberDisplay; ?></strong></p>
        <p>Date of Registration: <strong><?php echo $createdAt; ?></strong></p>
        <p>Status: <strong><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    </div>
    <div class="footer-signature">
        <p>__________________________</p>
        <p>Authorized Signature</p>
    </div>
    <a class="no-print" href="#" onclick="window.print(); return false;">Print / Save as PDF</a>
</div>
<script>
    window.onload = function () {
        window.print();
    };
</script>
</body>
</html>
