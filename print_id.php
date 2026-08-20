<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database/connection.php';

$allowedRoles = ['admin', 'officer', 'user', 'citizen'];
if (!isset($_SESSION['user_id']) && !(isset($_SESSION['role']) && in_array($_SESSION['role'], $allowedRoles, true))) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data = null;

if ($id > 0) {
    $stmt = $conn->prepare("SELECT *, CONCAT_WS(' ', first_name, middle_name, last_name) AS full_name FROM id_applications WHERE id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
    }
}

if (!$data) {
    die("<h3 style='color:red; text-align:center; margin-top:50px;'>❌ የተፈቀደ ወይም የተከፈለበት መታወቂያ አልተገኘም!</h3>");
}

$status = trim((string)($data['status'] ?? ''));
$paymentStatus = trim((string)($data['payment_status'] ?? ''));
$allowedReadyStatuses = ['approved', 'ready for collection', 'completed', 'payment verified'];
if (!in_array(strtolower($status), $allowedReadyStatuses, true) && strcasecmp($paymentStatus, 'Paid') !== 0) {
    die("<h3 style='color:red; text-align:center; margin-top:50px;'>❌ የተፈቀደ ወይም የተከፈለበት መታወቂያ አልተገኘም!</h3>");
}

$fullName = trim((string)($data['full_name'] ?? ''));
if ($fullName === '') {
    $fullName = trim((string)($data['first_name'] ?? '') . ' ' . (string)($data['middle_name'] ?? '') . ' ' . (string)($data['last_name'] ?? ''));
}

$photo = trim((string)($data['photo'] ?? ''));
if ($photo !== '' && !preg_match('#^https?://#i', $photo)) {
    $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    $photo = ($basePath !== '' ? $basePath : '') . '/' . ltrim($photo, '/');
}
if ($photo === '') {
    $photo = 'https://via.placeholder.com/75x85';
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Kebele | Digital ID Card</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .id-card-container { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; margin-top: 30px; }
        .id-card {
            width: 350px;
            height: 220px;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffffff 0%, #eef2f3 100%);
            border: 2px solid #0d6efd;
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
            padding: 12px;
            position: relative;
        }
        .id-header { border-bottom: 2px solid #0d6efd; padding-bottom: 4px; margin-bottom: 8px; }
        .id-header h6 { margin: 0; font-size: 13px; font-weight: bold; color: #0d6efd; text-align: center; }
        .id-header p { margin: 0; font-size: 10px; text-align: center; color: #555; }
        .profile-img { width: 75px; height: 85px; border-radius: 6px; border: 1px solid #ccc; object-fit: cover; }
        .id-body { display: flex; gap: 10px; }
        .id-details p { margin: 2px 0; font-size: 11px; }
        .id-details strong { color: #333; }
        .id-footer { position: absolute; bottom: 8px; left: 12px; right: 12px; display: flex; justify-content: space-between; align-items: center; }
        .qr-placeholder { width: 40px; height: 40px; background: #ddd; border: 1px solid #aaa; text-align: center; font-size: 8px; line-height: 40px; }
        @media print {
            .no-print { display: none !important; }
            body { background: white; }
            .id-card { box-shadow: none; border: 1px solid #000; }
        }
    </style>
</head>
<body>

<div class="container text-center my-4">
    <div class="no-print mb-4">
        <button onclick="window.print()" class="btn btn-primary btn-lg"><i class="fa-solid fa-print"></i> መታወቂያውን አትም (Print ID)</button>
        <a href="javascript:history.back()" class="btn btn-secondary btn-lg ms-2">ተመለስ (Back)</a>
    </div>

    <h4 class="no-print mb-3">የቀበሌ ዲጂታል መታወቂያ (E-Kebele Identity Card)</h4>

    <div class="id-card-container">
        <div class="id-card">
            <div class="id-header">
                <h6>የኢፌዴሪ የከተማ አስተዳደር የቀበሌ ነዋሪ መታወቂያ</h6>
                <p>E-Kebele Resident Identity Card</p>
            </div>
            <div class="id-body">
                <img src="<?php echo htmlspecialchars($photo, ENT_QUOTES, 'UTF-8'); ?>" class="profile-img" alt="Photo">
                <div class="id-details text-start">
                    <p><strong>ስም:</strong> <?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>የመታወቂያ ቁጥር:</strong> <span class="text-primary fw-bold"><?php echo htmlspecialchars((string)($data['application_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></p>
                    <p><strong>ስልክ:</strong> <?php echo htmlspecialchars((string)($data['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
                    <p><strong>የተሰጠበት ቀን:</strong> <?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            </div>
            <div class="id-footer">
                <span class="badge bg-success">ተረጋገጠ (VERIFIED)</span>
                <div class="qr-placeholder">QR CODE</div>
            </div>
        </div>

        <div class="id-card">
            <div class="id-header">
                <h6>ተጨማሪ መረጃዎች / Additional Information</h6>
            </div>
            <div class="id-details text-start mt-2">
                <p><strong>የአገልግሎት ዓይነት:</strong> <?php echo htmlspecialchars((string)($data['service_type'] ?? 'ID Service'), ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>የክፍያ ሁኔታ:</strong> <?php echo htmlspecialchars((string)($data['payment_status'] ?? 'Paid'), ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="mt-3 text-muted" style="font-size: 9px;">ይህ መታወቂያ በኢ-ቀበሌ ሲስተም በዲጂታል መንገድ የተሰጠ ህጋዊ መታወቂያ ነው።</p>
            </div>
            <div class="id-footer">
                <p class="mb-0" style="font-size: 9px;">የቀበሌው አስተዳዳሪ ፊርማ፡ _________________</p>
            </div>
        </div>
    </div>
</div>

</body>
</html>
