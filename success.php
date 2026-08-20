<?php
session_start();
$_SESSION['payment_error'] = 'Payment completed successfully. Your renewal request has been received.';
header('Location: /project/renew.php');
exit();
