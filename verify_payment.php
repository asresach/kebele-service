<?php
session_start();
require_once __DIR__ . '/rbac.php';

// Only Finance Officers can verify payments
if (!has_role('finance')) {
    $_SESSION['flash_error'] = 'Access Denied: Only Finance Officers can verify payments.';
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/database/connection.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = $_GET['type'] ?? '';

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid application ID.';
    header('Location: finance_dashboard.php');
    exit();
}

$typeKey = strtolower(trim((string)$type));
if ($typeKey === 'vital_event' || $typeKey === 'vital' || $typeKey === 'vital event' || stripos($type, 'Vital') !== false) {
    $approvalCheckSql = "SELECT id FROM vital_events WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1";
    $approvalCheck = $conn->prepare($approvalCheckSql);
    $approvalCheck->bind_param('i', $id);
    $approvalCheck->execute();
    $approvalResult = $approvalCheck->get_result();
    $approvalCheck->close();

    if ($approvalResult && $approvalResult->num_rows === 0) {
        $_SESSION['flash_error'] = 'Payment verification is blocked until the officer approves the record.';
        header('Location: finance_dashboard.php');
        exit();
    }

    $sql = "UPDATE vital_events SET status = 'Ready for Collection', payment_status = 'Paid' WHERE id = ?";
    $table_name = 'vital_events';
} elseif ($typeKey === 'id_renewal' || $typeKey === 'renewal' || $typeKey === 'renew') {
    $approvalCheckSql = "SELECT id FROM id_renewals WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1";
    $approvalCheck = $conn->prepare($approvalCheckSql);
    $approvalCheck->bind_param('i', $id);
    $approvalCheck->execute();
    $approvalResult = $approvalCheck->get_result();
    $approvalCheck->close();

    if ($approvalResult && $approvalResult->num_rows === 0) {
        $_SESSION['flash_error'] = 'Payment verification is blocked until the officer approves the record.';
        header('Location: finance_dashboard.php');
        exit();
    }

    $sql = "UPDATE id_renewals SET status = 'Ready for Collection', payment_status = 'Paid' WHERE id = ?";
    $table_name = 'id_renewals';
} else {
    $approvalCheckSql = "SELECT id FROM id_applications WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1";
    $approvalCheck = $conn->prepare($approvalCheckSql);
    $approvalCheck->bind_param('i', $id);
    $approvalCheck->execute();
    $approvalResult = $approvalCheck->get_result();
    $approvalCheck->close();

    if ($approvalResult && $approvalResult->num_rows === 0) {
        $_SESSION['flash_error'] = 'Payment verification is blocked until the officer approves the record.';
        header('Location: finance_dashboard.php');
        exit();
    }

    $sql = "UPDATE id_applications SET status = 'Ready for Collection', payment_status = 'Paid' WHERE id = ?";
    $table_name = 'id_applications';
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    $_SESSION['flash_error'] = 'Database error: ' . htmlspecialchars($conn->error);
    header('Location: finance_dashboard.php');
    exit();
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['flash_success'] = '✅ Payment verified successfully! Application #' . $id . ' status has been updated.';
    header('Location: finance_dashboard.php');
    exit();
} else {
    $_SESSION['flash_error'] = 'Error updating payment status: ' . htmlspecialchars($stmt->error);
    header('Location: finance_dashboard.php');
    exit();
}

$stmt->close();
?>
