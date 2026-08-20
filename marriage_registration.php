<?php
session_start();

if (!isset($_SESSION['user_id']) && !isset($_SESSION['user'])) {
    header('Location: login.php');
    exit();
}

include 'database/connection.php';

$message = '';
$submitted = false;
$husband_name = '';
$husband_id = '';
$husband_phone = '';
$husband_dob = '';
$wife_name = '';
$wife_id = '';
$wife_phone = '';
$wife_dob = '';
$marriage_type = '';
$marriage_date = '';
$place = '';
$kebele_woreda = '';
$husband_witness = '';
$husband_witness_phone = '';
$wife_witness = '';
$wife_witness_phone = '';
$phone = $_SESSION['phone'] ?? '';
$tracking_id = '';
$application_number = '';

if (isset($_GET['success'])) {
    $submitted = true;
    $tracking_id = trim((string)($_GET['tracking_id'] ?? ''));
    $application_number = trim((string)($_GET['application_number'] ?? ''));
}

if (isset($_GET['notice']) && $_GET['notice'] === 'duplicate') {
    $message = 'An active marriage registration with the same contact details already exists. Please use the tracking ID below or contact the office.';
    $tracking_id = trim((string)($_GET['tracking_id'] ?? ''));
}

if (isset($_GET['notice']) && $_GET['notice'] === 'validation') {
    $message = trim((string)($_GET['message'] ?? 'The marriage registration data is invalid. Please review the form and try again.'));
}

if (isset($_GET['notice']) && $_GET['notice'] === 'error') {
    $message = 'The marriage registration could not be completed. Please try again.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Marriage Registration - E-Kebele</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body class="marriage-page">

<header class="site-header">
<h2>E-Kebele Service Portal</h2>
<nav>
    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="vital_events.php">Vital Events</a></li>
        <li><a href="track.php">Track</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>
</header>

<section class="marriage-shell">
    <div class="marriage-card">
    <h2 class="marriage-title">Marriage Registration</h2>
    <p class="marriage-subtitle">Complete the form below to submit your marriage registration request.</p>

    <?php if ($submitted): ?>
        <div class="marriage-success">
            <h2 class="text-success">✔ Marriage Registration Submitted Successfully!</h2>
            <p>የጋብቻ ምዝገባ ማመልከቻዎ በጥሩ ሁኔታ ደርሷል!</p>

            <div class="marriage-alert marriage-alert-info">
                <strong>Your Tracking ID:</strong> <?php echo htmlspecialchars($tracking_id, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php if ($application_number !== ''): ?>
                <div class="marriage-alert marriage-alert-info" style="margin-top:10px;">
                    <strong>Application Number:</strong> <?php echo htmlspecialchars($application_number, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="marriage-actions">
                <a href="index.php" class="btn btn-primary">Back to Home</a>
                <a href="track.php?app=<?php echo urlencode($tracking_id); ?>" class="btn btn-secondary">Track Status</a>
            </div>
        </div>
    <?php else: ?>
        <?php if (!empty($message)): ?>
            <div class="marriage-alert marriage-alert-danger"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <form action="process_marriage.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            <div class="marriage-section">
                <h3 class="marriage-section-title">Husband's Information / የባል መረጃ</h3>
                <div class="marriage-grid">
                    <div class="marriage-field">
                        <label>Husband's Name (የባል ስም)</label>
                        <input type="text" class="marriage-input" name="husband_name" value="<?php echo htmlspecialchars($husband_name, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="marriage-field">
                        <label>Husband ID No. (የባል መታወቂያ ቁጥር)</label>
                        <input type="text" class="marriage-input" name="husband_id" value="<?php echo htmlspecialchars($husband_id, ENT_QUOTES, 'UTF-8'); ?>" placeholder="APP20260000" required>
                    </div>
                    <div class="marriage-field">
                        <label>Husband's Date of Birth (የባል የትውልድ ቀን)</label>
                        <input type="date" class="marriage-input" name="husband_dob" value="<?php echo htmlspecialchars($husband_dob, ENT_QUOTES, 'UTF-8'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="marriage-field">
                        <label>Husband's Phone (የባል ስልክ ቁጥር)</label>
                        <input type="tel" class="marriage-input" name="husband_phone" value="<?php echo htmlspecialchars($husband_phone, ENT_QUOTES, 'UTF-8'); ?>" pattern="^(09|07)[0-9]{8}$" maxlength="10" placeholder="0911223344" required>
                    </div>
                    <div class="marriage-field full-width">
                        <label>Husband's Photo</label>
                        <input type="file" class="marriage-file" name="husband_photo" accept="image/*" required>
                    </div>
                </div>
            </div>

            <div class="marriage-section">
                <h3 class="marriage-section-title">Wife's Information / የሚስት መረጃ</h3>
                <div class="marriage-grid">
                    <div class="marriage-field">
                        <label>Wife's Name (የሚስት ስም)</label>
                        <input type="text" class="marriage-input" name="wife_name" value="<?php echo htmlspecialchars($wife_name, ENT_QUOTES, 'UTF-8'); ?>" required>
                    </div>
                    <div class="marriage-field">
                        <label>Wife ID No. (የሚስት መታወቂያ ቁጥር)</label>
                        <input type="text" class="marriage-input" name="wife_id" value="<?php echo htmlspecialchars($wife_id, ENT_QUOTES, 'UTF-8'); ?>" placeholder="APP20260000" required>
                    </div>
                    <div class="marriage-field">
                        <label>Wife's Date of Birth (የሚስት የትውልድ ቀን)</label>
                        <input type="date" class="marriage-input" name="wife_dob" value="<?php echo htmlspecialchars($wife_dob, ENT_QUOTES, 'UTF-8'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="marriage-field">
                        <label>Wife's Phone (የሚስት ስልክ ቁጥር)</label>
                        <input type="tel" class="marriage-input" name="wife_phone" value="<?php echo htmlspecialchars($wife_phone, ENT_QUOTES, 'UTF-8'); ?>" pattern="^(09|07)[0-9]{8}$" maxlength="10" placeholder="0911223344" required>
                    </div>
                    <div class="marriage-field full-width">
                        <label>Wife's Photo</label>
                        <input type="file" class="marriage-file" name="wife_photo" accept="image/*" required>
                    </div>
                </div>
            </div>

            <div class="marriage-section">
                <h3 class="marriage-section-title">Marriage Details & Witnesses / የጋብቻ ዝርዝር እና ምስክሮች</h3>
                <div class="marriage-grid">
                    <div class="marriage-field">
                        <label>Marriage Type (የጋብቻ ዓይነት)</label>
                        <select class="marriage-input" name="marriage_type" required>
                            <option value="">-- Select --</option>
                            <option value="Civil" <?php echo $marriage_type === 'Civil' ? 'selected' : ''; ?>>Civil (ፍትሐብሔር / በሕግ)</option>
                            <option value="Religious" <?php echo $marriage_type === 'Religious' ? 'selected' : ''; ?>>Religious (ሃይማኖታዊ)</option>
                            <option value="Customary" <?php echo $marriage_type === 'Customary' ? 'selected' : ''; ?>>Customary (ባህላዊ)</option>
                        </select>
                    </div>
                    <div class="marriage-field">
                        <label>Marriage Date (የጋብቻ ቀን)</label>
                        <input type="date" class="marriage-input" name="marriage_date" value="<?php echo htmlspecialchars($marriage_date, ENT_QUOTES, 'UTF-8'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="marriage-field full-width">
                        <label>Place of Marriage / Kebele (የጋብቻ ቦታ / ቀበሌ)</label>
                        <input type="text" class="marriage-input" name="place_kebele" value="<?php echo htmlspecialchars($kebele_woreda ?: $place, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Kebele / Woreda" required>
                    </div>
                    <div class="marriage-field full-width">
                        <label>Marriage Photo / Certificate (የጋብቻ ፎቶ / ማረጋገጫ)</label>
                        <input type="file" class="marriage-file" name="marriage_certificate" accept="image/*,.pdf" required>
                    </div>

                    <div class="marriage-field">
                        <label>1st Witness Full Name (የመጀመሪያው ምስክር ስም)</label>
                        <input type="text" class="marriage-input" name="witness1_name" required>
                    </div>
                    <div class="marriage-field">
                        <label>1st Witness Phone (የመጀመሪያው ምስክር ስልክ)</label>
                        <input type="tel" class="marriage-input" name="witness1_phone" pattern="^(09|07)[0-9]{8}$" maxlength="10" placeholder="0911223344" required>
                    </div>
                    <div class="marriage-field">
                        <label>1st Witness ID No. (የመጀመሪያው ምስክር መታወቂያ)</label>
                        <input type="text" class="marriage-input" name="witness1_id" required>
                    </div>

                    <div class="marriage-field">
                        <label>2nd Witness Full Name (ሁለተኛው ምስክር ስም)</label>
                        <input type="text" class="marriage-input" name="witness2_name" required>
                    </div>
                    <div class="marriage-field">
                        <label>2nd Witness Phone (ሁለተኛው ምስክር ስልክ)</label>
                        <input type="tel" class="marriage-input" name="witness2_phone" pattern="^(09|07)[0-9]{8}$" maxlength="10" placeholder="0911223344" required>
                    </div>
                    <div class="marriage-field">
                        <label>2nd Witness ID No. (ሁለተኛው ምስክር መታወቂያ)</label>
                        <input type="text" class="marriage-input" name="witness2_id" required>
                    </div>

                    <div class="marriage-field">
                        <label>3rd Witness Full Name (ሶስተኛው ምስክር ስም)</label>
                        <input type="text" class="marriage-input" name="witness3_name" required>
                    </div>
                    <div class="marriage-field">
                        <label>3rd Witness Phone (ሶስተኛው ምስክር ስልክ)</label>
                        <input type="tel" class="marriage-input" name="witness3_phone" pattern="^(09|07)[0-9]{8}$" maxlength="10" placeholder="0911223344" required>
                    </div>
                    <div class="marriage-field">
                        <label>3rd Witness ID No. (ሶስተኛው ምስክር መታወቂያ)</label>
                        <input type="text" class="marriage-input" name="witness3_id" required>
                    </div>
                </div>
            </div>

            <input type="submit" class="marriage-submit" name="submit" value="Submit Registration">
        </form>
    <?php endif; ?>

    <?php if (!$submitted): ?>
        <p class="marriage-back-link"><a href="vital_events.php">← Back to Vital Events</a></p>
    <?php endif; ?>
    </div>
</section>

</body>
</html>