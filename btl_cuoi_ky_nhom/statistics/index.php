<<<<<<< HEAD
<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/statistics.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

// ?project_id=X (nếu có) — không có thì thống kê tất cả
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;

$status_counts = count_tasks_by_status($project_id);
$overdue_by_user = count_overdue_by_user($project_id);
?>
<h2>Thống kê tiến độ</h2>

<!-- Bảng đếm task theo trạng thái -->
<table>
    <tr><th>Trạng thái</th><th>Số lượng</th></tr>
    <tr><td>Chờ xử lý</td><td><?php echo $status_counts['todo']; ?></td></tr>
    <tr><td>Đang làm</td><td><?php echo $status_counts['in_progress']; ?></td></tr>
    <tr><td>Chờ review</td><td><?php echo $status_counts['review']; ?></td></tr>
    <tr><td>Hoàn thành</td><td><?php echo $status_counts['done']; ?></td></tr>
</table>

<?php if ($project_id): ?>
    <!-- Tiến độ dự án -->
    <h3>Tiến độ dự án</h3>
    <div class="progress-bar">
        <div class="progress" style="width: <?php echo project_progress($project_id); ?>%">
            <?php echo project_progress($project_id); ?>%
        </div>
    </div>

    <!-- Hiệu suất thành viên -->
    <h3>Hiệu suất thành viên</h3>
    <table>
        <tr><th>Thành viên</th><th>Tổng task</th><th>Hoàn thành</th><th>Hiệu suất</th></tr>
        <?php foreach (tasks_per_member($project_id) as $m): ?>
        <tr>
            <td><?php echo htmlspecialchars($m['full_name']); ?></td>
            <td><?php echo $m['total']; ?></td>
            <td><?php echo $m['done']; ?></td>
            <td><?php echo $m['efficiency']; ?>%</td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<!-- Task quá hạn theo người -->
<h3>Task quá hạn theo người</h3>
<table>
    <tr><th>Thành viên</th><th>Số task quá hạn</th></tr>
    <?php foreach ($overdue_by_user as $o): ?>
    <tr>
        <td><?php echo htmlspecialchars($o['full_name']); ?></td>
        <td><?php echo $o['overdue_count']; ?></td>
    </tr>
    <?php endforeach; ?>
</table>
=======
<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/permissions.php';

require_login();
$userId = (int) $_SESSION['user_id'];

$projectStatement = $pdo->prepare(
    'SELECT p.id, p.name,
            COUNT(t.id) AS total_tasks,
            SUM(CASE WHEN t.status = "done" THEN 1 ELSE 0 END) AS done_tasks
     FROM projects p
     JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
     LEFT JOIN tasks t ON t.project_id = p.id
     GROUP BY p.id, p.name
     ORDER BY p.name'
);
$projectStatement->execute([$userId]);
$projects = $projectStatement->fetchAll();

$statusStatement = $pdo->prepare(
    'SELECT t.status, COUNT(*) AS total
     FROM tasks t
     JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = ?
     GROUP BY t.status'
);
$statusStatement->execute([$userId]);
$statusCounts = [];
foreach ($statusStatement->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

$performanceStatement = $pdo->prepare(
    'SELECT u.id, u.full_name,
            COUNT(t.id) AS assigned_total,
            SUM(CASE WHEN t.status = "done" THEN 1 ELSE 0 END) AS completed_total
     FROM users u
     JOIN tasks t ON t.assignee_id = u.id
     JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = ?
     GROUP BY u.id, u.full_name
     HAVING COUNT(t.id) > 0
     ORDER BY u.full_name'
);
$performanceStatement->execute([$userId]);
$performance = $performanceStatement->fetchAll();

$overdueStatement = $pdo->prepare(
    'SELECT u.full_name, t.id, t.title, t.deadline
     FROM tasks t
     JOIN users u ON u.id = t.assignee_id
     JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = ?
     WHERE t.status <> "done" AND t.deadline IS NOT NULL
       AND t.deadline < CURDATE()
     ORDER BY u.full_name, t.deadline'
);
$overdueStatement->execute([$userId]);
$overdueTasks = $overdueStatement->fetchAll();

$statusLabels = [
    'todo' => 'Chờ xử lý',
    'in_progress' => 'Đang làm',
    'review' => 'Chờ review',
    'done' => 'Hoàn thành',
];
$statusColors = [
    'todo' => '#6b7280',
    'in_progress' => '#3b82f6',
    'review' => '#f59e0b',
    'done' => '#10b981',
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thống kê</title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../includes/header.php'; ?>
            <main class="main-content">
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Phân tích</span>
                        <h1>Thống kê tiến độ</h1>
                    </div>
                </div>

    <h2>Tiến độ từng dự án</h2>
    <?php foreach ($projects as $project): ?>
        <?php
        $total = (int) $project['total_tasks'];
        $done = (int) $project['done_tasks'];
        $percent = $total > 0 ? (int) round($done * 100 / $total) : 0;
        ?>
        <section>
            <strong><?php echo e($project['name']); ?>: <?php echo $percent; ?>%</strong>
            <div style="width:300px;background:#ddd">
                <div style="width:<?php echo $percent; ?>%;background:#10b981;height:18px"></div>
            </div>
        </section>
    <?php endforeach; ?>

    <h2>Task theo trạng thái</h2>
    <table>
        <thead><tr><th>Trạng thái</th><th>Số task</th><th>Biểu đồ</th></tr></thead>
        <tbody>
        <?php foreach ($statusLabels as $status => $label): ?>
            <?php $count = $statusCounts[$status] ?? 0; ?>
            <tr>
                <td><?php echo e($label); ?></td>
                <td><?php echo $count; ?></td>
                <td><div style="width:<?php echo $count * 20; ?>px;height:16px;background:<?php echo $statusColors[$status]; ?>"></div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Hiệu suất thành viên</h2>
    <table>
        <thead><tr><th>Thành viên</th><th>Được giao</th><th>Hoàn thành</th><th>Tỷ lệ</th></tr></thead>
        <tbody>
        <?php foreach ($performance as $row): ?>
            <?php
            $assigned = (int) $row['assigned_total'];
            $completed = (int) $row['completed_total'];
            $percent = $assigned > 0 ? round($completed * 100 / $assigned, 1) : 0;
            ?>
            <tr>
                <td><?php echo e($row['full_name']); ?></td>
                <td><?php echo $assigned; ?></td>
                <td><?php echo $completed; ?></td>
                <td><?php echo e($percent); ?>%</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Task quá hạn theo người</h2>
    <table>
        <thead><tr><th>Người được giao</th><th>Task</th><th>Deadline</th></tr></thead>
        <tbody>
        <?php foreach ($overdueTasks as $task): ?>
            <tr>
                <td><?php echo e($task['full_name']); ?></td>
                <td><?php echo e($task['title']); ?></td>
                <td><?php echo e($task['deadline']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
            </main>
            <?php require __DIR__ . '/../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>
>>>>>>> 47e45b96e2b4c40905bd7546f132e57c342307a5
