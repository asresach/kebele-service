<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists('database/connection.php')) {
    include 'database/connection.php';
} elseif (file_exists('config.php')) {
    include 'config.php';
}

$successMessage = '';
$errorMessage = '';
$applicantName = '';
$spouseName = '';
$divorceDate = '';
$placeOfDivorce = '';
$phone = '';
$spouseId = '';
$kebeleWoreda = '';
$documentPath = '';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicantName = trim((string)($_POST['applicant_name'] ?? ''));
    $spouseName = trim((string)($_POST['spouse_name'] ?? ''));
    $divorceDate = trim((string)($_POST['divorce_date'] ?? ''));
    $placeOfDivorce = trim((string)($_POST['court_name'] ?? $_POST['place_of_divorce'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $spouseId = trim((string)($_POST['spouse_id'] ?? ''));
    $kebeleWoreda = trim((string)($_POST['kebele'] ?? $_POST['kebele_woreda'] ?? ''));
    $eventType = 'Divorce';
    $status = 'Pending';

    if ($divorceDate !== '' && new DateTime($divorceDate) > new DateTime('today')) {
        $errorMessage = 'ይቅርታ! የተፋቱበት ቀን ከዛሬ ማለፍ አይችልም / Date cannot be in the future.';
    } elseif ($applicantName === '' || $spouseName === '' || $divorceDate === '' || $placeOfDivorce === '' || $phone === '') {
        $errorMessage = 'Please complete all required fields.';
    } else {
        ensureVitalEventColumn($conn, 'tracking_id', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'application_number', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'phone', 'VARCHAR(50)');
        ensureVitalEventColumn($conn, 'status', 'VARCHAR(50) DEFAULT "Pending"');
        ensureVitalEventColumn($conn, 'spouse_id', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'spouse_name', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'kebele_woreda', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'divorce_document_path', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'court_name', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'region', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'zone', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'woreda', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'kebele', 'VARCHAR(255)');

        $documentPath = '';
        if (isset($_FILES['divorce_document']) && $_FILES['divorce_document']['error'] === UPLOAD_ERR_OK) {
            $targetDir = __DIR__ . '/uploads/documents/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $fileName = time() . '_' . basename((string)$_FILES['divorce_document']['name']);
            $targetFilePath = $targetDir . $fileName;
            $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
            $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'];

            if (in_array($fileType, $allowedTypes, true) && move_uploaded_file($_FILES['divorce_document']['tmp_name'], $targetFilePath)) {
                $documentPath = 'uploads/documents/' . $fileName;
            }
        }

        $sql = "INSERT INTO vital_events (user_name, person_name, spouse_name, event_type, event_date, place, phone, spouse_id, kebele_woreda, divorce_document_path, status, court_name, region, zone, woreda, kebele) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        if ($stmt = $conn->prepare($sql)) {
            $region = trim((string)($_POST['region'] ?? ''));
            $zone = trim((string)($_POST['zone'] ?? ''));
            $woreda = trim((string)($_POST['woreda'] ?? ''));
            $kebele = trim((string)($_POST['kebele'] ?? ''));
            $courtName = trim((string)($_POST['court_name'] ?? ''));
            $stmt->bind_param('ssssssssssssssss', $applicantName, $spouseName, $spouseName, $eventType, $divorceDate, $placeOfDivorce, $phone, $spouseId, $kebeleWoreda, $documentPath, $status, $courtName, $region, $zone, $woreda, $kebele);
            if ($stmt->execute()) {
                $insertId = $conn->insert_id;
                $trackingId = 'DIV-' . date('Y') . '-' . str_pad((string)$insertId, 4, '0', STR_PAD_LEFT);
                $appNumber = generateVitalApplicationNumber($conn, 'DIV');

                $updateStmt = $conn->prepare('UPDATE vital_events SET tracking_id = ?, application_number = ?, phone = ?, status = ? WHERE id = ?');
                if ($updateStmt) {
                    $updateStmt->bind_param('ssssi', $trackingId, $appNumber, $phone, $status, $insertId);
                    $updateStmt->execute();
                    $updateStmt->close();
                }

                $successMessage = 'Divorce Registration Submitted Successfully!';
                $applicantName = '';
                $spouseName = '';
                $divorceDate = '';
                $placeOfDivorce = '';
                $phone = '';
                $spouseId = '';
                $kebeleWoreda = '';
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
    <title>Divorce Registration / የፍቺ ምዝገባ - Online ID Card System</title>
    <style>
        body { font-family: 'Nyala', Arial, sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; direction: ltr; color: #333; }
        nav { background-color: #2c3e50; color: white; display: flex; justify-content: space-between; align-items: center; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .logo { font-size: 20px; font-weight: bold; }
        .nav-links { list-style: none; display: flex; gap: 20px; margin: 0; padding: 0; }
        .nav-links li a { color: white; text-decoration: none; font-size: 16px; transition: color 0.3s; }
        .nav-links li a:hover, .nav-links li a.active { color: #3498db; }
        .container { max-width: 980px; background: #fff; padding: 40px 42px; margin: 30px auto; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; margin-top: 0; font-size: clamp(28px, 2vw, 34px); }
        h3 { color: #34495e; margin-top: 30px; border-bottom: 1px solid #ecf0f1; padding-bottom: 5px; font-size: 19px; }
        .form-row { display: flex; gap: 22px; margin-bottom: 18px; }
        .form-group { flex: 1; margin-bottom: 0; }
        label { display: block; font-weight: bold; margin-bottom: 8px; color: #333; font-size: 15px; }
        input, select { width: 100%; min-height: 52px; padding: 12px 14px; border: 1px solid #cfd8dc; border-radius: 8px; box-sizing: border-box; font-size: 16px; background-color: #fafafa; transition: all 0.25s ease; }
        input:focus { border-color: #3498db; outline: none; background-color: #fff; box-shadow: 0 0 0 3px rgba(52,152,219,0.12); }
        input[type="file"] { padding: 10px 12px; min-height: 56px; }
        .error-msg { color: #e74c3c; font-weight: bold; margin-top: 5px; font-size: 13px; display: none; }
        .note { font-size: 13px; color: #e67e22; margin-top: 5px; font-weight: bold; line-height: 1.5; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #3498db; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
        .btn-container { margin-top: 35px; text-align: center; }
        .btn-submit { background-color: #27ae60; color: white; padding: 16px 25px; border: none; border-radius: 8px; cursor: pointer; font-size: 18px; width: 100%; font-weight: bold; transition: background-color 0.3s, transform 0.2s; }
        .btn-submit:hover { background-color: #219653; transform: translateY(-1px); }
        .btn-submit:disabled { opacity: 0.7; cursor: not-allowed; }
        @media (max-width: 768px) { .container { padding: 28px 22px; } .form-row { display: block; } .form-group { margin-bottom: 15px; } }
    </style>
    <script>
        function validateDate() {
            var dateInput = document.getElementById('divorce_date').value;
            var errorMsg = document.getElementById('date_error');
            var submitBtn = document.getElementById('submit_btn');

            if (dateInput) {
                var selectedDate = new Date(dateInput);
                var today = new Date();
                today.setHours(0, 0, 0, 0);

                if (selectedDate > today) {
                    errorMsg.style.display = 'block';
                    errorMsg.innerText = 'ይቅርታ! የተፋቱበት ቀን ከዛሬ ማለፍ አይችልም / Date cannot be in the future.';
                    submitBtn.disabled = true;
                    submitBtn.style.backgroundColor = '#95a5a6';
                } else {
                    errorMsg.style.display = 'none';
                    submitBtn.disabled = false;
                    submitBtn.style.backgroundColor = '#27ae60';
                }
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

    <h2>Divorce Registration / የፍቺ ምዝገባ</h2>
    <p>Complete the form below to submit your divorce registration request. (Fill out the form below to request proof of divorce)</p>

    <?php if (!empty($successMessage)): ?>
        <div class="alert" style="background:#dff5e8; color:#1d5a3d; border:1px solid #b7e4c7; padding:12px; border-radius:8px; margin-bottom:18px;">
            <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php elseif (!empty($errorMessage)): ?>
        <div class="alert" style="background:#fdecea; color:#8a1c1c; border:1px solid #f5c6cb; padding:12px; border-radius:8px; margin-bottom:18px;">
            <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form action="divorce_registration.php" method="POST" enctype="multipart/form-data">
        <h3>Applicant Information / የአመልካች መረጃ</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="applicant_name">Applicant Name / የአመልካች ስም</label>
                <input type="text" id="applicant_name" name="applicant_name" required placeholder="የአመልካች ሙሉ ስም ያስገቡ" value="<?php echo htmlspecialchars($applicantName, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone Number / ስልክ ቁጥር</label>
                <input type="tel" id="phone" name="phone" required placeholder="09xxxxxxxx" value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <h3>Spouse Information / የትዳር አጋር መረጃ</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="spouse_name">Spouse Name / የትዳር አጋር ስም</label>
                <input type="text" id="spouse_name" name="spouse_name" required placeholder="የቀድሞ የትዳር አጋር ሙሉ ስም" value="<?php echo htmlspecialchars($spouseName, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="form-group">
                <label for="spouse_id">Spouse ID Number / የትዳር አጋር መታወቂያ ቁጥር</label>
                <input type="text" id="spouse_id" name="spouse_id" placeholder="የትዳር አጋር መታወቂያ ቁጥር (ካለ)" value="<?php echo htmlspecialchars($spouseId, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <h3>Divorce Details / የፍቺ ዝርዝር መረጃ</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="divorce_date">Divorce Date / የተፋቱበት ቀን (Date cannot be in the future)</label>
                <input type="date" id="divorce_date" name="divorce_date" onchange="validateDate()" required value="<?php echo htmlspecialchars($divorceDate, ENT_QUOTES, 'UTF-8'); ?>">
                <div id="date_error" class="error-msg"></div>
            </div>
            <div class="form-group">
                <label for="court_name">Court Name / Place / ፍርድ ቤቱ ወይም የተፋቱበት ቦታ</label>
                <input type="text" id="court_name" name="court_name" required placeholder="የፍርድ ቤቱ ስም" value="<?php echo htmlspecialchars($placeOfDivorce, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
        </div>

        <h3>Address / አድራሻ</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="region">Region / ክልል</label>
                <input type="text" id="region" name="region" required placeholder="ክልል">
            </div>
            <div class="form-group">
                <label for="zone">Zone / ዞን / ክፍለ ከተማ</label>
                <input type="text" id="zone" name="zone" required placeholder="ዞን ወይም ክፍለ ከተማ">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="woreda">Woreda / ወረዳ</label>
                <input type="text" id="woreda" name="woreda" required placeholder="ወረዳ">
            </div>
            <div class="form-group">
                <label for="kebele">Kebele / ቀበሌ</label>
                <input type="text" id="kebele" name="kebele" required placeholder="ቀበሌ">
            </div>
        </div>

        <h3>Required Documents / አስፈላጊ ሰነዶች</h3>
        <div class="form-row">
            <div class="form-group">
                <label for="divorce_document">Divorce Document / የፍርድ ቤት የፍቺ ሰነድ (PDF / Image)</label>
                <input type="file" id="divorce_document" name="divorce_document" accept=".jpg, .jpeg, .png, .pdf" required>
                <div class="note">እባክዎ ህጋዊ የፍርድ ቤት ማረጋገጫ ሰነድ ብቻ ያያይዙ።</div>
            </div>
            <div class="form-group">
                <label for="marriage_document">Marriage Certificate / የጋብቻ የምስክር ወረቀት (PDF / Image)</label>
                <input type="file" id="marriage_document" name="marriage_document" accept=".jpg, .jpeg, .png, .pdf" required>
                <div class="note">እባክዎ የቀድሞውን ህጋዊ የጋብቻ የምስክር ወረቀት ያያይዙ።</div>
            </div>
        </div>

        <div class="btn-container">
            <button type="submit" id="submit_btn" class="btn-submit">Submit Divorce Registration / የፍቺ ምዝገባ ላክ</button>
        </div>
    </form>
</div>

</body>
</html>
