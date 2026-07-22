<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Divorce Registration</title>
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
<h2>Divorce Registration Form</h2>
<p>This form is for registering divorce information.</p>

<form method="POST" enctype="multipart/form-data">

<h3>Divorce Information</h3>

<label>Husband Full Name</label>
<input type="text" name="husband_name">

<label>Wife Full Name</label>
<input type="text" name="wife_name">

<label>Marriage Certificate Number</label>
<input type="text" name="marriage_number">

<?php
session_start();

include "database/connection.php";

$message = "";

if(isset($_POST['submit'])){

	$user_name = $_POST['user_name'];
	$person_name = $_POST['person_name'];
	$event_date = $_POST['event_date'];
	$place = $_POST['place'];

	$sql = "INSERT INTO vital_events
	(user_name,event_type,person_name,event_date,place)
	VALUES
	('$user_name','Divorce','$person_name','$event_date','$place')";

	if($conn->query($sql)){

		$message = "Divorce Registration Submitted Successfully!";

	}else{

		$message = "Error: ".$conn->error;

	}

}

?>

<!DOCTYPE html>
<html>
<head>

<title>Divorce Registration</title>
<link rel="stylesheet" href="css/style.css">

</head>

<body>

<header>
<h2>Online ID Card System</h2>
</header>

<section class="form-section">

<h2>Divorce Registration</h2>

<p><?php echo $message; ?></p>

<form method="POST">

<label>Applicant Name</label>
<input type="text" name="user_name" required>

<label>Spouse Name</label>
<input type="text" name="person_name" required>

<label>Divorce Date</label>
<input type="date" name="event_date" required>

<label>Place of Divorce</label>
<input type="text" name="place" required>

<br><br>

<input type="submit" name="submit" value="Submit Registration">

</form>

</section>

</body>
</html>
