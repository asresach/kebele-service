<?php
session_start();

include "database/connection.php";

$message = "";
$submitted = false;
$parent_name = '';
$child_name = '';
$event_date = '';
$place = '';
$phone = '';
$tracking_id = '';
$gender = '';
$parent_id = '';
$birth_notification_path = '';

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

function uploadBirthPhoto($fieldName, $uploadDir) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $fileTmpPath = $_FILES[$fieldName]['tmp_name'];
    $originalName = basename($_FILES[$fieldName]['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($extension, $allowedExtensions, true)) {
        return '';
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFileName = 'birth_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $targetPath = $uploadDir . '/' . $newFileName;
    if (move_uploaded_file($fileTmpPath, $targetPath)) {
        return 'uploads/' . $newFileName;
    }

    return '';
}

if (isset($_POST['submit'])) {
    // 1. ልደት ምዝገባ ሠነዶችን ከቅጹ ይቀበሉ
    $event_type         = "Birth"; // ክስተቱ ዓይነት
    $full_name          = trim($_POST['child_full_name'] ?? $_POST['full_name'] ?? '');
    $gender             = trim($_POST['gender'] ?? '');
    $dob                = trim($_POST['dob'] ?? $_POST['event_date'] ?? '');
    $place_of_birth     = trim($_POST['place_of_birth'] ?? $_POST['place'] ?? '');
    
    $father_name        = trim($_POST['father_full_name'] ?? $_POST['father_fullname'] ?? '');
    $father_nationality = trim($_POST['father_nationality'] ?? '');
    $mother_name        = trim($_POST['mother_full_name'] ?? '');
    $mother_nationality = trim($_POST['mother_nationality'] ?? '');
    
    $region             = trim($_POST['region'] ?? '');
    $zone               = trim($_POST['zone'] ?? '');
    $woreda             = trim($_POST['woreda'] ?? $_POST['wereda'] ?? '');
    $country            = trim($_POST['country'] ?? 'Ethiopia');
    
    $phone              = trim($_POST['phone_number'] ?? $_POST['phone'] ?? '');
    $requested_tracking_id = trim($_POST['birth_reg_number'] ?? '');
    $registration_date  = trim($_POST['date_of_birth_registration'] ?? '');
    $registrar_name     = trim($_POST['registrar_name'] ?? $_POST['name_of_civil_register'] ?? '');
    $status             = "Pending";
    $paymentStatus      = "Unpaid";
    $feeAmount          = 0.00; // Birth registration typically has no fee
    $validationError = '';

    $normalizedChildName = strtolower(trim(preg_replace('/\s+/', ' ', $full_name)));
    $normalizedFatherName = strtolower(trim(preg_replace('/\s+/', ' ', $father_name)));
    $normalizedMotherName = strtolower(trim(preg_replace('/\s+/', ' ', $mother_name)));
    if ($normalizedChildName !== '' && ($normalizedChildName === $normalizedFatherName || $normalizedChildName === $normalizedMotherName)) {
        $validationError = 'የልጅ ስም ከወላጅ ስም ጋር አንድ መሆን አይችልም / Child and parent names must be different.';
    }

    if ($validationError === '' && $full_name !== '' && $dob !== '') {
        $duplicateStmt = $conn->prepare("SELECT id FROM vital_events WHERE LOWER(TRIM(event_type)) = 'birth' AND LOWER(TRIM(full_name)) = LOWER(TRIM(?)) AND dob = ? AND LOWER(TRIM(status)) NOT IN ('rejected', 'cancelled', 'canceled') LIMIT 1");
        if ($duplicateStmt) {
            $duplicateStmt->bind_param('ss', $full_name, $dob);
            $duplicateStmt->execute();
            $duplicateResult = $duplicateStmt->get_result();
            if ($duplicateResult && $duplicateResult->num_rows > 0) {
                $validationError = 'ይህ የልደት መዝገብ አስቀድሞ አለ / A birth record with the same child name and date already exists.';
            }
            $duplicateStmt->close();
        }
    }

    $uploadDir = __DIR__ . '/uploads';
    // Accept the current form field name and the legacy name for compatibility.
    $photoPath = uploadBirthPhoto('event_photo', $uploadDir);
    if ($photoPath === '') {
        $photoPath = uploadBirthPhoto('child_photo', $uploadDir);
    }
    $birth_notification_path = uploadBirthPhoto('birth_notification', $uploadDir);

    if ($validationError !== '') {
        $message = $validationError;
    } elseif ($full_name === '' || $gender === '' || $dob === '' || $place_of_birth === '' || $father_name === '' || $mother_name === '' || $father_nationality === '' || $mother_nationality === '' || $region === '' || $zone === '' || $woreda === '' || $country === '' || $phone === '' || $registration_date === '' || $registrar_name === '') {
        $message = 'የልደት ቀን፣ ቦታ፣ የወላጆች መረጃ እና የመዝጋቢ መረጃ መሙላት አለባቸው / Birth, parent, and registrar details are required.';
    } elseif (!validateDateInput($dob) || new DateTime($dob) > new DateTime('today')) {
        $message = 'ይቅርታ! የልደት ቀን ከዛሬ ማለፍ አይችልም / Date cannot be in the future.';
    } else {
        // Ensure vital_events table has all required columns
        ensureVitalEventColumn($conn, 'tracking_id', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'application_number', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'phone', 'VARCHAR(50)');
        ensureVitalEventColumn($conn, 'status', 'VARCHAR(50) DEFAULT "Pending"');
        ensureVitalEventColumn($conn, 'payment_status', 'VARCHAR(50) DEFAULT "Unpaid"');
        ensureVitalEventColumn($conn, 'fee_amount', 'DECIMAL(10,2) DEFAULT 0.00');
        ensureVitalEventColumn($conn, 'photo', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'gender', 'VARCHAR(20)');
        ensureVitalEventColumn($conn, 'birth_notification_path', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'full_name', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'father_full_name', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'mother_full_name', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'dob', 'DATE');
        ensureVitalEventColumn($conn, 'place_of_birth', 'VARCHAR(255)');
        ensureVitalEventColumn($conn, 'region', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'zone', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'woreda', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'country', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'father_nationality', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'mother_nationality', 'VARCHAR(100)');
        ensureVitalEventColumn($conn, 'registration_date', 'DATE');
        ensureVitalEventColumn($conn, 'registrar_name', 'VARCHAR(255)');

        // Direct SQL Insert with real_escape_string for security (avoids bind_param ArgumentCountError)
        $event_type_esc = $conn->real_escape_string($event_type);
        $full_name_esc = $conn->real_escape_string($full_name);
        $gender_esc = $conn->real_escape_string($gender);
        $dob_esc = $conn->real_escape_string($dob);
        $place_of_birth_esc = $conn->real_escape_string($place_of_birth);
        $father_name_esc = $conn->real_escape_string($father_name);
        $father_nationality_esc = $conn->real_escape_string($father_nationality);
        $mother_name_esc = $conn->real_escape_string($mother_name);
        $mother_nationality_esc = $conn->real_escape_string($mother_nationality);
        $region_esc = $conn->real_escape_string($region);
        $zone_esc = $conn->real_escape_string($zone);
        $woreda_esc = $conn->real_escape_string($woreda);
        $country_esc = $conn->real_escape_string($country);
        $phone_esc = $conn->real_escape_string($phone);
        $registration_date_esc = $conn->real_escape_string($registration_date);
        $registrar_name_esc = $conn->real_escape_string($registrar_name);
        $photoPath_esc = $conn->real_escape_string($photoPath);
        $birth_notification_esc = $conn->real_escape_string($birth_notification_path);
        $status_esc = $conn->real_escape_string($status);

        $sql = "INSERT INTO vital_events (
            event_type, user_name, full_name, gender, dob, place_of_birth, father_full_name, mother_full_name,
            husband_name, wife_name, father_nationality, mother_nationality, region, zone, woreda, country,
            phone, registration_date, registrar_name, photo, birth_notification_path, status, created_at
        ) VALUES (
            '$event_type_esc', '$registrar_name_esc', '$full_name_esc', '$gender_esc', '$dob_esc', '$place_of_birth_esc', 
            '$father_name_esc', '$mother_name_esc', '$father_name_esc', '$mother_name_esc', '$father_nationality_esc', '$mother_nationality_esc', '$region_esc', '$zone_esc', '$woreda_esc', '$country_esc',
            '$phone_esc', '$registration_date_esc', '$registrar_name_esc', '$photoPath_esc', '$birth_notification_esc', '$status_esc', NOW()
        )";

        if ($conn->query($sql) === TRUE) {
            $insertId = $conn->insert_id;
            $tracking_id = $requested_tracking_id !== '' ? $requested_tracking_id : 'BIRTH-' . date('Y') . '-' . str_pad($insertId, 4, '0', STR_PAD_LEFT);
            $appNumber = generateVitalApplicationNumber($conn, 'BIR');
            
            // Update the record with tracking_id and application_number
            $trackingId_esc = $conn->real_escape_string($tracking_id);
            $appNumber_esc = $conn->real_escape_string($appNumber);
            $updateSql = "UPDATE vital_events SET tracking_id = '$trackingId_esc', application_number = '$appNumber_esc' WHERE id = $insertId";
            $conn->query($updateSql);

            $message = 'Birth Registration Submitted Successfully! / ልደት ምዝገባ በተሳካ ሁኔታ ተልኳል!';
            $submitted = true;
        } else {
            $message = 'Database Error: ' . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="am" translate="no" class="notranslate">
<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Birth Registration / የልደት ምዝገባ - Online ID Card System</title>
    <link rel="stylesheet" href="css/style.css">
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
        .back-link { display: inline-block; margin-bottom: 15px; color: #3498db; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
        .btn-container { margin-top: 30px; text-align: center; }
        .btn-submit { background-color: #27ae60; color: white; padding: 14px 25px; border: none; border-radius: 4px; cursor: pointer; font-size: 18px; width: 100%; font-weight: bold; }
        .btn-submit:hover { background-color: #219653; }
    </style>
    <script>
        function validateDate() {
            var dobInput = document.getElementById('dob').value;
            var errorMsg = document.getElementById('date_error');
            var submitBtn = document.getElementById('submit_btn');

            if (dobInput) {
                var selectedDate = new Date(dobInput);
                var today = new Date();
                today.setHours(0, 0, 0, 0);

                if (selectedDate > today) {
                    errorMsg.style.display = 'block';
                    errorMsg.innerText = 'ይቅርታ! የልደት ቀን ከዛሬ ማለፍ አይችልም / Date cannot be in the future.';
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

    <h2>Birth Registration / የልደት ምዝገባ</h2>
    <p>Complete the form below to submit your birth registration request.</p>

    <?php if (!empty($message)): ?>
        <div class="error-message" style="color:#c0392b; margin-bottom:15px; font-weight:bold;">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="birth_registration.php" enctype="multipart/form-data">
        <h3>Child Information / የልጁ/ዋ መረጃ</h3>

        <div class="form-group">
            <label for="full_name">Full Name / ሙሉ ስም</label>
            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($child_name ?: '', ENT_QUOTES, 'UTF-8'); ?>" required placeholder="የልጁ/ዋ ሙሉ ስም ያስገቡ">
        </div>

        <div class="form-group">
            <label for="gender">Gender / ጾታ</label>
            <select id="gender" name="gender" required>
                <option value="">Select Gender / ጾታ ይምረጡ</option>
                <option value="Male" <?php echo ($gender === 'Male') ? 'selected' : ''; ?>>Male / ወንድ</option>
                <option value="Female" <?php echo ($gender === 'Female') ? 'selected' : ''; ?>>Female / ሴት</option>
            </select>
        </div>

        <div class="form-group">
            <label for="dob">Date of Birth / የልደት ቀን (Date cannot be in the future)</label>
            <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($event_date ?: '', ENT_QUOTES, 'UTF-8'); ?>" onchange="validateDate()" required>
            <div id="date_error" class="error-msg"></div>
        </div>

        <div class="form-group">
            <label for="place_of_birth">Place of Birth / የተወለደበት ቦታ</label>
            <input type="text" id="place_of_birth" name="place_of_birth" value="<?php echo htmlspecialchars($place ?: '', ENT_QUOTES, 'UTF-8'); ?>" required placeholder="ሆስፒታል ወይም ከተማ">
        </div>

        <h3>Father's Information / የአባት መረጃ</h3>

        <div class="form-group">
            <label for="father_fullname">Father's Full Name / የአባት ሙሉ ስም</label>
            <input type="text" id="father_full_name" name="father_full_name" value="<?php echo htmlspecialchars($parent_name ?: '', ENT_QUOTES, 'UTF-8'); ?>" required placeholder="የአባት ሙሉ ስም">
        </div>

        <div class="form-group">
            <label for="father_nationality">Father's Nationality / የአባት ዜግነት</label>
            <input type="text" id="father_nationality" name="father_nationality" required placeholder="ኢትዮጵያዊ / Ethiopian">
        </div>

        <h3>Mother's Information / የእናት መረጃ</h3>

        <div class="form-group">
            <label for="mother_full_name">Mother's Full Name / የእናት ሙሉ ስም</label>
            <input type="text" id="mother_full_name" name="mother_full_name" required placeholder="የእናት ሙሉ ስም (የአባት ስም ጭምር)">
        </div>

        <div class="form-group">
            <label for="mother_nationality">Mother's Nationality / የእናት ዜግነት</label>
            <input type="text" id="mother_nationality" name="mother_nationality" required placeholder="ኢትዮጵያዊ / Ethiopian">
        </div>

        <h3>Address & Location / አድራሻ እና አካባቢ</h3>

        <div class="form-group">
            <label for="country">Country / ሀገር</label>
            <input type="text" id="country" name="country" required value="Ethiopia">
        </div>

        <div class="form-group">
            <label for="region">Region / ክልል</label>
            <input type="text" id="region" name="region" required>
        </div>

        <div class="form-group">
            <label for="zone">Zone / ዞን / ክፍለ ከተማ</label>
            <input type="text" id="zone" name="zone" required>
        </div>

        <div class="form-group">
            <label for="wereda">Wereda / ወረዳ</label>
            <input type="text" id="wereda" name="wereda" required>
        </div>

        <h3>Registration Details / የምዝገባ ዝርዝር</h3>

        <div class="form-group">
            <label for="birth_reg_number">Birth Registration Number / የልደት ምዝገባ ቁጥር</label>
            <input type="text" id="birth_reg_number" name="birth_reg_number" required placeholder="የምዝገባ ሰርተፍኬት ቁጥር">
        </div>

        <div class="form-group">
            <label for="date_of_birth_registration">Date of Birth Registration / የተመዘገበበት ቀን</label>
            <input type="date" id="date_of_birth_registration" name="date_of_birth_registration" required>
        </div>

        <div class="form-group">
            <label for="registrar_name">Registrar Name / የባለስልጣኑ/መዝጋቢው ስም</label>
            <input type="text" id="registrar_name" name="registrar_name" required placeholder="መዝጋቢ ሹም ስም">
        </div>

        <div class="form-group">
            <label for="phone">Phone Number / የስልክ ቁጥር</label>
            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone ?: '', ENT_QUOTES, 'UTF-8'); ?>" required placeholder="09xxxxxxxx">
        </div>

        <h3>Documents & Photos / ሰነዶች እና ፎቶዎች</h3>

        <div class="form-group">
            <label for="birth_notification">Birth Notification / Hospital Document / የልደት ማስታወቂያ ወይም የሆስፒታል ደብዳቤ (PDF/Image)</label>
            <input type="file" id="birth_notification" name="birth_notification" accept=".jpg, .jpeg, .png, .pdf" required>
        </div>

        <div class="form-group">
            <label for="photo_upload">Photo Upload / የልጁ/ዋ ፎቶ (PDF/Image)</label>
            <input type="file" id="photo_upload" name="child_photo" accept=".jpg, .jpeg, .png" required>
        </div>

        <div class="btn-container">
            <button type="submit" id="submit_btn" name="submit" class="btn-submit">Submit Registration / ምዝገባውን ላክ</button>
        </div>
    </form>
</div>

</body>
</html>