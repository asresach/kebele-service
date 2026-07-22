<?php

include "../database/connection.php";

?>

<!DOCTYPE html>
<html>
<head>

<title>Admin Vital Events</title>

<link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

<h2>Online ID Card System - Admin</h2>

<a href="dashboard.php">Dashboard</a>

</header>

<section class="dashboard">

<h2>Vital Events Management</h2>

<table border="1" width="100%">

<tr>

<th>ID</th>
<th>User Name</th>
<th>Event Type</th>
<th>Person Name</th>
<th>Date</th>
<th>Place</th>
<th>Status</th>
<th>Action</th>

</tr>

<?php

$sql = "SELECT * FROM vital_events ORDER BY id DESC";

$result = $conn->query($sql);

while($row = $result->fetch_assoc()){

?>

<tr>

<td><?php echo $row['id']; ?></td>

<td><?php echo $row['user_name']; ?></td>

<td><?php echo $row['event_type']; ?></td>

<td><?php echo $row['person_name']; ?></td>

<td><?php echo $row['event_date']; ?></td>

<td><?php echo $row['place']; ?></td>

<td><?php echo $row['status']; ?></td>

<td>

<a href="update_vital_status.php?id=<?php echo $row['id']; ?>&status=Approved">
Approve
</a>

|

<a href="update_vital_status.php?id=<?php echo $row['id']; ?>&status=Rejected">
Reject
</a>

</td>

</tr>

<?php

}

?>

</table>

</section>

</body>
</html>
