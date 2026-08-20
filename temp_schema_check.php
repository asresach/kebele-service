<?php
$conn = new mysqli('localhost', 'root', '', 'online_id_system');
if ($conn->connect_error) { die($conn->connect_error); }
foreach (['id_applications','id_renewals','vital_events'] as $table) {
    echo "TABLE $table\n";
    $res = $conn->query("SHOW COLUMNS FROM `$table`");
    while ($row = $res->fetch_assoc()) {
        echo $row['Field'] . "\n";
    }
    echo "---\n";
}
