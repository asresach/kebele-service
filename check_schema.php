<?php
include 'database/connection.php';

echo "=== vital_events table structure ===\n";
$result = $conn->query('DESCRIBE vital_events');
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . ' (' . $row['Type'] . ') ' . $row['Null'] . "\n";
}

echo "\n=== Sample vital_events data ===\n";
$sample = $conn->query('SELECT * FROM vital_events LIMIT 2');
while($row = $sample->fetch_assoc()) {
    print_r($row);
}
?>
