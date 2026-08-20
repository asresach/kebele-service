<?php
// 1. Error Reporting (ለሙከራ ጊዜ)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = false;
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    $is_logged_in = true;
} elseif (isset($_SESSION['user']) && !empty($_SESSION['user'])) {
    $is_logged_in = true;
} elseif (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $is_logged_in = true;
}

if (!$is_logged_in) {
    $_SESSION['redirect_after_login'] = 'apply_id.php';
    header("Location: login.php?error=please_login");
    exit();
}

if (file_exists('database/connection.php')) {
    include 'database/connection.php';
} elseif (file_exists('config.php')) {
    include 'config.php';
}

function ensureIdApplicationMetadataColumns($conn)
{
    if (empty($conn) || !method_exists($conn, 'query')) {
        return;
    }

    foreach ([
        'issued_date' => 'DATE NULL',
        'expiry_date' => 'DATE NULL',
        'issued_by' => 'VARCHAR(255) NULL',
        'emergency_contact_name' => 'VARCHAR(255) NULL',
        'emergency_contact_phone' => 'VARCHAR(50) NULL',
        'emergency_birth_cert' => 'VARCHAR(255) NULL',
    ] as $column => $definition) {
        $exists = $conn->query("SHOW COLUMNS FROM id_applications LIKE '" . $conn->real_escape_string($column) . "'");
        if ($exists && $exists->num_rows > 0) {
            continue;
        }

        @$conn->query("ALTER TABLE id_applications ADD COLUMN `" . $column . "` " . $definition);
    }
}

ensureIdApplicationMetadataColumns($conn);

$user_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0;
$user_name = $_SESSION['user']['fullname'] ?? $_SESSION['user']['name'] ?? '';
$user_phone = $_SESSION['user']['phone'] ?? '';

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $pob = trim($_POST['pob'] ?? '');
    $nationality = trim($_POST['nationality'] ?? 'Ethiopian');
    $occupation = trim($_POST['occupation'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $emergency_contact_name = trim($_POST['emergency_contact_name'] ?? $_POST['emergency_name'] ?? '');
    $emergency_contact_phone = trim($_POST['emergency_contact_phone'] ?? $_POST['emergency_phone'] ?? '');
    $emergency_birth_cert = '';

    $region = trim($_POST['region'] ?? '');
    $zone = trim($_POST['zone'] ?? '');
    $woreda = trim($_POST['woreda'] ?? '');
    $kebele = trim($_POST['kebele'] ?? '');
    $residence_address = trim($_POST['residence_address'] ?? '');
    $issued_date = trim($_POST['issued_date'] ?? '');
    $expiry_date = trim($_POST['expiry_date'] ?? '');
    $issued_by = trim($_POST['issued_by'] ?? '');

    // ============ SERVER-SIDE VALIDATION ============
    
    // 1. Validate Required Fields
    if (empty($first_name)) {
        $error = 'ስም (First Name) አስፈላጊ ነው! (First Name is required)';
    } elseif (empty($middle_name)) {
        $error = 'የአባት ስም (Middle Name) አስፈላጊ ነው! (Middle Name is required)';
    } elseif (empty($last_name)) {
        $error = 'የአያት ስም (Last Name) አስፈላጊ ነው! (Last Name is required)';
    } elseif (empty($gender)) {
        $error = 'ጾታ (Gender) ይምረጡ! (Please select Gender)';
    } elseif (empty($dob)) {
        $error = 'የልደት ቀን (Date of Birth) አስፈላጊ ነው! (Date of Birth is required)';
    } elseif (empty($phone)) {
        $error = 'ስልክ ቁጥር (Phone Number) አስፈላጊ ነው! (Phone Number is required)';
    } elseif (empty($region) || empty($zone) || empty($woreda) || empty($kebele)) {
        $error = 'ሁሉም አድራሻ ሰነዶች አስፈላጊ ነው! (All address fields are required)';
    }

    // 2. Validate Age (18 or older)
    if ($error === '' && !empty($dob)) {
        try {
            $dobDate = new DateTime($dob);
            $today = new DateTime('today');
            $age = $today->diff($dobDate)->y;
            if ($age < 18) {
                $error = 'እድሜዎ ከ18 ዓመት በታች ስለሆነ መታወቂያ መውሰድ አይችሉም! (Must be 18 years or older)';
            }
        } catch (Exception $e) {
            $error = 'የተሳሳተ የትውልድ ቀን አስገብተዋል። (Invalid date format)';
        }
    }

    // 3. Validate Phone Number (Ethiopian format: 09 or 07, 10 digits)
    if ($error === '' && !empty($phone)) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (!preg_match('/^(09|07)\d{8}$/', $phone)) {
            $error = 'ስልክ ቁጥር ከ09 ወይም 07 መጀመር እና 10 ዕንቁላል ብዛት ሊኖረው ይገባል! (Phone must be 10 digits starting with 09 or 07)';
        }
    }

    // 4. Validate emergency contact fields
    if ($error === '' && (empty($emergency_contact_name) || empty($emergency_contact_phone))) {
        $error = 'ሁሉም የአደጋ ጊዜ ተጠሪ መረጃዎች አስፈላጊ ናቸው! (All emergency contact fields are required)';
    } elseif ($error === '') {
        $emergency_contact_phone = preg_replace('/[^0-9]/', '', $emergency_contact_phone);
        if (!preg_match('/^(09|07)\d{8}$/', $emergency_contact_phone)) {
            $error = 'የአደጋ ጊዜ ተጠሪ ስልክ ከ09 ወይም 07 መጀመር እና 10 ዲጂት ሊኖረው ይገባል! (Emergency phone must be 10 digits starting with 09 or 07)';
        } elseif ($phone === $emergency_contact_phone) {
            $error = 'የአደጋ ጊዜ ተጠሪ ስልክ ከእርስዎ ስልክ ጋር አንድ መሆን አይችልም! (Emergency phone must be different from your phone)';
        }
    }

    // 5. Check for Duplicates
    if ($error === '' && !empty($first_name) && !empty($phone)) {
        $full_name_check = trim($first_name . ' ' . $middle_name . ' ' . $last_name);
        $duplicate_stmt = $conn->prepare('SELECT id FROM id_applications WHERE phone = ? OR (LOWER(TRIM(first_name)) = LOWER(TRIM(?)) AND LOWER(TRIM(middle_name)) = LOWER(TRIM(?)) AND LOWER(TRIM(last_name)) = LOWER(TRIM(?))) LIMIT 1');

        if ($duplicate_stmt) {
            $duplicate_stmt->bind_param('ssss', $phone, $first_name, $middle_name, $last_name);
            $duplicate_stmt->execute();
            $duplicate_result = $duplicate_stmt->get_result();

            if ($duplicate_result && $duplicate_result->num_rows > 0) {
                $error = 'በዚህ ስልክ ቁጥር ወይም በዚህ ሙሉ ስም ቀደም ሲል የተመዘገበ ማመልከቻ አለ! (An application with this phone or name already exists)';
            }
            $duplicate_stmt->close();
        }
    }

    // 6. Validate File Uploads
    if ($error === '') {
        $upload_dir = "uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $photo_name = "";
        $birth_cert_name = "";
        $residence_proof_name = "";
        
        $allowed_image_types = ['image/jpeg', 'image/png', 'image/webp'];
        $allowed_doc_types = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $max_image_size = 5 * 1024 * 1024; // 5MB
        $max_doc_size = 10 * 1024 * 1024; // 10MB

        // Validate Photo
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $_FILES['photo']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowed_image_types)) {
                $error = 'ፎቶ ከJPG, PNG, WEBP ዓይነት ብቻ ሊሆን ይችላል! (Photo must be JPG, PNG, or WEBP)';
            } elseif ($_FILES['photo']['size'] > $max_image_size) {
                $error = 'ፎቶ ከ5MB በላይ ሆነ አይደል! (Photo must be less than 5MB)';
            } else {
                $photo_name = "uploads/" . time() . "_photo_" . md5($_FILES['photo']['name']) . ".jpg";
                if (!move_uploaded_file($_FILES['photo']['tmp_name'], $photo_name)) {
                    $error = 'ፎቶ ወደ አገልግሉ መስቀል አልተቻለም! (Failed to upload photo)';
                }
            }
        } elseif (!empty($_POST['webcam_photo'])) {
            $data = $_POST['webcam_photo'];
            if (preg_match('/^data:image\/(\w+);base64,/', $data, $type)) {
                $data = substr($data, strpos($data, ',') + 1);
                $data = base64_decode($data);
                if ($data !== false) {
                    $photo_name = "uploads/webcam_" . time() . ".jpg";
                    file_put_contents($photo_name, $data);
                } else {
                    $error = 'ወቢካም ፎቶ በመዘጋጀት ላይ ስህተት ተከስተ! (Invalid webcam photo)';
                }
            }
        }

        // Validate required Birth Certificate
        if ($error === '' && (!isset($_FILES['birth_certificate']) || $_FILES['birth_certificate']['error'] !== UPLOAD_ERR_OK)) {
            $error = 'የልደት ምስክር ወረቀት መስቀል ግዴታ ነው! (Birth certificate upload is required)';
        }

        if ($error === '' && isset($_FILES['birth_certificate'])) {
            $birthCertificateFile = $_FILES['birth_certificate'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $birthCertificateFile['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowed_doc_types)) {
                $error = 'ልደት ሰርትिফيካተ ከPDF, JPG, PNG ዓይነት ብቻ ሊሆን ይችላል! (Birth certificate must be PDF, JPG, or PNG)';
            } elseif ($birthCertificateFile['size'] > $max_doc_size) {
                $error = 'ሰርቲፍኬት ከ10MB በላይ ሆነ አይደል! (Certificate must be less than 10MB)';
            } else {
                $extension = $mimeType === 'application/pdf' ? 'pdf' : ($mimeType === 'image/png' ? 'png' : 'jpg');
                $birth_cert_name = "uploads/" . time() . "_birth_" . bin2hex(random_bytes(8)) . "." . $extension;
                if (!move_uploaded_file($birthCertificateFile['tmp_name'], $birth_cert_name)) {
                    $error = 'ሰርቲፍኬት ወደ አገልግሉ መስቀል አልተቻለም! (Failed to upload certificate)';
                }
            }
        }

        if ($error === '' && (!isset($_FILES['emergency_birth_cert']) || $_FILES['emergency_birth_cert']['error'] !== UPLOAD_ERR_OK)) {
            $error = 'የአደጋ ጊዜ ተጠሪ የልደት ምስክር ወረቀት መስቀል ግዴታ ነው! (Emergency contact birth certificate upload is required)';
        }

        if ($error === '' && isset($_FILES['emergency_birth_cert'])) {
            $emergencyBirthCertificateFile = $_FILES['emergency_birth_cert'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $emergencyBirthCertificateFile['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowed_doc_types)) {
                $error = 'የአደጋ ጊዜ ሰነዱ PDF, JPG ወይም PNG መሆን አለበት! (Emergency certificate must be PDF, JPG, or PNG)';
            } elseif ($emergencyBirthCertificateFile['size'] > $max_doc_size) {
                $error = 'የአደጋ ጊዜ ሰነዱ ከ10MB በላይ መሆን አይችልም! (Emergency certificate must be less than 10MB)';
            } else {
                $extension = $mimeType === 'application/pdf' ? 'pdf' : ($mimeType === 'image/png' ? 'png' : 'jpg');
                $emergency_birth_cert = "uploads/" . time() . "_emergency_birth_" . bin2hex(random_bytes(8)) . "." . $extension;
                if (!move_uploaded_file($emergencyBirthCertificateFile['tmp_name'], $emergency_birth_cert)) {
                    $error = 'የአደጋ ጊዜ ሰነዱን መስቀል አልተቻለም! (Failed to upload emergency certificate)';
                }
            }
        }

        // Validate Residence Proof
        if ($error === '' && isset($_FILES['residence_proof']) && $_FILES['residence_proof']['error'] === UPLOAD_ERR_OK) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $_FILES['residence_proof']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowed_doc_types)) {
                $error = 'ነዋሪ ማረጋገጫ ከPDF, JPG, PNG ዓይነት ብቻ ሊሆን ይችላል! (Residence proof must be PDF, JPG, or PNG)';
            } elseif ($_FILES['residence_proof']['size'] > $max_doc_size) {
                $error = 'ሰነዱ ከ10MB በላይ ሆነ አይደል! (Document must be less than 10MB)';
            } else {
                $residence_proof_name = "uploads/" . time() . "_residence_" . md5($_FILES['residence_proof']['name']) . ".pdf";
                if (!move_uploaded_file($_FILES['residence_proof']['tmp_name'], $residence_proof_name)) {
                    $error = 'ነዋሪ ማረጋገጫ ወደ አገልግሉ መስቀል አልተቻለም! (Failed to upload residence proof)';
                }
            }
        }
    }

    // 7. If all validations pass, insert into database
    if ($error === '' && !empty($first_name) && !empty($phone)) {
        $application_no = "EKB-" . rand(100000, 999999);
        if (!empty($conn)) {
            $sql = "INSERT INTO id_applications 
                (user_id, application_number, first_name, middle_name, last_name, gender, date_of_birth, place_of_birth, nationality, occupation, phone, region, zone, woreda, kebele, address, emergency_contact_name, emergency_contact_phone, emergency_birth_cert, issued_date, expiry_date, issued_by, passport_photo, birth_certificate, residence_letter, status, service_type, fee_amount, payment_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', 'New ID', 50, 'Unpaid')";

            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                $error = "SQL Prepare Error: " . $conn->error;
            } else {
                $insertValues = [
                    $user_id,
                    $application_no,
                    $first_name,
                    $middle_name,
                    $last_name,
                    $gender,
                    $dob,
                    $pob,
                    $nationality,
                    $occupation,
                    $phone,
                    $region,
                    $zone,
                    $woreda,
                    $kebele,
                    $residence_address,
                    $emergency_contact_name,
                    $emergency_contact_phone,
                    $emergency_birth_cert,
                    $issued_date,
                    $expiry_date,
                    $issued_by,
                    $photo_name,
                    $birth_cert_name,
                    $residence_proof_name,
                ];

                $types = 'i' . str_repeat('s', count($insertValues) - 1);
                $stmt->bind_param($types, ...$insertValues);

                if ($stmt->execute()) {
                    $msg = "ማመልከቻዎ በጥሩ ሁኔታ ተልኳል! የክትትል ቁጥርዎ፡ <strong>$application_no</strong> ነው::";
                } else {
                    $error = "Database Error: " . $stmt->error;
                }
                $stmt->close();
            }
        } else {
            $error = "Database Connection Error!";
        }
    } elseif ($error === '') {
        $error = "እባክዎን አስፈላጊ ቦታዎችን በጥንቃቄ ይሙሉ! (Please fill all required fields carefully)";
    }
}
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online ID Card System - New ID Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <nav class="bg-blue-900 text-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="font-bold text-xl">
                    Online ID Card System <span class="text-sm font-normal text-blue-200">/ የኦንላይን መታወቂያ አገልግሎት ስርዓት</span>
                </div>
                <div class="hidden md:flex space-x-6 text-sm font-medium">
                    <a href="index.php" class="hover:text-blue-300 transition">Home</a>
                    <a href="apply_id.php" class="text-blue-300 border-b-2 border-blue-300 pb-1">Apply ID</a>
                    <a href="renew_id.php" class="hover:text-blue-300 transition">Renew ID</a>
                    <a href="vital_events.php" class="hover:text-blue-300 transition">Vital Events</a>
                    <a href="track.php" class="hover:text-blue-300 transition">Track</a>
                    <a href="logout.php" class="text-red-300 hover:text-red-400 transition">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-4 py-8">
        <div class="bg-white shadow-sm rounded-lg p-6 mb-6 border border-gray-200">
            <h1 class="text-2xl font-bold text-blue-900">New ID Card Application / የአዲስ መታወቂያ ካርድ ማመልከቻ</h1>
            <p class="text-sm text-gray-600 mt-1">Complete the form below to apply for a new national ID card. / አዲስ የብሔራዊ መታወቂያ ካርድ ለማግኘት እባክዎን ከታች ያለውን ቅጽ ይሙሉ።</p>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="mb-6 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"><?php echo $msg; ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="apply_id.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="webcam_photo" id="webcam_photo">

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h2 class="text-lg font-semibold text-blue-900 border-b pb-2 mb-4">Personal Information / የግል መረጃ</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">First Name / ስም</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($user_name); ?>" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Middle Name / የአባት ስም</label>
                        <input type="text" name="middle_name" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Last Name / የአያት ስም</label>
                        <input type="text" name="last_name" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Gender / ጾታ</label>
                        <select name="gender" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                            <option value="">Select Gender / ጾታ ይምረጡ</option>
                            <option value="Male">Male / ወንድ</option>
                            <option value="Female">Female / ሴት</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date of Birth / የትውልድ ቀን</label>
                        <input type="date" id="dob" name="dob" required onchange="calculateAge()" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Age / ዕድሜ</label>
                        <input type="number" id="age" name="age" readonly class="mt-1 block w-full rounded-md border border-gray-300 bg-slate-100 px-3 py-2 text-sm shadow-sm text-slate-600 font-semibold focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Age Category / የዕድሜ ምድብ</label>
                        <input type="text" id="age_category" name="age_category" readonly class="mt-1 block w-full rounded-md border border-gray-300 bg-slate-100 px-3 py-2 text-sm shadow-sm text-slate-600 font-semibold focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Place of Birth / የትውልድ ቦታ</label>
                        <input type="text" name="pob" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nationality / ዜግነት</label>
                        <input type="text" name="nationality" value="Ethiopian" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Occupation / ሥራ / ሙያ</label>
                        <input type="text" name="occupation" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Phone Number / የስልክ ቁጥር</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($user_phone); ?>" placeholder="+251..." required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h2 class="text-lg font-semibold text-blue-900 border-b pb-2 mb-4">Emergency Contact / የድንገተኛ አደጋ ተጠሪ መረጃ</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Contact Full Name / የተጠሪ ሙሉ ስም</label>
                        <input type="text" name="emergency_contact_name" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Emergency Phone / የድንገተኛ ስልክ ቁጥር</label>
                        <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" pattern="(09|07)[0-9]{8}" maxlength="10" placeholder="0911234567" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700">Emergency Contact Birth Certificate / የአደጋ ጊዜ ተጠሪ የልደት ምስክር ወረቀት</label>
                        <input type="file" name="emergency_birth_cert" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h2 class="text-lg font-semibold text-blue-900 border-b pb-2 mb-4">Address Information / የአድራሻ መረጃ</h2>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Region / ክልል</label>
                        <input type="text" name="region" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Zone / ዞን / ክፍለ ከተማ</label>
                        <input type="text" name="zone" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Woreda / ወረዳ</label>
                        <input type="text" name="woreda" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Kebele / ቀበሌ</label>
                        <input type="text" name="kebele" required class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700">Residence Address / የመኖሪያ አድራሻ</label>
                    <textarea name="residence_address" rows="2" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"></textarea>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h2 class="text-lg font-semibold text-blue-900 border-b pb-2 mb-4">Administrative &amp; Validity Details / የመታወቂያ ጊዜ ገደብ እና የአሰጣጥ መረጃ</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date of Issuance / የተሰጠበት ቀን</label>
                        <input type="date" name="issued_date" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">ID Card Expiry Date / የማብቂያ ጊዜ</label>
                        <input type="date" name="expiry_date" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Issued By (Admin Name/ID)</label>
                        <input type="text" name="issued_by" class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6 border border-gray-200">
                <h2 class="text-lg font-semibold text-blue-900 border-b pb-2 mb-2">Required Documents / አስፈላጊ ሰነዶች</h2>
                <p class="text-xs text-gray-500 mb-4">Please upload clear files in JPG, PNG, or PDF format. / እባክዎን ግልጽ የሆኑ ፋይሎችን በ JPG, PNG ወይም PDF መልክ ይስቀሉ።</p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Passport Photo / ፓስፖርት ፎቶ</label>
                        <input type="file" name="photo" accept=".jpg, .jpeg, .png, .pdf" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Birth Certificate / የትውልድ ወረቀት</label>
                        <input type="file" id="birth_certificate" name="birth_certificate" accept=".jpg, .jpeg, .png, .pdf" required class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Residence Proof / የመኖሪያ ማረጋገጫ</label>
                        <input type="file" name="residence_proof" accept=".jpg, .jpeg, .png, .pdf" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:rounded-md file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div class="mt-6 border-t pt-4">
                    <label class="mb-2 block text-sm font-medium text-gray-700">Webcam Capture / በካሜራ ፎቶ አንሳ</label>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="rounded-md bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 transition hover:bg-gray-300">Open Camera / ካሜራ ክፈት</button>
                        <button type="button" class="rounded-md bg-gray-200 px-4 py-2 text-sm font-medium text-gray-800 transition hover:bg-gray-300">Capture Photo / ፎቶ አንሳ</button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-4">
                <button type="reset" class="rounded-md bg-gray-300 px-6 py-2 text-sm font-medium text-gray-800 transition hover:bg-gray-400">Clear Form / ቅጹን አጽዳ</button>
                <button type="submit" class="rounded-md bg-blue-900 px-6 py-2 text-sm font-medium text-white shadow transition hover:bg-blue-800">Submit Application / ማመልከቻውን አስገባ</button>
            </div>
        </form>
    </main>

    <script>
        function calculateAge() {
            const dobInput = document.getElementById('dob');
            const ageInput = document.getElementById('age');
            const ageCategoryInput = document.getElementById('age_category');

            if (!dobInput || !ageInput || !ageCategoryInput) return;
            if (!dobInput.value) {
                ageInput.value = '';
                ageCategoryInput.value = '';
                return;
            }

            const dob = new Date(dobInput.value);
            const today = new Date();

            let age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();

            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                age--;
            }

            const calculatedAge = age >= 0 ? age : 0;
            ageInput.value = calculatedAge;

            let category = '';
            if (calculatedAge < 18) {
                category = 'Minor / ታዳጊ (ከ18 ዓመት በታች)';
            } else if (calculatedAge >= 18 && calculatedAge <= 60) {
                category = 'Adult / አዋቂ (18 - 60 ዓመት)';
            } else {
                category = 'Senior / አዛውንት (ከ60 ዓመት በላይ)';
            }

            ageCategoryInput.value = category;
        }
    </script>
</body>
</html>
