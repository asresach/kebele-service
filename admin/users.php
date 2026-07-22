<?php

include "../database/connection.php";

?>

<!DOCTYPE html>
<html>

<head>

<title>Admin Users</title>

<link rel="stylesheet" href="../css/style.css">

</head>

<body>

<header>

<h2>Online ID Card System - Admin</h2>

<a href="dashboard.php">Dashboard</a>

</header>

<section class="dashboard">

<h2>Registered Users</h2>

<table border="1" width="100%">

<tr>

<th>ID</th>
<th>Full Name</th>
<th>Phone</th>
<th>Email</th>
<th>Created Date</th>
<th>Action</th>

</tr>

<?php

$sql="SELECT * FROM users ORDER BY id DESC";

$result=$conn->query($sql);

while($row=$result->fetch_assoc()){

?>

<tr>

<td><?php echo $row['id']; ?></td>

<td><?php echo $row['fullname']; ?></td>

<td><?php echo $row['phone']; ?></td>

<td><?php echo $row['email']; ?></td>

<td><?php echo $row['created_at']; ?></td>

<td>

<a href="generate_id.php?id=<?php echo $row['id']; ?>">

Generate ID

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
