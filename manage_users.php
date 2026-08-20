<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database/connection.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$msg = '';

if (isset($_POST['add_user'])) {
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));
    $role = trim((string)($_POST['role'] ?? 'officer'));

    if ($fullname !== '' && $email !== '' && $password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (fullname, email, password, role, status) VALUES (?, ?, ?, ?, "Active")');
        if ($stmt) {
            $stmt->bind_param('ssss', $fullname, $email, $hash, $role);
            if ($stmt->execute()) {
                $msg = "<div class='alert alert-success'>አዲስ አካውንት በስኬት ተከፍቷል!</div>";
            } else {
                $msg = "<div class='alert alert-danger'>ስህተት፡ አካውንቱን መክፈት አልተቻለም።</div>";
            }
            $stmt->close();
        }
    }
}

if (isset($_GET['toggle_status'])) {
    $uid = intval($_GET['toggle_status']);
    $current = trim((string)($_GET['current'] ?? 'Active'));
    $newStatus = ($current === 'Active') ? 'Blocked' : 'Active';

    $stmt = $conn->prepare('UPDATE users SET status = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('si', $newStatus, $uid);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: manage_users.php');
    exit();
}

$users = $conn->query('SELECT * FROM users ORDER BY id DESC');
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Kebele | Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>👥 የተጠቃሚዎች አካውንት ማስተዳደሪያ (User Management)</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">ወደ Dashboard ተመለስ</a>
    </div>

    <?php echo $msg; ?>

    <div class="card mb-5 shadow-sm">
        <div class="card-header bg-primary text-white fw-bold">አዲስ ሰራተኛ/ተጠቃሚ መመዝገቢያ</div>
        <div class="card-body">
            <form action="" method="POST" class="row g-3">
                <div class="col-md-3">
                    <input type="text" name="fullname" class="form-control" placeholder="ሙሉ ስም" required>
                </div>
                <div class="col-md-3">
                    <input type="email" name="email" class="form-control" placeholder="ኢሜይል" required>
                </div>
                <div class="col-md-3">
                    <input type="password" name="password" class="form-control" placeholder="የይለፍ ቃል" required>
                </div>
                <div class="col-md-2">
                    <select name="role" class="form-select" required>
                        <option value="REGISTRAR">Kebele Officer</option>
                        <option value="FINANCE">Finance Officer</option>
                        <option value="ADMIN">System Admin</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" name="add_user" class="btn btn-success w-100">መዝግብ</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">የተጠቃሚዎች ዝርዝር</div>
        <div class="card-body p-0">
            <table class="table table-hover text-center mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>ሙሉ ስም</th>
                        <th>ኢሜይል</th>
                        <th>ድርሻ (Role)</th>
                        <th>ሁኔታ (Status)</th>
                        <th>ተግባር (Action)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <?php
                            $role_display = strtoupper((string)($user['role'] ?? 'USER'));
                            if ($role_display === 'REGISTRAR' || $role_display === 'CABLE_OFFICER' || strtolower((string)($user['role'] ?? '')) === 'cable officer' || strtolower((string)($user['role'] ?? '')) === 'officer') {
                                $role_display = 'Kebele Officer';
                            } elseif ($role_display === 'FINANCE') {
                                $role_display = 'Finance Officer';
                            } elseif ($role_display === 'ADMIN') {
                                $role_display = 'System Admin';
                            } elseif ($role_display === 'CITIZEN') {
                                $role_display = 'Citizen';
                            }
                        ?>
                        <tr>
                            <td>#<?php echo (int)($user['id'] ?? 0); ?></td>
                            <td class="text-start"><?php echo htmlspecialchars((string)($user['fullname'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars((string)$role_display, ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td>
                                <span class="badge bg-<?php echo ((string)($user['status'] ?? 'Active') === 'Active') ? 'success' : 'danger'; ?>">
                                    <?php echo htmlspecialchars((string)($user['status'] ?? 'Active'), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td>
                                <a href="manage_users.php?toggle_status=<?php echo (int)($user['id'] ?? 0); ?>&current=<?php echo urlencode((string)($user['status'] ?? 'Active')); ?>"
                                   class="btn btn-sm btn-outline-<?php echo ((string)($user['status'] ?? 'Active') === 'Active') ? 'danger' : 'success'; ?>">
                                    <?php echo ((string)($user['status'] ?? 'Active') === 'Active') ? 'Block' : 'Activate'; ?>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
