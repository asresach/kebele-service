<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database/connection.php';

if (!isset($_SESSION['user_id']) && !(isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'officer', 'user', 'citizen'], true))) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$data = null;

if ($id > 0) {
    $stmt = $conn->prepare('SELECT * FROM vital_events WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
    }
}

if (!$data) {
    die("<h3 style='color:red; text-align:center; margin-top:50px;'>❌ የተፈለገው የወሳኝ ኩነት መረጃ አልተገኘም!</h3>");
}

$applicantName = trim((string)($data['applicant_name'] ?? ''));
if ($applicantName === '') {
    $applicantName = trim((string)($data['husband_name'] ?? $data['father_name'] ?? $data['parent_name'] ?? '') . ' ' . (string)($data['person_name'] ?? ''));
}
if ($applicantName === '') {
    $applicantName = trim((string)($data['user_name'] ?? '') . ' ' . (string)($data['full_name'] ?? ''));
}
if ($applicantName === '') {
    $applicantName = 'N/A';
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vital Event Certificate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .certificate-border {
            border: 10px double #0d6efd;
            padding: 40px;
            background-color: #ffffff;
            margin: 30px auto;
            max-width: 800px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        @media print {
            .no-print { display: none !important; }
            .certificate-border { border: 5px solid #000; box-shadow: none; margin: 0; }
        }
    </style>
</head>
<body>

<div class="container text-center my-4">
    <div class="no-print mb-4">
        <button onclick="window.print()" class="btn btn-success btn-lg"><i class="fa-solid fa-print"></i> ሰርተፊኬቱን አትም (Print Certificate)</button>
        <a href="javascript:history.back()" class="btn btn-secondary btn-lg ms-2">ተመለስ</a>
    </div>

    <div class="certificate-border text-center">
        <h2 class="text-uppercase fw-bold text-primary mb-1">የኢፌዴሪ የከተማ አስተዳደር</h2>
        <h4 class="text-dark mb-4">የወሳኝ ኩነት ምዝገባ ምስክር ወረቀት</h4>
        <hr class="my-4">

        <h3 class="my-4 text-decoration-underline"><?php echo strtoupper(htmlspecialchars((string)($data['event_type'] ?? 'የወሳኝ ኩነት'), ENT_QUOTES, 'UTF-8')); ?> የምስክር ወረቀት</h3>

        <div class="row text-start my-5 fs-5 leading-loose">
            <div class="col-12 mb-3">
                <strong>የአመልካች/የባለቤቱ ሙሉ ስም፡</strong> <?php echo htmlspecialchars($applicantName, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="col-6 mb-3">
                <strong>የኩነቱ ዓይነት፡</strong> <?php echo htmlspecialchars((string)($data['event_type'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="col-6 mb-3">
                <strong>ኩነቱ የተፈጸመበት ቀን፡</strong> <?php echo htmlspecialchars((string)($data['event_date'] ?? $data['dob'] ?? date('Y-m-d')), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="col-12 mb-3">
                <strong>የምዝገባ ሁኔታ፡</strong> <span class="badge bg-success">የጸደቀ (APPROVED)</span>
            </div>
        </div>

        <div class="row mt-5 pt-5 align-items-end">
            <div class="col-6 text-center">
                <p>____________________<br>የቀበሌው መዝጋቢ ፊርማ</p>
            </div>
            <div class="col-6 text-center">
                <p>____________________<br>የቀበሌው ኦፊሴላዊ ማህተም</p>
            </div>
        </div>
    </div>
</div>

</body>
</html>
