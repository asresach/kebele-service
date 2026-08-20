<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'database/connection.php';
// Centralized workflow helpers
include_once __DIR__ . '/includes/workflow_helpers.php';

$search_result = null;
$error_message = '';
$search_input = '';

function sanitizeTrackInput($value) {
    $value = trim((string)$value);
    $value = preg_replace('/\s+/', '', $value);
    if (strpos($value, '+') === 0) {
        $value = substr($value, 1);
    }
    return $value;
}

function normalizePhoneForSearch($value) {
    $value = trim((string)$value);
    $digitOnly = preg_replace('/[^0-9]/', '', $value);
    if ($digitOnly === '') {
        return '';
    }
    if (preg_match('/^(\+?251|251)[0-9]{9}$/', $value) || preg_match('/^[0-9]{9,13}$/', $digitOnly)) {
        if (strpos($digitOnly, '251') === 0 && strlen($digitOnly) === 12) {
            return '0' . substr($digitOnly, 3);
        }
        return $digitOnly;
    }
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $search_input = sanitizeTrackInput($_POST['search_input'] ?? '');
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search_input = sanitizeTrackInput($_GET['search_input'] ?? $_GET['phone'] ?? $_GET['app'] ?? $_GET['tracking_id'] ?? $_GET['id'] ?? '');
}

if ($search_input !== '') {
    $search_value_for_db = $search_input;
    $phone_search_value = normalizePhoneForSearch($search_input);
    $is_numeric_input = ctype_digit($search_input);
    $numeric_id = $is_numeric_input ? (int)$search_input : 0;
    $numeric_id_for_db = (string)$numeric_id;

    // 1. New ID Applications ፍለጋ (ከ id_applications ሠንጠረዥ)
    if ($is_numeric_input) {
        $stmt = $conn->prepare("SELECT *, 'New ID Application' AS service_type FROM id_applications WHERE phone = ? OR application_number = ? OR id = ? ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("ssi", $phone_search_value, $search_value_for_db, $numeric_id);
            $stmt->execute();
            $res_app = $stmt->get_result();
        }
    } else {
        $stmt = $conn->prepare("SELECT *, 'New ID Application' AS service_type FROM id_applications WHERE phone = ? OR application_number = ? ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("ss", $phone_search_value, $search_value_for_db);
            $stmt->execute();
            $res_app = $stmt->get_result();
        }
    }

    if (isset($res_app) && $res_app && $res_app->num_rows > 0) {
        $search_result = $res_app->fetch_assoc();
    } else {
        // 2. ID Renewals ፍለጋ (tracking_id ተወግዷል ምክንያቱም በሠንጠረዡ ውስጥ የለም)
        if ($is_numeric_input) {
            $stmt_r = $conn->prepare("SELECT *, 'ID Renewal' AS service_type FROM id_renewals WHERE phone = ? OR id_number = ? OR id = ? ORDER BY id DESC LIMIT 1");
            if ($stmt_r) {
                $stmt_r->bind_param("ssi", $search_value_for_db, $search_value_for_db, $numeric_id);
                $stmt_r->execute();
                $res_renewal = $stmt_r->get_result();
            }
        } else {
            $stmt_r = $conn->prepare("SELECT *, 'ID Renewal' AS service_type FROM id_renewals WHERE phone = ? OR id_number = ? ORDER BY id DESC LIMIT 1");
            if ($stmt_r) {
                $stmt_r->bind_param("ss", $search_value_for_db, $search_value_for_db);
                $stmt_r->execute();
                $res_renewal = $stmt_r->get_result();
            }
        }

        if (isset($res_renewal) && $res_renewal && $res_renewal->num_rows > 0) {
            $search_result = $res_renewal->fetch_assoc();
        } else {
            // 3. Vital Events ፍለጋ (ከ vital_events ሠንጠረዥ)
            if ($is_numeric_input) {
                $stmt_v = $conn->prepare("SELECT *, CONCAT(event_type, ' Registration') AS service_type FROM vital_events WHERE phone = ? OR application_number = ? OR tracking_id = ? OR id = ? ORDER BY id DESC LIMIT 1");
                if ($stmt_v) {
                    $stmt_v->bind_param("ssss", $search_value_for_db, $search_value_for_db, $search_value_for_db, $numeric_id_for_db);
                    $stmt_v->execute();
                    $res_vital = $stmt_v->get_result();
                }
            } else {
                $stmt_v = $conn->prepare("SELECT *, CONCAT(event_type, ' Registration') AS service_type FROM vital_events WHERE phone = ? OR application_number = ? OR tracking_id = ? ORDER BY id DESC LIMIT 1");
                if ($stmt_v) {
                    $stmt_v->bind_param("sss", $search_value_for_db, $search_value_for_db, $search_value_for_db);
                    $stmt_v->execute();
                    $res_vital = $stmt_v->get_result();
                }
            }

            if (isset($res_vital) && $res_vital && $res_vital->num_rows > 0) {
                $search_result = $res_vital->fetch_assoc();
            } else {
                $error_message = "No Application Found / ምንም አይነት ማመልከቻ አልተገኘም";
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error_message = "Please enter a Phone Number or Tracking ID / እባክዎን ስልክ ቁጥር ወይም መለያ ቁጥር ያስገቡ";
}



$displayName = '';
$displayStatus = 'Pending';
$displayServiceType = 'Application';
$paymentLink = '';
$showPaymentAction = false;
$notificationMessage = '';
$statusBadgeClass = 'pending';
$statusBadgeLabel = 'Pending / በሂደት ላይ';
$statusMessage = 'Your application is still being processed.';
$nextStep = 'Waiting for Officer review / በባለሙያ ማጣሪያ ላይ ይገኛል።';
$activeStep = 2;
$timelineSteps = [
    ['title' => 'Submitted', 'desc' => 'Your request was received', 'state' => 'done'],
    ['title' => 'Under Review', 'desc' => 'The application is being checked', 'state' => 'pending'],
    ['title' => 'Finance Payment', 'desc' => 'Payment must be completed', 'state' => 'pending'],
    ['title' => 'Approved & Ready', 'desc' => 'The document is ready to collect', 'state' => 'pending']
];

if ($search_result) {
    if (isset($search_result['event_type'])) {
        $eventTypeLower = strtolower($search_result['event_type']);
        if (strpos($eventTypeLower, 'marriage') !== false) {
            $displayName = trim(($search_result['husband_name'] ?? '') . ' & ' . ($search_result['wife_name'] ?? ''));
        } else {
            $displayName = trim(($search_result['person_name'] ?? '') . ' (' . ($search_result['user_name'] ?? '') . ')');
        }
    } else {
        $firstName = $search_result['firstname'] ?? ($search_result['first_name'] ?? ($search_result['full_name'] ?? ''));
        $middleName = $search_result['middlename'] ?? ($search_result['middle_name'] ?? '');
        $lastName = $search_result['lastname'] ?? ($search_result['last_name'] ?? '');
        $displayName = trim($firstName . ' ' . $middleName . ' ' . $lastName);
    }

    $displayStatus = !empty($search_result['status']) ? $search_result['status'] : 'Pending';
    $displayServiceType = $search_result['service_type'] ?? 'Application';
    $notificationMessage = trim((string)($search_result['notification_msg'] ?? ''));

    $normalizedStatus = strtolower(trim((string)$displayStatus));
    $paymentStatus = strtolower(trim((string)($search_result['payment_status'] ?? 'Unpaid')));
    $applicationStatus = strtolower(trim((string)($search_result['status'] ?? 'Pending')));

    if (hasApprovedWorkflowStatus($displayStatus) && hasPaidWorkflowStatus($search_result['payment_status'] ?? '')) {
        $statusBadgeClass = 'approved';
        $statusBadgeLabel = 'Approved & Paid / ክፍያ ተጠናቋል';
        $statusMessage = 'Your document is ready for collection.';
        $nextStep = 'Your document is ready for collection / ሰነድዎ ለመውሰድ ዝግጁ ነው።';
        $activeStep = 4;
        $timelineSteps = [
            ['title' => 'Submitted', 'desc' => 'Request received', 'state' => 'done'],
            ['title' => 'Under Review', 'desc' => 'Application checked', 'state' => 'done'],
            ['title' => 'Finance Payment', 'desc' => 'Payment completed', 'state' => 'done'],
            ['title' => 'Approved & Ready', 'desc' => 'Document ready for collection', 'state' => 'done']
        ];
    } elseif (hasApprovedWorkflowStatus($displayStatus) || in_array($applicationStatus, ['approved', 'approved by officer', 'approved - pending payment', 'approved - unpaid', 'pending payment'], true)) {
        $statusBadgeClass = 'approved';
        $statusBadgeLabel = 'Approved by Officer / በባለሙያ ጸድቋል';
        $statusMessage = 'Your application has been approved by the officer.';
        $nextStep = 'Please proceed to Finance for payment / እባክዎ ለክፍያ ወደ ፋይናንስ ይሂዱ።';
        $activeStep = 3;
        $timelineSteps = [
            ['title' => 'Submitted', 'desc' => 'Request received', 'state' => 'done'],
            ['title' => 'Under Review', 'desc' => 'Application checked', 'state' => 'done'],
            ['title' => 'Finance Payment', 'desc' => 'Payment is the next step', 'state' => 'active'],
            ['title' => 'Approved & Ready', 'desc' => 'Waiting for payment completion', 'state' => 'pending']
        ];
    } elseif (in_array($normalizedStatus, ['rejected', 'needs correction', 'correction needed', 'returned'], true)) {
        $statusBadgeClass = 'rejected';
        $statusBadgeLabel = 'Needs Correction / እርማት ይፈልጋል';
        $statusMessage = 'Please review the issue and resubmit the required information.';
        $nextStep = 'Please correct the issue and resubmit / እባክዎ ችግሩን ያስተካክሉ እና እንደገና ያስገቡ።';
        $activeStep = 2;
        $timelineSteps = [
            ['title' => 'Submitted', 'desc' => 'Request received', 'state' => 'done'],
            ['title' => 'Under Review', 'desc' => 'Application checked', 'state' => 'error'],
            ['title' => 'Finance Payment', 'desc' => 'Approval pending', 'state' => 'pending'],
            ['title' => 'Approved & Ready', 'desc' => 'Pending correction', 'state' => 'pending']
        ];
    } elseif (in_array($normalizedStatus, ['in progress', 'processing', 'under review', 'review'], true) || in_array($applicationStatus, ['pending', 'in review', 'under review', 'processing'], true)) {
        $statusBadgeClass = 'review';
        $statusBadgeLabel = 'Under Review / እየተጣራ ነው';
        $statusMessage = 'Your application is being reviewed.';
        $nextStep = 'Waiting for Officer review / በባለሙያ ማጣሪያ ላይ ይገኛል።';
        $activeStep = 2;
        $timelineSteps = [
            ['title' => 'Submitted', 'desc' => 'Request received', 'state' => 'done'],
            ['title' => 'Under Review', 'desc' => 'Application is being checked', 'state' => 'active'],
            ['title' => 'Finance Payment', 'desc' => 'Approval pending', 'state' => 'pending'],
            ['title' => 'Approved & Ready', 'desc' => 'Pending final clearance', 'state' => 'pending']
        ];
    } else {
        $statusBadgeClass = 'pending';
        $statusBadgeLabel = 'Pending / በሂደት ላይ';
        $statusMessage = 'Your application is still being processed.';
        $nextStep = 'Waiting for Officer review / በባለሙያ ማጣሪያ ላይ ይገኛል።';
        $activeStep = 2;
    }

    $serviceText = strtolower((string)($displayServiceType));
    $isVitalRecord = isset($search_result['event_type']);
    $isIdApplication = strpos($serviceText, 'new id') !== false || strpos($serviceText, 'application') !== false;
    $isIdRenewal = strpos($serviceText, 'renewal') !== false;

    // The workflow gate requires both approval and payment before the document becomes available.
    $approval_is_ready = hasApprovedWorkflowStatus($displayStatus);
    $payment_is_paid = hasPaidWorkflowStatus($search_result['payment_status'] ?? '');
    $showPaymentAction = ($isVitalRecord || $isIdApplication || $isIdRenewal) && !($approval_is_ready && $payment_is_paid);
    if ($showPaymentAction) {
        if ($isVitalRecord) {
            $paymentLink = 'pay_vital.php?id=' . (int)($search_result['id'] ?? 0);
        } elseif ($isIdRenewal) {
            $paymentLink = 'process_payment.php?renewal_id=' . (int)($search_result['id'] ?? 0);
        } else {
            $paymentLink = 'pay.php?id=' . (int)($search_result['id'] ?? 0);
        }
    }

    $showReceiptAction = $payment_is_paid;
    $receiptLink = 'generate_receipt.php?app_id=' . (int)($search_result['id'] ?? 0);

    $documentLink = 'generate_id_card.php?id=' . (int)($search_result['id'] ?? 0);
    if ($isVitalRecord) {
        $documentLink = 'generate_vital_certificate.php?id=' . (int)($search_result['id'] ?? 0);
    }

    $displayAppId = $search_result['application_number'] ?? $search_result['tracking_id'] ?? $search_result['id_number'] ?? $search_result['application_no'] ?? $search_result['id'] ?? 'N/A';
    $displayFeeAmount = isset($search_result['fee_amount']) && trim((string)$search_result['fee_amount']) !== '' ? number_format((float)$search_result['fee_amount'], 2) . ' ETB' : 'Not specified';
    $approvedStatuses = ['approved', 'ready for collection', 'completed', 'collected', 'payment verified', 'verified'];
    
    $downloadLink = 'download_document.php?app_id=' . (int)($search_result['id'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Application Status - E-Kebele</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <div class="logo">
        <h2>E-Kebele Portal / ኢ-ከብሌ ፖርታል</h2>
    </div>
    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="apply.php">Apply ID</a></li>
            <li><a href="renew.php">Renew ID</a></li>
            <li><a href="vital_events.php">Vital Events</a></li>
            <li><a href="track.php">Track</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<section class="form-section">
    <div class="track-shell">
        <h2 class="page-title">Track Application Status / የማመልከቻ ሁኔታ መከታተል</h2>
        <p class="page-intro">Enter your phone number or application ID to view your status. / የስልክ ቁጥርዎን ወይም የማመልከቻ ቁጥርዎን በመጻፍ ሁኔታዎን ይመልከቱ።</p>

        <form action="track.php" method="POST" class="track-form">
            <div class="field-group">
                <label for="search_input">Application Number, Phone Number or ID / የማመልከቻ ቁጥር፣ ስልክ ወይም መለያ ቁጥር</label>
                <input id="search_input" type="text" name="search_input" placeholder="Application Number, Phone Number or ID / የማመልከቻ ቁጥር፣ ስልክ ወይም መለያ ቁጥር" value="<?php echo htmlspecialchars($search_input, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>
            <button type="submit" name="search" class="btn btn-submit search-btn">Search / ፈልግ</button>
        </form>

        <?php if (!empty($error_message)): ?>
            <div class="error-message" role="alert">
                <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <div class="help-tip">
                <strong>Helpful Tip / ጠቃሚ ምክር:</strong>
                <p>Please double-check the number you entered and make sure it matches your phone number or application ID.</p>
                <a href="feedback.php" class="support-link">Contact Support / ድጋፍ ይጠይቁ</a>
            </div>
        <?php endif; ?>

        <?php if ($search_result): ?>
            <div class="status-tracker" style="margin-top: 24px;">
                <?php foreach ($timelineSteps as $index => $step): ?>
                    <?php $stepNumber = $index + 1; ?>
                    <?php $stepState = ($activeStep > $stepNumber) ? 'completed' : (($activeStep === $stepNumber) ? 'active' : ''); ?>
                    <div class="step <?php echo htmlspecialchars($stepState, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="step-icon"><?php echo ($activeStep > $stepNumber) ? '✓' : $stepNumber; ?></div>
                        <div class="step-text"><?php echo htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="result-card">
                <h3>Result Details / የፍለጋ ውጤት</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Service Type / አገልግሎት አይነት</label>
                        <span><?php echo htmlspecialchars($displayServiceType); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Applicant/Person Name / ስም</label>
                        <span><?php echo htmlspecialchars($displayName !== '' ? $displayName : 'Not provided'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Application / Tracking ID / የማመልከቻ ቁጥር</label>
                        <span><?php echo htmlspecialchars($displayAppId); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Phone / ስልክ</label>
                        <span><?php echo htmlspecialchars($search_result['phone'] ?? 'Not provided'); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Application Status / የማመልከቻ ሁኔታ</label>
                        <div><span class="status-badge <?php echo htmlspecialchars($statusBadgeClass, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusBadgeLabel, ENT_QUOTES, 'UTF-8'); ?></span></div>
                    </div>
                    <div class="info-item">
                        <label>Next Step / ቀጣይ እርምጃ</label>
                        <span><?php echo htmlspecialchars($nextStep, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>

                <?php
                    $app_status = isset($search_result['status']) ? trim((string)$search_result['status']) : '';
                    $pay_status = isset($search_result['payment_status']) ? trim((string)$search_result['payment_status']) : '';

                    // Business rule: the document may be downloaded only after the officer has approved
                    // the record and the finance officer has marked the payment as paid.
                    $is_document_ready = hasApprovedWorkflowStatus($app_status) && hasPaidWorkflowStatus($pay_status);

                    if ($is_document_ready) {
                ?>
                    <div style="margin-top: 25px; text-align: center; background: #e8f8f5; padding: 20px; border-radius: 8px; border: 1px solid #a3e4d7;">
                        <h4 style="color: #16a085; margin-top: 0; margin-bottom: 12px;">Congratulations! Your document is ready. / እንኳን ደስ አሎት! ሰነድዎ ዝግጁ ነው።</h4>
                        <p style="font-size: 14px; color: #555; margin-bottom: 18px;">የታችኛውን ቁልፍ በመጫን ህጋዊ ሰነድዎን (PDF) ማውረድ ይችላሉ።</p>
                        <a href="<?php echo htmlspecialchars($downloadLink ?? 'download_document.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" style="display: inline-block; background-color: #27ae60; color: white; padding: 12px 25px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 16px; transition: background-color 0.3s;">
                            📥 Download Document / ሰነድ አውርድ (PDF)
                        </a>
                    </div>
                <?php } else { ?>
                    <div style="margin-top: 25px; text-align: center; background: #fdf2e9; padding: 15px; border-radius: 8px; border: 1px solid #f39c12;">
                        <p style="color: #d35400; font-weight: bold; margin: 0; font-size: 15px;">
                            ⚠️ This document is not available for download yet. / ይህ ሰነድ እስካሁን ለማውረድ ዝግጁ አይደለም።
                        </p>
                    </div>
                <?php } ?>
            </div>
        <?php endif; ?>
    </div>
</section>

</body>
</html>