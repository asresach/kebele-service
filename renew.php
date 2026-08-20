<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 🔴 Login ማድረጉን ማረጋገጥ
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['redirect_after_login'] = 'renew.php';
    header("Location: login.php?error=please_login");
    exit();
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'am'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';

include 'lang.php';
include 'database/connection.php';

if (!isset($translations[$lang])) {
    $lang = 'en';
}

$emailValue = $_SESSION['user_data']['email'] ?? ($_SESSION['email'] ?? ($_SESSION['user'] ?? ''));
$errors = [];

function hasRenewalColumn($conn, $columnName) {
    $result = $conn->query("SHOW COLUMNS FROM id_renewals LIKE '" . $conn->real_escape_string($columnName) . "'");
    return $result && $result->num_rows > 0;
}

function ensureRenewalEmergencyColumns($conn) {
    $columns = [
        'emergency_name' => 'VARCHAR(255) NULL',
        'emergency_relation' => 'VARCHAR(255) NULL',
        'emergency_phone' => 'VARCHAR(50) NULL',
    ];

    foreach ($columns as $columnName => $definition) {
        if (!hasRenewalColumn($conn, $columnName)) {
            $sql = "ALTER TABLE id_renewals ADD COLUMN `$columnName` $definition";
            $conn->query($sql);
        }
    }
}

ensureRenewalEmergencyColumns($conn);

// ቅጹ Submit ሲደረግ (Form Submission & Save to Database)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_renewal'])) {
    
    $id_number    = mysqli_real_escape_string($conn, $_POST['id_number']);
    $firstname    = mysqli_real_escape_string($conn, $_POST['firstname']);
    $middlename   = mysqli_real_escape_string($conn, $_POST['middlename']);
    $lastname     = mysqli_real_escape_string($conn, $_POST['lastname']);
    $dob          = mysqli_real_escape_string($conn, $_POST['dob']);
    $reason       = mysqli_real_escape_string($conn, $_POST['reason']);
    $phone        = mysqli_real_escape_string($conn, $_POST['phone']);
    $email        = mysqli_real_escape_string($conn, $emailValue);
    $region       = mysqli_real_escape_string($conn, $_POST['region']);
    $zone         = mysqli_real_escape_string($conn, $_POST['zone']);
    $woreda       = mysqli_real_escape_string($conn, $_POST['woreda']);
    $kebele       = mysqli_real_escape_string($conn, $_POST['kebele']);
    $emergency_name = mysqli_real_escape_string($conn, $_POST['emergency_name'] ?? '');
    $emergency_relation = mysqli_real_escape_string($conn, $_POST['emergency_relation'] ?? '');
    $emergency_phone = mysqli_real_escape_string($conn, $_POST['emergency_phone'] ?? '');

    if (!empty($dob)) {
        $birthDate = new DateTime($dob);
        $today = new DateTime('today');
        $age = $today->diff($birthDate)->y;
        if ($age < 18) {
            $errors[] = 'ይቅርታ! መታወቂያ ማደስ የሚችሉት ዕድሜያቸው 18 እና ከዚያ በላይ የሆኑ ብቻ ናቸው።';
        }
    }

    if (empty($errors)) {

    // 📸 የካሜራ ፎቶ ማስተናገጃ (Webcam Base64 photo)
    $captured_photo = '';
    if (!empty($_POST['captured_image_data'])) {
        $img_data = $_POST['captured_image_data'];
        $img_data = str_replace('data:image/png;base64,', '', $img_data);
        $img_data = str_replace(' ', '+', $img_data);
        $data = base64_decode($img_data);
        
        $fileName = 'captured_' . time() . '_' . uniqid() . '.png';
        $filePath = 'uploads/' . $fileName;
        
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        file_put_contents($filePath, $data);
        $captured_photo = $fileName;
    }

    // 📁 ፋይል አፕሎድ (Old ID & Residence Letter)
    $uploadDir = 'uploads/';
    $old_id_file = '';
    if (isset($_FILES['old_id']) && $_FILES['old_id']['error'] == 0) {
        $old_id_file = time() . '_' . $_FILES['old_id']['name'];
        move_uploaded_file($_FILES['old_id']['tmp_name'], $uploadDir . $old_id_file);
    }

    // ፎቶ በፋይል ከተጫነ
    $uploaded_photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $uploaded_photo = time() . '_' . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $uploaded_photo);
    }

    // ከካሜራ ወይም ከፋይል የተገኘውን ፎቶ መምረጥ
    $final_photo = !empty($captured_photo) ? $captured_photo : $uploaded_photo;

    // ዳታቤዝ ውስጥ ማስገባት
    // Correct workflow: new renewal requests must first go to Kebele Officer approval.
    // At submission time they are Pending and Unpaid, not yet eligible for finance payment.
    $query = "INSERT INTO id_renewals (
                id_number, firstname, middlename, lastname, dob, reason, phone, email,
                region, zone, woreda, kebele, emergency_name, emergency_relation, emergency_phone,
                old_id_doc, photo_doc, payment_status, status
              ) VALUES (
                '$id_number', '$firstname', '$middlename', '$lastname', '$dob', '$reason', '$phone', '$email',
                '$region', '$zone', '$woreda', '$kebele', '$emergency_name', '$emergency_relation', '$emergency_phone',
                '$old_id_file', '$final_photo', 'Unpaid', 'Pending'
              )";

    if (mysqli_query($conn, $query)) {
        $renewal_id = mysqli_insert_id($conn);
        $_SESSION['renewal_id'] = $renewal_id;
        $_SESSION['payment_email'] = $email;
        $_SESSION['payment_amount'] = 100;

        // Do not send applicants directly to finance payment before officer approval.
        // They should remain visible in the officer queue as Pending until approved.
        header("Location: track.php?status=submitted");
        exit();
    } else {
        $errors[] = "Error saving request: " . mysqli_error($conn);
    }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang === 'am' ? 'am' : 'en'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($translations[$lang]['renew_id'] ?? 'ID Card Renewal', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .webcam-container {
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border: 1px dashed #ccc;
            border-radius: 8px;
            text-align: center;
        }
        #webcam, #canvas {
            width: 100%;
            max-width: 320px;
            height: 240px;
            border-radius: 6px;
            background: #000;
        }
        .cam-btn {
            background-color: #1a4314;
            color: white;
            border: none;
            padding: 8px 15px;
            margin: 5px;
            border-radius: 4px;
            cursor: pointer;
        }
        .cam-btn:hover { background-color: #14320f; }
        #preview { display: none; margin-top: 10px; }
        .error-msg {
            color: #dc2626;
            font-weight: 700;
            margin-top: 6px;
            display: none;
        }
        .emergency-section {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            padding: 16px;
            border-radius: 8px;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <h2><?php echo htmlspecialchars($translations[$lang]['title'] ?? 'E-Kebele Portal', ENT_QUOTES, 'UTF-8'); ?></h2>
    </div>
    <nav>
        <ul class="nav-links">
            <li><a href="index.php"><?php echo htmlspecialchars($translations[$lang]['home'] ?? 'Home', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="apply.php"><?php echo htmlspecialchars($translations[$lang]['apply'] ?? 'Apply', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="renew.php"><?php echo htmlspecialchars($translations[$lang]['renew'] ?? 'Renew', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="vital_events.php"><?php echo htmlspecialchars($translations[$lang]['vital'] ?? 'Vital Events', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="track.php"><?php echo htmlspecialchars($translations[$lang]['track'] ?? 'Track', ENT_QUOTES, 'UTF-8'); ?></a></li>
            <li><a href="logout.php"><?php echo htmlspecialchars($translations[$lang]['logout'] ?? 'Logout', ENT_QUOTES, 'UTF-8'); ?></a></li>
        </ul>
    </nav>
</header>

<section class="form-section" style="max-width: 900px; margin: 30px auto; padding: 20px;">
    <div class="form-container" style="background:#fff; padding:25px; border-radius:16px; box-shadow:0 12px 32px rgba(13,71,161,0.08);">
        <h2 style="color:#1e3a8a; text-align:center; margin-bottom:20px;">
            <?php echo htmlspecialchars($translations[$lang]['renew_id'] ?? 'ID Card Renewal Form', ENT_QUOTES, 'UTF-8'); ?>
        </h2>

        <?php if (!empty($errors)): ?>
            <div style="color:red; margin-bottom:20px;">
                <?php foreach($errors as $err) echo "<p>$err</p>"; ?>
            </div>
        <?php endif; ?>

        <form action="renew.php" method="POST" enctype="multipart/form-data" style="display:grid; gap:20px;">

            <div style="border-bottom:2px solid #cbd5e1; padding-bottom:10px; margin-bottom:5px;">
                <h3 style="margin:0; color:#334155;"><?php echo htmlspecialchars($lang === 'am' ? 'የግል መረጃ' : 'Personal Information', ENT_QUOTES, 'UTF-8'); ?></h3>
            </div>

            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:15px;">
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">
                        <?php echo htmlspecialchars($lang === 'am' ? 'የመታወቂያ ቁጥር' : 'ID Number', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                    <input type="text" name="id_number" required class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">
                        <?php echo htmlspecialchars($lang === 'am' ? 'የትውልድ ቀን' : 'Date of Birth', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                    <input type="date" id="dob" name="dob" onchange="calculateAge()" required class="form-control" style="width:100%;">
                    <div id="age_error" class="error-msg">
                        <?php echo htmlspecialchars($lang === 'am' ? 'ይቅርታ! መታወቂያ ማደስ የሚችሉት ዕድሜያቸው 18 እና ከዚያ በላይ የሆኑ ብቻ ናቸው።' : 'Applicants must be 18 years or older to renew an ID.', ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:15px;">
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">
                        <?php echo htmlspecialchars($lang === 'am' ? 'ስም' : 'First Name', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                    <input type="text" name="firstname" required class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">
                        <?php echo htmlspecialchars($lang === 'am' ? 'የአባት ስም' : 'Middle Name', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                    <input type="text" name="middlename" required class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">
                        <?php echo htmlspecialchars($lang === 'am' ? 'የአያት ስም' : 'Last Name', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                    <input type="text" name="lastname" required class="form-control" style="width:100%;">
                </div>
            </div>

            <div style="border-bottom:2px solid #cbd5e1; padding-bottom:10px; margin-bottom:5px; margin-top:10px;">
                <h3 style="margin:0; color:#334155;">
                    <?php echo htmlspecialchars($lang === 'am' ? 'የዕድሳት መረጃ' : 'Renewal Information', ENT_QUOTES, 'UTF-8'); ?>
                </h3>
            </div>

            <div>
                <label style="display:block; font-weight:700; margin-bottom:6px;">
                    <?php echo htmlspecialchars($lang === 'am' ? 'የዕድሳት ምክንያት' : 'Renewal Reason', ENT_QUOTES, 'UTF-8'); ?>
                </label>
                <select name="reason" required class="form-control" style="width:100%;">
                    <option value="Expired ID">Expired ID / ጊዜው ያለፈበት</option>
                    <option value="Lost ID">Lost ID / የጠፋ</option>
                    <option value="Damaged ID">Damaged ID / የተበላሸ</option>
                    <option value="Correction">Correction / የመረጃ ማስተካከያ</option>
                </select>
            </div>

            <div style="border-bottom:2px solid #cbd5e1; padding-bottom:10px; margin-bottom:5px; margin-top:10px;">
                <h3 style="margin:0; color:#334155;">
                    <?php echo htmlspecialchars($lang === 'am' ? 'የመገኛ አድራሻ' : 'Contact Information', ENT_QUOTES, 'UTF-8'); ?>
                </h3>
            </div>

            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:15px;">
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">
                        <?php echo htmlspecialchars($lang === 'am' ? 'ስልክ ቁጥር' : 'Phone Number', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                    <input type="text" name="phone" required class="form-control" style="width:100%;">
                </div>
            </div>

            <div class="emergency-section">
                <h3 style="margin-top:0; margin-bottom:15px; color:#7c2d12;">
                    <?php echo htmlspecialchars($lang === 'am' ? 'የአደጋ ጊዜ ተጠሪ መረጃ' : 'Emergency Contact Information', ENT_QUOTES, 'UTF-8'); ?>
                </h3>
                <div style="display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:15px;">
                    <div>
                        <label style="display:block; font-weight:700; margin-bottom:6px;">
                            <?php echo htmlspecialchars($lang === 'am' ? 'የአደጋ ጊዜ ተጠሪ ሙሉ ስም' : 'Emergency Contact Full Name', ENT_QUOTES, 'UTF-8'); ?>
                        </label>
                        <input type="text" name="emergency_name" required class="form-control" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:700; margin-bottom:6px;">
                            <?php echo htmlspecialchars($lang === 'am' ? 'ግንኙነት' : 'Relationship', ENT_QUOTES, 'UTF-8'); ?>
                        </label>
                        <input type="text" name="emergency_relation" required class="form-control" style="width:100%;">
                    </div>
                    <div>
                        <label style="display:block; font-weight:700; margin-bottom:6px;">
                            <?php echo htmlspecialchars($lang === 'am' ? 'የአደጋ ጊዜ ተጠሪ ስልክ' : 'Emergency Phone Number', ENT_QUOTES, 'UTF-8'); ?>
                        </label>
                        <input type="text" name="emergency_phone" required class="form-control" style="width:100%;">
                    </div>
                </div>
            </div>

            <div style="border-bottom:2px solid #cbd5e1; padding-bottom:10px; margin-bottom:5px; margin-top:10px;">
                <h3 style="margin:0; color:#334155;">
                    <?php echo htmlspecialchars($lang === 'am' ? 'አድራሻ' : 'Address', ENT_QUOTES, 'UTF-8'); ?>
                </h3>
            </div>

            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:15px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">Region / ክልል</label>
                    <input type="text" name="region" required class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">Zone / ዞን</label>
                    <input type="text" name="zone" required class="form-control" style="width:100%;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:15px; margin-bottom:15px;">
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">Woreda / ወረዳ</label>
                    <input type="text" name="woreda" required class="form-control" style="width:100%;">
                </div>
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">Kebele / ቀበሌ</label>
                    <input type="text" name="kebele" required class="form-control" style="width:100%;">
                </div>
            </div>

            <div style="border-bottom:2px solid #cbd5e1; padding-bottom:10px; margin-bottom:5px; margin-top:10px;">
                <h3 style="margin:0; color:#334155;">
                    <?php echo htmlspecialchars($lang === 'am' ? 'የሚጠየቁ ሰነዶች እና ፎቶ' : 'Required Documents & Photo', ENT_QUOTES, 'UTF-8'); ?>
                </h3>
            </div>

            <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:15px;">
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">Upload Old ID / አሮጌ መታወቂያ ይጫኑ</label>
                    <input type="file" name="old_id" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
                </div>
                <div>
                    <label style="display:block; font-weight:700; margin-bottom:6px;">Upload Photo File / ፎቶ ከፋይል ይጫኑ</label>
                    <input type="file" name="photo" class="form-control" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
                </div>
            </div>

            <div style="background:#f8f9fa; border:1px dashed #cbd5e1; border-radius:8px; padding:16px;">
                <h4 style="margin:0 0 10px; color:#334155;">📷 Live Photo Capture / በካሜራ ፎቶ አንሳ</h4>
                <video id="webcam" autoplay playsinline style="width:100%; max-width:320px; height:240px; border-radius:6px; background:#000;"></video>
                <div style="margin-top:10px;">
                    <button type="button" class="cam-btn" id="start-cam">Start Camera / ካሜራ ክፈት</button>
                    <button type="button" class="cam-btn" id="capture-btn" style="display:none;">Take Photo / ፎቶ አንሳ</button>
                </div>
                <canvas id="canvas" style="display:none;"></canvas>
                <input type="hidden" name="captured_image_data" id="captured_image_data">
                <div id="preview" style="display:none; margin-top:15px;">
                    <p style="margin:0 0 8px;"><strong>Captured Photo Preview:</strong></p>
                    <img id="photo-preview" src="" style="max-width:200px; border-radius:6px;">
                </div>
            </div>

            <div style="text-align:center; margin-top:15px;">
                <button type="submit" id="submit_renewal" name="submit_renewal" style="background:#0284c7; color:#fff; padding:12px 25px; border:none; border-radius:6px; font-size:16px; font-weight:700; cursor:pointer; width:100%; max-width:360px;">
                    Submit & Proceed to Payment (100 ETB)
                </button>
            </div>

        </form>
    </div>
</section>

<!-- 📸 ካሜራውን የሚያሸ his JavaScript -->
<script>
function calculateAge() {
    const dob = document.getElementById('dob');
    const errorBox = document.getElementById('age_error');
    const submitButton = document.querySelector('button[type="submit"][name="submit_renewal"]');

    if (!dob || !dob.value) {
        if (errorBox) {
            errorBox.style.display = 'none';
        }
        if (submitButton) submitButton.disabled = false;
        return;
    }

    const birthDate = new Date(dob.value);
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();

    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }

    if (age < 18) {
        if (errorBox) {
            errorBox.style.display = 'block';
        }
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.style.opacity = '0.7';
            submitButton.style.cursor = 'not-allowed';
        }
    } else {
        if (errorBox) {
            errorBox.style.display = 'none';
        }
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.style.opacity = '1';
            submitButton.style.cursor = 'pointer';
        }
    }
}

const video = document.getElementById('webcam');
const canvas = document.getElementById('canvas');
const startBtn = document.getElementById('start-cam');
const captureBtn = document.getElementById('capture-btn');
const capturedData = document.getElementById('captured_image_data');
const photoPreview = document.getElementById('photo-preview');
const previewDiv = document.getElementById('preview');

startBtn.addEventListener('click', async () => {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        video.srcObject = stream;
        startBtn.style.display = 'none';
        captureBtn.style.display = 'inline-block';
    } catch (err) {
        alert("Camera access error: " + err);
    }
});

captureBtn.addEventListener('click', () => {
    const context = canvas.getContext('2d');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    context.drawImage(video, 0, 0, video.videoWidth, video.videoHeight);

    const dataUrl = canvas.toDataURL('image/png');
    capturedData.value = dataUrl;
    photoPreview.src = dataUrl;
    previewDiv.style.display = 'block';
});
</script>

</body>
</html>