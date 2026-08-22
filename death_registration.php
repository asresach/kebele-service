<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('database/connection.php')) {
    include 'database/connection.php';
} elseif (file_exists('config.php')) {
    include 'config.php';
}

$lang = $_SESSION['lang'] ?? 'en';
$translations = [];

$successMessage = $_SESSION['death_success'] ?? '';
$errorMessage = $_SESSION['death_error'] ?? '';
if (!empty($_SESSION['death_success'])) {
    unset($_SESSION['death_success']);
}
if (!empty($_SESSION['death_error'])) {
    unset($_SESSION['death_error']);
}
$reporterName = '';
$deceasedName = '';
$eventDate = '';
$placeOfDeath = '';
$phone = '';
$deceasedIdNumber = '';
$deceasedDob = '';
$kebeleWoreda = '';
$trackingId = '';

function ensureVitalEventColumn($conn, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM vital_events LIKE '$column'");
    if ($check && $check->num_rows === 0) {
        $conn->query("ALTER TABLE vital_events ADD COLUMN `$column` $definition");
    }
}

function generateVitalApplicationNumber($conn, $prefix) {
    $year = date('Y');
    $result = $conn->query('SELECT MAX(id) AS max_id FROM vital_events');
    $row = $result ? $result->fetch_assoc() : null;
    $nextId = ((int)($row['max_id'] ?? 0)) + 1;
    return sprintf('%s-%s-%04d', $prefix, $year, $nextId);
}

function validateDateInput($value) {
    if (!is_string($value) || trim($value) === '') {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d', trim($value));
    return $date && $date->format('Y-m-d') === trim($value);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reporterName = trim((string)($_POST['reporter_name'] ?? ''));
    $deceasedName = trim((string)($_POST['deceased_name'] ?? ''));
    $eventDate = trim((string)($_POST['date_of_death'] ?? $_POST['event_date'] ?? ''));
    $placeOfDeath = trim((string)($_POST['place_of_death'] ?? ''));
    $phone = trim((string)($_POST['phone_number'] ?? $_POST['phone'] ?? ''));
    $deceasedIdNumber = trim((string)($_POST['deceased_id_number'] ?? $_POST['deceased_id'] ?? ''));
    $deceasedDob = trim((string)($_POST['deceased_dob'] ?? $_POST['dob'] ?? ''));
    $region = trim((string)($_POST['region'] ?? ''));
    $zone = trim((string)($_POST['zone'] ?? ''));
    $woreda = trim((string)($_POST['woreda'] ?? ''));
    $kebele = trim((string)($_POST['kebele'] ?? ''));
    $kebeleWoreda = trim((string)($_POST['kebele_woreda'] ?? ''));
    $eventType = 'Death';
    $status = 'Pending';

    $addressParts = [$region, $zone, $woreda, $kebele];
    $formattedAddress = trim(implode(' / ', array_filter($addressParts, static fn($part) => $part !== '')));
    if ($kebeleWoreda === '' && $formattedAddress !== '') {
        $kebeleWoreda = $formattedAddress;
    }

    if ($reporterName === '' || $deceasedName === '' || $eventDate === '' || $placeOfDeath === '' || $phone === '' || $region === '' || $zone === '' || $woreda === '' || $kebele === '') {
        $errorMessage = 'Please complete all required fields.';
    } elseif (!validateDateInput($eventDate)) {
        $errorMessage = 'Please enter a valid date in YYYY-MM-DD format.';
    } elseif (new DateTime($eventDate) > new DateTime('today')) {
        $errorMessage = 'ይቅርታ! የሞቱበት ቀን ከዛሬ ማለፍ አይችልም / Date of death cannot be in the future.';
    } else {
        ensureVitalEventColumn($conn, 'tracking_id', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'application_number', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'phone', 'VARCHAR(50)');
        ensureVitalEventColumn($conn, 'status', 'VARCHAR(50) DEFAULT "Pending"');
        ensureVitalEventColumn($conn, 'kebele_woreda', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'deceased_id_number', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'deceased_dob', 'VARCHAR(50)');
        ensureVitalEventColumn($conn, 'death_certificate_path', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'applicant_photo_path', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'region', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'zone', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'woreda', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'kebele', 'VARCHAR(255)');

        $deathCertificatePath = '';
        if (isset($_FILES['death_certificate']) && $_FILES['death_certificate']['error'] === UPLOAD_ERR_OK) {
            $targetDir = __DIR__ . '/uploads/documents/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $fileName = time() . '_' . basename((string)$_FILES['death_certificate']['name']);
            $targetFilePath = $targetDir . $fileName;
            $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
            $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'];

            if (in_array($fileType, $allowedTypes, true) && move_uploaded_file($_FILES['death_certificate']['tmp_name'], $targetFilePath)) {
                $deathCertificatePath = 'uploads/documents/' . $fileName;
            }
        }

        $applicantPhotoPath = '';
        if (isset($_FILES['applicant_photo']) && $_FILES['applicant_photo']['error'] === UPLOAD_ERR_OK) {
            $photoDir = __DIR__ . '/uploads/photos/';
            if (!is_dir($photoDir)) {
                mkdir($photoDir, 0777, true);
            }

            $photoName = time() . '_photo_' . basename((string)$_FILES['applicant_photo']['name']);
            $photoTargetPath = $photoDir . $photoName;
            $photoFileType = strtolower(pathinfo($photoTargetPath, PATHINFO_EXTENSION));
            $allowedPhotoTypes = ['jpg', 'jpeg', 'png'];

            if (in_array($photoFileType, $allowedPhotoTypes, true) && move_uploaded_file($_FILES['applicant_photo']['tmp_name'], $photoTargetPath)) {
                $applicantPhotoPath = 'uploads/photos/' . $photoName;
            }
        }

        $sql = "INSERT INTO vital_events (user_name, event_type, person_name, event_date, place, phone, tracking_id, application_number, status, kebele_woreda, deceased_id_number, deceased_dob, death_certificate_path, applicant_photo_path, region, zone, woreda, kebele) VALUES (?, ?, ?, ?, ?, ?, '', '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('ssssssssssssssssss', $reporterName, $eventType, $deceasedName, $eventDate, $placeOfDeath, $phone, $status, $kebeleWoreda, $deceasedIdNumber, $deceasedDob, $deathCertificatePath, $applicantPhotoPath, $region, $zone, $woreda, $kebele);
            if ($stmt->execute()) {
                $insertId = $conn->insert_id;
                $trackingId = 'DTH-' . date('Y') . '-' . str_pad((string)$insertId, 4, '0', STR_PAD_LEFT);
                $appNumber = generateVitalApplicationNumber($conn, 'DEA');

                $updateStmt = $conn->prepare('UPDATE vital_events SET tracking_id = ?, application_number = ?, phone = ?, status = ? WHERE id = ?');
                if ($updateStmt) {
                    $updateStmt->bind_param('ssssi', $trackingId, $appNumber, $phone, $status, $insertId);
                    $updateStmt->execute();
                    $updateStmt->close();
                }

                $successMessage = 'Death Registration Submitted Successfully!';
                $reporterName = '';
                $deceasedName = '';
                $eventDate = '';
                $placeOfDeath = '';
                $phone = '';
                $deceasedIdNumber = '';
                $deceasedDob = '';
                $kebeleWoreda = '';
                $region = '';
                $zone = '';
                $woreda = '';
                $kebele = '';
            } else {
                $errorMessage = 'An error occurred while saving the registration. Please try again.';
            }
            $stmt->close();
        } else {
            $errorMessage = 'Unable to prepare the request. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Death Registration / የሞት ምዝገባ - Online ID Card System</title>
    <style>
        body { font-family: 'Nyala', Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; direction: ltr; color: #333; }
        nav { background-color: #2c3e50; color: white; display: flex; justify-content: space-between; align-items: center; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .logo { font-size: 20px; font-weight: bold; }
        .nav-links { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
        .nav-links li a { color: white; text-decoration: none; font-size: 16px; transition: color 0.3s; }
        .nav-links li a:hover, .nav-links li a.active { color: #3498db; }
        .container { max-width: 800px; background: #fff; padding: 30px; margin: 30px auto; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-top: 0; }
        h3 { color: #34495e; margin-top: 25px; border-bottom: 1px solid #ecf0f1; padding-bottom: 5px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; font-size: 15px; }
        .error-msg { color: #e74c3c; font-weight: bold; margin-top: 5px; display: none; }
        .note { font-size: 13px; color: #e67e22; margin-top: 5px; font-weight: bold; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #3498db; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
        .btn-container { margin-top: 30px; text-align: center; }
        .btn-submit { background-color: #27ae60; color: white; padding: 14px 25px; border: none; border-radius: 4px; cursor: pointer; font-size: 18px; width: 100%; font-weight: bold; }
        .btn-submit:hover { background-color: #219653; }
        .btn-submit:disabled { opacity: 0.7; cursor: not-allowed; }
        @media (max-width: 768px) { nav { flex-direction: column; gap: 10px; } .nav-links { flex-wrap: wrap; justify-content: center; } }
    </style>
    <script>
        function validateDate() {
            var dateInput = document.getElementById('date_of_death').value;
            var errorMsg = document.getElementById('date_error');
            var submitBtn = document.getElementById('submit_btn');
            if (!dateInput) {
                return;
            }
            var selectedDate = new Date(dateInput);
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            if (selectedDate > today) {
                errorMsg.style.display = 'block';
                errorMsg.innerText = 'ይቅርታ! የሞቱበት ቀን ከዛሬ ማለፍ አይችልም / Date of death cannot be in the future.';
                submitBtn.disabled = true;
                submitBtn.style.backgroundColor = '#95a5a6';
            } else {
                errorMsg.style.display = 'none';
                submitBtn.disabled = false;
                submitBtn.style.backgroundColor = '#27ae60';
            }
        }
    </script>
</head>
<body>

<nav>
    <div class="logo">Online ID Card System</div>
    <ul class="nav-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="apply.php">Apply ID</a></li>
        <li><a href="renew.php">Renew ID</a></li>
        <li><a href="vital_events.php" class="active">Vital Events</a></li>
        <li><a href="track.php">Track</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>

<div class="container">
    <a href="vital_events.php" class="back-link">&larr; Back to Vital Events</a>

    <h2>Death Registration / የሞት ምዝገባ</h2>
    <p>Submit the official death registration information and required supporting document.</p>

    <?php if (!empty($successMessage)): ?>
        <div class="alert" style="background:#dff5e8; color:#1d5a3d; border:1px solid #b7e4c7; padding:12px; border-radius:8px; margin-bottom:18px;">
            <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php elseif (!empty($errorMessage)): ?>
        <div class="alert" style="background:#fdecea; color:#8a1c1c; border:1px solid #f5c6cb; padding:12px; border-radius:8px; margin-bottom:18px;">
            <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form action="submit_death.php" method="POST" enctype="multipart/form-data">
        <h3>Reporter Information / የአመልካቹ/አስታዋቂው መረጃ</h3>

        <div class="form-group">
            <label for="reporter_name">Reporter Name / የአስታዋቂው ሙሉ ስም</label>
            <input type="text" id="reporter_name" name="reporter_name" required placeholder="የአስታዋቂው ሙሉ ስም ያስገቡ" value="<?php echo htmlspecialchars($reporterName, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group">
            <label for="phone_number">Phone Number / ስልክ ቁጥር</label>
            <input type="tel" id="phone_number" name="phone_number" required placeholder="09xxxxxxxx" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <h3>Deceased Person Information / የሟች መረጃ</h3>

        <div class="form-group">
            <label for="deceased_name">Deceased Person Name / የሟች ሙሉ ስም</label>
            <input type="text" id="deceased_name" name="deceased_name" required placeholder="የሟች ሙሉ ስም ያስገቡ" value="<?php echo htmlspecialchars($deceasedName, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group">
            <label for="deceased_id_number">Deceased ID Number (optional) / የሟች መታወቂያ ቁጥር (አማራጭ)</label>
            <input type="text" id="deceased_id_number" name="deceased_id_number" placeholder="የሟች መታወቂያ ቁጥር (ካለ)" value="<?php echo htmlspecialchars($deceasedIdNumber, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div class="form-group">
            <label for="deceased_dob">Date of Birth (optional) / የሟች የልደት ቀን (አማራጭ)</label>
            <input type="date" id="deceased_dob" name="deceased_dob" value="<?php echo htmlspecialchars($deceasedDob, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <h3>Death Details / የሞት ዝርዝር መረጃ</h3>

        <div class="form-group">
            <label for="date_of_death">Date of Death / የሞቱበት ቀን (Date cannot be in the future)</label>
            <input type="date" id="date_of_death" name="date_of_death" onchange="validateDate()" required value="<?php echo htmlspecialchars($eventDate, ENT_QUOTES, 'UTF-8'); ?>">
            <div id="date_error" class="error-msg"></div>
        </div>

        <div class="form-group">
            <label for="place_of_death">Place of Death / የሞቱበት ቦታ (ሆስፒታል/ቤት/ሌላ)</label>
            <input type="text" id="place_of_death" name="place_of_death" required placeholder="የሞቱበት ቦታ ያስገቡ" value="<?php echo htmlspecialchars($placeOfDeath, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <h3>Address / አድራሻ</h3>

        <div class="form-group">
            <label for="region">Region / ክልል</label>
            <input type="text" id="region" name="region" required placeholder="ክልል" value="<?php echo isset($region) ? htmlspecialchars($region, ENT_QUOTES, 'UTF-8') : ''; ?>">
        </div>

        <div class="form-group">
            <label for="zone">Zone / ዞን / ክፍለ ከተማ</label>
            <input type="text" id="zone" name="zone" required placeholder="ዞን ወይም ክፍለ ከተማ" value="<?php echo isset($zone) ? htmlspecialchars($zone, ENT_QUOTES, 'UTF-8') : ''; ?>">
        </div>

        <div class="form-group">
            <label for="woreda">Woreda / ወረዳ</label>
            <input type="text" id="woreda" name="woreda" required placeholder="ወረዳ" value="<?php echo isset($woreda) ? htmlspecialchars($woreda, ENT_QUOTES, 'UTF-8') : ''; ?>">
        </div>

        <div class="form-group">
            <label for="kebele">Kebele / ቀበሌ</label>
            <input type="text" id="kebele" name="kebele" required placeholder="ቀበሌ" value="<?php echo isset($kebele) ? htmlspecialchars($kebele, ENT_QUOTES, 'UTF-8') : ''; ?>">
        </div>

        <h3>Required Documents & Photo / አስፈላጊ ሰነዶች እና ፎቶ</h3>

        <div class="form-group">
            <label for="applicant_photo">Applicant/Deceased Photo / የአመልካች ወይም የሟች ፎቶ (JPG / PNG)</label>
            <input type="file" id="applicant_photo" name="applicant_photo" accept=".jpg, .jpeg, .png">
            <div class="note">እባክዎ ግልጽ የሆነ ፎቶ ያያይዙ (አማራጭ)።</div>
        </div>

        <div class="form-group">
            <label for="death_certificate">Medical / Hospital Death Certificate / የህክምና/የሆስፒታል የሞት ማረጋገጫ ሰነድ (PDF / Image)</label>
            <input type="file" id="death_certificate" name="death_certificate" accept=".jpg, .jpeg, .png, .pdf" required>
            <div class="note">እባክዎ ህጋዊ የህክምና ወይም የሆስፒታል የሞት ማረጋገጫ ሰነድ ብቻ ያያይዙ።</div>
        </div>

        <div class="btn-container">
            <button type="submit" id="submit_btn" class="btn-submit">Submit Death Registration / የሞት ምዝገባ ላክ</button>
        </div>
    </form>
</div>

</body>
</html>