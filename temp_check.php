<?php
$conn = new mysqli('localhost','root','','online_id_system');
if ($conn->connect_error) { die($conn->connect_error); }
$conn->set_charset('utf8mb4');
$res = $conn->query("SHOW TABLES LIKE 'vital_events'");
echo "tables=" . ($res && $res->num_rows > 0 ? "yes" : "no") . PHP_EOL;
if ($res && $res->num_rows > 0) {
    $q = $conn->query("SELECT COUNT(*) AS total FROM vital_events");
    echo "total_rows=" . ($q ? $q->fetch_assoc()['total'] : 'n/a') . PHP_EOL;
    $q = $conn->query("SELECT id, event_type, person_name, status FROM vital_events ORDER BY id DESC LIMIT 10");
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }
    }
}
