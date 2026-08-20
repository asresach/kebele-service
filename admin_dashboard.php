<?php
session_start();
require_once __DIR__ . '/database/connection.php';

// 1. የስታቲስቲክስ ቁጥሮች ስብስብ (Totals)
$totalUsers = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'] ?? 0;

$pendingNewIDs = $conn->query("SELECT COUNT(*) AS count FROM id_applications WHERE LOWER(status) LIKE '%pending%'")->fetch_assoc()['count'] ?? 0;

$pendingRenewals = $conn->query("SELECT COUNT(*) AS count FROM id_renewals WHERE LOWER(status) LIKE '%pending%'")->fetch_assoc()['count'] ?? 0;

$pendingVitals = $conn->query("SELECT COUNT(*) AS count FROM vital_events WHERE LOWER(status) LIKE '%pending%'")->fetch_assoc()['count'] ?? 0;

$approvedCards = $conn->query("
    SELECT (
        (SELECT COUNT(*) FROM id_applications WHERE LOWER(status) IN ('approved', 'completed', 'payment verified')) +
        (SELECT COUNT(*) FROM id_renewals WHERE LOWER(status) IN ('approved', 'completed', 'payment verified')) +
        (SELECT COUNT(*) FROM vital_events WHERE LOWER(status) IN ('approved', 'completed', 'payment verified'))
    ) AS total
")->fetch_assoc()['total'] ?? 0;

// 2. የጠየቁትን ዳታ ማምጣት (Fetching Applications)
$newIdApps = $conn->query("SELECT * FROM id_applications ORDER BY id DESC LIMIT 10");

$renewalFeedbackExists = false;
$renewalFeedbackCheck = $conn->query("SHOW COLUMNS FROM id_renewals LIKE 'user_feedback'");
if ($renewalFeedbackCheck && $renewalFeedbackCheck->num_rows > 0) {
    $renewalFeedbackExists = true;
}

$renewalSelect = "SELECT id, CONCAT(COALESCE(firstname, ''), ' ', COALESCE(middlename, ''), ' ', COALESCE(lastname, '')) AS applicant_name, id_number AS old_id_number, phone, status";
if ($renewalFeedbackExists) {
    $renewalSelect .= ", user_feedback";
}
$renewalSelect .= " FROM id_renewals ORDER BY id DESC LIMIT 10";
$renewalApps = $conn->query($renewalSelect);

$vitalApps = $conn->query("SELECT * FROM vital_events ORDER BY id DESC LIMIT 10");

$feedbackCount = 0;
$feedbackCountResult = $conn->query("SELECT COUNT(*) AS total FROM feedback");
if ($feedbackCountResult && $feedbackCountResult->num_rows > 0) {
    $feedbackCount = (int)($feedbackCountResult->fetch_assoc()['total'] ?? 0);
}

function normalizePhoneForDisplay($value)
{
    $digits = preg_replace('/\D+/', '', trim((string) $value));
    if ($digits === '') {
        return 'N/A';
    }

    if (strlen($digits) === 8) {
        $digits = '09' . $digits;
    }

    if (strlen($digits) === 9 && $digits[0] !== '0') {
        $digits = '0' . $digits;
    }

    if (preg_match('/^(09|07)/', $digits) && strlen($digits) === 10) {
        return $digits;
    }

    return $digits;
}

function buildDisplayName($row, $preferredKeys = ['full_name', 'person_name', 'applicant_name', 'first_name'])
{
    foreach ($preferredKeys as $key) {
        if (!isset($row[$key])) {
            continue;
        }

        $value = trim((string) $row[$key]);
        if ($value !== '' && strtolower($value) !== 'n/a') {
            return $value;
        }
    }

    $firstName = trim((string)($row['first_name'] ?? ''));
    $middleName = trim((string)($row['middle_name'] ?? ''));
    $lastName = trim((string)($row['last_name'] ?? ''));
    $combined = trim($firstName . ' ' . $middleName . ' ' . $lastName);

    return $combined !== '' ? $combined : 'N/A';
}

function resolveVitalDisplayName($row)
{
    $eventType = strtolower(trim((string)($row['event_type'] ?? '')));
    $fullName = trim((string)($row['full_name'] ?? ''));
    $personName = trim((string)($row['person_name'] ?? ''));
    $relatedName = trim((string)($row['husband_name'] ?? $row['wife_name'] ?? $row['father_name'] ?? $row['mother_name'] ?? ''));

    if ($eventType === 'birth' && $fullName !== '') {
        return $fullName;
    }

    if ($personName !== '') {
        return $personName;
    }

    if ($fullName !== '') {
        return $fullName;
    }

    if ($relatedName !== '') {
        return $relatedName;
    }

    return 'N/A';
}

function getDocumentStatusBadge($row)
{
    $requiredFields = ['passport_photo', 'birth_certificate', 'residence_letter'];
    $missing = [];

    foreach ($requiredFields as $field) {
        $value = trim((string)($row[$field] ?? ''));
        if ($value === '' || strtolower($value) === 'null') {
            $missing[] = ucfirst(str_replace('_', ' ', $field));
        }
    }

    if ($missing === []) {
        return ['label' => '✓ Complete', 'class' => 'bg-success'];
    }

    return ['label' => '✗ Incomplete: ' . implode(', ', $missing), 'class' => 'bg-danger'];
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>E-Kebele Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .stat-card { border-radius: 10px; border: none; color: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .bg-users { background: linear-gradient(45deg, #17a2b8, #117a8b); }
        .bg-approved { background: linear-gradient(45deg, #28a745, #218838); }
        .bg-pending { background: linear-gradient(45deg, #ffc107, #d39e00); }
        .bg-vitals { background: linear-gradient(45deg, #6f42c1, #5a32a3); }
        .card-header-custom { background-color: #343a40; color: #fff; font-weight: bold; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">E-Kebele Admin Dashboard</a>
        <div class="d-flex flex-wrap gap-2">
            <a href="manage_users.php" class="btn btn-outline-light"><i class="fa fa-user-plus"></i> Add Staff</a>
            <a href="manage_fees.php" class="btn btn-outline-light"><i class="fa fa-money-bill"></i> Service Fees</a>
            <a href="admin_feedbacks.php" class="relative bg-gray-800 text-white px-3 py-1.5 rounded hover:bg-gray-700 text-sm font-medium">
                💬 User Feedbacks
                <?php if ($feedbackCount > 0): ?>
                    <span class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full"><?= $feedbackCount > 9 ? '9+' : $feedbackCount ?></span>
                <?php endif; ?>
            </a>
            <a href="logout.php" class="btn btn-danger"><i class="fa fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="container my-4">

    <!-- Top Statistics Summary -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stat-card bg-users p-3">
                <h5>Total Users</h5>
                <h2><?= $totalUsers ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-approved p-3">
                <h5>Approved Documents</h5>
                <h2><?= $approvedCards ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-pending p-3">
                <h5>Pending New IDs</h5>
                <h2><?= $pendingNewIDs ?></h2>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card bg-vitals p-3">
                <h5>Pending Vital Events</h5>
                <h2><?= $pendingVitals ?></h2>
            </div>
        </div>
    </div>

    <h4 class="mb-3 text-secondary"><i class="fa fa-compass"></i> Admin Dedicated Queues</h4>

    <!-- 1. Applications for New ID Requests -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header card-header-custom">
            <i class="fa fa-id-card"></i> 1. Applications for New ID Requests
        </div>
        <div class="card-body p-0">
            <table class="table table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>App ID</th>
                        <th>Applicant Name</th>
                        <th>Phone Number</th>
                        <th>Document Status</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($newIdApps && $newIdApps->num_rows > 0): ?>
                        <?php while($row = $newIdApps->fetch_assoc()): ?>
                            <?php
                                $status = htmlspecialchars($row['status']);
                                $statusLower = strtolower($status);
                                $statusClass = 'bg-warning text-dark';
                                $docStatus = getDocumentStatusBadge($row);
                                
                                if ($statusLower === 'payment verified' || $statusLower === 'completed') {
                                    $statusClass = 'bg-success';
                                } elseif ($statusLower === 'approved' || strpos($statusLower, 'approved') !== false) {
                                    $statusClass = 'bg-info';
                                } elseif ($statusLower === 'rejected') {
                                    $statusClass = 'bg-danger';
                                } elseif ($statusLower === 'pending') {
                                    $statusClass = 'bg-warning text-dark';
                                }
                            ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= htmlspecialchars(buildDisplayName($row, ['full_name', 'first_name'])) ?></td>
                                <td><?= htmlspecialchars(normalizePhoneForDisplay($row['phone'] ?? '')) ?></td>
                                <td><span class="badge <?= $docStatus['class'] ?>"><?= htmlspecialchars($docStatus['label']) ?></span></td>
                                <td><span class="badge <?= $statusClass ?>"><?= $status ?></span></td>
                                <td>
                                    <a href="view_application.php?id=<?= $row['id'] ?>&type=new_id" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted p-3">No new ID applications found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. Renewals for ID Renewal Requests -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header card-header-custom">
            <i class="fa fa-sync"></i> 2. ID Renewal Requests
        </div>
        <div class="card-body p-0">
            <table class="table table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Applicant Name</th>
                        <th>Old ID Number</th>
                        <th>Status</th>
                        <?php if ($renewalFeedbackExists): ?>
                            <th>User Feedback</th>
                        <?php endif; ?>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($renewalApps && $renewalApps->num_rows > 0): ?>
                        <?php while($row = $renewalApps->fetch_assoc()): ?>
                            <?php
                                $status = htmlspecialchars($row['status']);
                                $statusLower = strtolower($status);
                                $statusClass = 'bg-warning text-dark';
                                
                                if ($statusLower === 'payment verified' || $statusLower === 'completed') {
                                    $statusClass = 'bg-success';
                                } elseif ($statusLower === 'approved' || strpos($statusLower, 'approved') !== false) {
                                    $statusClass = 'bg-info';
                                } elseif ($statusLower === 'rejected') {
                                    $statusClass = 'bg-danger';
                                } elseif ($statusLower === 'pending') {
                                    $statusClass = 'bg-warning text-dark';
                                }

                                $applicantName = trim((string)($row['applicant_name'] ?? ''));
                                if ($applicantName === '') {
                                    $applicantName = trim((string)($row['firstname'] ?? '') . ' ' . (string)($row['middlename'] ?? '') . ' ' . (string)($row['lastname'] ?? ''));
                                }
                                $applicantName = $applicantName !== '' ? $applicantName : 'N/A';
                                $oldId = $row['old_id_number'] ?? $row['id_number'] ?? 'N/A';
                            ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($applicantName) ?></td>
                                <td><?= htmlspecialchars($oldId) ?></td>
                                <td><span class="badge <?= $statusClass ?>"><?= $status ?></span></td>
                                <?php if ($renewalFeedbackExists): ?>
                                    <td>
                                        <?php if (!empty($row['user_feedback'])): ?>
                                            <span class="badge bg-info text-dark"><?= htmlspecialchars($row['user_feedback']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">No feedback</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <a href="view_application.php?id=<?= $row['id'] ?>&type=renewal" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="<?= $renewalFeedbackExists ? 6 : 5 ?>" class="text-center text-muted p-3">No renewal requests found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. Vital Events Requests -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header card-header-custom">
            <i class="fa fa-file-invoice"></i> 3. Vital Events Requests (Birth, Marriage, Divorce, Death)
        </div>
        <div class="card-body p-0">
            <table class="table table-hover table-striped mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Applicant/Person Name</th>
                        <th>Event Type</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($vitalApps && $vitalApps->num_rows > 0): ?>
                        <?php while($row = $vitalApps->fetch_assoc()): ?>
                            <?php
                                $status = htmlspecialchars($row['status']);
                                $statusLower = strtolower($status);
                                $statusClass = 'bg-warning text-dark';
                                $vitalDisplayName = resolveVitalDisplayName($row);
                                $relatedName = trim((string)($row['husband_name'] ?? $row['wife_name'] ?? $row['father_name'] ?? $row['mother_name'] ?? ''));
                                if ($relatedName !== '' && $relatedName !== $vitalDisplayName) {
                                    $vitalDisplayName .= ' / Related: ' . $relatedName;
                                }
                                
                                if ($statusLower === 'payment verified' || $statusLower === 'completed') {
                                    $statusClass = 'bg-success';
                                } elseif ($statusLower === 'approved' || strpos($statusLower, 'approved') !== false) {
                                    $statusClass = 'bg-info';
                                } elseif ($statusLower === 'rejected') {
                                    $statusClass = 'bg-danger';
                                } elseif ($statusLower === 'pending') {
                                    $statusClass = 'bg-warning text-dark';
                                }
                            ?>
                            <tr>
                                <td>#<?= $row['id'] ?></td>
                                <td><?= htmlspecialchars($vitalDisplayName) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($row['event_type'] ?? 'Vital Event') ?></span></td>
                                <td><span class="badge <?= $statusClass ?>"><?= $status ?></span></td>
                                <td>
                                    <a href="view_application.php?id=<?= $row['id'] ?>&type=vital" class="btn btn-sm btn-primary">Review</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center text-muted p-3">No vital events requests found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
