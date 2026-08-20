<?php
// Database Connection Settings
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "online_id_system";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Generate unique application number
    $rand_num = rand(1000, 9999);
    $application_number = "APP" . date("Y") . $rand_num;

    // 2. Capture and sanitize form inputs matching database columns
    // If user is not logged in, we set user_id to NULL (since table allows NULL or we handle it safely)
    $user_id              = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;
    $first_name           = $conn->real_escape_string($_POST['first_name'] ?? '');
    $middle_name          = $conn->real_escape_string($_POST['middle_name'] ?? '');
    $last_name            = $conn->real_escape_string($_POST['last_name'] ?? '');
    $gender               = $conn->real_escape_string($_POST['gender'] ?? '');
    $date_of_birth        = $conn->real_escape_string($_POST['dob'] ?? '');
    $place_of_birth       = $conn->real_escape_string($_POST['place_of_birth'] ?? '');
    $nationality          = $conn->real_escape_string($_POST['nationality'] ?? 'Ethiopian');
    $marital_status       = $conn->real_escape_string($_POST['marital_status'] ?? NULL);
    $phone                = $conn->real_escape_string($_POST['phone_number'] ?? $_POST['phone'] ?? '');
    $address              = $conn->real_escape_string($_POST['residence_address'] ?? '');
    $region               = $conn->real_escape_string($_POST['region'] ?? '');
    $zone                 = $conn->real_escape_string($_POST['zone'] ?? '');
    $woreda               = $conn->real_escape_string($_POST['woreda'] ?? '');
    $kebele               = $conn->real_escape_string($_POST['kebele'] ?? '');
    $house_number         = $conn->real_escape_string($_POST['house_number'] ?? NULL);
    $occupation           = $conn->real_escape_string($_POST['occupation'] ?? '');
    
    $emergency_name       = $conn->real_escape_string($_POST['emergency_contact_name'] ?? $_POST['emergency_name'] ?? '');
    $emergency_phone      = $conn->real_escape_string($_POST['emergency_contact_phone'] ?? $_POST['emergency_phone'] ?? '');

    $issued_date          = $conn->real_escape_string($_POST['date_of_issuance'] ?? NULL);
    $expiry_date          = $conn->real_escape_string($_POST['expiry_date'] ?? NULL);
    $issued_by            = $conn->real_escape_string($_POST['issued_by'] ?? '');

    $service_type         = "New ID";
    $fee_amount           = 50;
    $payment_status       = "Unpaid";
    $status               = "Pending";

    // 3. File Upload Handling
    $upload_dir = "uploads/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $passport_photo = NULL;
    if (isset($_FILES['passport_photo']) && $_FILES['passport_photo']['error'] == 0) {
        $passport_photo = $upload_dir . time() . "_" . basename($_FILES['passport_photo']['name']);
        move_uploaded_file($_FILES['passport_photo']['tmp_name'], $passport_photo);
    }

    $birth_certificate = NULL;
    if (isset($_FILES['birth_certificate']) && $_FILES['birth_certificate']['error'] == 0) {
        $birth_certificate = $upload_dir . time() . "_" . basename($_FILES['birth_certificate']['name']);
        move_uploaded_file($_FILES['birth_certificate']['tmp_name'], $birth_certificate);
    }

    $residence_letter = NULL;
    if (isset($_FILES['residence_proof']) && $_FILES['residence_proof']['error'] == 0) {
        $residence_letter = $upload_dir . time() . "_" . basename($_FILES['residence_proof']['name']);
        move_uploaded_file($_FILES['residence_proof']['tmp_name'], $residence_letter);
    }

    // 4. Insert Query matching exact 35 table columns
    $sql = "INSERT INTO id_applications (
        application_number, user_id, first_name, middle_name, last_name, gender, 
        date_of_birth, place_of_birth, nationality, marital_status, phone, 
        address, region, zone, woreda, kebele, house_number, occupation, 
        emergency_contact_name, emergency_contact_phone, passport_photo, 
        birth_certificate, residence_letter, fingerprint, signature, status, 
        application_date, service_type, fee_amount, payment_status, notification_msg, 
        issued_date, expiry_date, issued_by
    ) VALUES (
        '$application_number', " . ($user_id ? "'$user_id'" : "NULL") . ", '$first_name', '$middle_name', '$last_name', '$gender', 
        " . ($date_of_birth ? "'$date_of_birth'" : "NULL") . ", '$place_of_birth', '$nationality', " . ($marital_status ? "'$marital_status'" : "NULL") . ", '$phone', 
        '$address', '$region', '$zone', '$woreda', '$kebele', " . ($house_number ? "'$house_number'" : "NULL") . ", '$occupation', 
        '$emergency_name', '$emergency_phone', " . ($passport_photo ? "'$passport_photo'" : "NULL") . ", 
        " . ($birth_certificate ? "'$birth_certificate'" : "NULL") . ", " . ($residence_letter ? "'$residence_letter'" : "NULL") . ", 
        NULL, NULL, '$status', NOW(), '$service_type', '$fee_amount', '$payment_status', NULL, 
        " . ($issued_date ? "'$issued_date'" : "NULL") . ", " . ($expiry_date ? "'$expiry_date'" : "NULL") . ", '$issued_by'
    )";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('ማመልከቻዎ በተሳካ ሁኔታ ተልኳል! ቁጥርዎ: $application_number'); window.location.href='home.php';</script>";
    } else {
        echo "<div style='color:red; padding:20px; font-family:sans-serif;'>";
        echo "<h3>Database Error:</h3>" . $conn->error;
        echo "<br><br><strong>Query:</strong> " . htmlspecialchars($sql);
        echo "</div>";
    }

    $conn->close();
} else {
    header("Location: apply_id.php");
    exit();
}
?>