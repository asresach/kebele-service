<?php
session_start();
require_once __DIR__ . '/../rbac.php';

if (!has_role(['officer', 'verifier', 'vital_officer'])) {
    header("Location: ../login.php");
    exit();
}

if (file_exists('../database/connection.php')) {
    include '../database/connection.php';
} else {
    include 'database/connection.php';
}

if (isset($_GET['action']) && isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    $action = $_GET['action'];
    $allowed_actions = ['approve', 'reject'];

    if (in_array($action, $allowed_actions, true)) {
        $current_status = null;
        $status_query = $conn->prepare("SELECT status FROM vital_events WHERE id = ? LIMIT 1");
        if ($status_query) {
            $status_query->bind_param("i", $event_id);
            $status_query->execute();
            $status_query->bind_result($current_status);
            $status_query->fetch();
            $status_query->close();
        }

        if ($current_status !== 'Approved' && $current_status !== 'Rejected') {
            $status = ($action === 'approve') ? 'Approved' : 'Rejected';
            $update_sql = "UPDATE vital_events SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($update_sql);
            if ($stmt) {
                $stmt->bind_param("si", $status, $event_id);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    header("Location: vital_dashboard.php");
    exit();
}

$query = "SELECT * FROM vital_events ORDER BY id DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="am">
<head>
    <meta charset="UTF-8">
    <title>Vital Events Dashboard - E-Kebele</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 0; }
        .header { background: #ffc107; color: #333; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .header a { color: #333; text-decoration: none; font-weight: bold; }
        .container { max-width: 1100px; margin: 30px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; border: 1px solid #ddd; text-align: left; font-size: 14px; }
        th { background-color: #ffc107; color: #333; }
        .btn-approve { background-color: #28a745; color: white; padding: 6px 12px; border: none; border-radius: 4px; text-decoration: none; font-size: 13px; }
        .btn-reject { background-color: #dc3545; color: white; padding: 6px 12px; border: none; border-radius: 4px; text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>

<div class="header">
    <div>
        <h2>E-Kebele - Vital Events Dashboard</h2>
    </div>
    <div>
        <span>እንኳን ደህና መጡ, <strong><?php echo htmlspecialchars($_SESSION['user'] ?? 'Vital Officer'); ?></strong></span> | 
        <a href="../logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <h3>የVital Events (ልደት፣ ጋብቻ፣ ሞት) ማመልከቻዎች</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>አይነት (Event Type)</th>
                <th>ስም</th>
                <th>ቀን</th>
                <th>ሁኔታ (Status)</th>
                <th>እርምጃ</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['event_type'] ?? 'N/A'); ?></td>
                        <td>
                            <?php
                                $displayName = $row['person_name']
                                    ?? $row['user_name']
                                    ?? $row['husband_name']
                                    ?? $row['wife_name']
                                    ?? $row['fullname']
                                    ?? $row['full_name']
                                    ?? 'N/A';

                                if (!empty(trim($displayName)) && $displayName !== 'N/A') {
                                    echo htmlspecialchars(ucwords(strtolower(trim($displayName))), ENT_QUOTES, 'UTF-8');
                                } else {
                                    echo 'N/A';
                                }
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($row['created_at'] ?? 'N/A'); ?></td>
                        <td>
                            <?php 
                                $status = $row['status'] ?? 'Pending';
                                $statusClass = 'status-pending';
                                if ($status === 'Approved') {
                                    $statusClass = 'status-approved';
                                } elseif ($status === 'Rejected') {
                                    $statusClass = 'status-rejected';
                                }
                                echo "<span class='{$statusClass}'>" . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . "</span>";
                            ?>
                        </td>
                        <td>
                            <?php if ($status !== 'Approved' && $status !== 'Rejected'): ?>
                                <a href="vital_dashboard.php?action=approve&id=<?php echo $row['id']; ?>" class="btn-approve" onclick="return confirm('ማጽደቅ ይፈልጋሉ?')">Approve</a>
                                <a href="vital_dashboard.php?action=reject&id=<?php echo $row['id']; ?>" class="btn-reject" onclick="return confirm('ውድቅ ማድረግ ይፈልጋሉ?')">Reject</a>
                            <?php else: ?>
                                <span><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; color: #777;">ምንም መረጃዎች አልተገኙም</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
