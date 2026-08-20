<?php
session_start();
include 'database/connection.php';

$status = isset($_GET['status']) ? $_GET['status'] : 'unknown';
$txRef = isset($_GET['tx_ref']) ? $_GET['tx_ref'] : '';
$appId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($status === 'success' && $appId > 0) {
    $approvalCheck = $conn->prepare("SELECT id FROM vital_events WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1");
    if ($approvalCheck) {
        $approvalCheck->bind_param('i', $appId);
        $approvalCheck->execute();
        $approvalResult = $approvalCheck->get_result();
        $approvalCheck->close();

        if ($approvalResult && $approvalResult->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE vital_events SET payment_status = 'Paid' WHERE id = ?");
            $stmt->bind_param('i', $appId);
            $stmt->execute();
            $stmt->close();
        }
    }
}

header('Location: /project/track.php?status=payment_success');
exit();
