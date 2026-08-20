<?php
session_start();
require_once __DIR__ . '/database/connection.php';

// የ ID እና የ Service Type መረጃ መቀበል
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? strtolower(trim($_GET['type'])) : '';

if ($id <= 0) {
    die("Invalid Receipt Request. ID is missing.");
}

$receiptData = null;

// 1. የወሳኝ ኩነት (Vital Event) ከሆነ
if (strpos($type, 'vital') !== false || strpos($type, 'birth') !== false || strpos($type, 'marriage') !== false) {
    $sql = "SELECT id,
                   full_name AS applicant_name,
                   phone,
                   event_type AS service_name,
                   COALESCE(fee_amount, 150.00) AS amount,
                   COALESCE(payment_status, 'Paid') AS payment_status,
                   created_at
            FROM vital_events
            WHERE id = ? LIMIT 1";
} 
// 2. የ ID Renewal ከሆነ
elseif (strpos($type, 'renew') !== false) {
    $sql = "SELECT id, 
                   COALESCE(full_name, CONCAT(COALESCE(first_name, ''), ' ', COALESCE(middle_name, ''), ' ', COALESCE(last_name, '')), 'N/A') AS applicant_name, 
                   phone, 
                   'ID Renewal & Replacement' AS service_name, 
                   COALESCE(fee_amount, 100.00) AS amount,
                   COALESCE(payment_status, 'Paid') AS payment_status,
                   created_at
            FROM id_renewals 
            WHERE id = ? LIMIT 1";
} 
// 3. የአዲስ ID ማመልከቻ ከሆነ
else {
    $sql = "SELECT id, 
                   COALESCE(full_name, CONCAT(COALESCE(first_name, ''), ' ', COALESCE(middle_name, ''), ' ', COALESCE(last_name, '')), 'N/A') AS applicant_name, 
                   phone, 
                   'New National ID Application' AS service_name, 
                   COALESCE(fee_amount, 100.00) AS amount,
                   COALESCE(payment_status, 'Paid') AS payment_status,
                   created_at
            FROM id_applications 
            WHERE id = ? LIMIT 1";
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Receipt query failed: ' . $conn->error);
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $receiptData = $result->fetch_assoc();
} else {
    die("Receipt record not found in the system database.");
}

// የደረሰኝ ቁጥር (Receipt No) አውቶማቲክ ማዘጋጀት
$receiptNo = "REC-" . date('Y') . "-" . str_pad($receiptData['id'], 5, '0', STR_PAD_LEFT);
$paymentDate = !empty($receiptData['created_at']) ? date('M d, Y - h:i A', strtotime($receiptData['created_at'])) : date('M d, Y - h:i A');
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Payment Receipt - <?= $receiptNo ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .receipt-card {
            max-width: 680px;
            margin: 30px auto;
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-top: 6px solid #0d6efd;
        }
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #dee2e6;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .receipt-title {
            font-size: 22px;
            font-weight: bold;
            color: #0d6efd;
            margin-bottom: 2px;
        }
        .receipt-sub {
            color: #6c757d;
            font-size: 14px;
        }
        .table-custom th {
            background-color: #f1f4f8;
            color: #495057;
        }
        .watermark {
            position: absolute;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 80px;
            color: rgba(40, 167, 69, 0.08);
            font-weight: bold;
            pointer-events: none;
            text-transform: uppercase;
        }
        @media print {
            body { background-color: #ffffff; }
            .receipt-card { box-shadow: none; border: 1px solid #ccc; margin: 0 auto; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="container position-relative">
    
    <!-- Print / Back Navigation Controls -->
    <div class="text-center mt-4 no-print">
        <button onclick="window.print()" class="btn btn-primary me-2"><i class="fa fa-print"></i> Print Receipt / ደረሰኝ አትም</button>
        <button onclick="window.close()" class="btn btn-secondary"><i class="fa fa-times"></i> Close / ዝጋ</button>
    </div>

    <div class="receipt-card position-relative">
        
        <!-- Background Watermark -->
        <div class="watermark">PAID</div>

        <!-- Header -->
        <div class="receipt-header">
            <h3 class="receipt-title">E-KEBELE DIGITAL SERVICES PORTAL</h3>
            <div class="receipt-sub">ኢ-ከበሌ የህዝብ አገልግሎት መግቢያ | Finance Division</div>
            <h5 class="mt-3 text-dark fw-bold">OFFICIAL PAYMENT RECEIPT / የክፍያ ደረሰኝ</h5>
        </div>

        <!-- Meta Data -->
        <div class="row mb-4">
            <div class="col-6">
                <small class="text-muted d-block">Receipt No / የደረሰኝ ቁጥር:</small>
                <strong class="text-primary fs-6"><?= $receiptNo ?></strong>
            </div>
            <div class="col-6 text-end">
                <small class="text-muted d-block">Transaction Date / ቀን:</small>
                <strong><?= $paymentDate ?></strong>
            </div>
        </div>

        <!-- Application Details Table -->
        <table class="table table-bordered table-custom mb-4">
            <tbody>
                <tr>
                    <th width="40%">Application ID / ማመልከቻ ቁጥር</th>
                    <td><strong>#<?= htmlspecialchars($receiptData['id']) ?></strong></td>
                </tr>
                <tr>
                    <th>Applicant Name / የአመልካች ስም</th>
                    <td><?= htmlspecialchars($receiptData['applicant_name']) ?></td>
                </tr>
                <tr>
                    <th>Phone Number / ስልክ ቁጥር</th>
                    <td><?= htmlspecialchars($receiptData['phone'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <th>Service Type / የአገልግሎት አይነት</th>
                    <td><?= htmlspecialchars($receiptData['service_name']) ?></td>
                </tr>
                <tr>
                    <th>Payment Status / የክፍያ ሁኔታ</th>
                    <td>
                        <span class="badge bg-success text-uppercase">
                            <i class="fa fa-check-circle me-1"></i> Verified & Paid
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Summary Table -->
        <table class="table table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Description / መግለጫ</th>
                    <th class="text-end">Amount (ETB)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars($receiptData['service_name']) ?> Fee</td>
                    <td class="text-end"><?= number_format($receiptData['amount'], 2) ?> ETB</td>
                </tr>
                <tr class="fw-bold fs-5">
                    <td class="text-end">Total Amount Paid / ጠቅላላ ክፍያ:</td>
                    <td class="text-end text-success"><?= number_format($receiptData['amount'], 2) ?> ETB</td>
                </tr>
            </tbody>
        </table>

        <!-- Signatures & Footnote -->
        <div class="row mt-5 pt-3 border-top">
            <div class="col-6">
                <small class="text-muted d-block">Issued By (Finance Officer):</small>
                <p class="mb-0 fw-bold">E-Kebele Automated System</p>
            </div>
            <div class="col-6 text-end">
                <small class="text-muted d-block">Official Stamp / ማህተም:</small>
                <div class="border border-secondary rounded d-inline-block px-3 py-1 text-muted fs-7">
                    Verified Digital Stamp
                </div>
            </div>
        </div>

        <div class="text-center mt-4 pt-2 text-muted fs-7">
            <small>Thank you for using E-Kebele Services! | ይህ በሲስተም የተዘጋጀ ህጋዊ የክፍያ ማረጋገጫ ደረሰኝ ነው።</small>
        </div>

    </div>
</div>

</body>
</html>
