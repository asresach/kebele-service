<?php
session_start();
require_once __DIR__ . '/database/connection.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$logs = $conn->query('SELECT * FROM admin_audit_log ORDER BY created_at DESC LIMIT 100');
?>

<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Audit Log</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>🕘 Audit Log</h2>
        <a href="admin_dashboard.php" class="btn btn-secondary">ወደ Dashboard ተመለስ</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">የአስተዳደር እንቅስቃሴዎች</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Admin Email</th>
                            <th>Entity</th>
                            <th>Entity ID</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($logs && $logs->num_rows > 0): ?>
                            <?php while ($row = $logs->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo (int)($row['id'] ?? 0); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['admin_email'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['entity_type'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['entity_id'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars((string)($row['action'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><?php echo htmlspecialchars((string)($row['details'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($row['created_at'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No audit log entries found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
