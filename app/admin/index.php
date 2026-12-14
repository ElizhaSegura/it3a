<?php

require_once '../../config/config.php';

requireRole('admin');

logActivity(
    $pdo,
    $_SESSION['user_id'],
    $_SESSION['user_email'],
    'view_activity_logs'
);

//  Get All Activity Logs

$stmt = $pdo->query("
    SELECT *
    FROM activity_logs

    ORDER BY activity_log_created_at DESC
");

$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activity Logs</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    
</head>
<body>

    <header class="app-header">
        <h1><span class="material-icons">terrain</span> Welcome to Libing Things, Admin!</h1>
        <nav class="nav-links">
            <a href="../../auth/signout.php">
            
                Logout
            </a>
        </nav>
    </header>

    <div class="dashboard">
        <div class="page-card">
            <div class="page-header">
                <h3>Activity Logs</h3>
            </div>

            <div class="table-wrap">
            <table class="data-table", border="1" cellpadding="8">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User ID</th>
                        <th>Email</th>
                        <th>Action</th>
                        <th>Status</th>
                        <th>IP Address</th>
                        <th>User Agent</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($activities)): ?>
                        <tr><td colspan="8" class="table-empty">No activity logs yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($activities as $activity): ?>
                        <tr>
                            <td><?= htmlspecialchars($activity['activity_log_id']) ?></td>
                            <td><?= htmlspecialchars($activity['user_id']) ?></td>
                            <td><?= htmlspecialchars($activity['user_email']) ?></td>
                            <td><?= htmlspecialchars($activity['activity_log_action']) ?></td>
                            <td><?= htmlspecialchars($activity['activity_log_status']) ?></td>
                            <td><?= htmlspecialchars($activity['activity_log_ip_address']) ?></td>
                            <td class="ua" title="<?= htmlspecialchars($activity['activity_log_user_agents']) ?>">
                                <?= htmlspecialchars($activity['activity_log_user_agents']) ?>
                            </td>
                            <td><?= htmlspecialchars($activity['activity_log_created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

</body>
</html>