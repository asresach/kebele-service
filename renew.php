<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card Renewal</title>

    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <div class="logo">
        <h2>Online ID Card System</h2>
    </div>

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

<h2>ID Card Renewal Form</h2>

<form action="" method="POST" enctype="multipart/form-data">

<h3>Personal Information</h3>

<label>ID Number</label>
<input type="text" name="id_number" required>

<label>First Name</label>
<input type="text" name="firstname" required>

<label>Middle Name</label>
<input type="text" name="middlename" required>

<label>Last Name</label>
<input type="text" name="lastname" required>

<label>Date of Birth</label>
<input type="date" name="dob">

<h3>Renewal Information</h3>

<label>Renewal Reason</label>
<select name="reason">
    <option>Expired ID</option>
    <option>Lost ID</option>
    <option>Damaged ID</option>
    <option>Correction of Information</option>
</select>

<label>Expiry Date</label>
<input type="date" name="expiry">

<label>Renewal Date</label>
<input type="date" name="renewal_date">

<h3>Contact Information</h3>

<label>Phone Number</label>
<input type="text" name="phone">

<label>Email Address</label>
<input type="email" name="email">

<h3>Address</h3>

<label>Region</label>
<input type="text" name="region">

<label>Zone</label>
<input type="text" name="zone">

<label>Woreda</label>
<input type="text" name="woreda">

<label>Kebele</label>
<input type="text" name="kebele">

<h3>Required Documents</h3>

<label>Upload Old ID Card</label>
<input type="file" name="old_id">

<label>Upload New Photo</label>
<input type="file" name="photo">

<label>Upload Residence Letter</label>
<input type="file" name="residence">

<br><br>

<div class="button-group">
    <input type="reset" value="Clear Form">
    <input type="submit" value="Submit Renewal">
</div>

</form>

</section>

</body>
</html>
