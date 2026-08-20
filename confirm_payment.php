<?php
session_start();
require_once __DIR__ . '/database/connection.php';

if (!isset($_GET['id'])) {
    header('Location: finance_dashboard.php');
    exit();
}

$app_id = intval($_GET['id']);
if ($app_id <= 0) {
    header('Location: finance_dashboard.php');
    exit();
}

$approvalCheck = $conn->prepare("SELECT id FROM id_applications WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1");
if ($approvalCheck) {
    $approvalCheck->bind_param('i', $app_id);
    $approvalCheck->execute();
    $approvalResult = $approvalCheck->get_result();
    $approvalCheck->close();

    if ($approvalResult && $approvalResult->num_rows === 0) {
        $_SESSION['flash_error'] = 'Payment verification is blocked until the officer approves the record.';
        header('Location: finance_dashboard.php');
        exit();
    }
}

$stmt = $conn->prepare("UPDATE id_applications SET payment_status = 'Paid', status = 'Ready for Collection' WHERE id = ?");
if ($stmt) {
    $stmt->bind_param('i', $app_id);
    $stmt->execute();
    $stmt->close();
}

header('Location: finance_dashboard.php');
exit();
