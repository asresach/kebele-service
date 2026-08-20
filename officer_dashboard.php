<?php
session_start();
require_once __DIR__ . '/rbac.php';

// Verifier ተወግዶ ለ Kebele Officer ብቻ የተሰጠ የደህንነት መቆጣጠሪያ
if (!has_role(['officer', 'kebele_officer', 'registrar'])) {
    header('Location: login.php');
    exit();
}

if (file_exists(__DIR__ . '/database/connection.php')) {
    require_once __DIR__ . '/database/connection.php';
} else {
    header('Location: login.php');
    exit();
}

// Backfill legacy birth records that stored date and place in birth-specific columns.
@$conn->query("UPDATE vital_events
        SET event_date = COALESCE(NULLIF(event_date, ''), dob),
                place = COALESCE(NULLIF(place, ''), place_of_birth)
        WHERE LOWER(TRIM(event_type)) = 'birth'
            AND (event_date IS NULL OR TRIM(event_date) = '' OR place IS NULL OR TRIM(place) = '')");

// 1. የአዲስ መታወቂያ ማመልከቻዎች (ከ ዕድሜ፣ ስልክ፣ ፎቶ እና Duplicate ቼክ ጋር)
$new_ids = $conn->query("
    SELECT *, 
           CONCAT(first_name, ' ', middle_name, ' ', last_name) AS full_name,
           TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) AS calculated_age
    FROM id_applications 
    ORDER BY id DESC
");

// 2. የመታወቂያ እድሳት እና ምትክ ማመልከቻዎች
$renewals = $conn->query("SELECT * FROM id_renewals ORDER BY id DESC");

// 3. የወሳኝ ኩነቶች ማመልከቻዎች (የጋብቻ ሰነዶች፣ ምስክሮች እና ቦታን ጨምሮ)
$vital_events = $conn->query("SELECT * FROM vital_events ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Kebele | ቀበሌ ኦፊሰር ፖርታል</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background: linear-gradient(135deg, #0d6efd, #0a58ca); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); }
        .card-header { border-top-left-radius: 12px !important; border-top-right-radius: 12px !important; font-weight: 600; }
        .table thead { background-color: #e9ecef; }
        .badge { font-size: 0.85rem; padding: 0.5em 0.75em; border-radius: 6px; }
        .btn-sm { border-radius: 6px; }
        .applicant-img { width: 45px; height: 45px; object-fit: cover; border-radius: 50%; border: 2px solid #0d6efd; }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm px-4 py-3">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold fs-4" href="#"><i class="fa-solid fa-id-card me-2"></i>E-Kebele ፖርታል</a>
        <div class="d-flex align-items-center text-white">
            <span class="me-3 fs-6"><i class="fa-solid fa-user-shield me-1"></i> ሰላም፣ <strong><?php echo htmlspecialchars($_SESSION['user'] ?? ($_SESSION['name'] ?? 'Kebele Officer')); ?></strong></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm px-3 fw-bold"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="mb-4">
        <h2 class="fw-bold text-dark mb-1">የቀበሌ ኦፊሰር ዋና ዳሽቦርድ</h2>
        <p class="text-muted mb-0">የአመልካቾችን ዕድሜ፣ ስልክ ቁጥር እና ፎቶ ያጣሩ። ያልተሟሉ ጥያቄዎችን ተዘርዝሩ እና አጽድቁ።</p>
    </div>

    <!-- 1. አዲስ የመታወቂያ ማመልከቻዎች -->
    <div class="card mb-5">
        <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-address-card me-2"></i> 1. የአዲስ መታወቂያ ማመልከቻዎች</span>
            <span class="badge bg-light text-primary"><?php echo $new_ids ? $new_ids->num_rows : 0; ?> ጠቅላላ</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead>
                        <tr>
                            <th>መለያ</th>
                            <th>ፎቶ</th>
                            <th>ሙሉ ስም</th>
                            <th>ዕድሜ (≥18)</th>
                            <th>ስልክ ቁጥር</th>
                            <th>የመዝገብ ሁኔታ</th>
                            <th>ሁኔታ</th>
                            <th>ተግባራት</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($new_ids && $new_ids->num_rows > 0): ?>
                            <?php while($row = $new_ids->fetch_assoc()): ?>
                                <?php
                                    $status = $row['status'] ?? 'Pending';
                                    $paymentStatus = trim((string)($row['payment_status'] ?? 'Unpaid'));
                                    $canPrintNewApplication = in_array(strtolower($paymentStatus), ['paid', 'verified', 'payment verified'], true);
                                    $statusClass = 'bg-warning text-dark';
                                    if (in_array($status, ['Approved', 'Approved - Pending Payment', 'Payment Verified'], true)) {
                                        $statusClass = 'bg-success';
                                    } elseif ($status === 'Rejected') {
                                        $statusClass = 'bg-danger';
                                    }

                                    $fullName = trim((string)($row['full_name'] ?? ''));
                                    if ($fullName === '') {
                                        $fullName = trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['middle_name'] ?? '') . ' ' . (string)($row['last_name'] ?? ''));
                                    }

                                    // ⚠️ በደህንነት: ዕድሜ ስሌት - NULL ወይም 0000-00-00 ጊዜ ወደ 0 ይወጣል
                                    $dob = $row['date_of_birth'] ?? null;
                                    $age = 0;
                                    $isAgeValid = false;

                                    if (!empty($dob) && $dob !== '0000-00-00') {
                                        try {
                                            $dobDate = new DateTime($dob);
                                            $today = new DateTime('today');
                                            $age = $today->diff($dobDate)->y;
                                            $isAgeValid = ($age >= 18);
                                        } catch (Exception $e) {
                                            $age = 0;
                                            $isAgeValid = false;
                                        }
                                    }

                                    $phone = trim((string)($row['phone'] ?? ''));
                                    $isPhoneValid = (bool)preg_match('/^(09|07)\d{8}$/', $phone);
                                    $canApproveNewApplication = $isAgeValid && $isPhoneValid;
                                ?>
                                <tr>
                                    <td class="fw-bold">#<?php echo htmlspecialchars((string)($row['id'] ?? '')); ?></td>
                                    <td>
                                        <?php if (!empty($row['passport_photo'])): ?>
                                            <img src="<?php echo htmlspecialchars($row['passport_photo']); ?>" alt="Photo" class="applicant-img" title="ፎቶ">
                                        <?php else: ?>
                                            <span class="badge bg-secondary">ፎቶ የለም</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-start fw-semibold"><?php echo htmlspecialchars($fullName !== '' ? $fullName : 'N/A'); ?></td>
                                    <td>
                                        <?php if ($isAgeValid): ?>
                                            <span class="badge bg-success">✓ <?php echo $age; ?> ዓመት</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">✗ <?php echo $age; ?> ዓመት (&lt;18)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isPhoneValid): ?>
                                            <span class="text-success font-monospace fw-bold">✓ <?php echo htmlspecialchars($phone); ?></span>
                                        <?php else: ?>
                                            <span class="text-danger font-monospace fw-bold">✗ <?php echo htmlspecialchars($phone); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">አዲስ</span>
                                    </td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                    <td>
                                        <button type="button" class="btn btn-outline-primary btn-sm me-1" data-details-target="application-details-<?php echo (int)($row['id'] ?? 0); ?>" aria-expanded="false">
                                            <i class="fa-solid fa-eye me-1"></i>View Details
                                        </button>
                                        <?php if (in_array($status, ['Pending', 'Pending Approval'], true)): ?>
                                            <?php if ($canApproveNewApplication): ?>
                                                <a href="approve.php?type=new&id=<?php echo (int)($row['id'] ?? 0); ?>" class="btn btn-success btn-sm me-1" title="አጽድቅ"><i class="fa-solid fa-check me-1"></i>አጽድቅ</a>
                                            <?php else: ?>
                                                <button class="btn btn-secondary btn-sm me-1" disabled title="<?php echo !$isAgeValid ? 'ዕድሜ ከ18 በታች' : 'ስልክ ቁጥር ግልጽ ያልሆነ'; ?>"><i class="fa-solid fa-ban me-1"></i>አይፈቀድም</button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModalNew<?php echo (int)$row['id']; ?>" title="ውድቅ አድርግ"><i class="fa-solid fa-xmark me-1"></i>ውድቅ</button>
                                        <?php else: ?>
                                            <?php if ($canPrintNewApplication): ?>
                                                <a href="generate_id_card.php?id=<?php echo (int)($row['id'] ?? 0); ?>" class="btn btn-outline-primary btn-sm" title="መታወቂያ አትም"><i class="fa-solid fa-print me-1"></i>አትም</a>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark align-self-center">ክፍያ ይጠበቃል</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <tr id="application-details-<?php echo (int)($row['id'] ?? 0); ?>" class="application-details-row d-none">
                                    <td colspan="8" class="bg-light text-start p-4">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Personal Information</h6>
                                                <div><strong>Gender:</strong> <?php echo htmlspecialchars((string)($row['gender'] ?? 'N/A')); ?></div>
                                                <div><strong>Date of Birth:</strong> <?php echo htmlspecialchars((string)($row['date_of_birth'] ?? 'N/A')); ?></div>
                                                <div><strong>Place of Birth:</strong> <?php echo htmlspecialchars((string)($row['place_of_birth'] ?? 'N/A')); ?></div>
                                                <div><strong>Nationality:</strong> <?php echo htmlspecialchars((string)($row['nationality'] ?? 'N/A')); ?></div>
                                                <div><strong>Occupation:</strong> <?php echo htmlspecialchars((string)($row['occupation'] ?? 'N/A')); ?></div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Address</h6>
                                                <div><strong>Region:</strong> <?php echo htmlspecialchars((string)($row['region'] ?? 'N/A')); ?></div>
                                                <div><strong>Zone:</strong> <?php echo htmlspecialchars((string)($row['zone'] ?? 'N/A')); ?></div>
                                                <div><strong>Woreda:</strong> <?php echo htmlspecialchars((string)($row['woreda'] ?? 'N/A')); ?></div>
                                                <div><strong>Kebele:</strong> <?php echo htmlspecialchars((string)($row['kebele'] ?? 'N/A')); ?></div>
                                                <div><strong>Residence:</strong> <?php echo htmlspecialchars((string)($row['address'] ?? 'N/A')); ?></div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Emergency Contact</h6>
                                                <div><strong>Name:</strong> <?php echo htmlspecialchars((string)($row['emergency_contact_name'] ?? 'N/A')); ?></div>
                                                <div><strong>Phone:</strong> <?php echo htmlspecialchars((string)($row['emergency_contact_phone'] ?? 'N/A')); ?></div>
                                                <div><strong>Application Status:</strong> <?php echo htmlspecialchars((string)$status); ?></div>
                                                <div><strong>Payment Status:</strong> <?php echo htmlspecialchars($paymentStatus); ?></div>
                                                <h6 class="fw-bold text-primary mt-3">Documents</h6>
                                                <?php foreach ([
                                                    'passport_photo' => 'Passport Photo',
                                                    'birth_certificate' => 'Birth Certificate',
                                                    'emergency_birth_cert' => 'Emergency Contact Birth Certificate',
                                                    'residence_letter' => 'Residence Proof'
                                                ] as $documentField => $documentLabel): ?>
                                                    <?php $documentPath = trim((string)($row[$documentField] ?? '')); ?>
                                                    <?php if ($documentPath !== ''): ?>
                                                        <a href="<?php echo htmlspecialchars('/project/' . ltrim($documentPath, '/'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="d-block small">
                                                            <i class="fa-solid fa-paperclip me-1"></i><?php echo htmlspecialchars($documentLabel); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="d-block text-muted small"><?php echo htmlspecialchars($documentLabel); ?>: Not uploaded</span>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Reject Modal -->
                                <div class="modal fade" id="rejectModalNew<?php echo (int)$row['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content text-start">
                                            <form action="reject.php" method="POST">
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation me-2"></i>ውድቅ ማድረጊያ ምክንያት</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="type" value="new">
                                                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                                    <label class="form-label fw-bold">ውድቅ ማድረጊያ ምክንያት ያስገቡ፦</label>
                                                    <textarea name="reason" class="form-control" rows="3" required placeholder="ምሳሌ፦ ዕድሜ ያልተሟላ ነው..."></textarea>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">ሰርዝ</button>
                                                    <button type="submit" class="btn btn-danger btn-sm">አረጋግጥ</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="py-4 text-muted">ምንም አዲስ ማመልከቻ አልተገኘም።</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. የመታወቂያ እድሳት እና ምትክ -->
    <div class="card mb-5">
        <div class="card-header bg-secondary text-white py-3 d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-arrows-rotate me-2"></i> 2. የመታወቂያ እድሳት እና ምትክ ማመልከቻዎች</span>
            <span class="badge bg-light text-dark"><?php echo $renewals ? $renewals->num_rows : 0; ?> ጠቅላላ</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead>
                        <tr>
                            <th>መለያ</th>
                            <th>አመልካች</th>
                            <th>ነባር መታወቂያ</th>
                            <th>ምክንያት</th>
                            <th>ስልክ</th>
                            <th>ሁኔታ</th>
                            <th>ተግባራት</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($renewals && $renewals->num_rows > 0): ?>
                            <?php while($row = $renewals->fetch_assoc()): ?>
                                <?php
                                    $status = $row['status'] ?? 'Pending';
                                    $statusClass = 'bg-warning text-dark';
                                    if (in_array($status, ['Approved', 'Approved - Pending Payment', 'Payment Verified'], true)) {
                                        $statusClass = 'bg-success';
                                    } elseif ($status === 'Rejected') {
                                        $statusClass = 'bg-danger';
                                    }

                                    $renewalApplicantName = trim(implode(' ', array_filter([
                                        $row['firstname'] ?? '',
                                        $row['middlename'] ?? '',
                                        $row['lastname'] ?? ''
                                    ], static function ($value) {
                                        return trim((string)$value) !== '';
                                    })));
                                    if ($renewalApplicantName === '') {
                                        $renewalApplicantName = trim((string)($row['applicant_name'] ?? 'N/A'));
                                    }
                                    $renewalAddress = implode(' / ', array_filter([
                                        $row['region'] ?? '',
                                        $row['zone'] ?? '',
                                        $row['woreda'] ?? '',
                                        $row['kebele'] ?? ''
                                    ], static function ($value) {
                                        return trim((string)$value) !== '';
                                    }));
                                    if ($renewalAddress === '') {
                                        $renewalAddress = trim((string)($row['address'] ?? 'N/A'));
                                    }
                                    $renewalEmergencyName = trim((string)($row['emergency_name'] ?? 'N/A'));
                                    $renewalEmergencyPhone = trim((string)($row['emergency_phone'] ?? 'N/A'));
                                ?>
                                <tr>
                                    <td class="fw-bold">#<?php echo htmlspecialchars((string)($row['id'] ?? '')); ?></td>
                                    <td class="text-start fw-semibold"><?php echo htmlspecialchars($renewalApplicantName); ?></td>
                                    <td><code><?php echo htmlspecialchars((string)($row['id_number'] ?? 'N/A')); ?></code></td>
                                    <td><?php echo htmlspecialchars((string)($row['reason'] ?? 'N/A')); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['phone'] ?? 'N/A')); ?></td>
                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($status); ?></span></td>
                                    <td>
                                        <button type="button" class="btn btn-outline-primary btn-sm me-1" data-details-target="renewal-details-<?php echo (int)($row['id'] ?? 0); ?>" aria-expanded="false">
                                            <i class="fa-solid fa-eye me-1"></i>View Details
                                        </button>
                                        <?php if (in_array($status, ['Pending', 'Pending Approval'], true)): ?>
                                            <a href="approve.php?type=renew&id=<?php echo (int)($row['id'] ?? 0); ?>" class="btn btn-success btn-sm me-1"><i class="fa-solid fa-check"></i> አጽድቅ</a>
                                            <a href="reject.php?type=renew&id=<?php echo (int)($row['id'] ?? 0); ?>" class="btn btn-danger btn-sm"><i class="fa-solid fa-xmark"></i> ውድቅ</a>
                                        <?php else: ?>
                                            <span class="text-success fw-bold"><i class="fa-solid fa-circle-check"></i> የተጠናቀቀ</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr id="renewal-details-<?php echo (int)($row['id'] ?? 0); ?>" class="application-details-row d-none">
                                    <td colspan="7" class="bg-light text-start p-4">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Renewal Information</h6>
                                                <div><strong>Applicant:</strong> <?php echo htmlspecialchars($renewalApplicantName); ?></div>
                                                <div><strong>Old ID:</strong> <?php echo htmlspecialchars((string)($row['id_number'] ?? $row['old_id_number'] ?? 'N/A')); ?></div>
                                                <div><strong>Reason:</strong> <?php echo htmlspecialchars((string)($row['reason'] ?? 'N/A')); ?></div>
                                                <div><strong>Phone:</strong> <?php echo htmlspecialchars((string)($row['phone'] ?? 'N/A')); ?></div>
                                                <div><strong>Emergency:</strong> <?php echo htmlspecialchars($renewalEmergencyName . ' / ' . $renewalEmergencyPhone); ?></div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Address and Status</h6>
                                                <div><strong>Address:</strong> <?php echo htmlspecialchars($renewalAddress); ?></div>
                                                <div><strong>Status:</strong> <?php echo htmlspecialchars($status); ?></div>
                                                <div><strong>Payment:</strong> <?php echo htmlspecialchars((string)($row['payment_status'] ?? 'Unpaid')); ?></div>
                                                <div><strong>Fee:</strong> 100.00 ETB</div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Documents</h6>
                                                <?php foreach ([
                                                    'old_id_doc' => 'Old ID Document',
                                                    'photo_doc' => 'Photo',
                                                    'supporting_document' => 'Supporting Document'
                                                ] as $documentField => $documentLabel): ?>
                                                    <?php $documentPath = trim((string)($row[$documentField] ?? '')); ?>
                                                    <?php if ($documentPath !== ''): ?>
                                                        <a href="<?php echo htmlspecialchars('/project/' . ltrim($documentPath, '/'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="d-block small">
                                                            <i class="fa-solid fa-paperclip me-1"></i><?php echo htmlspecialchars($documentLabel); ?>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="py-4 text-muted">ምንም የእድሳት ጥያቄ አልተገኘም።</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. የወሳኝ ኩነቶች ማመልከቻዎች (Vital Events Applications) -->
    <div class="card mb-4">
        <div class="card-header bg-info text-white py-3 d-flex justify-content-between align-items-center">
            <span><i class="fa-solid fa-rings-wedding me-2"></i> 3. የወሳኝ ኩነቶች ማመልከቻዎች (Vital Events)</span>
            <span class="badge bg-light text-info fw-bold"><?php echo $vital_events ? $vital_events->num_rows : 0; ?> ጠቅላላ</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-center">
                            <th>መለያ</th>
                            <th>የኩነት ዓይነት (Event)</th>
                            <th>አመልካች ስም & ስልክ</th>
                            <th>ዝርዝር መረጃ (Specification)</th>
                            <th>ቀን እና ቦታ (Date & Location)</th>
                            <th>ሁኔታ (Status)</th>
                            <th>ተግባራት (Actions)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($vital_events && $vital_events->num_rows > 0): ?>
                            <?php while($row = $vital_events->fetch_assoc()): ?>
                                <?php
                                    $status = $row['status'] ?? 'Pending';

                                    // Status CSS Styling
                                    $statusBadge = 'bg-warning text-dark';
                                    if (strpos($status, 'Approved') !== false) {
                                        $statusBadge = 'bg-success text-white';
                                    } elseif ($status === 'Rejected') {
                                        $statusBadge = 'bg-danger text-white';
                                    }

                                    $eventType = strtolower((string)($row['event_type'] ?? ''));
                                    $applicantDisplayName = trim((string)($row['full_name'] ?? $row['applicant_name'] ?? $row['person_name'] ?? $row['name'] ?? $row['user_name'] ?? ''));
                                    if ($applicantDisplayName === '') {
                                        $applicantDisplayName = 'N/A';
                                    }
                                    $childDisplayName = trim((string)($row['person_name'] ?? $row['full_name'] ?? $row['applicant_name'] ?? ''));
                                    if ($childDisplayName === '') {
                                        $childDisplayName = 'N/A';
                                    }
                                ?>
                                <tr>
                                    <td class="fw-bold text-center">#<?php echo (int)$row['id']; ?></td>
                                    <td class="text-center">
                                        <?php 
                                            if ($eventType === 'birth' || strpos($eventType, 'ልደት') !== false) {
                                                echo '<span class="badge bg-info text-dark" title="Birth Registration"><i class="fa-solid fa-baby me-1"></i> ልደት</span>';
                                            } elseif ($eventType === 'marriage' || strpos($eventType, 'ጋብቻ') !== false) {
                                                echo '<span class="badge text-white" style="background-color: #e83e8c;" title="Marriage Registration"><i class="fa-solid fa-heart me-1"></i> ጋብቻ</span>';
                                            } elseif ($eventType === 'death' || strpos($eventType, 'ሞት') !== false) {
                                                echo '<span class="badge bg-dark" title="Death Registration"><i class="fa-solid fa-cross me-1"></i> ሞት</span>';
                                            } elseif ($eventType === 'divorce' || strpos($eventType, 'ፋቅድ') !== false) {
                                                echo '<span class="badge bg-secondary" title="Divorce Registration"><i class="fa-solid fa-gavel me-1\"></i> ፋቅድ</span>';
                                            } else {
                                                echo '<span class="badge bg-primary">' . htmlspecialchars($row['event_type'] ?? 'N/A') . '</span>';
                                            }
                                        ?>
                                    </td>
                                    <td class="text-start small">
                                        <div><strong><?php echo htmlspecialchars($applicantDisplayName); ?></strong></div>
                                        <div class="text-muted"><i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td class="text-start small">
                                        <?php 
                                            // Display specification based on event type
                                            if ($eventType === 'marriage' || strpos($eventType, 'ጋብቻ') !== false): 
                                        ?>
                                            <div><strong>ባል (Husband):</strong> <?php echo htmlspecialchars($row['husband_name'] ?? 'N/A'); ?></div>
                                            <div><strong>ሚስት (Wife):</strong> <?php echo htmlspecialchars($row['wife_name'] ?? 'N/A'); ?></div>
                                            <?php if ($eventType === 'marriage' || strpos($eventType, 'ጋብቻ') !== false): ?>
                                                <?php $marriageWitnesses = trim((string)($row['witnesses_details'] ?? implode(', ', array_filter([
                                                    $row['witness1_name'] ?? '',
                                                    $row['witness2_name'] ?? '',
                                                    $row['witness3_name'] ?? ''
                                                ])))); ?>
                                                <?php if ($marriageWitnesses !== ''): ?>
                                                    <div class="mt-1"><strong>ምስክሮች (Witnesses):</strong> <?php echo nl2br(htmlspecialchars($marriageWitnesses)); ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        <?php elseif ($eventType === 'birth' || strpos($eventType, 'ልደት') !== false): ?>
                                            <div><strong>ሕጻን ስም (Child Name):</strong> <?php echo htmlspecialchars($childDisplayName); ?></div>
                                            <div><strong>ወላጅ (Parent):</strong> <?php echo htmlspecialchars($applicantDisplayName); ?></div>
                                        <?php else: ?>
                                            <div><strong>ሰበብ (Event):</strong> <?php echo htmlspecialchars($row['specification'] ?? 'Standard Document'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted text-center small">
                                        <?php $displayEventDate = trim((string)($row['event_date'] ?? $row['dob'] ?? '')); ?>
                                        <?php if ($displayEventDate === '' && !empty($row['created_at'])): ?>
                                            <?php $displayEventDate = date('Y-m-d', strtotime((string)$row['created_at'])); ?>
                                        <?php endif; ?>
                                        <div><i class="fa-regular fa-calendar me-1"></i><?php echo htmlspecialchars($displayEventDate !== '' ? $displayEventDate : 'N/A'); ?></div>
                                        <?php $displayEventLocation = trim((string)($row['event_location'] ?? $row['place'] ?? $row['place_of_birth'] ?? $row['kebele_woreda'] ?? '')); ?>
                                        <?php if ($displayEventLocation !== ''): ?>
                                            <div class="text-nowrap"><i class="fa-solid fa-location-dot me-1"></i><em><?php echo htmlspecialchars($displayEventLocation); ?></em></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?php echo $statusBadge; ?>"><?php echo htmlspecialchars($status); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-details-target="vital-details-<?php echo (int)$row['id']; ?>" aria-expanded="false">
                                                <i class="fa-solid fa-eye me-1"></i>View Details
                                            </button>

                                            <?php if (in_array($status, ['Pending', 'Pending Approval'], true)): ?>
                                                <a href="approve.php?type=vital&id=<?php echo (int)$row['id']; ?>" class="btn btn-success btn-sm" title="አጽድቅ (Approve)">
                                                    <i class="fa-solid fa-check me-1"></i>Approve
                                                </a>
                                                <a href="reject.php?type=vital&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" title="ውድቅ (Reject)">
                                                    <i class="fa-solid fa-xmark me-1"></i>Reject
                                                </a>
                                            <?php elseif (strpos($status, 'Payment Verified') !== false): ?>
                                                <a href="complete.php?type=vital&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm" title="Complete and issue certificate">
                                                    <i class="fa-solid fa-flag-checkered me-1"></i>Complete
                                                </a>
                                                <a href="generate_vital_certificate.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-success btn-sm" title="Issue certificate">
                                                    <i class="fa-solid fa-print me-1"></i>Issue
                                                </a>
                                            <?php else: ?>
                                                <a href="generate_vital_certificate.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-outline-primary btn-sm" title="Certificate Print">
                                                    <i class="fa-solid fa-certificate me-1"></i>Certificate
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <tr id="vital-details-<?php echo (int)$row['id']; ?>" class="application-details-row d-none">
                                    <td colspan="7" class="bg-light text-start p-4">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Event Information</h6>
                                                <div><strong>Event Type:</strong> <?php echo htmlspecialchars((string)($row['event_type'] ?? 'N/A')); ?></div>
                                                <div><strong>Applicant:</strong> <?php echo htmlspecialchars($applicantDisplayName); ?></div>
                                                <div><strong>Phone:</strong> <?php echo htmlspecialchars((string)($row['phone'] ?? 'N/A')); ?></div>
                                                <div><strong>Specification:</strong> <?php echo htmlspecialchars((string)($row['specification'] ?? 'N/A')); ?></div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Date and Status</h6>
                                                <div><strong>Date:</strong> <?php echo htmlspecialchars((string)($row['event_date'] ?? $row['dob'] ?? ($row['created_at'] ?? 'N/A'))); ?></div>
                                                <div><strong>Location:</strong> <?php echo htmlspecialchars((string)($row['event_location'] ?? $row['place'] ?? $row['place_of_birth'] ?? $row['kebele_woreda'] ?? 'N/A')); ?></div>
                                                <div><strong>Status:</strong> <?php echo htmlspecialchars($status); ?></div>
                                                <div><strong>Payment:</strong> <?php echo htmlspecialchars((string)($row['payment_status'] ?? 'Unpaid')); ?></div>
                                                <div><strong>Fee:</strong> <?php echo htmlspecialchars((string)($row['fee_amount'] ?? 'N/A')); ?> ETB</div>
                                            </div>
                                            <div class="col-md-4">
                                                <h6 class="fw-bold text-primary">Witnesses and Documents</h6>
                                                <?php if ($eventType === 'marriage' || strpos($eventType, 'ጋብቻ') !== false): ?>
                                                    <div><strong>Witnesses:</strong> <?php echo htmlspecialchars(implode(', ', array_filter([
                                                        ($row['witness1_name'] ?? '') . ' / ID: ' . ($row['witness1_id'] ?? 'N/A'),
                                                        ($row['witness2_name'] ?? '') . ' / ID: ' . ($row['witness2_id'] ?? 'N/A'),
                                                        ($row['witness3_name'] ?? '') . ' / ID: ' . ($row['witness3_id'] ?? 'N/A')
                                                    ]))); ?></div>
                                                <?php endif; ?>
                                                <?php if ($eventType === 'marriage' || strpos($eventType, 'ጋብቻ') !== false): ?>
                                                    <?php $marriageDocumentPath = trim((string)($row['marriage_document_path'] ?? $row['document'] ?? '')); ?>
                                                    <?php if ($marriageDocumentPath !== ''): ?>
                                                        <a href="<?php echo htmlspecialchars('/project/' . ltrim($marriageDocumentPath, '/'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="d-block small">
                                                            <i class="fa-solid fa-paperclip me-1"></i>Marriage Certificate
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <?php foreach ([
                                                    'document' => 'Supporting Document',
                                                    'photo' => 'Photo',
                                                    'birth_certificate' => 'Birth Certificate'
                                                ] as $documentField => $documentLabel): ?>
                                                    <?php $documentPath = trim((string)($row[$documentField] ?? '')); ?>
                                                    <?php if ($documentPath !== ''): ?>
                                                        <a href="<?php echo htmlspecialchars('/project/' . ltrim($documentPath, '/'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="d-block small">
                                                            <i class="fa-solid fa-paperclip me-1"></i><?php echo htmlspecialchars($documentLabel); ?>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="py-4 text-center text-muted"><i class="fa-solid fa-inbox me-2"></i>ምንም የወሳኝ ኩነት ጥያቄ አልተገኘም።</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-details-target]').forEach(function (button) {
    button.addEventListener('click', function () {
        const detailsRow = document.getElementById(button.dataset.detailsTarget);
        if (!detailsRow) return;

        const isHidden = detailsRow.classList.toggle('d-none');
        button.setAttribute('aria-expanded', String(!isHidden));
        button.innerHTML = isHidden
            ? '<i class="fa-solid fa-eye me-1"></i>View Details'
            : '<i class="fa-solid fa-eye-slash me-1"></i>Hide Details';
    });
});
</script>
</body>
</html>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
