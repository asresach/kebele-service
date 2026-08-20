<?php
session_start();
require_once __DIR__ . '/database/connection.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['delete_app'])) {
    header('Location: admin/dashboard.php');
    exit();
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['delete_app_csrf'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['error'] = 'Invalid request. The delete action was blocked.';
    header('Location: admin/dashboard.php');
    exit();
}

$appId = isset($_POST['application_id']) ? intval($_POST['application_id']) : 0;
if ($appId > 0) {
    $stmt = $conn->prepare('DELETE FROM id_applications WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $appId);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['message'] = 'Application request deleted successfully.';
            } else {
                $_SESSION['error'] = 'No matching application was found to delete.';
            }
        } else {
            $_SESSION['error'] = 'Unable to delete the application request. Database error: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = 'Unable to prepare the delete query. Database error: ' . $conn->error;
    }
} else {
    $_SESSION['error'] = 'Invalid application ID.';
}

header('Location: admin/dashboard.php');
exit();
