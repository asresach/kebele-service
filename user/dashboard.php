<?php

session_start();

if(!isset($_SESSION['user'])){

    header("Location: ../login.php");
    exit();

}

include "../database/connection.php";

$email = $_SESSION['user'];

$sql = "SELECT * FROM users WHERE email='$email'";

$result = $conn->query($sql);

$user = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html>

<head>

<title>User Dashboard</title>

<link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

<h2>Online ID Card System</h2>

<nav>

<a href="../index.php">Home</a>

<a href="../apply.php">Apply ID</a>

<a href="../renew.php">Renew ID</a>

<a href="../vital_events.php">Vital Events</a>

<a href="../track.php">Track</a>

<a href="../logout.php">Logout</a>

</nav>

</header>

<section class="dashboard">

<h2>
<?php
$displayName = 'User';

if (!empty($user) && !empty($user['fullname'])) {
    // prefer a non-numeric fullname
    if (!preg_match('/^\d+$/', $user['fullname'])) {
        $displayName = $user['fullname'];
    }
}

if (empty($displayName) || $displayName === 'User') {
    // try email from the fetched user record or from session
    $emailCandidate = '';
    if (!empty($user) && !empty($user['email'])) {
        $emailCandidate = $user['email'];
    } elseif (!empty($_SESSION['user'])) {
        $emailCandidate = $_SESSION['user'];
    }

    if (!empty($emailCandidate) && filter_var($emailCandidate, FILTER_VALIDATE_EMAIL)) {
        $local = explode('@', $emailCandidate)[0];
        $displayName = ucfirst(strtolower($local));
    } elseif (!empty($_SESSION['user']) && preg_match('/^\d+$/', $_SESSION['user'])) {
        // session may contain numeric user id; try to load fullname by id
        $id = intval($_SESSION['user']);
        $idStmt = $conn->prepare("SELECT fullname FROM users WHERE id = ? LIMIT 1");
        if ($idStmt) {
            $idStmt->bind_param('i', $id);
            $idStmt->execute();
            $res = $idStmt->get_result();
            if ($res && $res->num_rows) {
                $r = $res->fetch_assoc();
                if (!empty($r['fullname']) && !preg_match('/^\d+$/', $r['fullname'])) {
                    $displayName = $r['fullname'];
                }
            }
            $idStmt->close();
        }
    }
}

if (empty($displayName)) {
    $displayName = 'User';
}

echo 'Welcome, ' . htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
?>
</h2>

<div class="dashboard-cards">

<div class="card">

<h3>New ID Application</h3>

<p>Apply for National ID Card</p>

<a href="../apply.php" class="apply-btn">
Apply Now
</a>

</div>

<div class="card">

<h3>Renew ID</h3>

<p>Renew your existing ID</p>

<a href="../renew.php" class="renew-btn">
Renew
</a>

</div>

<div class="card">

<h3>Track Application</h3>

<p>Check application status</p>

<a href="../track.php" class="track-btn">
Track
</a>

</div>

<div class="card">

<h3>Vital Events</h3>

<p>
Birth<br>
Marriage<br>
Divorce<br>
Death
</p>

<a href="../vital_events.php" class="btn-default">
Register
</a>

</div>

</div>

</section>

</body>

</html>