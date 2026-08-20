<?php
session_start();
require_once __DIR__ . '/database/connection.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$stmt = $conn->prepare('SELECT * FROM id_applications WHERE id = ?');
if (!$stmt) {
    die('<h3 style="color:red; text-align:center; margin-top:50px;">መታወቂያው አልተገኘም!</h3>');
}

$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die('<h3 style="color:red; text-align:center; margin-top:50px;">መታወቂያው አልተገኘም!</h3>');
}

$age = 'ያልተገለጸ';
if (!empty($data['dob'])) {
    $birthDate = new DateTime((string)$data['dob']);
    $today = new DateTime('today');
    $age = (string)$today->diff($birthDate)->y;
} elseif (!empty($data['age'])) {
    $age = (string)$data['age'];
}

$photo = !empty($data['photo']) ? $data['photo'] : '';
$photo_filename = basename((string)$photo);
$upload_dir_path = __DIR__ . '/uploads/' . $photo_filename;

if (!empty($photo_filename) && file_exists($upload_dir_path)) {
    $photo_src = 'uploads/' . $photo_filename;
} elseif (!empty($photo) && file_exists((string)$photo)) {
    $photo_src = (string)$photo;
} else {
    $photo_src = 'https://via.placeholder.com/100x120?text=No+Photo';
}

$fullName = trim((string)($data['first_name'] ?? '') . ' ' . (string)($data['middle_name'] ?? '') . ' ' . (string)($data['last_name'] ?? ''));
if ($fullName === '') {
    $fullName = trim((string)($data['full_name'] ?? ''));
}
$expiryDate = !empty($data['expiry_date']) ? $data['expiry_date'] : '2027-01-01';
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Kebele ID Card</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .id-card { width: 400px; background: white; border: 2px solid #0d6efd; border-radius: 10px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
        .header { text-align: center; border-bottom: 2px solid #0d6efd; margin-bottom: 15px; }
        .profile-box { width: 100px; height: 120px; border: 1px solid #ccc; background: #eee; margin-right: 15px; object-fit: cover; }
        .data-row { margin-bottom: 10px; font-size: 14px; }
        .label { font-weight: bold; color: #0d6efd; width: 120px; display: inline-block; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>

<div class="id-card">
    <div class="header">
        <h5 class="fw-bold">የኢትዮጵያ የቀበሌ ነዋሪ መታወቂያ</h5>
        <p class="small">KEBELE RESIDENT ID CARD</p>
    </div>

    <div class="d-flex">
        <img src="<?php echo htmlspecialchars((string)$photo_src, ENT_QUOTES, 'UTF-8'); ?>"
             class="profile-box"
             alt="Resident Photo"
             onerror="this.src='https://via.placeholder.com/100x120?text=No+Photo';">
        <div>
            <div class="data-row"><span class="label">ስም:</span> <?php echo htmlspecialchars($fullName !== '' ? $fullName : 'N/A', ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="data-row"><span class="label">ስልክ:</span> <?php echo htmlspecialchars((string)($data['phone'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="data-row"><span class="label">ሙያ:</span> <?php echo htmlspecialchars((string)($data['occupation'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="data-row"><span class="label">እድሜ:</span> <?php echo htmlspecialchars((string)$age, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    </div>

    <div class="mt-3 border-top pt-2">
        <div class="data-row"><span class="label">መታወቂያ ቁጥር:</span> <?php echo htmlspecialchars((string)($data['application_number'] ?? $data['id'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="data-row"><span class="label" style="color:red;">ጊዜው የሚያበቃበት:</span> <?php echo htmlspecialchars((string)$expiryDate, ENT_QUOTES, 'UTF-8'); ?></div>
    </div>

    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">አትም (Print)</button>
        <a href="javascript:history.back()" class="btn btn-secondary">ተመለስ</a>
    </div>
</div>

</body>
</html>
