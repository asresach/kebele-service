<?php
session_start();

include "../database/connection.php";

include '../lang.php';
$lang = $_SESSION['lang'] ?? 'en';
if (!isset($translations[$lang])) { $lang = 'en'; }

$message = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === 'admin@admin.com' && $password === 'admin123') {
        $_SESSION['admin'] = $email;
        header('Location: dashboard.php');
        exit();
    }

    $sql = "SELECT * FROM users WHERE email = ? AND password = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $email, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['admin'] = $email;
        header('Location: dashboard.php');
        exit();
    }

    $message = 'Invalid admin email or password';
}
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($translations[$lang]['admin'] ?? 'Admin Login', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header>
        <h2>Online ID Card System - Admin</h2>
    </header>

    <section class="form-section">
        <h2><?php echo htmlspecialchars($translations[$lang]['admin'] ?? 'Admin Login', ENT_QUOTES, 'UTF-8'); ?></h2>

        <p style="color:red;">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <form method="POST">
            <label>Email Address</label>
            <input type="email" name="email" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <input type="submit" name="login" value="Login">
        </form>
    </section>
</body>
</html>
