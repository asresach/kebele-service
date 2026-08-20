<?php
$conn = new mysqli('localhost', 'root', '', 'online_id_system');
if ($conn->connect_error) {
    die('Connect error: ' . $conn->connect_error);
}
$phone = '0932396219';
$id = 16;
$stmt = $conn->prepare('SELECT *, "ID Renewal" AS service_type FROM id_renewals WHERE phone = ? OR id_number = ? OR id = ? ORDER BY id DESC LIMIT 1');
if (!$stmt) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('ssi', $phone, $phone, $id);
$stmt->execute();
$res = $stmt->get_result();
var_dump($res->num_rows);
if ($res && $res->num_rows) {
    var_dump($res->fetch_assoc());
}
?>