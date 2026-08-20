<?php
session_start();
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/database/connection.php';

require_role(['admin', 'officer', 'kebele_officer', 'registrar']);

$id = intval($_GET['id'] ?? 0);
$type = strtolower(trim((string)($_GET['type'] ?? 'new_id')));
$msg = '';

$table = 'id_applications';
if ($type === 'renewal') {
    $table = 'id_renewals';
} elseif ($type === 'vital') {
    $table = 'vital_events';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin_action'])) {
    $newStatus = trim((string)($_POST['status'] ?? 'Pending'));
    $adminFeedback = trim((string)($_POST['admin_feedback'] ?? ''));
    $feeAmount = floatval($_POST['fee_amount'] ?? 0.00);

    $allowedStatuses = ['Pending', 'Approved', 'Payment Verified', 'Completed', 'Rejected'];
    if (!in_array($newStatus, $allowedStatuses, true)) {
        $newStatus = 'Pending';
    }

    $stmt = $conn->prepare("UPDATE `$table` SET status = ?, notification_msg = ?, fee_amount = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param('ssdi', $newStatus, $adminFeedback, $feeAmount, $id);
        if ($stmt->execute()) {
            $msg = 'Application updated successfully!';
        } else {
            $msg = 'Error updating application: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $msg = 'Database error: ' . $conn->error;
    }
}

$stmt = $conn->prepare("SELECT * FROM `$table` WHERE id = ? LIMIT 1");
if (!$stmt) {
    die('Unable to load application data.');
}
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) {
    die('Application not found.');
}

$applicantName = $data['full_name'] ?? $data['person_name'] ?? $data['first_name'] ?? $data['user_name'] ?? 'N/A';
$phone = $data['phone'] ?? $data['contact_number'] ?? 'N/A';
$serviceLabel = $data['event_type'] ?? ($type === 'renewal' ? 'ID Renewal' : ($type === 'vital' ? 'Vital Event' : 'New ID Application'));
$currentStatus = $data['status'] ?? 'Pending';
$paymentStatus = $data['payment_status'] ?? 'Not Paid';
$adminFeedback = $data['notification_msg'] ?? '';
$feeAmount = $data['fee_amount'] ?? '50.00';
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Review Application - E-Kebele Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fa fa-file-alt"></i> Review Application (Admin)</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card shadow-sm p-4">
        <h4 class="text-primary mb-3">Application ID: #<?= (int)($data['id'] ?? 0) ?></h4>
        <hr>

        <div class="row mb-3">
            <div class="col-md-6">
                <p><strong>Name:</strong> <?= htmlspecialchars((string)$applicantName, ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars((string)$phone, ENT_QUOTES, 'UTF-8') ?></p>
                <p><strong>Service / Event Type:</strong> <?= htmlspecialchars((string)$serviceLabel, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="col-md-6">
                <p><strong>Current Status:</strong> <span class="badge bg-info"><?= htmlspecialchars((string)$currentStatus, ENT_QUOTES, 'UTF-8') ?></span></p>
                <p><strong>Payment Status:</strong> <span class="badge bg-success"><?= htmlspecialchars((string)$paymentStatus, ENT_QUOTES, 'UTF-8') ?></span></p>
            </div>
        </div>

        <form method="POST" class="mt-4 p-4 border rounded bg-white">
            <h5 class="mb-3 text-secondary"><i class="fa fa-edit"></i> Admin Decision & Feedback</h5>

            <div class="mb-3">
                <label class="form-label"><strong>Update Status:</strong></label>
                <select name="status" class="form-select">
                    <option value="Pending" <?= strtolower((string)$currentStatus) === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Approved" <?= strtolower((string)$currentStatus) === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="Payment Verified" <?= strtolower((string)$currentStatus) === 'payment verified' ? 'selected' : '' ?>>Payment Verified</option>
                    <option value="Completed" <?= strtolower((string)$currentStatus) === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="Rejected" <?= strtolower((string)$currentStatus) === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label"><strong>Admin Feedback / Note:</strong></label>
                <textarea name="admin_feedback" class="form-control" rows="3" placeholder="Example: The document is valid, the applicant can proceed to collection."><?= htmlspecialchars((string)$adminFeedback, ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label"><strong>Service Fee (ETB):</strong></label>
                <input type="number" step="0.01" min="0" name="fee_amount" class="form-control" value="<?= htmlspecialchars((string)$feeAmount, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <button type="submit" name="update_admin_action" class="btn btn-success"><i class="fa fa-save"></i> Save Changes</button>
        </form>
    </div>
</div>
</body>
</html>
