<?php
session_start();
include 'database/connection.php';

$message = '';

function generateApplicationNumber($eventType, $conn) {
    switch (strtolower($eventType)) {
        case 'birth':
            $prefix = 'BIRTH';
            break;
        case 'marriage':
            $prefix = 'MAR';
            break;
        case 'divorce':
            $prefix = 'DIV';
            break;
        case 'death':
            $prefix = 'DEA';
            break;
        default:
            $prefix = 'APP';
    }

    $year = date('Y');
    $result = $conn->query('SELECT MAX(id) AS max_id FROM vital_events');
    $row = $result ? $result->fetch_assoc() : null;
    $nextId = ((int)($row['max_id'] ?? 0)) + 1;

    return sprintf('%s-%s-%04d', $prefix, $year, $nextId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userName = trim((string)($_POST['user_name'] ?? ''));
    $eventType = trim((string)($_POST['event_type'] ?? ''));
    $personName = trim((string)($_POST['person_name'] ?? ''));
    $eventDate = trim((string)($_POST['event_date'] ?? ''));
    $place = trim((string)($_POST['place'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));

    if ($userName === '' || $eventType === '' || $personName === '' || $eventDate === '' || $place === '' || $phone === '') {
        $message = '<p style="color: red;">User name, event type, person name, event date, place, and phone are required.</p>';
    }

    $appNumber = $message === '' ? generateApplicationNumber($eventType, $conn) : '';

    $stmt = $message === '' ? $conn->prepare('INSERT INTO vital_events (user_name, event_type, person_name, event_date, place, phone, application_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, "Pending")') : false;
    if ($stmt) {
        $stmt->bind_param('sssssss', $userName, $eventType, $personName, $eventDate, $place, $phone, $appNumber);
        if ($stmt->execute()) {
            $message = "<p style='color: green; font-weight: bold;'>Application submitted successfully!<br>Your application number is <span style='color: blue;'>$appNumber</span>.</p>";
        } else {
            $message = '<p style="color: red;">Error: ' . htmlspecialchars($stmt->error, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        $stmt->close();
    } elseif ($message === '') {
        $message = '<p style="color: red;">Error preparing request: ' . htmlspecialchars($conn->error, ENT_QUOTES, 'UTF-8') . '</p>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vital Events Registration</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <div class="logo">
        <h2>Online ID Card System</h2>
    </div>
    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="apply.php">Apply ID</a></li>
            <li><a href="track.php">Track</a></li>
        </ul>
    </nav>
</header>

<section class="form-section">
    <h2>Vital Events Registration</h2>
    <?php if (!empty($message)) echo $message; ?>

    <form method="POST" action="">
        <label>User Name</label><br>
        <input type="text" name="user_name" required><br><br>

        <label>Event Type</label><br>
        <select name="event_type" required>
            <option value="Birth">Birth</option>
            <option value="Marriage">Marriage</option>
            <option value="Divorce">Divorce</option>
            <option value="Death">Death</option>
        </select><br><br>

        <label>Person Name</label><br>
        <input type="text" name="person_name" required><br><br>

        <label>Event Date</label><br>
        <input type="date" name="event_date" min="1900-01-01" max="<?php echo date('Y-m-d'); ?>" required><br><br>

        <label>Place</label><br>
        <input type="text" name="place" required><br><br>

        <label>Phone</label><br>
        <input type="text" name="phone" placeholder="09xxxxxxxx"><br><br>

        <button type="submit">Submit</button>
    </form>
</section>
</body>
</html>
