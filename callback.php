<?php
$input = file_get_contents('php://input');
$event = json_decode($input, true);

$chapa_secret_key = getenv('CHAPA_SECRET_KEY') ?: 'CHASECK_TEST-xxxxxxxxxxxx';

$tx_ref = isset($_GET['tx_ref']) ? trim($_GET['tx_ref']) : '';
if ($tx_ref === '') {
    http_response_code(400);
    echo 'Missing tx_ref';
    exit();
}

$ch = curl_init('https://api.chapa.co/v1/transaction/verify/' . urlencode($tx_ref));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $chapa_secret_key,
    'Content-Type: application/json',
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = json_decode(curl_exec($ch), true);
curl_close($ch);

if (!isset($result['status']) || $result['status'] !== 'success' || !isset($result['data']['status'])) {
    http_response_code(400);
    echo 'Payment verification failed.';
    exit();
}

if (isset($result['data']['status']) && $result['data']['status'] === 'success') {
    $parts = explode('-', $tx_ref);
    $app_id = intval(end($parts));
    $conn = new mysqli('localhost', 'root', '', 'online_id_system');
    if ($conn->connect_error) {
        http_response_code(500);
        echo 'Database connection failed.';
        exit();
    }

    $approvalCheck = $conn->prepare("SELECT id FROM id_applications WHERE id = ? AND status IN ('Approved', 'Ready for Collection', 'Payment Verified', 'Completed', 'Verified') LIMIT 1");
    if ($approvalCheck) {
        $approvalCheck->bind_param('i', $app_id);
        $approvalCheck->execute();
        $approvalResult = $approvalCheck->get_result();
        $approvalCheck->close();

        if ($approvalResult && $approvalResult->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE id_applications SET payment_status = 'Paid' WHERE id = ?");
            $stmt->bind_param('i', $app_id);
            $stmt->execute();
            $stmt->close();
            echo 'Payment verified and recorded.';
            $conn->close();
            exit();
        }
    }

    $conn->close();
    http_response_code(403);
    echo 'Payment cannot be recorded before officer approval.';
    exit();
}

http_response_code(400);
echo 'Payment not successful.';
