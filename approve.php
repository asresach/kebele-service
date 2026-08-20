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

$appId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$type = isset($_GET['type']) ? strtolower(trim((string)$_GET['type'])) : 'new';

if ($appId <= 0) {
    $_SESSION['flash_error'] = 'Invalid application ID.';
    header('Location: officer_dashboard.php');
    exit();
}

// ⚠️ ደህንነት ጥበቃ: ዕድሜ 18 በታች ከሆነ ማጽደቅ ከቻልም ዝቅ ያሉ (Age Guard)
// ⚠️ NOTE: ዕድሜ ሞክር የሚጠብቅ (Age validation) የአዲስ ID applications ብቻ ነው
// Renewals እና Vital events ዕድሜ ምክንያት ቁልፉ አይቀረብም - ከ renewal certificate ወይም registration documents ይሰሩ

if ($type === 'vital') {
    // ⚠️ Vital events don't require age checking - just verify record exists
    $checkStmt = $conn->prepare('SELECT id FROM vital_events WHERE id = ?');
    $checkStmt->bind_param('i', $appId);
    $checkStmt->execute();
    $resultCheck = $checkStmt->get_result();
    
    if ($resultCheck->num_rows === 0) {
        $_SESSION['flash_error'] = 'ማመልካቸ ስህተት ወይም ስልጣን ሌላ ሙሉ አልወሰደም።';
        $checkStmt->close();
        header('Location: officer_dashboard.php');
        exit();
    }
    $checkStmt->close();
} else if ($type === 'renew') {
    // Renewal doesn't require strict age checking - if record exists, proceed
    $checkStmt = $conn->prepare('SELECT id FROM id_renewals WHERE id = ?');
    $checkStmt->bind_param('i', $appId);
    $checkStmt->execute();
    $resultCheck = $checkStmt->get_result();
    
    if ($resultCheck->num_rows === 0) {
        $_SESSION['flash_error'] = 'ማመልካቸ ስህተት ወይም ስልጣን ሌላ ሙሉ አልወሰደም።';
        $checkStmt->close();
        header('Location: officer_dashboard.php');
        exit();
    }
    $checkStmt->close();
} else {
    // For new ID applications - STRICT age checking required (>= 18 years)
    $checkStmt = $conn->prepare('SELECT date_of_birth FROM id_applications WHERE id = ?');
    $checkStmt->bind_param('i', $appId);
    $checkStmt->execute();
    $resultCheck = $checkStmt->get_result();
    
    if ($resultCheck->num_rows === 0) {
        $_SESSION['flash_error'] = 'ማመልካቸ ስህተት ወይም ስልጣን ሌላ ሙሉ አልወሰደም።';
        $checkStmt->close();
        header('Location: officer_dashboard.php');
        exit();
    }
    
    $resCheck = $resultCheck->fetch_assoc();
    $dob = $resCheck['date_of_birth'] ?? null;
    
    // ዕድሜን ሙሉ በሙሉ ያስላ
    $age = 0;
    if ($dob && $dob !== '0000-00-00') {
        try {
            $dobDate = new DateTime($dob);
            $today = new DateTime('today');
            $age = $today->diff($dobDate)->y;
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'ዕድሜ ስሌት ስህተት።';
            $checkStmt->close();
            header('Location: officer_dashboard.php');
            exit();
        }
    }
    
    // ዕድሜ < 18 ከሆነ ማጽደቅ ከቻልም
    if ($age < 18) {
        $_SESSION['flash_error'] = '❌ ስህተት: አመልካቹ ከ 18 ዓመት በታች (' . $age . ' ዓመት) ስለሆነ ማጽደቅ (Approve) አይቻልም። መታወቂያ ሰሪ ዕድሜ 18 ከደረሰ ድገት ሞክር።';
        $checkStmt->close();
        header('Location: officer_dashboard.php');
        exit();
    }
    
    $checkStmt->close();
}

$status = 'Approved';

// ⛔ የደህንነት ማእከል: አድሚን (Admin) ማጽደቅ ስልጣን የለውም!
// ማጽደቅ የሚችለው የ Kebele Officer ብቻ ነው
if ($_SESSION['role'] === 'admin') {
    $_SESSION['flash_error'] = '❌ ክልከላ (Access Denied): ማመልከቻዎችን ማጽደቅ ስልጣን የለብዎም። ይህ ስልጣን የቀበሌ ኦፊሰር (Kebele Officer) ብቻ ነው የሚመለከተው።';
    header('Location: admin_dashboard.php');
    exit();
}

if ($_SESSION['role'] !== 'officer' && $_SESSION['role'] !== 'kebele_officer') {
    $_SESSION['flash_error'] = '❌ ስህተት: እርስዎ ማመልከቻ ማጽደቅ ስልጣን የላቸውም።';
    header('Location: login.php');
    exit();
}

$paymentStatus = 'Unpaid';

if ($type === 'renew') {
    $stmt = $conn->prepare('UPDATE id_renewals SET status = ?, payment_status = ? WHERE id = ?');
} elseif ($type === 'vital') {
    $columnCheck = $conn->query("SHOW COLUMNS FROM vital_events LIKE 'registrar_name'");
    if (!$columnCheck || $columnCheck->num_rows === 0) {
        @$conn->query("ALTER TABLE vital_events ADD COLUMN registrar_name VARCHAR(255) NULL");
    }
    $officerName = trim((string)($_SESSION['full_name'] ?? $_SESSION['name'] ?? $_SESSION['username'] ?? 'Kebele Officer'));
    $stmt = $conn->prepare('UPDATE vital_events SET status = ?, payment_status = ?, registrar_name = ? WHERE id = ?');
} else {
    $stmt = $conn->prepare('UPDATE id_applications SET status = ?, payment_status = ? WHERE id = ?');
}

if (!$stmt) {
    $_SESSION['flash_error'] = 'Unable to process approval request.';
    header('Location: officer_dashboard.php');
    exit();
}

if ($type === 'vital') {
    $stmt->bind_param('sssi', $status, $paymentStatus, $officerName, $appId);
} else {
    $stmt->bind_param('ssi', $status, $paymentStatus, $appId);
}
$stmt->execute();
$stmt->close();

$_SESSION['flash_success'] = 'Application approved successfully. It has moved to the Finance payment stage.';
header('Location: officer_dashboard.php');
exit();
