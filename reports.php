<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$total_approved = $conn->query("SELECT COUNT(*) AS total FROM id_applications WHERE status = 'Approved'")->fetch_assoc()['total'];

$income_sql = "SELECT SUM(fee_amount) AS total_income FROM (
    SELECT COALESCE(fee_amount, 0) AS fee_amount FROM id_applications WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
    UNION ALL
    SELECT 100.00 AS fee_amount FROM id_renewals WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
    UNION ALL
    SELECT COALESCE(fee_amount, 0) AS fee_amount FROM vital_events WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
) AS combined_payments";
$income_result = $conn->query($income_sql);
$income_row = $income_result ? $income_result->fetch_assoc() : null;
$total_revenue = (float)($income_row['total_income'] ?? 0);

$total_paid_sql = "SELECT COUNT(*) AS total FROM (
    SELECT id FROM id_applications WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
    UNION ALL
    SELECT id FROM id_renewals WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
    UNION ALL
    SELECT id FROM vital_events WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
) AS combined_paid";
$total_paid_result = $conn->query($total_paid_sql);
$total_paid_row = $total_paid_result ? $total_paid_result->fetch_assoc() : null;
$total_paid = (int)($total_paid_row['total'] ?? 0);

$recent_payments = $conn->query("SELECT app_id, applicant_name, fee_amount, payment_status FROM (
    SELECT application_number AS app_id, CONCAT(COALESCE(first_name, ''), ' ', COALESCE(middle_name, ''), ' ', COALESCE(last_name, '')) AS applicant_name, COALESCE(fee_amount, 0) AS fee_amount, payment_status
    FROM id_applications WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
    UNION ALL
    SELECT COALESCE(id_number, CONCAT('REN-', id)) AS app_id, CONCAT(COALESCE(firstname, ''), ' ', COALESCE(middlename, ''), ' ', COALESCE(lastname, '')) AS applicant_name, 100.00 AS fee_amount, payment_status
    FROM id_renewals WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
    UNION ALL
    SELECT COALESCE(tracking_id, application_number, CONCAT('BIRTH-', id)) AS app_id, COALESCE(full_name, user_name, person_name, CONCAT(COALESCE(husband_name, ''), ' ', COALESCE(wife_name, ''))) AS applicant_name, COALESCE(fee_amount, 0) AS fee_amount, payment_status
    FROM vital_events WHERE LOWER(TRIM(payment_status)) IN ('paid', 'verified')
) AS paid_records ORDER BY app_id DESC LIMIT 10");
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>E-Kebele | System Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fa-solid fa-chart-line me-2"></i> የሲስተሙ አጠቃላይ ሪፖርት (E-Kebele Reports)</h2>
        <div class="no-print">
            <button onclick="window.print()" class="btn btn-success me-2"><i class="fa-solid fa-print"></i> Print Report</button>
            <a href="javascript:history.back()" class="btn btn-secondary">ተመለስ</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card bg-success text-white p-3 shadow-sm">
                <h6>የጸደቁ መታወቂያዎች</h6>
                <h3 class="fw-bold"><?php echo (int)($total_approved ?? 0); ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white p-3 shadow-sm">
                <h6>የተረጋገጡ ክፍያዎች</h6>
                <h3 class="fw-bold"><?php echo (int)($total_paid ?? 0); ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-primary text-white p-3 shadow-sm">
                <h6>አጠቃላይ የተሰበሰበ ገቢ</h6>
                <h3 class="fw-bold"><?php echo number_format((float)($total_revenue ?? 0), 2); ?> ETB</h3>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">የተከፈሉ ክፍያዎች ዝርዝር</div>
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0 text-center">
                <thead class="table-light">
                    <tr>
                        <th>App ID</th>
                        <th>የአመልካች ስም</th>
                        <th>የክፍያ መጠን</th>
                        <th>ሁኔታ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent_payments && $recent_payments->num_rows > 0): ?>
                        <?php while ($row = $recent_payments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string)($row['app_id'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-start"><?php echo htmlspecialchars((string)($row['applicant_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars((string)($row['fee_amount'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?> ETB</td>
                                <td><span class="badge bg-success"><?php echo htmlspecialchars((string)($row['payment_status'] ?? 'Paid'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="py-3 text-muted">ምንም የተረጋገጠ ክፍያ አልተገኘም።</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
