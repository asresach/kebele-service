<?php
// Simple compatibility wrapper: generate_receipt.php -> receipt.php
// Accepts: ?app_id=123 or ?id=123 and redirects to receipt.php?id=123
session_start();

$appId = isset($_GET['app_id']) ? intval($_GET['app_id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);

if ($appId <= 0) {
    http_response_code(400);
    echo 'Bad Request: missing app_id';
    exit();
}

// Build a path-aware redirect so it works in subfolders.
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
$target = ($scriptDir !== '' ? $scriptDir . '/' : '/') . 'receipt.php?id=' . $appId;

header('Location: ' . $target);
exit();

?>
