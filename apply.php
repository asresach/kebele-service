<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

include "database/connection.php";

$statusMessage = '';
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function uploadFile($fileField, $uploadDir)
{
    if (!isset($_FILES[$fileField]) || $_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }

    $originalName = basename($_FILES[$fileField]['name']);
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $safeName = pathinfo($originalName, PATHINFO_FILENAME);
    $safeName = preg_replace('/[^A-Za-z0-9_-]/', '_', $safeName);
    $targetFile = $uploadDir . '/' . $safeName . '_' . time() . '.' . $extension;

    if (move_uploaded_file($_FILES[$fileField]['tmp_name'], $targetFile)) {
        return 'uploads/' . basename($targetFile);
    }

    return '';
}

$showForm = true;
$appNumber = '';
$trackPhone = '';
if (isset($_GET['success'])) {
    $showForm = false;
    $statusMessage = "Application submitted successfully!";
    if (isset($_GET['app'])) {
        $appNumber = $_GET['app'];
    }
    if (isset($_GET['phone'])) {
        $trackPhone = $_GET['phone'];
    }
}

if (isset($_POST['submit'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $nameParts = preg_split('/\s+/', $fullname,
        3, PREG_SPLIT_NO_EMPTY);
    $firstName = $nameParts[0] ?? '';
    $middleName = $nameParts[1] ?? '';
    $lastName = $nameParts[2] ?? '';

    if (count($nameParts) === 2) {
        $lastName = $nameParts[1];
        $middleName = '';
    }

    $gender = trim($_POST['gender'] ?? '');
    $dateOfBirth = trim($_POST['dob'] ?? '');
    $placeOfBirth = trim($_POST['place_birth'] ?? '');
    $nationality = trim($_POST['nationality'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $zone = trim($_POST['zone'] ?? '');
    $woreda = trim($_POST['woreda'] ?? '');
    $kebele = trim($_POST['kebele'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $passportPhoto = uploadFile('photo', $uploadDir);
    $birthCertificate = uploadFile('birth_certificate', $uploadDir);
    $residenceLetter = uploadFile('residence_proof', $uploadDir);

    $houseNumber = '';
    $occupation = '';
    $emergencyContactName = '';
    $emergencyContactPhone = '';
    $fingerprint = '';

    $stmt = $conn->prepare(
        "INSERT INTO id_applications (
            first_name,
            middle_name,
            last_name,
            gender,
            date_of_birth,
            place_of_birth,
            nationality,
            phone,
            email,
            address,
            region,
            zone,
            woreda,
            kebele,
            house_number,
            occupation,
            emergency_contact_name,
            emergency_contact_phone,
            passport_photo,
            birth_certificate,
            residence_letter,
            fingerprint
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    if ($stmt) {
        $stmt->bind_param(
            'ssssssssssssssssssssss',
            $firstName,
            $middleName,
            $lastName,
            $gender,
            $dateOfBirth,
            $placeOfBirth,
            $nationality,
            $phone,
            $email,
            $address,
            $region,
            $zone,
            $woreda,
            $kebele,
            $houseNumber,
            $occupation,
            $emergencyContactName,
            $emergencyContactPhone,
            $passportPhoto,
            $birthCertificate,
            $residenceLetter,
            $fingerprint
        );

            if ($stmt->execute()) {
            // build an application number like APP20260001
            $lastId = $conn->insert_id;
            $year = date('Y');
            $appNumber = 'APP' . $year . str_pad($lastId, 4, '0', STR_PAD_LEFT);
            // try to persist application number back to the inserted row (if column(s) exist)
            // attempt update for common column names used in different schemas
            $uStmt = $conn->prepare("UPDATE id_applications SET application_number = ? WHERE id = ?");
            if ($uStmt) {
                $uStmt->bind_param('si', $appNumber, $lastId);
                $uStmt->execute();
                $uStmt->close();
            }
            $uStmt2 = $conn->prepare("UPDATE id_applications SET application_no = ? WHERE id = ?");
            if ($uStmt2) {
                $uStmt2->bind_param('si', $appNumber, $lastId);
                $uStmt2->execute();
                $uStmt2->close();
            }

            // redirect to success view with application number and phone for tracking
            $redirect = 'apply.php?success=1&app=' . urlencode($appNumber);
            if (!empty($phone)) {
                $redirect .= '&phone=' . urlencode($phone);
            }
            header("Location: " . $redirect);
            exit();
        } else {
            $statusMessage = "Database error: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $statusMessage = 'Database prepare error: ' . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for New ID Card</title>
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
            <li><a href="renew.php">Renew ID</a></li>
            <li><a href="vital_events.php">Vital Events</a></li>
            <li><a href="track.php">Track</a></li>
            <?php if (isset($_SESSION['user'])): ?>
                <li><a href="logout.php">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php"><?php echo (isset($translations) && isset($translations[$lang]['login'])) ? htmlspecialchars($translations[$lang]['login'], ENT_QUOTES, 'UTF-8') : 'User Login'; ?></a></li>
                <li><a href="admin/login.php"><?php echo (isset($translations) && isset($translations[$lang]['admin'])) ? htmlspecialchars($translations[$lang]['admin'], ENT_QUOTES, 'UTF-8') : 'Admin Login'; ?></a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<section class="form-section">
    <h2>New ID Card Application</h2>
    <p>Complete the form below to apply for a new national ID card.</p>

    <?php if (!empty($statusMessage) && !$showForm) : ?>
        <div style="max-width:700px; margin:20px auto; padding:22px; background:#e8f8ef; border:1px solid #c7f0d6; color:#155724; border-radius:8px; text-align:left;">
            <h3 style="color:#197d3b;">&#9989; Application Submitted Successfully!</h3>
            <p>Your application has been received successfully.</p>
            <?php if (!empty($appNumber)): ?>
                <p><strong>Application Number:</strong> <?php echo htmlspecialchars($appNumber, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <p>You can track your application using your phone number or application number.</p>
            <div style="margin-top:16px; display:flex; gap:12px;">
                <a href="track.php<?php echo !empty($trackPhone) ? '?phone=' . urlencode($trackPhone) : ''; ?>" class="track-btn">Track Application</a>
                <a href="index.php" class="btn">Back to Home</a>
            </div>
        </div>
        <script>
            // optional auto-redirect to Track page after 2.5 seconds
            (function(){
                var auto = true;
                if (auto) {
                    setTimeout(function(){
                        var url = 'track.php' + (<?php echo json_encode(!empty($trackPhone)); ?> ? '?phone=' + <?php echo json_encode($trackPhone); ?> : '');
                        window.location.href = url;
                    }, 2500);
                }
            })();
        </script>
    <?php endif; ?>

    <?php if ($showForm): ?>
    <form action="" method="POST" enctype="multipart/form-data">
        <h3>Personal Information</h3>

        <label>Full Name</label>
        <input type="text" name="fullname" required>

        <label>Gender</label>
        <select name="gender" required>
            <option value="">Select Gender</option>
            <option>Male</option>
            <option>Female</option>
            <option>Other</option>
        </select>

        <label>Date of Birth</label>
        <input type="date" name="dob" required>

        <label>Place of Birth</label>
        <input type="text" name="place_birth" required>

        <label>Nationality</label>
        <input type="text" name="nationality" required>

        <label>Phone Number</label>
        <input type="text" name="phone" required>

        <label>Email Address</label>
        <input type="email" name="email">

        <h3>Address Information</h3>

        <label>Region</label>
        <input type="text" name="region" required>

        <label>Zone</label>
        <input type="text" name="zone" required>

        <label>Woreda</label>
        <input type="text" name="woreda" required>

        <label>Kebele</label>
        <input type="text" name="kebele" required>

        <label>Residence Address</label>
        <input type="text" name="address" required>

        <h3>Required Documents</h3>

        <label>Upload Passport Photo</label>
        <input type="file" name="photo" required>

        <label>Upload Birth Certificate</label>
        <input type="file" name="birth_certificate" required>

        <label>Upload Residence Proof</label>
        <input type="file" name="residence_proof">

        <br><br>
        <div class="button-group">
            <input type="reset" value="Clear Form">
            <input type="submit" name="submit" value="Submit Application">
        </div>
    </form>
    <?php endif; ?>
</section>

</body>
</html>
