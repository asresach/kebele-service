<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'database/connection.php';

$renewal_id = isset($_GET['renewal_id']) ? intval($_GET['renewal_id']) : ($_SESSION['renewal_id'] ?? null);
if (!empty($renewal_id)) {
    $_SESSION['renewal_id'] = $renewal_id;
}

$email = $_SESSION['payment_email'] ?? 'user@example.com';
$amount = $_SESSION['payment_amount'] ?? 100;

if (!isset($_SESSION['payment_email']) || !isset($_SESSION['payment_amount'])) {
    if (!empty($renewal_id)) {
        $stmt = $conn->prepare("SELECT email FROM id_renewals WHERE id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $renewal_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            $email = $row['email'] ?? 'user@example.com';
            $amount = 100;
            $_SESSION['payment_email'] = $email;
            $_SESSION['payment_amount'] = $amount;
        }
    }
}

// ክፍያው ሲረጋገጥ (Pay Button ሲጫን)
if (isset($_POST['confirm_telebirr_payment'])) {
    $phone = $_POST['telebirr_phone'];
    $renewal_id_to_pay = isset($_POST['renewal_id']) ? intval($_POST['renewal_id']) : ($_SESSION['renewal_id'] ?? null);
    
    if (!empty($renewal_id_to_pay)) {
        $approvalCheck = $conn->prepare("SELECT id FROM id_renewals WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1");
        if ($approvalCheck) {
            $approvalCheck->bind_param('i', $renewal_id_to_pay);
            $approvalCheck->execute();
            $approvalResult = $approvalCheck->get_result();
            $approvalCheck->close();

            if ($approvalResult && $approvalResult->num_rows > 0) {
                $updateQuery = "UPDATE id_renewals SET payment_status = 'Paid' WHERE id = '$renewal_id_to_pay'";
                mysqli_query($conn, $updateQuery);
            }
        }
    }

    // ወደ Tracking ገጽ መምራት
    header("Location: track.php?status=payment_success");
    exit();
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>telebirr Payment Gateway</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #eef2f5; margin: 0; padding: 0; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .payment-card { background: #ffffff; width: 100%; max-width: 400px; padding: 30px; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); text-align: center; }
        .telebirr-logo { width: 140px; margin-bottom: 15px; }
        .amount-box { background: #f0f8ff; border: 1px solid #b3d7ff; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .amount-box h3 { margin: 0; color: #0056b3; font-size: 24px; }
        .form-group { text-align: left; margin-bottom: 15px; }
        .form-group label { display: block; font-size: 14px; color: #555; margin-bottom: 5px; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-style: border-box; font-size: 15px; }
        .btn-pay { background-color: #0084ff; color: white; border: none; width: 100%; padding: 12px; font-size: 16px; font-weight: bold; border-radius: 6px; cursor: pointer; transition: 0.3s; }
        .btn-pay:hover { background-color: #0066cc; }
        .secure-text { font-size: 12px; color: #888; margin-top: 15px; display: flex; align-items: center; justify-content: center; gap: 5px; }
    </style>
</head>
<body>

<div class="payment-card">
    <!-- Telebirr Header -->
    <h2 style="color: #0084ff; margin:0;">telebirr</h2>
    <p style="color: #666; font-size: 14px; margin-top:5px;">የክፍያ ማረጋገጫ (Telebirr Payment Gateway)</p>

    <div class="amount-box">
        <small style="color: #555;">የሚከፈለው መጠን</small>
        <h3><?php echo number_format($amount, 2); ?> ETB</h3>
    </div>

    <form action="process_payment.php" method="POST">
        <input type="hidden" name="renewal_id" value="<?php echo (int)$renewal_id; ?>">
        <div class="form-group">
            <label>የቴሌብር ስልክ ቁጥር (Telebirr Phone Number)</label>
            <input type="text" name="telebirr_phone" placeholder="09xxxxxxxx" required pattern="09[0-9]{8}|07[0-9]{8}">
        </div>

        <div class="form-group">
            <label>የቴሌብር ሚስጥር ቁጥር (PIN)</label>
            <input type="password" name="telebirr_pin" placeholder="****" maxlength="4" required>
        </div>

        <button type="submit" name="confirm_telebirr_payment" class="btn-pay">
            በቴሌብር ክፈል (Pay with telebirr)
        </button>
    </form>

    <div class="secure-text">
        🔒 256-bit Secure Telebirr Transaction
    </div>
</div>

</body>
</html>