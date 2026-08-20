<?php
session_start();

if (file_exists(__DIR__ . '/database/connection.php')) {
    require_once __DIR__ . '/database/connection.php';
} else {
    http_response_code(500);
    die('Database connection not found.');
}
// Load shared workflow helpers (guarded to avoid redeclaration)
include_once __DIR__ . '/includes/workflow_helpers.php';

$appId = trim((string)($_GET['app_id'] ?? $_GET['id'] ?? ''));
if ($appId === '') {
    http_response_code(400);
    die('Invalid document request.');
}


$documentType = '';
$documentFile = '';
$documentName = 'document.html';
$targetId = ''; // Will store the ID to pass to the included file

$idInt = ctype_digit($appId) ? (int)$appId : 0;

$stmt = $conn->prepare("SELECT * FROM id_applications WHERE (application_number = ? OR id = ?) LIMIT 1");
if ($stmt) {
    $stmt->bind_param('si', $appId, $idInt);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row) {
        $status = trim((string)($row['status'] ?? ''));
        $paymentStatus = trim((string)($row['payment_status'] ?? ''));
        $isDocumentReady = hasApprovedWorkflowStatus($status) && hasPaidWorkflowStatus($paymentStatus);
        if ($isDocumentReady) {
            $documentType = 'id';
            $documentFile = __DIR__ . '/generate_id_card.php'; // Just the file path, no query string
            $targetId = (string)($row['id'] ?? $appId);
            $documentName = 'digital-id-' . ($row['application_number'] ?? $row['id']) . '.html';
        }
    }
}

if ($documentType === '') {
    $stmt = $conn->prepare("SELECT * FROM id_renewals WHERE (id_number = ? OR id = ?) LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('si', $appId, $idInt);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if ($row) {
            $status = trim((string)($row['status'] ?? ''));
            $paymentStatus = trim((string)($row['payment_status'] ?? ''));
            $isDocumentReady = hasApprovedWorkflowStatus($status) && hasPaidWorkflowStatus($paymentStatus);
            if ($isDocumentReady) {
                $documentType = 'id';
                $documentFile = __DIR__ . '/generate_id_card.php'; // Just the file path, no query string
                $targetId = (string)($row['id'] ?? $appId);
                $documentName = 'renewal-id-' . ($row['id_number'] ?? $row['id']) . '.html';
            }
        }
    }
}

if ($documentType === '') {
    $stmt = $conn->prepare("SELECT * FROM vital_events WHERE (tracking_id = ? OR application_number = ? OR id = ?) LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('ssi', $appId, $appId, $idInt);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if ($row) {
            $status = trim((string)($row['status'] ?? ''));
            $paymentStatus = trim((string)($row['payment_status'] ?? ''));
            $isDocumentReady = hasApprovedWorkflowStatus($status) && hasPaidWorkflowStatus($paymentStatus);
            if ($isDocumentReady) {
                $documentType = 'vital';
                $documentFile = __DIR__ . '/generate_vital_certificate.php'; // Just the file path, no query string
                $targetId = (string)($row['id'] ?? $appId);
                $documentName = 'vital-certificate-' . ($row['tracking_id'] ?? $row['application_number'] ?? $row['id']) . '.html';
            }
        }
    }
}

if ($documentType === '' || !file_exists($documentFile)) {
    http_response_code(403);
    die('This document is not available for download yet.');
}

// Set the ID parameter so the included file can access it
$_GET['id'] = $targetId;

// Use output buffering to capture the included file's output
ob_start();
include $documentFile;
$documentHtml = ob_get_clean();

if ($documentHtml === false || trim($documentHtml) === '') {
    http_response_code(500);
    die('Unable to load the document file.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($documentName) . '"');
header('Content-Length: ' . strlen($documentHtml));
header('Pragma: public');
header('Cache-Control: no-cache, must-revalidate');
echo $documentHtml;
exit();
