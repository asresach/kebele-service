<?php

include "database/connection.php";

$message="";

if(isset($_POST['register'])){

    $fullname = isset($_POST['fullname']) ? $_POST['fullname'] : '';
    $phone = isset($_POST['phone']) ? $_POST['phone'] : '';
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    // optional extra fields (not yet persisted to DB)
    $gender = isset($_POST['gender']) ? $_POST['gender'] : '';
    $dob = isset($_POST['dob']) ? $_POST['dob'] : '';
    $pob = isset($_POST['pob']) ? $_POST['pob'] : '';
    $nationality = isset($_POST['nationality']) ? $_POST['nationality'] : '';
    $occupation = isset($_POST['occupation']) ? $_POST['occupation'] : '';
    $emergency_phone = isset($_POST['emergency_phone']) ? $_POST['emergency_phone'] : '';

    if(isset($_FILES['photo'])){

        $photo_name = $_FILES['photo']['name'];
        $photo_tmp = $_FILES['photo']['tmp_name'];
        move_uploaded_file(
            $photo_tmp,
            "uploads/".$photo_name
        );

    }else{

        $photo_name = "";

    }

    $sql="INSERT INTO users
    (fullname,phone,email,password,photo)
    VALUES
    ('$fullname','$phone','$email','$password','$photo_name')";

    if($conn->query($sql)){

        $message="Registration Successful";

    }else{

        $message="Registration Failed";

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

<h1 class="page-title">New ID Card Application</h1>

<p style="color:green;" class="form-messages">
<?php echo $message; ?>
</p>

<form id="apply-form" method="POST" enctype="multipart/form-data">

<div class="form-grid">

    <div>
        <label>Full Name</label>
        <input type="text" name="fullname" required>
    </div>

    <div>
        <label>Gender</label>
        <select name="gender" required>
            <option value="">Select</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
            <option value="Other">Other</option>
        </select>
    </div>

    <div>
        <label>Date of Birth</label>
        <input type="date" name="dob" required>
    </div>

    <div>
        <label>Place of Birth</label>
        <input type="text" name="pob" required>
    </div>

    <div>
        <label>Nationality</label>
        <input type="text" name="nationality" required>
    </div>

    <div>
        <label>Phone Number</label>
        <input type="tel" id="phone" name="phone" required>
    </div>

</div>

    <label>Email Address</label>
    <input type="email" id="email" name="email" required>

    <label>Occupation (የስራ ሁኔታ)</label>
    <select name="occupation">
        <option value="">Select</option>
        <option>Student</option>
        <option>Employed</option>
        <option>Unemployed</option>
        <option>Retired</option>
    </select>

    <label>Emergency Contact / የወላጅ/ተጠሪ (Phone)</label>
    <input type="tel" id="emergency_phone" name="emergency_phone">

    <label>Upload Photo</label>
    <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.pdf,image/*">
    <p class="file-hint">Accepted formats: JPG, PNG or PDF (Max 2MB)</p>

    <div class="preview-container">
        <img id="photo-preview" class="preview-image" hidden alt="Photo preview">
    </div>

    <div style="margin-top:18px;">
        <label><input type="checkbox" name="terms" value="1" required> I declare that all information provided is true and accurate. / እኔ ማረጋገጫ</label>
    </div>

    <div class="button-group">
        <input type="submit" id="submit-button" name="register" value="Submit Application">
        <div id="form-spinner" class="spinner" hidden>Processing…</div>
    </div>

<p style="margin-top:18px;">
Already have account? <a href="login.php">Login</a>
</p>

</form>

</section>

</body>
</html>
