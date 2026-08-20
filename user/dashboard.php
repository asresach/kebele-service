<?php
session_start();

require_once __DIR__ . '/../rbac.php';
require_role('citizen');

include "../database/connection.php";

function normalizePhone($phone) {
    $phone = trim((string)$phone);
    if (preg_match('/^[oO]/', $phone)) {
        $phone = '0' . substr($phone, 1);
    }
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return $phone;
}

$user = null;
if (!empty($_SESSION['user_id'])) {
    $id = intval($_SESSION['user_id']);
    $res = $conn->query("SELECT * FROM users WHERE id = $id LIMIT 1");
    if ($res) { $user = $res->fetch_assoc(); }
}

if (!$user) {
    $email = $_SESSION['email'] ?? ($_SESSION['user'] ?? '');
    $phoneSess = $_SESSION['phone'] ?? '';
    $conds = [];
    if (!empty($email)) { $conds[] = "email='" . $conn->real_escape_string($email) . "'"; }
    if (!empty($phoneSess)) { $conds[] = "phone='" . $conn->real_escape_string($phoneSess) . "'"; }
    if (!empty($_SESSION['user_name'])) {
        $uname = $conn->real_escape_string($_SESSION['user_name']);
        $conds[] = "username='" . $uname . "'";
        $conds[] = "user_name='" . $uname . "'";
    }
    if (!empty($conds)) {
        $sql = 'SELECT * FROM users WHERE ' . implode(' OR ', $conds) . ' LIMIT 1';
        $res = $conn->query($sql);
        if ($res) { $user = $res->fetch_assoc(); }
    }
}

if (!$user) {
    $user = ['email' => $_SESSION['email'] ?? '', 'phone' => $_SESSION['phone'] ?? ''];
}

$email = $user['email'] ?? $_SESSION['email'] ?? '';
$phoneRaw = $user['phone'] ?? $_SESSION['phone'] ?? '';
$phone = $phoneRaw !== '' ? normalizePhone($phoneRaw) : '';

$displayName = $_SESSION['full_name'] ?? $_SESSION['user_name'] ?? (!empty($user['fullname']) ? $user['fullname'] : (!empty($user['full_name']) ? $user['full_name'] : (!empty($user['username']) ? $user['username'] : ($email ?: 'User'))));
$phoneDisplay = $phone !== '' ? $phone : 'Not provided';
$photo = !empty($user['photo']) ? $user['photo'] : '';

$applications = [];
$latestNotification = '';
$query = "SELECT id, application_number, status, notification_msg, created_at FROM id_applications WHERE email = '$email'";
if ($phone !== '') {
    $query .= " OR phone = '$phone'";
}
$query .= " ORDER BY id DESC LIMIT 5";
if ($result = $conn->query($query)) {
    while ($row = $result->fetch_assoc()) {
        $applications[] = $row;
        if ($latestNotification === '' && !empty($row['notification_msg'])) {
            $latestNotification = trim((string)$row['notification_msg']);
        }
    }
}

$has_application = count($applications) > 0;
$approvedApplicationId = null;
$hasApprovedId = false;
$approvedAppStmt = $conn->prepare("SELECT id FROM id_applications WHERE LOWER(status) = 'approved' AND (email = ? OR phone = ?) ORDER BY id DESC LIMIT 1");
if ($approvedAppStmt) {
    $approvedAppStmt->bind_param('ss', $email, $phone);
    $approvedAppStmt->execute();
    $approvedAppResult = $approvedAppStmt->get_result();
    if ($approvedAppResult && $approvedAppResult->num_rows > 0) {
        $approvedAppRow = $approvedAppResult->fetch_assoc();
        $approvedApplicationId = isset($approvedAppRow['id']) ? intval($approvedAppRow['id']) : null;
        $hasApprovedId = $approvedApplicationId !== null;
    }
    $approvedAppStmt->close();
}
if (!$hasApprovedId && $has_application && isset($user['id']) && $conn->query("SELECT 1 FROM id_cards WHERE user_id = " . intval($user['id']) . " LIMIT 1")->num_rows > 0) {
    $hasApprovedId = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Dashboard - E-Kebele</title>
<link rel="stylesheet" href="../css/style.css">
<style>
.dashboard-cards { display: flex; gap: 20px; flex-wrap: wrap; margin-top: 20px; }
.card { background: #ffffff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: flex; flex-direction: column; justify-content: space-between; min-height: 220px; text-align: center; flex: 1 1 22%; }
.card h3 { margin-top: 0; }
.card .btn, .card button, .card a { margin-top: 20px; display: inline-block; padding: 10px 20px; background-color: #0d6efd; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; }
.vital-list { margin: 15px 0; line-height: 1.8; text-align: left; display: inline-block; }
.dashboard-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
.summary-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
@media (max-width: 900px) { .card { flex: 1 1 45%; } }
@media (max-width: 600px) { .card { flex: 1 1 100%; } }
</style>
</head>
<body>
<header>
    <h2>Online ID Card System</h2>
    <nav>
        <a href="../index.php">Home</a>
        <a href="../apply_id.php">Apply ID</a>
        <a href="../renew_id.php">Renew ID</a>
        <a href="../track.php">Track</a>
        <a href="../feedback.php">Support</a>
        <a href="../logout.php">Logout</a>
    </nav>
</header>

<section class="dashboard" style="padding: 30px; max-width: 1200px; margin: auto;">
<h2>Welcome, <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></h2>

<?php if ($latestNotification !== ''): ?>
<div style="margin: 0 0 20px; padding: 14px 16px; border-left: 5px solid #0d6efd; background: #f0f7ff; color: #0b3d91; border-radius: 8px; font-weight: 600;">
    <?php echo htmlspecialchars($latestNotification, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>

<div class="dashboard-summary">
    <div class="summary-card">
        <h3>Profile</h3>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php if ($photo !== ''): ?>
            <p><img src="../uploads/<?php echo htmlspecialchars($photo, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile" style="width:90px;height:90px;object-fit:cover;border-radius:50%;margin-top:8px;"></p>
        <?php endif; ?>
    </div>
    
    <div class="summary-card">
        <h3>Application Status</h3>
        <?php if (!empty($applications)): ?>
            <?php foreach ($applications as $app): ?>
                <p><strong>#<?php echo htmlspecialchars($app['application_number'] ?: $app['id'], ENT_QUOTES, 'UTF-8'); ?></strong> - <?php echo htmlspecialchars($app['status'] ?: 'Pending', ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No applications found yet.</p>
        <?php endif; ?>
    </div>
    
    <div class="summary-card">
        <h3>Identity Card</h3>
        <?php if ($has_application && $hasApprovedId): ?>
            <p>Your ID card is ready.</p>
            <a href="../generate_id_card.php?id=<?php echo intval($approvedApplicationId ?? 0); ?>" class="btn" target="_blank" rel="noopener">Download / Print ID</a>
        <?php elseif (!$has_application): ?>
            <p>No applications found yet.</p>
        <?php else: ?>
            <p>Your ID will appear here once approved.</p>
        <?php endif; ?>
    </div>
</div>

<div class="dashboard-cards">
    <div class="card">
        <h3>New ID Application</h3>
        <p>Apply for National ID Card</p>
        <a href="../apply_id.php" class="btn">Apply Now</a>
    </div>

    <div class="card">
        <h3>Renew ID</h3>
        <p>Renew your existing ID</p>
        <a href="../renew_id.php" class="btn">Renew</a>
    </div>

    <div class="card">
        <h3>Track Application</h3>
        <p>Check application status</p>
        <a href="../track.php" class="btn">Track</a>
    </div>

    <div class="card">
        <h3>Vital Events</h3>
        <div class="vital-list">
            <div>• Birth</div>
            <div>• Marriage</div>
            <div>• Divorce</div>
            <div>• Death</div>
        </div>
        <a href="../apply_vital.php" class="btn">Register</a>
    </div>
</div>
</section>
</body>
</html>