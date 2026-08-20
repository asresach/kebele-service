<?php
session_start();
include 'database/connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_local_payment'])) {
    $app_id = isset($_POST['app_id']) ? intval($_POST['app_id']) : 0;
    if ($app_id > 0) {
        $approvalCheck = $conn->prepare("SELECT id FROM id_applications WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1");
        if ($approvalCheck) {
            $approvalCheck->bind_param('i', $app_id);
            $approvalCheck->execute();
            $approvalResult = $approvalCheck->get_result();
            $approvalCheck->close();

            if ($approvalResult && $approvalResult->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE id_applications SET payment_status = 'Paid', status = 'Ready for Collection' WHERE id = ?");
                $stmt->bind_param('i', $app_id);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    $redirect = 'track.php?status=payment_success';
    if ($app_id > 0) {
        $redirect = 'track.php?search_input=' . urlencode((string)($app['application_number'] ?? $app['id'] ?? $app_id));
    }

    header('Location: ' . $redirect);
    exit();
}

$app_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($app_id <= 0) {
    die('Invalid application ID.');
}

$stmt = $conn->prepare('SELECT * FROM id_applications WHERE id = ?');
$stmt->bind_param('i', $app_id);
$stmt->execute();
$app = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$app) {
    die('Application not found.');
}

$amount = 50;
if (isset($app['service_type']) && stripos($app['service_type'], 'Renew') !== false) {
    $amount = 100;
}

$tx_ref = 'TX-' . time() . '-' . $app['id'];
$chapa_secret_key = getenv('CHAPA_SECRET_KEY') ?: '';

$baseUrl = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/project';
$callbackUrl = $baseUrl . '/callback.php?tx_ref=' . urlencode($tx_ref);
$returnUrl = $baseUrl . '/track.php?pay_id=' . urlencode((string) $app['id']) . '&app_num=' . urlencode($app['application_number'] ?? $app['phone']);

$data = [
    'amount' => $amount,
    'currency' => 'ETB',
    'email' => $app['email'] ?? 'no-reply@idsystem.gov.et',
    'first_name' => $app['first_name'] ?? 'User',
    'last_name' => $app['last_name'] ?? 'Applicant',
    'tx_ref' => $tx_ref,
    'callback_url' => $callbackUrl,
    'return_url' => $returnUrl,
    'customization' => [
        'title' => 'E-Kebele Service Fee',
        'description' => 'Payment for ' . ($app['service_type'] ?? 'ID application'),
    ],
];

$payment_error = '';
$use_local_fallback = false;

if (!empty($chapa_secret_key) && strpos($chapa_secret_key, 'xxxxxxxx') === false) {
    $ch = curl_init('https://api.chapa.co/v1/transaction/initialize');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $chapa_secret_key,
        'Content-Type: application/json',
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (!$curlError && isset($result['status']) && $result['status'] === 'success' && !empty($result['data']['checkout_url'])) {
        header('Location: ' . $result['data']['checkout_url']);
        exit();
    }

    $payment_error = $result['message'] ?? ($curlError ?: 'Payment gateway is currently unavailable.');
    $use_local_fallback = true;
} else {
    $payment_error = 'The payment gateway is unavailable in this environment. Please confirm payment locally to continue.';
    $use_local_fallback = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmation</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 40px 20px; }
        .card { max-width: 480px; margin: 0 auto; background: #fff; padding: 28px; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,0.1); }
        .btn { display: inline-block; background: #1a4314; color: #fff; padding: 12px 16px; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; font-weight: bold; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Payment Confirmation</h2>
        <p><?php echo htmlspecialchars($payment_error, ENT_QUOTES, 'UTF-8'); ?></p>
        <p><strong>Amount:</strong> <?php echo number_format($amount, 2); ?> ETB</p>
        <form method="POST" action="pay.php?id=<?php echo (int)$app_id; ?>">
            <input type="hidden" name="app_id" value="<?php echo (int)$app_id; ?>">
            <button type="submit" name="confirm_local_payment" class="btn">Confirm Payment</button>
        </form>
    </div>
</body>
</html>
