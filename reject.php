<?php
session_start();
require_once __DIR__ . '/rbac.php';

if (!has_role(['officer', 'registrar'])) {
    header('Location: login.php');
    exit();
}

if (!file_exists(__DIR__ . '/database/connection.php')) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/database/connection.php';

$appId = isset($_POST['id']) ? intval($_POST['id']) : 0;
$type = isset($_POST['type']) ? strtolower(trim((string)$_POST['type'])) : 'new';
$reason = isset($_POST['reason']) ? trim((string)$_POST['reason']) : '';

if ($appId <= 0) {
    $_SESSION['flash_error'] = 'Invalid application ID.';
    header('Location: officer_dashboard.php');
    exit();
}

// ⛔ የደህንነት ማእቀብ: አድሚን (Admin) ውድቅ ስልጣን የለውም!
// ውድቅ ስልጣን የ Kebele Officer ብቻ ነው
if ($_SESSION['role'] === 'admin') {
    $_SESSION['flash_error'] = '❌ ክልከላ (Access Denied): ማመልከቻዎችን ውድቅ ማድረግ (Reject) ስልጣን የለውም። ይህ ስልጣን ዎ የቀበሌ ኦፊሰር (Kebele Officer) ብቻ ነው የሚሰጠው።';
    header('Location: admin_dashboard.php');
    exit();
}

if ($_SESSION['role'] !== 'officer' && $_SESSION['role'] !== 'kebele_officer') {
    $_SESSION['flash_error'] = '❌ ስህተት: ሌላ ማመልከቻዎች ውድቅ ማድረግ ስልጣን የለወትም።';
    header('Location: login.php');
    exit();
}

$status = 'Rejected';

if ($type === 'renew') {
    $stmt = $conn->prepare('UPDATE id_renewals SET status = ?, rejection_reason = ? WHERE id = ?');
} elseif ($type === 'vital') {
    $stmt = $conn->prepare('UPDATE vital_events SET status = ?, rejection_reason = ? WHERE id = ?');
} else {
    $stmt = $conn->prepare('UPDATE id_applications SET status = ?, rejection_reason = ? WHERE id = ?');
}

if (!$stmt) {
    $_SESSION['flash_error'] = 'Unable to process rejection request.';
    header('Location: officer_dashboard.php');
    exit();
}

$stmt->bind_param('ssi', $status, $reason, $appId);
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = 'Application rejected successfully.';
header('Location: officer_dashboard.php');
exit();
?>
