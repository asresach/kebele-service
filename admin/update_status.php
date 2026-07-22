<?php

include "../database/connection.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';

$allowedStatuses = ['Pending', 'Approved', 'Rejected'];
if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
    header("Location: dashboard.php");
    exit();
}

$stmt = $conn->prepare("UPDATE id_applications SET status = ? WHERE id = ?");
$stmt->bind_param('si', $status, $id);

if ($stmt->execute()) {
    if ($status === 'Approved') {
        $appStmt = $conn->prepare("SELECT phone, email FROM id_applications WHERE id = ?");
        $appStmt->bind_param('i', $id);
        $appStmt->execute();
        $appResult = $appStmt->get_result();

        if ($appResult && $appResult->num_rows > 0) {
            $appRow = $appResult->fetch_assoc();
            $phone = $appRow['phone'];
            $email = $appRow['email'];

            $userStmt = $conn->prepare("SELECT id FROM users WHERE phone = ? OR email = ? LIMIT 1");
            $userStmt->bind_param('ss', $phone, $email);
            $userStmt->execute();
            $userResult = $userStmt->get_result();

            if ($userResult && $userResult->num_rows > 0) {
                $userRow = $userResult->fetch_assoc();
                $userId = intval($userRow['id']);

                $cardStmt = $conn->prepare("SELECT id FROM id_cards WHERE user_id = ? LIMIT 1");
                $cardStmt->bind_param('i', $userId);
                $cardStmt->execute();
                $cardResult = $cardStmt->get_result();

                if ($cardResult && $cardResult->num_rows === 0) {
                    $id_number = 'ID' . date('Y') . rand(10000, 99999);
                    $issue_date = date('Y-m-d');
                    $insertCard = $conn->prepare("INSERT INTO id_cards (user_id, id_number, issue_date, status) VALUES (?, ?, ?, ?)");
                    $insertCard->bind_param('isss', $userId, $id_number, $issue_date, $status);
                    $insertCard->execute();
                    $insertCard->close();
                }

                $cardStmt->close();
            }

            $userStmt->close();
        }

        $appStmt->close();
    }

    header("Location: dashboard.php");
} else {
    echo "Error updating status: " . $conn->error;
}

$stmt->close();

?>