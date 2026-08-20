<?php
session_start();
include "database/connection.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$data = null;
$serviceSource = 'ID Application';

if ($id > 0) {
    if ($type === 'vital') {
        $stmt = $conn->prepare("SELECT * FROM vital_events WHERE id = ? LIMIT 1");
        $serviceSource = 'Vital Event';
    } elseif ($type === 'renewal') {
        $stmt = $conn->prepare("SELECT * FROM id_renewals WHERE id = ? LIMIT 1");
        $serviceSource = 'ID Renewal';
    } else {
        $stmt = $conn->prepare("SELECT * FROM id_applications WHERE id = ? LIMIT 1");
        $serviceSource = 'ID Application';
    }

    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    if (!$data && $type === '') {
        $stmt = $conn->prepare("SELECT * FROM vital_events WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($data) {
                $serviceSource = 'Vital Event';
                $type = 'vital';
            }
        }
    }

    if (!$data && $type === '') {
        $stmt = $conn->prepare("SELECT * FROM id_renewals WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($data) {
                $serviceSource = 'ID Renewal';
                $type = 'renewal';
            }
        }
    }
}

if (!$data || strtolower((string)($data['payment_status'] ?? '')) !== 'paid') {
    die("❌ ምንም ዓይነት የተከፈለ የክፍያ ደረሰኝ አልተገኘም!");
}

$firstName = trim((string)($data['first_name'] ?? $data['firstname'] ?? $data['full_name'] ?? $data['name'] ?? $data['user_name'] ?? $data['person_name'] ?? ''));
$lastName = trim((string)($data['last_name'] ?? $data['lastname'] ?? ''));
$fullName = trim($firstName . ' ' . $lastName);
if ($fullName === '') {
    $fullName = trim((string)($data['fullname'] ?? $data['name'] ?? $data['user_name'] ?? $data['person_name'] ?? 'Applicant'));
}
if ($fullName === '') {
    $fullName = 'Applicant';
}

$serviceType = 'General Service';
if ($serviceSource === 'ID Application') {
    $serviceType = 'New ID Application';
} elseif ($serviceSource === 'Vital Event') {
    $serviceType = htmlspecialchars($data['event_type'] ?? 'Vital Event', ENT_QUOTES, 'UTF-8');
} elseif ($serviceSource === 'ID Renewal') {
    $serviceType = 'ID Renewal';
}

$phone = htmlspecialchars($data['phone'] ?? $data['email'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
$amountPaid = '100 ETB';
if ($serviceSource === 'ID Application') {
    $amountPaid = (isset($data['service_type']) && stripos($data['service_type'], 'Renew') !== false) ? '100 ETB' : '50 ETB';
} elseif ($serviceSource === 'Vital Event') {
    $amountPaid = isset($data['fee_amount']) && trim((string)$data['fee_amount']) !== '' ? htmlspecialchars($data['fee_amount'] . ' ETB', ENT_QUOTES, 'UTF-8') : '150 ETB';
}

$receiptNo = 'REC-2026-00' . intval($data['id']);
$paidDate = htmlspecialchars($data['created_at'] ?? $data['updated_at'] ?? date('Y-m-d H:i'), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt - <?php echo htmlspecialchars($receiptNo, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .receipt-card { background: white; padding: 30px; border-radius: 8px; width: 400px; box-shadow: 0 4px 10px rgba(0,0,0,0.15); border-top: 5px solid #198754; }
        .header { text-align: center; border-bottom: 2px dashed #ccc; padding-bottom: 15px; margin-bottom: 15px; }
        .header h2 { margin: 0; color: #198754; font-size: 22px; }
        .header p { margin: 5px 0 0; font-size: 12px; color: #555; }
        .row { display: flex; justify-content: space-between; margin: 10px 0; font-size: 14px; }
        .row strong { color: #333; }
        .footer { text-align: center; margin-top: 20px; border-top: 2px dashed #ccc; padding-top: 15px; font-size: 12px; color: #666; }
        .btn-print { background: #0d6efd; color: white; border: none; padding: 11px; width: 100%; border-radius: 5px; font-weight: bold; cursor: pointer; margin-top: 18px; }
        @media print { .btn-print { display: none; } body { background: white; } .receipt-card { box-shadow: none; border: 1px solid #ccc; } }
    </style>
</head>
<body>

<div class="receipt-card">
    <div class="header">
        <h2>🧾 E-Kebele Payment Receipt</h2>
        <p>Official Payment Confirmation</p>
    </div>

    <div class="row"><strong>Receipt No:</strong> <span><?php echo $receiptNo; ?></span></div>
    <div class="row"><strong>Applicant Name:</strong> <span><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></span></div>
    <div class="row"><strong>Service Type:</strong> <span><?php echo $serviceType; ?></span></div>
    <div class="row"><strong>Phone:</strong> <span><?php echo $phone; ?></span></div>
    <div class="row"><strong>Amount Paid:</strong> <span style="color: #198754; font-weight: bold;"><?php echo $amountPaid; ?></span></div>
    <div class="row"><strong>Payment Status:</strong> <span style="color: #198754; font-weight: bold;">PAID ✅</span></div>
    <div class="row"><strong>Date:</strong> <span><?php echo $paidDate; ?></span></div>

    <div class="footer">
        <p>ለክፍያዎ እናመሰግናለን!<br>Online ID Card Registration System</p>
    </div>

    <button onclick="window.print()" class="btn-print">🖨️ Print Receipt</button>
</div>

</body>
</html>
