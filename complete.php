<?php
session_start();
require_once __DIR__ . '/rbac.php';

if (!has_role(['officer', 'kebele_officer', 'registrar'])) {
    header('Location: login.php');
    exit();
}

if (!file_exists(__DIR__ . '/database/connection.php')) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/database/connection.php';

$appId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? strtolower(trim((string)$_GET['type'])) : 'new';

if ($appId <= 0) {
    $_SESSION['flash_error'] = 'Invalid application ID.';
    header('Location: officer_dashboard.php');
    exit();
}

if ($type === 'renew') {
    $stmt = $conn->prepare('UPDATE id_renewals SET status = ?, notification_msg = ? WHERE id = ?');
    $status = 'Completed';
    $note = 'Renewal completed and document finalized.';
} elseif ($type === 'vital') {
    $stmt = $conn->prepare('UPDATE vital_events SET status = ?, notification_msg = ? WHERE id = ?');
    $status = 'Completed';
    $note = 'Vital event completed and certificate issued.';
} else {
    $stmt = $conn->prepare('UPDATE id_applications SET status = ?, notification_msg = ? WHERE id = ?');
    $status = 'Completed';
    $note = 'ID application completed and card issued.';
}

if (!$stmt) {
    $_SESSION['flash_error'] = 'Unable to complete this request.';
    header('Location: officer_dashboard.php');
    exit();
}

$stmt->bind_param('ssi', $status, $note, $appId);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = 'Application marked as Completed successfully.';
header('Location: officer_dashboard.php');
exit();
