<?php
session_start();

// Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "online_id_system";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$msg = "";
$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = strtolower(trim($_POST['email'] ?? ''));
    $phone     = preg_replace('/\s+/', '', trim($_POST['phone'] ?? ''));
    $password  = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // 1. Validation Checks
    if (empty($full_name) || empty($email) || empty($phone) || empty($password)) {
        $error_msg = "እባክዎን ሁሉንም ክፍሎች በትክክል ይሙሉ!";
    } elseif ($password !== $confirm_password) {
        $error_msg = "ያሰገቡት የይለፍ ቃላት ተመሳሳይ አይደሉም!";
    } else {
        // 2. ተጠቃሚው በ Email ወይም Phone ቀደም ብሎ መኖሩን ማረጋገጥ
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE LOWER(TRIM(email)) = LOWER(?) OR REPLACE(TRIM(phone), ' ', '') = ?");
        
        if ($check_stmt === false) {
            $error_msg = "የዳቤቤዝ SQL ስህተት (Check User): " . $conn->error;
        } else {
            $check_stmt->bind_param("ss", $email, $phone);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result && $check_result->num_rows > 0) {
                $error_msg = "ይህ ኢሜይል ወይም ስልክ ቁጥር ቀደም ብሎ ተመዝግቧል!";
            } else {
                // 3. Password Hashing
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // 4. Insert into Database with a default citizen role when the column exists.
                $roleColumnExists = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
                $roleColumnExists = $roleColumnExists && $roleColumnExists->num_rows > 0;

                $insertSql = $roleColumnExists
                    ? "INSERT INTO users (fullname, email, phone, password, role) VALUES (?, ?, ?, ?, 'citizen')"
                    : "INSERT INTO users (fullname, email, phone, password) VALUES (?, ?, ?, ?)";

                $stmt = $conn->prepare($insertSql);

                if ($stmt === false) {
                    $error_msg = "የዳታቤዝ SQL ስህተት (Insert User): " . $conn->error;
                } else {
                    if ($roleColumnExists) {
                        $stmt->bind_param("ssss", $full_name, $email, $phone, $hashed_password);
                    } else {
                        $stmt->bind_param("ssss", $full_name, $email, $phone, $hashed_password);
                    }

                    if ($stmt->execute()) {
                        $msg = "ምዝገባዎ በተሳካ ሁኔታ ተጠናቋል። አሁን መግባት ይችላሉ!";
                    } else {
                        $error_msg = "ምዝገባው አልተሳካም። እባክዎን እንደገና ይሞክሩ፦ " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
            $check_stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Register</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
<h2>Online ID Card System</h2>
</header>

<section class="form-section">
<h1 class="page-title">Create Account</h1>

<?php if (!empty($error_msg)): ?>
    <p class="form-messages error"><?php echo htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8'); ?></p>
<?php elseif (!empty($msg)): ?>
    <p class="form-messages success"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<form id="apply-form" method="POST" enctype="multipart/form-data">
<div class="form-grid">
    <div>
        <label>Full Name</label>
        <input type="text" name="full_name" required>
    </div>

    <!-- Username not required for this registration flow -->

    <div>
        <label>Phone Number</label>
        <input type="tel" id="phone" name="phone" required>
    </div>

    <div>
        <label>Email Address</label>
        <input type="email" id="email" name="email" required>
    </div>
</div>

<label>Password</label>
<input type="password" name="password" required>

<label>Confirm Password</label>
<input type="password" name="confirm_password" required>

<div class="button-group">
    <input type="submit" id="submit-button" name="register" value="Register">
</div>

<p style="margin-top:18px;">
Already have account? <a href="login.php">Login</a>
</p>
</form>
</section>
</body>
</html>
