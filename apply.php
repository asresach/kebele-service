<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Session & Login Check
if (!isset($_SESSION['user']) && !isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'apply.php';
    header("Location: login.php?error=please_login");
    exit();
}

include "database/connection.php";

ensureDuplicateIndexes($conn);
$currentUserId = (int)($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? 0));

// 2. CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function normalizePhone($phone) {
    $phone = trim((string)$phone);
    if (preg_match('/^[oO]/', $phone)) {
        $phone = '0' . substr($phone, 1);
    }
    return preg_replace('/[^0-9]/', '', $phone);
}

function normalizeNameValue($value) {
    return preg_replace('/\s+/', ' ', trim((string)$value));
}

function normalizeEmailValue($value) {
    return strtolower(trim((string)$value));
}

function ensureDuplicateIndexes($conn) {
    if (empty($conn) || !method_exists($conn, 'query')) {
        return;
    }

    $table = 'id_applications';
    foreach (['phone', 'email'] as $column) {
        $columnCheck = $conn->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $conn->real_escape_string($column) . "'");
        if (!$columnCheck || $columnCheck->num_rows === 0) {
            continue;
        }

        $indexCheck = $conn->query("SHOW INDEX FROM `" . $table . "` WHERE Key_name = 'uniq_" . $column . "'");
        if ($indexCheck && $indexCheck->num_rows > 0) {
            continue;
        }

        @$conn->query("ALTER TABLE `" . $table . "` ADD UNIQUE INDEX uniq_" . $column . " (`" . $column . "`)");
    }
}

function ensureApplicationMetadataColumns($conn) {
    if (empty($conn) || !method_exists($conn, 'query')) {
        return;
    }

    $columns = [
        'issued_date' => 'DATE NULL',
        'expiry_date' => 'DATE NULL',
        'issued_by' => 'VARCHAR(255) NULL',
        'emergency_contact_name' => 'VARCHAR(255) NULL',
        'emergency_contact_phone' => 'VARCHAR(50) NULL',
        'emergency_birth_cert' => 'VARCHAR(255) NULL'
    ];

    foreach ($columns as $column => $definition) {
        if (hasColumn($conn, $column)) {
            continue;
        }

        @$conn->query("ALTER TABLE id_applications ADD COLUMN `" . $column . "` " . $definition);
    }
}

ensureApplicationMetadataColumns($conn);

$statusMessage = '';
$duplicateTrackPhone = '';
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

/**
 * Secure file upload helper with extension & MIME-type validation
 */
function uploadFile($fileField, $uploadDir, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'], array $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf', 'image/webp'])
{
    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $fileTmpPath = $_FILES[$fileField]['tmp_name'];
    $originalName = basename($_FILES[$fileField]['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    // Verify Extension
    if (!in_array($extension, $allowedExtensions, true)) {
        return '';
    }

    // Verify MIME Type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileTmpPath);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes, true)) {
        return '';
    }

    $newFileName = md5(time() . $originalName . bin2hex(random_bytes(8))) . '.' . $extension;
    $targetFile = $uploadDir . '/' . $newFileName;

    if (move_uploaded_file($fileTmpPath, $targetFile)) {
        return 'uploads/' . $newFileName;
    }

    return '';
}

function hasColumn($conn, $column)
{
    $res = $conn->query("SHOW COLUMNS FROM id_applications LIKE '" . $conn->real_escape_string($column) . "'");
    return $res && $res->num_rows > 0;
}

function findDuplicateApplication($conn, $phone, $email, $fullName, $firstName = '', $lastName = '')
{
    if (empty($conn) || !method_exists($conn, 'query')) {
        return null;
    }

    $normalizedPhone = normalizePhone($phone);
    $normalizedEmail = normalizeEmailValue($email);
    $normalizedFullName = normalizeNameValue($fullName);
    $firstNameValue = normalizeNameValue($firstName);
    $lastNameValue = normalizeNameValue($lastName);

    $conditions = [];
    $values = [];
    $types = '';

    if ($normalizedPhone !== '') {
        $conditions[] = "(phone = ? OR REPLACE(phone, ' ', '') = ?)";
        $values[] = $normalizedPhone;
        $values[] = $normalizedPhone;
        $types .= 'ss';
    }

    if ($normalizedEmail !== '') {
        $conditions[] = "LOWER(email) = ?";
        $values[] = $normalizedEmail;
        $types .= 's';
    }

    if ($normalizedFullName !== '') {
        if (hasColumn($conn, 'full_name')) {
            $conditions[] = "LOWER(full_name) = ?";
            $values[] = strtolower($normalizedFullName);
            $types .= 's';
        } else {
            $conditions[] = "LOWER(CONCAT(first_name, ' ', last_name)) = ?";
            $values[] = strtolower($normalizedFullName);
            $types .= 's';
        }
    } elseif ($firstNameValue !== '' && $lastNameValue !== '') {
        $conditions[] = "(LOWER(first_name) = ? AND LOWER(last_name) = ?)";
        $values[] = strtolower($firstNameValue);
        $values[] = strtolower($lastNameValue);
        $types .= 'ss';
    }

    if ($conditions === []) {
        return null;
    }

    $sql = "SELECT id, application_number, status FROM id_applications WHERE (" . implode(' OR ', $conditions) . ") AND LOWER(status) NOT IN ('rejected','cancelled','canceled','declined','failed','completed','closed') ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

$showForm = true;
$appNumber = '';
$trackPhone = '';

if (isset($_GET['success'])) {
    $showForm = false;
    $statusMessage = "Application submitted successfully!";
    $appNumber = $_GET['app'] ?? '';
    $trackPhone = $_GET['phone'] ?? '';
}

$hasDuplicateSubmission = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Invalid security token. Please refresh and try again.');
    }

    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $middleName = trim((string)($_POST['middle_name'] ?? ''));
    $lastName = trim((string)($_POST['last_name'] ?? ''));
    $submittedFullName = trim((string)($_POST['full_name'] ?? $_POST['fullname'] ?? ''));
    $fullName = $submittedFullName !== '' ? $submittedFullName : trim($firstName . ' ' . $middleName . ' ' . $lastName);
    
    if ($fullName === '') {
        $fullName = 'No Name';
    }

    if (($firstName === '' || $lastName === '') && !empty($_POST['fullname'])) {
        $fullname = trim((string)$_POST['fullname']);
        $nameParts = preg_split('/\s+/', $fullname, 3, PREG_SPLIT_NO_EMPTY);
        $firstName = $nameParts[0] ?? '';
        $middleName = (count($nameParts) === 3) ? $nameParts[1] : '';
        $lastName = (count($nameParts) === 3) ? $nameParts[2] : ($nameParts[1] ?? '');
    }

    if ($firstName === '' || $lastName === '') {
        $statusMessage = 'እባክዎን የመጀመሪያ እና የቤተሰብ ስም በትክክል ያስገቡ::';
    }

    // Photo Handling
    $passportPhoto = '';
    $capturedPhoto = trim((string)($_POST['captured_photo'] ?? ''));

    if (empty($statusMessage)) {
        if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] === UPLOAD_ERR_OK) {
            $passportPhoto = uploadFile('passport_photo', $uploadDir, ['jpg', 'jpeg', 'png', 'webp']);
        } elseif (!empty($capturedPhoto)) {
            if (preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $capturedPhoto, $matches)) {
                $imageData = base64_decode(substr($capturedPhoto, strpos($capturedPhoto, ',') + 1), true);
                if ($imageData !== false) {
                    $ext = strtolower($matches[1]) === 'png' ? 'png' : 'jpg';
                    $photoFileName = 'cam_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    $photoFilePath = $uploadDir . '/' . $photoFileName;
                    if (file_put_contents($photoFilePath, $imageData) !== false) {
                        $passportPhoto = 'uploads/' . $photoFileName;
                    }
                }
            }
        }
    }

    $gender       = trim((string)($_POST['gender'] ?? ''));
    $dateOfBirth  = trim((string)($_POST['date_of_birth'] ?? $_POST['dob'] ?? ''));
    $placeOfBirth = trim((string)($_POST['place_of_birth'] ?? $_POST['place_birth'] ?? ''));
    $nationality  = trim((string)($_POST['nationality'] ?? ''));
    $phone        = normalizePhone($_POST['phone'] ?? '');
    $emergencyContactName = trim((string)($_POST['emergency_contact_name'] ?? ''));
    $emergencyContactPhone = normalizePhone($_POST['emergency_contact_phone'] ?? '');
    $email        = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL) ? trim($_POST['email']) : '';
    $region       = trim((string)($_POST['region'] ?? ''));
    $zone         = trim((string)($_POST['zone'] ?? ''));
    $woreda       = trim((string)($_POST['woreda'] ?? ''));
    $kebele       = trim((string)($_POST['kebele'] ?? ''));
    $address      = trim((string)($_POST['address'] ?? ''));
    $occupation   = trim((string)($_POST['occupation'] ?? ''));
    $issuedDate   = trim((string)($_POST['issued_date'] ?? ''));
    $expiryDate   = trim((string)($_POST['expiry_date'] ?? ''));
    $issuedBy     = trim((string)($_POST['issued_by'] ?? ''));

    $birthCertificate = uploadFile('birth_certificate', $uploadDir, ['jpg', 'jpeg', 'png', 'pdf']);
    $emergencyBirthCertificate = uploadFile('emergency_birth_cert', $uploadDir, ['jpg', 'jpeg', 'png', 'pdf']);
    $residenceLetter  = uploadFile('residence_proof', $uploadDir, ['jpg', 'jpeg', 'png', 'pdf']);

    if (empty($statusMessage) && ($emergencyContactName === '' || $emergencyContactPhone === '')) {
        $statusMessage = 'የአደጋ ጊዜ ተጠሪ ስምና ስልክ ማስገባት ግዴታ ነው። (Emergency contact name and phone are required.)';
    } elseif (empty($statusMessage) && !preg_match('/^(09|07)\d{8}$/', $emergencyContactPhone)) {
        $statusMessage = 'የአደጋ ጊዜ ተጠሪ ስልክ ከ09 ወይም 07 መጀመር እና 10 ዲጂት ሊኖረው ይገባል። (Invalid emergency phone number.)';
    } elseif (empty($statusMessage) && $phone === $emergencyContactPhone) {
        $statusMessage = 'የአደጋ ጊዜ ተጠሪ ስልክ ከአመልካቹ ስልክ ጋር አንድ መሆን አይችልም። (Emergency phone must be different from applicant phone.)';
    } elseif (empty($statusMessage) && $passportPhoto === '' && $capturedPhoto === '') {
        $statusMessage = 'የፓስፖርት ፎቶ ወይም Webcam ፎቶ ማስገባት ግዴታ ነው። (Passport photo or webcam photo is required.)';
    } elseif (empty($statusMessage) && $birthCertificate === '') {
        $statusMessage = 'የልደት ምስክር ወረቀት መስቀል ግዴታ ነው። (Birth certificate upload is required.)';
    } elseif (empty($statusMessage) && $emergencyBirthCertificate === '') {
        $statusMessage = 'የአደጋ ጊዜ ተጠሪ የልደት ምስክር ወረቀት መስቀል ግዴታ ነው። (Emergency contact birth certificate upload is required.)';
    } elseif (empty($statusMessage) && $residenceLetter === '') {
        $statusMessage = 'የመኖሪያ ማረጋገጫ ሰነድ መስቀል ግዴታ ነው። (Residence proof upload is required.)';
    }

    if (empty($statusMessage)) {
        $duplicateRecord = findDuplicateApplication($conn, $phone, $email, $fullName, $firstName, $lastName);
        if ($duplicateRecord) {
            $hasDuplicateSubmission = true;
            $statusMessage = 'An active application with the same phone number, email address, or name already exists. Please track your existing application instead.';
            $duplicateTrackPhone = $phone;
        }
    }

    if (empty($statusMessage)) {
        $insertColumns = [
            'user_id', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'place_of_birth',
            'nationality', 'phone', 'occupation', 'address', 'region', 'zone', 'woreda', 'kebele',
            'issued_date', 'expiry_date', 'issued_by', 'emergency_contact_name', 'emergency_contact_phone',
            'emergency_birth_cert', 'passport_photo', 'birth_certificate', 'residence_letter', 'service_type', 'fee_amount', 'status'
        ];
        $insertValues = [
            $currentUserId, $firstName, $middleName, $lastName, $gender, $dateOfBirth, $placeOfBirth,
            $nationality, $phone, $occupation, $address, $region, $zone, $woreda, $kebele,
            $issuedDate, $expiryDate, $issuedBy, $emergencyContactName, $emergencyContactPhone,
            $emergencyBirthCertificate, $passportPhoto, $birthCertificate, $residenceLetter, 'New ID', 50, 'Pending'
        ];

        if (hasColumn($conn, 'email')) {
            $emailIndex = array_search('phone', $insertColumns, true) + 1;
            array_splice($insertColumns, $emailIndex, 0, 'email');
            array_splice($insertValues, $emailIndex, 0, $email);
        }

        if (hasColumn($conn, 'full_name')) {
            $insertColumns[] = 'full_name';
            $insertValues[] = $fullName;
        }

        $placeholders = implode(', ', array_fill(0, count($insertColumns), '?'));
        $sql = 'INSERT INTO id_applications (' . implode(', ', $insertColumns) . ') VALUES (' . $placeholders . ')';

        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            $types = 'i' . str_repeat('s', count($insertValues) - 1);
            mysqli_stmt_bind_param($stmt, $types, ...$insertValues);

            if (mysqli_stmt_execute($stmt)) {
                $lastId = mysqli_stmt_insert_id($stmt);
                $year = date('Y');
                $appNumber = 'APP' . $year . str_pad($lastId, 4, '0', STR_PAD_LEFT);

                $updateSql = "UPDATE id_applications SET application_number = ? WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateSql);
                if ($updateStmt) {
                    mysqli_stmt_bind_param($updateStmt, "si", $appNumber, $lastId);
                    mysqli_stmt_execute($updateStmt);
                    mysqli_stmt_close($updateStmt);
                }

                mysqli_stmt_close($stmt);

                $redirect = 'apply.php?success=1&app=' . urlencode($appNumber);
                if (!empty($phone)) {
                    $redirect .= '&phone=' . urlencode($phone);
                }
                header('Location: ' . $redirect);
                exit();
            } else {
                $statusMessage = 'Database query failed. Please try again.';
            }
        } else {
            $statusMessage = 'Failed to prepare database statement: ' . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for New ID Card / አዲስ የመታወቂያ ካርድ ማመልከቻ</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <div class="logo">
        <h2>Online ID Card System / የኦንላይን መታወቂያ አገልግሎት ስርዓት</h2>
    </div>
    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="apply.php">Apply ID</a></li>
            <li><a href="renew.php">Renew ID</a></li>
            <li><a href="vital_events.php">Vital Events</a></li>
            <li><a href="track.php">Track</a></li>
            <?php if (isset($_SESSION['user'])): ?>
                <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php">User Login</a></li>
                <li><a href="admin/login.php">Admin Login</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<section class="form-section">
    <h2 class="page-title">New ID Card Application / የአዲስ መታወቂያ ካርድ ማመልከቻ</h2>
    <p class="page-intro">Complete the form below to apply for a new national ID card. / አዲስ የብሔራዊ መታወቂያ ካርድ ለማግኘት እባክዎን ከታች ያለውን ቅጽ ይሙሉ።</p>

    <?php if (!empty($statusMessage) && !$showForm) : ?>
        <div class="notice-box" style="max-width:700px; margin:20px auto;">
            <strong>Application Submitted Successfully / ማመልከቻ በተሳካ ሁኔታ ተቀባይነት አግኝቷል</strong>
            <div>Your application has been received successfully.</div>
            <?php if (!empty($appNumber)): ?>
                <div><strong>Application Number:</strong> <?php echo htmlspecialchars($appNumber, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <div>You can track your application using your phone number or application number.</div>
            <div class="notice-actions">
                <a href="track.php<?php echo !empty($trackPhone) ? '?phone=' . urlencode($trackPhone) : ''; ?>" class="btn btn-submit">Track Application / ማመልከቻ መከታተል</a>
                <a href="index.php" class="btn">Back to Home / ወደ መነሻ ገጽ</a>
            </div>
        </div>
        <script>
            setTimeout(function(){
                var url = 'track.php' + (<?php echo json_encode(!empty($trackPhone)); ?> ? '?phone=' + <?php echo json_encode($trackPhone); ?> : '');
                window.location.href = url;
            }, 2500);
        </script>
    <?php endif; ?>

    <?php if ($showForm): ?>
    <?php if (!empty($statusMessage)): ?>
        <div class="notice-box">
            <strong><?php echo $hasDuplicateSubmission ? 'Duplicate Application Notice / የተደጋገመ ማመልከቻ ማስታወቂያ' : 'Application Update / ማመልከቻ ዝርዝር'; ?></strong>
            <div><?php echo htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($duplicateTrackPhone)): ?>
                <div class="notice-actions">
                    <a href="track.php?phone=<?php echo urlencode($duplicateTrackPhone); ?>" class="btn btn-submit">Track Application / ማመልከቻ መከታተል</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="application-form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

        <div class="section-card">
            <div class="section-title">Personal Information / የግል መረጃ</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="first_name">First Name / ስም</label>
                    <input id="first_name" type="text" name="first_name" required>
                </div>
                <div class="form-group">
                    <label for="middle_name">Middle Name / የአባት ስም</label>
                    <input id="middle_name" type="text" name="middle_name" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Last Name / የአያት ስም</label>
                    <input id="last_name" type="text" name="last_name" required>
                </div>
                <div class="form-group">
                    <label for="gender">Gender / ጾታ</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender / ጾታ ይምረጡ</option>
                        <option value="Male">Male / ወንድ</option>
                        <option value="Female">Female / ሴት</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth / የትውልድ ቀን</label>
                    <input id="date_of_birth" type="date" name="date_of_birth" onchange="calculateAge()" required>
                    <div id="age_error" class="error-msg"></div>
                </div>
                <div class="form-group">
                    <label for="age">Age / ዕድሜ</label>
                    <input id="age" type="number" name="age" readonly style="background-color: #e9ecef;">
                </div>
                <div class="form-group">
                    <label for="age_group">Age Category / የዕድሜ ምድብ</label>
                    <input id="age_group" type="text" name="age_group" readonly style="background-color: #e9ecef;">
                </div>
                <div class="form-group">
                    <label for="place_of_birth">Place of Birth / የትውልድ ቦታ</label>
                    <input id="place_of_birth" type="text" name="place_of_birth" required>
                </div>
                <div class="form-group">
                    <label for="nationality">Nationality / ዜግነት</label>
                    <input id="nationality" type="text" name="nationality" value="Ethiopian" required>
                </div>
                <div class="form-group">
                    <label for="occupation">Occupation / ሥራ / ሙያ</label>
                    <input id="occupation" type="text" name="occupation" placeholder="e.g. Student / ምሳሌ፡ ተማሪ">
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number / የስልክ ቁጥር</label>
                    <input id="phone" type="tel" name="phone" pattern="(09|07)[0-9]{8}" maxlength="10" placeholder="0911234567" required>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-title">Emergency Contact Information / የአደጋ ጊዜ ተጠሪ መረጃ</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="emergency_contact_name">Contact Full Name / የተጠሪ ሙሉ ስም</label>
                    <input id="emergency_contact_name" type="text" name="emergency_contact_name" required>
                </div>
                <div class="form-group">
                    <label for="emergency_contact_phone">Emergency Phone / የአደጋ ጊዜ ስልክ</label>
                    <input id="emergency_contact_phone" type="tel" name="emergency_contact_phone" pattern="(09|07)[0-9]{8}" maxlength="10" placeholder="0911234567" required>
                </div>
                <div class="form-group full">
                    <label for="emergency_birth_cert">Emergency Contact Birth Certificate / የአደጋ ጊዜ ተጠሪ የልደት ምስክር ወረቀት</label>
                    <input id="emergency_birth_cert" type="file" name="emergency_birth_cert" accept=".pdf,.jpg,.jpeg,.png" required>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-title">Address Information / የአድራሻ መረጃ</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="region">Region / ክልል</label>
                    <input id="region" type="text" name="region" required>
                </div>
                <div class="form-group">
                    <label for="zone">Zone / ዞን / ክፍለ ከተማ</label>
                    <input id="zone" type="text" name="zone" required>
                </div>
                <div class="form-group">
                    <label for="woreda">Woreda / ወረዳ</label>
                    <input id="woreda" type="text" name="woreda" required>
                </div>
                <div class="form-group">
                    <label for="kebele">Kebele / ቀበሌ</label>
                    <input id="kebele" type="text" name="kebele" required>
                </div>
                <div class="form-group full">
                    <label for="address">Residence Address / የመኖሪያ አድራሻ</label>
                    <input id="address" type="text" name="address" required>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-title">Administrative &amp; Validity Details / የመታወቂያ ጊዜ ገደብ እና የአሰጣጥ መረጃ</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="issued_date">Date of Issuance / መታወቂያው የተሰጠበት ቀን</label>
                    <input id="issued_date" type="date" name="issued_date" required>
                </div>
                <div class="form-group">
                    <label for="expiry_date">ID Card Expiry Date / የመታወቂያው ማብቂያ ጊዜ</label>
                    <input id="expiry_date" type="date" name="expiry_date" required>
                </div>
                <div class="form-group full">
                    <label for="issued_by">Issued By (Admin Name/ID) / መታወቂያውን የሰጠው አካል (ስም/መለያ ቁጥር)</label>
                    <input id="issued_by" type="text" name="issued_by" required>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-title">Required Documents / አስፈላጊ ሰነዶች</div>
            <p style="margin:-4px 0 12px; color:#4b5563;">Please upload clear files in JPG, PNG, or PDF format. / እባክዎን ግልጽ የሆኑ ፋይሎችን በ JPG, PNG ወይም PDF መልክ ይስቀሉ።</p>
            <div class="form-grid">
                <div class="form-group full">
                    <label for="passport_photo">Passport Photo (File Upload) / ፓስፖርት ፎቶ</label>
                    <input id="passport_photo" type="file" name="passport_photo" accept="image/png, image/jpeg, image/webp">
                    <small>Upload a photo or use Webcam Capture below. / ፎቶ ይስቀሉ ወይም ከታች ያለውን Webcam ይጠቀሙ።</small>
                </div>
                <div class="form-group">
                    <label for="birth_certificate">Upload Birth Certificate / የትውልድ ምስክር ወረቀት ስቀል</label>
                    <input id="birth_certificate" type="file" name="birth_certificate" accept=".pdf,.jpg,.jpeg,.png" required>
                </div>
                <div class="form-group">
                    <label for="emergency_birth_cert">Emergency Contact Birth Certificate / የአደጋ ጊዜ ተጠሪ የልደት ምስክር ወረቀት</label>
                    <input id="emergency_birth_cert" type="file" name="emergency_birth_cert" accept=".pdf,.jpg,.jpeg,.png" required>
                </div>
                <div class="form-group">
                    <label for="residence_proof">Upload Residence Proof / የመኖሪያ ቤት ማረጋገጫ ሰነድ ስቀል</label>
                    <input id="residence_proof" type="file" name="residence_proof" accept=".pdf,.jpg,.jpeg,.png" required>
                </div>
                <div class="form-group full">
                    <div class="camera-box">
                        <label>Webcam Capture / በካሜራ ፎቶ አንሳ</label>
                        <div class="camera-actions">
                            <button type="button" onclick="startCamera()" class="btn">Open Camera / ካሜራ ክፈት</button>
                            <button type="button" onclick="captureFromCamera()" class="btn">Capture Photo / ፎቶ አንሳ</button>
                        </div>
                        <video id="video" autoplay playsinline></video>
                        <canvas id="canvas" style="display:none;"></canvas>
                        <input type="hidden" name="captured_photo" id="captured_photo">
                    </div>
                </div>
            </div>
        </div>

        <div class="button-row">
            <button type="reset" class="btn btn-secondary">Clear Form / ቅጹን አጽዳ</button>
            <button type="submit" name="submit" class="btn btn-submit">Submit Application / ማመልከቻውን አስገባ</button>
        </div>
    </form>
    <?php endif; ?>
</section>

<script>
let videoStream = null;

function calculateAge() {
    const dob = document.getElementById('date_of_birth').value;
    const ageInput = document.getElementById('age');
    const ageGroupInput = document.getElementById('age_group');
    const ageError = document.getElementById('age_error');
    const submitButton = document.querySelector('.btn-submit');

    if (!dob) {
        ageInput.value = '';
        ageGroupInput.value = '';
        ageError.textContent = '';
        ageError.style.display = 'none';
        if (submitButton) submitButton.disabled = false;
        return;
    }

    const birthDate = new Date(dob);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();

    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }

    const calculatedAge = age >= 0 ? age : 0;
    ageInput.value = calculatedAge;

    if (calculatedAge < 18) {
        ageGroupInput.value = 'Minor / ህጻን (ከ 18 ዓመት በታች)';
        ageError.textContent = 'ይቅርታ! ማመልከት የሚችሉት ዕድሜያቸው 18 እና ከዚያ በላይ የሆኑ ብቻ ናቸው።';
        ageError.style.display = 'block';
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.style.backgroundColor = '#95a5a6';
            submitButton.style.cursor = 'not-allowed';
        }
    } else {
        ageGroupInput.value = calculatedAge <= 60 ? 'Adult / አዋቂ (ከ 18 - 60 ዓመት)' : 'Senior Citizen / አዛውንት (ከ 60 ዓመት በላይ)';
        ageError.textContent = '';
        ageError.style.display = 'none';
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.style.backgroundColor = '#0d47a1';
            submitButton.style.cursor = 'pointer';
        }
    }
}

function startCamera() {
    if (videoStream) return;

    navigator.mediaDevices.getUserMedia({ video: true, audio: false })
        .then(function(stream) {
            videoStream = stream;
            const video = document.getElementById('video');
            if (video) {
                video.srcObject = stream;
            }
        })
        .catch(function() {
            alert('Camera access was denied or unavailable. / ካሜራውን መክፈት አልተቻለም ወይም ፈቃድ አልተሰጠም።');
        });
}

function captureFromCamera() {
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const input = document.getElementById('captured_photo');

    if (!video || !canvas || !input) {
        alert('Camera is not ready yet. Please open the camera first. / ካሜራው አልተዘጋጀም:: እባክዎን አስቀድመው ካሜራውን ይክፈቱ::');
        return;
    }

    if (video.readyState < 2) {
        alert('The camera preview is still loading. Please try again in a moment. / ካሜራው እየተዘጋጀ ነው:: እባክዎን ትንሽ ቆይተው እንደገና ይሞክሩ::');
        return;
    }

    const context = canvas.getContext('2d');
    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    const imageData = canvas.toDataURL('image/png');
    input.value = imageData;
    canvas.style.display = 'block';

    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }

    alert('Photo captured successfully! You can now submit the application. / ፎቶው በተሳካ ሁኔታ ተነስቷል! አሁን ማመልከቻውን ማስገባት ይችላሉ።');
}
</script>
</body>
</html>