<?php
session_start();

include "database/connection.php";

include 'lang.php';
$lang = $_SESSION['lang'] ?? 'en';
if (!isset($translations[$lang])) { $lang = 'en'; }

$message = "";

if(isset($_POST['login'])){

    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users 
            WHERE email='$email' 
            AND password='$password'";

    $result = $conn->query($sql);

    if($result->num_rows > 0){

        $_SESSION['user'] = $email;

        header("Location: user/dashboard.php");
        exit();

    }else{

        $message = "Invalid Email or Password";

    }

}

?>

<!DOCTYPE html>
<html>
<head>

<title><?php echo htmlspecialchars($translations[$lang]['login'] ?? 'User Login', ENT_QUOTES, 'UTF-8'); ?></title>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<header>
<h2>Online ID Card System</h2>
</header>

<section class="form-section">

<h2><?php echo htmlspecialchars($translations[$lang]['login'] ?? 'User Login', ENT_QUOTES, 'UTF-8'); ?></h2>

<p style="color:red;">
<?php echo $message; ?>
</p>

<form method="POST">

<label>Email Address</label>
<input type="email" name="email" required>

<label>Password</label>
<input type="password" name="password" required>

<input type="submit" name="login" value="Login">

</form>

<p>
Don't have an account?
<a href="register.php">Register Here</a>
</p>

</section>

</body>
</html>
