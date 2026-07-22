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
    ('$user_name','Birth','$person_name','$event_date','$place')";

    if($conn->query($sql)){

        $message = "Birth Registration Submitted Successfully!";

    }else{

        $message = "Error: ".$conn->error;

    }

}

?>

<!DOCTYPE html>
<html>
<head>

<title>Birth Registration</title>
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

<h2>Birth Registration</h2>

<?php echo $message; ?>

<form method="POST">

<label>Parent Name</label>
<input type="text" name="user_name" required>

<label>Child Name</label>
<input type="text" name="person_name" required>

<label>Date of Birth</label>
<input type="date" name="event_date" required>

<label>Place of Birth</label>
<input type="text" name="place" required>

<br><br>

<input type="submit" name="submit" value="Submit Registration">

</form>

<p style="margin-top:20px;"><a href="index.php">Back to Home</a></p>

</section>

</body>
</html>
