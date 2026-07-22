<?php

include "../database/connection.php";

if (isset($_GET['id']) && $_GET['id'] !== '') {

    $user_id = (int) $_GET['id'];

    $check_user_sql = "SELECT id FROM users WHERE id = ?";
    $check_stmt = $conn->prepare($check_user_sql);
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows === 0) {
        echo "User not found.";
        exit;
    }

    $id_number = "ID" . date("Y") . rand(10000, 99999);

    $sql = "INSERT INTO id_cards (user_id, id_number, issue_date) VALUES (?, ?, CURDATE())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $id_number);

    if ($stmt->execute()) {
        header("Location: print_id.php?id=" . $user_id);
        exit;
    } else {
        echo "Generation Failed: " . $conn->error;
    }

} else {
    echo "No user ID provided.";
}

?>
