<?php

session_start();

include "database/connection.php";

$message="";

$searchPhone = '';
$searchApp = '';
$result = null;

if (isset($_POST['track'])) {
    $searchPhone = trim($_POST['phone']);
}
if (isset($_GET['phone']) && empty($searchPhone)) {
    $searchPhone = trim($_GET['phone']);
}
if (isset($_GET['app'])) {
    $searchApp = trim($_GET['app']);
}

if (!empty($searchApp)) {
    $stmt = $conn->prepare("SELECT * FROM id_applications WHERE application_number = ? LIMIT 1");
    $stmt->bind_param('s', $searchApp);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} elseif (!empty($searchPhone)) {
    $stmt = $conn->prepare("SELECT * FROM id_applications WHERE phone = ? ORDER BY id DESC LIMIT 1");
    $stmt->bind_param('s', $searchPhone);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}

?>

<!DOCTYPE html>
<html>

<head>

<title>Track Application</title>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<header>

<h2>Online ID Card System</h2>

<nav>
    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="apply.php">Apply ID</a></li>
        <li><a href="renew.php">Renew ID</a></li>
        <li><a href="vital_events.php">Vital Events</a></li>
        <li><a href="track.php">Track</a></li>
        <?php if (isset($_SESSION['user'])): ?>
            <li><a href="logout.php">Logout</a></li>
        <?php else: ?>
            <li><a href="login.php"><?php echo (isset($translations) && isset($translations[$lang]['login'])) ? htmlspecialchars($translations[$lang]['login'], ENT_QUOTES, 'UTF-8') : 'User Login'; ?></a></li>
            <li><a href="admin/login.php"><?php echo (isset($translations) && isset($translations[$lang]['admin'])) ? htmlspecialchars($translations[$lang]['admin'], ENT_QUOTES, 'UTF-8') : 'Admin Login'; ?></a></li>
        <?php endif; ?>
    </ul>
</nav>

<div class="container">
    <h2 class="center">Track Application Status</h2>

    <form method="POST">
        <div class="search-box-inline">
            <label class="muted" style="min-width:110px">Phone Number</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($searchPhone); ?>" style="flex:1; padding:8px 10px; border-radius:6px; border:1px solid #d0d7de;">
            <button type="submit" name="track" class="btn">Search</button>
        </div>
    </form>

    <?php
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $fullName = htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')));
        if (empty($fullName)) {
            $fullName = htmlspecialchars($row['fullname'] ?? ($row['name'] ?? ''));
        }
        $phoneOutput = htmlspecialchars($row['phone'] ?? '');
        $statusRaw = $row['status'] ?? '';
        $statusLabel = htmlspecialchars($statusRaw);
        $appliedDate = htmlspecialchars($row['created_at'] ?? $row['applied_date'] ?? date('Y-m-d'));
        // support multiple possible column names used in different DBs
        $appNo = htmlspecialchars(
            $row['application_number'] ?? $row['application_no'] ?? $row['app_number'] ?? ''
        );
        // fallback to the searched application param if DB doesn't have the column/value
        if (empty($appNo) && !empty($searchApp)) {
            $appNo = htmlspecialchars($searchApp);
        }
        ?>
        <div class="info">
            <h3>Application Information</h3>
            <p><strong>Name</strong> &nbsp;: <?php echo $fullName; ?></p>
            <p><strong>Phone</strong> &nbsp;: <?php echo $phoneOutput; ?></p>
            <p><strong>Applied Date</strong> : <?php echo $appliedDate; ?></p>
            <p><strong>Application No</strong> : <?php echo $appNo; ?></p>
            <p><strong>Status</strong> &nbsp;: <span class="status-pill <?php echo strtolower($statusRaw); ?>"><?php
                if (strcasecmp($statusRaw, 'Approved') === 0) echo '🟢 Approved';
                elseif (strcasecmp($statusRaw, 'Rejected') === 0) echo '🔴 Rejected';
                else echo '🟡 Pending';
            ?></span></p>

            <div class="action-row">
                <?php
                if (strcasecmp($statusRaw, 'Approved') === 0) {
                    $userStmt = $conn->prepare("SELECT id FROM users WHERE phone = ? OR email = ? LIMIT 1");
                    if ($userStmt) {
                        $userStmt->bind_param('ss', $row['phone'], $row['email']);
                        $userStmt->execute();
                        $userResult = $userStmt->get_result();
                        if ($userResult && $userResult->num_rows > 0) {
                            $userRow = $userResult->fetch_assoc();
                            $userId = (int) $userRow['id'];
                            echo '<a href="admin/print_id.php?id=' . $userId . '" class="btn">View ID Card</a>';
                            echo '<a href="admin/print_id.php?id=' . $userId . '&print=1" class="btn">Print ID Card</a>';
                        } else {
                            echo '<a href="admin/print_id.php?id=0" class="btn">View ID Card</a>';
                        }
                        $userStmt->close();
                    }
                } else {
                    echo '<a href="track.php?phone=' . urlencode($phoneOutput) . '" class="btn">Refresh Status</a>';
                }
                ?>
            </div>
        </div>
        <?php
    } elseif ($result) {
        ?>
        <div class="info"><p style="color:#dc3545;">No Application Found</p></div>
        <?php
    }
    ?>

</div>

</body>

</html>
