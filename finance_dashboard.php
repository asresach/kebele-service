<?php
session_start();
require_once __DIR__ . '/rbac.php';

if (!has_role('finance')) {
    header('Location: login.php');
    exit();
}

if (file_exists(__DIR__ . '/database/connection.php')) {
    require_once __DIR__ . '/database/connection.php';
} else {
    header('Location: login.php');
    exit();
}

// Get approved-but-unpaid records from new ID applications, renewals, and vital events.
// This matches the real workflow: officer approval comes first, then payment is collected in finance.
$pending_payments = $conn->query(
    "SELECT 
        id,
        application_number AS app_id,
        CONCAT(COALESCE(first_name, ''), ' ', COALESCE(middle_name, ''), ' ', COALESCE(last_name, '')) AS applicant_name,
        phone,
        COALESCE(service_type, 'New ID Application') AS service_type,
        fee_amount,
        payment_status,
        status,
        'id_application' AS record_type
    FROM id_applications
        WHERE status IN ('Approved', 'Approved - Pending Payment')
            AND (
                    payment_status IS NULL
                    OR LOWER(TRIM(payment_status)) IN ('', 'unpaid', 'pending', 'payment expected', 'payment is expected')
                    OR LOWER(payment_status) LIKE '%unpaid%'
                    OR LOWER(payment_status) LIKE '%expected%'
            )

    UNION ALL

    SELECT 
        id,
        COALESCE(id_number, CONCAT('REN-', id)) AS app_id,
        COALESCE(
            NULLIF(CONCAT(COALESCE(firstname, ''), ' ', COALESCE(middlename, ''), ' ', COALESCE(lastname, '')), ' '),
            'N/A'
        ) AS applicant_name,
        phone,
        'ID Renewal & Replacement' AS service_type,
        100.00 AS fee_amount,
        payment_status,
        status,
        'id_renewal' AS record_type
    FROM id_renewals
        WHERE status IN ('Approved', 'Approved - Pending Payment')
            AND (
                    payment_status IS NULL
                    OR LOWER(TRIM(payment_status)) IN ('', 'unpaid', 'pending', 'payment expected', 'payment is expected')
                    OR LOWER(payment_status) LIKE '%unpaid%'
                    OR LOWER(payment_status) LIKE '%expected%'
            )

    UNION ALL

    SELECT 
        id,
        COALESCE(tracking_id, application_number, CONCAT('BIRTH-', id)) AS app_id,
        COALESCE(
            full_name,
            NULLIF(CONCAT(COALESCE(husband_name, ''), ' ', COALESCE(wife_name, '')), ' '),
            COALESCE(person_name, ''),
            COALESCE(user_name, 'N/A')
        ) AS applicant_name,
        phone,
        CONCAT('Vital Event - ', event_type) AS service_type,
        COALESCE(fee_amount, 0) AS fee_amount,
        payment_status,
        status,
        'vital_event' AS record_type
    FROM vital_events
        WHERE status IN ('Approved', 'Approved - Pending Payment')
            AND (
                    payment_status IS NULL
                    OR LOWER(TRIM(payment_status)) IN ('', 'unpaid', 'pending', 'payment expected', 'payment is expected')
                    OR LOWER(payment_status) LIKE '%unpaid%'
                    OR LOWER(payment_status) LIKE '%expected%'
            )

    ORDER BY id DESC"
);

// Get verified payments across new ID applications, renewals, and vital events.
// Keep backward compatibility with older rows while the main workflow uses Approved + Paid.
$verified_payments = $conn->query(
    "SELECT 
        id,
        application_number AS app_id,
        COALESCE(CONCAT(COALESCE(first_name, ''), ' ', COALESCE(middle_name, ''), ' ', COALESCE(last_name, '')), 'N/A') AS applicant_name,
        fee_amount,
        payment_status,
        status,
        'id_application' AS record_type,
        COALESCE(service_type, 'New ID Application') AS service_type
    FROM id_applications
    WHERE status IN ('Approved', 'Ready for Collection', 'Completed', 'Payment Verified') AND payment_status IN ('Paid', 'Verified')

    UNION ALL

    SELECT 
        id,
        COALESCE(id_number, CONCAT('REN-', id)) AS app_id,
        COALESCE(
            NULLIF(CONCAT(COALESCE(firstname, ''), ' ', COALESCE(middlename, ''), ' ', COALESCE(lastname, '')), ' '),
            'N/A'
        ) AS applicant_name,
        100.00 AS fee_amount,
        payment_status,
        status,
        'id_renewal' AS record_type,
        'ID Renewal & Replacement' AS service_type
    FROM id_renewals
    WHERE status IN ('Approved', 'Ready for Collection', 'Completed', 'Payment Verified') AND payment_status IN ('Paid', 'Verified')

    UNION ALL

    SELECT 
        id,
        COALESCE(tracking_id, application_number, CONCAT('BIRTH-', id)) AS app_id,
        COALESCE(
            full_name,
            NULLIF(CONCAT(COALESCE(husband_name, ''), ' ', COALESCE(wife_name, '')), ' '),
            COALESCE(person_name, ''),
            COALESCE(user_name, 'N/A')
        ) AS applicant_name,
        COALESCE(fee_amount, 0) AS fee_amount,
        payment_status,
        status,
        'vital_event' AS record_type,
        CONCAT('Vital Event - ', event_type) AS service_type
    FROM vital_events
    WHERE status IN ('Approved', 'Ready for Collection', 'Completed', 'Payment Verified') AND payment_status IN ('Paid', 'Verified')

    ORDER BY id DESC"
);

// Calculate Revenue Summary
$todayRevenue = 0;
$monthlyRevenue = 0;

// Today's revenue from ID applications
$todayIdResult = $conn->query(
    "SELECT COALESCE(SUM(fee_amount), 0) AS total 
     FROM id_applications 
     WHERE status IN ('Ready for Collection', 'Payment Verified') AND payment_status = 'Paid' AND DATE(created_at) = CURDATE()"
);
if ($todayIdResult) {
    $todayIdRow = $todayIdResult->fetch_assoc();
    $todayRevenue += (float)($todayIdRow['total'] ?? 0);
}

// Today's revenue from vital events (assume 150 ETB per event)
$todayVitalResult = $conn->query(
    "SELECT COUNT(*) AS count 
     FROM vital_events 
     WHERE status IN ('Ready for Collection', 'Payment Verified') AND payment_status = 'Paid' AND DATE(created_at) = CURDATE()"
);
if ($todayVitalResult) {
    $todayVitalRow = $todayVitalResult->fetch_assoc();
    $todayRevenue += (int)($todayVitalRow['count'] ?? 0) * 150;
}

// Today's revenue from ID renewals
$todayRenewalResult = $conn->query(
    "SELECT COUNT(*) * 100.00 AS total
     FROM id_renewals
     WHERE status IN ('Ready for Collection', 'Payment Verified') AND payment_status = 'Paid' AND DATE(created_at) = CURDATE()"
);
if ($todayRenewalResult) {
    $todayRenewalRow = $todayRenewalResult->fetch_assoc();
    $todayRevenue += (float)($todayRenewalRow['total'] ?? 0);
}

// Monthly revenue from ID applications
$monthlyIdResult = $conn->query(
    "SELECT COALESCE(SUM(fee_amount), 0) AS total 
     FROM id_applications 
     WHERE status IN ('Ready for Collection', 'Payment Verified') AND payment_status = 'Paid' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"
);
if ($monthlyIdResult) {
    $monthlyIdRow = $monthlyIdResult->fetch_assoc();
    $monthlyRevenue += (float)($monthlyIdRow['total'] ?? 0);
}

// Monthly revenue from vital events
$monthlyVitalResult = $conn->query(
    "SELECT COUNT(*) AS count 
     FROM vital_events 
     WHERE status IN ('Ready for Collection', 'Payment Verified') AND payment_status = 'Paid' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"
);
if ($monthlyVitalResult) {
    $monthlyVitalRow = $monthlyVitalResult->fetch_assoc();
    $monthlyRevenue += (int)($monthlyVitalRow['count'] ?? 0) * 150;
}

// Monthly revenue from ID renewals
$monthlyRenewalResult = $conn->query(
    "SELECT COUNT(*) * 100.00 AS total
     FROM id_renewals
     WHERE status IN ('Ready for Collection', 'Payment Verified') AND payment_status = 'Paid' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())"
);
if ($monthlyRenewalResult) {
    $monthlyRenewalRow = $monthlyRenewalResult->fetch_assoc();
    $monthlyRevenue += (float)($monthlyRenewalRow['total'] ?? 0);
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finance Dashboard - E-Kebele</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f3f4f6; }
        .page-wrap { max-width: 1200px; margin: 30px auto; }
        .card-section { margin-bottom: 28px; }
        .table th, .table td { vertical-align: middle; }
        .badge-status { display: inline-block; padding: 6px 10px; border-radius: 999px; font-size: 12px; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-paid { background: #d1e7dd; color: #0f5132; }
        .border-left-success { border-left: 4px solid #28a745 !important; }
        .border-left-info { border-left: 4px solid #17a2b8 !important; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-success px-4">
    <a class="navbar-brand fw-bold" href="#">E-Kebele | Finance Module</a>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-white">Welcome, <?php echo htmlspecialchars($_SESSION['user'] ?? ($_SESSION['name'] ?? 'Finance Officer')); ?></span>
        <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
    </div>
</nav>

<div class="page-wrap">
    <h3 class="mb-4 text-center border-bottom pb-3">Finance & Payment Officer Dashboard</h3>

    <?php if (isset($_SESSION['flash_success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['flash_error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?>
        </div>
    <?php endif; ?>

    <!-- SECTION 1: Payment Verification -->
    <div class="card card-section shadow-sm">
        <div class="card-header bg-primary text-white fw-bold">Payment Verification</div>
        <div class="card-body">
            <p class="text-muted mb-3">Review pending payment records and confirm successful transaction verification.</p>
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>App ID</th>
                        <th>Applicant Name</th>
                        <th>Phone</th>
                        <th>Service Type</th>
                        <th>Payment Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pending_payments && $pending_payments->num_rows > 0): ?>
                        <?php while ($row = $pending_payments->fetch_assoc()): ?>
                            <?php
                                $status = trim((string)($row['status'] ?? 'Pending'));
                                $paymentStatus = trim((string)($row['payment_status'] ?? 'Unpaid'));
                                $serviceType = trim((string)($row['service_type'] ?? 'ID Service'));
                                $applicantName = trim((string)($row['applicant_name'] ?? ''));
                                $recordType = trim((string)($row['record_type'] ?? 'id_application'));
                                if ($applicantName === '') {
                                    $applicantName = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['middle_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));
                                }
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars((string)($row['app_id'] ?? $row['application_number'] ?? $row['id'] ?? 'N/A')); ?></strong></td>
                                <td><?php echo htmlspecialchars($applicantName !== '' ? $applicantName : 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars((string)($row['phone'] ?? 'N/A')); ?></td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        <?php echo htmlspecialchars($serviceType === '' ? 'ID Service' : $serviceType); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge-status status-pending">
                                        <?php echo htmlspecialchars($paymentStatus === '' ? $status : $paymentStatus); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="verify_payment.php?id=<?php echo (int)($row['id'] ?? 0); ?>&type=<?php echo htmlspecialchars($recordType); ?>"
                                       class="btn btn-success btn-sm"
                                       onclick="return confirm('Confirm that payment has been received and verified?');">
                                        <i class="fa-solid fa-check-double me-1"></i> Confirm
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4"><i class="fa-solid fa-inbox me-2"></i>No pending payments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 2: Receipts & Confirmed Transactions -->
    <div class="card card-section shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">Receipts</div>
        <div class="card-body">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>App ID</th>
                        <th>Applicant Name</th>
                        <th>Service Type</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($verified_payments && $verified_payments->num_rows > 0): ?>
                        <?php while ($row = $verified_payments->fetch_assoc()): ?>
                            <?php
                                $verifiedApplicantName = trim((string)($row['applicant_name'] ?? 'N/A'));
                                $recordType = trim((string)($row['record_type'] ?? 'id_application'));
                                $serviceType = trim((string)($row['service_type'] ?? 'ID Service'));
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars((string)($row['app_id'] ?? $row['application_number'] ?? $row['id'] ?? 'N/A')); ?></strong></td>
                                <td><?php echo htmlspecialchars($verifiedApplicantName); ?></td>
                                <td>
                                    <span class="badge bg-info text-dark"><?php echo htmlspecialchars($serviceType); ?></span>
                                </td>
                                <td><span class="badge-status status-paid">Payment Verified</span></td>
                                <td>
                                    <a href="print_receipt.php?id=<?php echo (int)($row['id'] ?? 0); ?>&type=<?php echo htmlspecialchars($recordType); ?>" 
                                       class="btn btn-outline-primary btn-sm" 
                                       target="_blank" 
                                       title="Print Payment Receipt">
                                        <i class="fa-solid fa-print me-1"></i> Print Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4"><i class="fa-solid fa-inbox me-2"></i>No verified payments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 3: Revenue Summary -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-left-success">
                <div class="card-body">
                    <h6 class="text-muted mb-2"><i class="fa-solid fa-calendar-day me-2"></i>Today's Revenue</h6>
                    <h3 class="text-success fw-bold"><?php echo number_format($todayRevenue, 2); ?> ETB</h3>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm border-left-info">
                <div class="card-body">
                    <h6 class="text-muted mb-2"><i class="fa-solid fa-chart-line me-2"></i>Monthly Revenue</h6>
                    <h3 class="text-info fw-bold"><?php echo number_format($monthlyRevenue, 2); ?> ETB</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION 4: Reports Summary -->
    <div class="card card-section shadow-sm">
        <div class="card-header bg-secondary text-white fw-bold">Revenue Reports</div>
        <div class="card-body">
            <p class="mb-3 text-muted">Track daily and monthly revenue totals for completed ID and payment transactions.</p>
            <a href="reports.php" class="btn btn-info text-white">View Revenue Reports</a>
        </div>
    </div>
</div>

</body>
</html>
