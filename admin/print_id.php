<?php

include "../database/connection.php";

$row = null;

if (isset($_GET['id'])) {

    $user_id = intval($_GET['id']);

    $stmt = $conn->prepare(
        "SELECT u.fullname, u.phone, u.email, u.photo, i.id_number, i.issue_date
         FROM id_cards i
         LEFT JOIN users u ON u.id = i.user_id
         WHERE i.user_id = ?
         ORDER BY i.id DESC
         LIMIT 1"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
    }

    $stmt->close();
}

$photo = isset($row['photo']) && $row['photo'] ? $row['photo'] : '';
$fullname = isset($row['fullname']) ? $row['fullname'] : '';
$phone = isset($row['phone']) ? $row['phone'] : '';
$email = isset($row['email']) ? $row['email'] : '';
$id_number = isset($row['id_number']) ? $row['id_number'] : '';
$issue_date = isset($row['issue_date']) ? $row['issue_date'] : '';

?>

<!DOCTYPE html>
<html>

<head>

<title>Print ID Card</title>

<link rel="stylesheet" href="../css/style.css">

<style>

.id-card{

width:350px;
border:3px solid #333;
border-radius:15px;
padding:20px;
text-align:center;
font-family:Arial;
background:white;
box-shadow:0 0 15px gray;

}

.photo{

width:100px;
height:100px;
border:2px solid #333;
border-radius:50%;
overflow:hidden;
margin:auto;
display:flex;
align-items:center;
justify-content:center;

}

.photo img{

width:100%;
height:100%;
object-fit:cover;

}

button{

padding:10px 20px;
cursor:pointer;

}

#qrcode{

margin:10px auto;
width:120px;
height:120px;
display:flex;
align-items:center;
justify-content:center;

}

#qrcode img,
#qrcode canvas{

max-width:100%;
max-height:100%;

}

@media print{

button{

display:none;

}

}

</style>

</head>

<body>

<img src="../images/logo.svg" 
style="width:100px;height:60px;object-fit:contain;">

<h2>
Online ID Card System
</h2>

<hr>

<div class="id-card">

<div class="photo">

<?php if($photo != ''): ?>
<img src="../uploads/<?php echo htmlspecialchars($photo, ENT_QUOTES, 'UTF-8'); ?>" 
style="width:100px;height:100px;object-fit:cover;">
<?php else: ?>
<span>No Photo</span>
<?php endif; ?>

</div>
<br>

<?php if($fullname != ''): ?>
<h3><?php echo htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8'); ?></h3>
<?php else: ?>
<p>No ID card has been generated for this user yet.</p>
<?php endif; ?>

<p>
Phone:
<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>
</p>

<p>
Email:
<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>
</p>

<p>
ID Number:
<?php echo htmlspecialchars($id_number, ENT_QUOTES, 'UTF-8'); ?>
</p>

<p>
Issue Date:
<?php echo htmlspecialchars($issue_date, ENT_QUOTES, 'UTF-8'); ?>
</p>

<div id="qrcode"></div>

<br>

<button onclick="window.print()">
Print Card
</button>

</div>

<script>

let idNumber = "<?php echo addslashes($id_number); ?>";
let qr = document.getElementById("qrcode");

if (qr && idNumber) {
    qr.innerHTML = '<img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' + encodeURIComponent(idNumber) + '" alt="QR Code" />';
}

</script>

</body>

</html>