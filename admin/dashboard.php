<?php

include "check_session.php";

include "../database/connection.php";

$user_count = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$id_count = $conn->query("SELECT COUNT(*) AS total FROM id_cards")->fetch_assoc()['total'];
$pending_count = $conn->query("SELECT COUNT(*) AS total FROM id_applications WHERE status='Pending'")->fetch_assoc()['total'];
$approved_count = $conn->query("SELECT COUNT(*) AS total FROM id_applications WHERE status='Approved'")->fetch_assoc()['total'];

$sql = "SELECT * FROM id_applications ORDER BY id DESC";

$result = mysqli_query($conn,$sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard</title>

<link rel="stylesheet" href="../css/style.css">

<style>
.dashboard-cards{
	display:flex;
	gap:20px;
	margin:20px;
}

.card{
	background:white;
	padding:20px;
	width:180px;
	text-align:center;
	border-radius:15px;
	box-shadow:0 0 10px gray;
}

.card h3{
	font-size:18px;
}

.card p{
	font-size:35px;
	font-weight:bold;
}
</style>

</head>

<body>

<header>

<div class="logo">
<h2>Online ID Card System - Admin</h2>
</div>

<nav>

<ul>

<li><a href="dashboard.php">Dashboard</a></li>
<li><a href="../index.php">Website</a></li>
<li><a href="../login.php">Logout</a></li>

</ul>

</nav>

</header>

<section class="dashboard">

<h2>Admin Dashboard</h2>

<div class="dashboard-cards">

<div class="card">
<h3>Total Users</h3>
<p><?php echo $user_count; ?></p>
</div>

<div class="card">
<h3>ID Cards</h3>
<p><?php echo $id_count; ?></p>
</div>

<div class="card">
<h3>Pending</h3>
<p><?php echo $pending_count; ?></p>
</div>

<div class="card">
<h3>Approved</h3>
<p><?php echo $approved_count; ?></p>
</div>

</div>

<div class="dashboard-cards">

<div class="card">

<h3>ID Applications</h3>

<p>View new ID applications</p>

<a href="#">View</a>

</div>

<div class="card">

<h3>Renewal Requests</h3>

<p>Manage ID renewals</p>

<a href="#">View</a>

</div>

<div class="card">

<h3>Vital Events</h3>

<p>Manage Birth, Marriage, Divorce and Death records</p>

<a href="#">View</a>

</div>

<div class="card">

<h3>Users</h3>

<p>Manage registered users</p>

<a href="#">View</a>

</div>

</div>

<h3>Application List</h3>

<table border="1" width="100%">

<tr>

<th>ID</th>
<th>Name</th>
<th>Service</th>
<th>Status</th>
<th>Action</th>

</tr>

<?php

while($row = mysqli_fetch_assoc($result)){

?>

<tr>

<td><?php echo $row['id']; ?></td>

<td>
<?php 
echo $row['first_name']." ".$row['last_name']; 
?>
</td>

<td>New ID</td>

<td>
<?php echo $row['status']; ?>
</td>

<td>

<a href="update_status.php?id=<?php echo $row['id']; ?>&status=Approved">
<button>Approve</button>
</a>

<a href="update_status.php?id=<?php echo $row['id']; ?>&status=Rejected">
<button>Reject</button>
</a>

</td>

</tr>

<?php } ?>

</table>

</section>

</body>

</html>

