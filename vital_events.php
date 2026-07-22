<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
<title>Vital Events Registration</title>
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
</header>

<section class="form-section">

<h2>Vital Events Registration</h2>

<div class="dashboard-cards">

<div class="card">
<h3>Birth Registration</h3>
<p>Register newborn child information</p>
<a href="birth_registration.php">
Register
</a>
</div>

<div class="card">
<h3>Marriage Registration</h3>
<p>Register marriage information</p>
<a href="marriage_registration.php">
Register
</a>
</div>

<div class="card">
<h3>Death Registration</h3>
<p>Register death information</p>
<a href="death_registration.php">
Register
</a>
</div>

<div class="card">
<h3>Divorce Registration</h3>
<p>Register divorce information</p>
<a href="divorce_registration.php">
Register
</a>
</div>

</div>

</section>

</body>
</html>
