<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

require_login();
$userId = (int) $_SESSION['user_id'];

$projectCountStatement = $pdo->prepare(
    'SELECT COUNT(*) FROM project_members WHERE user_id = ?'
);
$projectCountStatement->execute([$userId]);
$projectCount = (int) $projectCountStatement->fetchColumn();

$statusStatement = $pdo->prepare(
    'SELECT t.status, COUNT(*) AS total
     FROM tasks t
     JOIN project_members pm ON pm.project_id = t.project_id AND pm.user_id = ?
     GROUP BY t.status'
);
$statusStatement->execute([$userId]);
$statusCounts = [
    'todo' => 0,
    'in_progress' => 0,
    'review' => 0,
    'done' => 0,
];
$totalTasks = 0;
foreach ($statusStatement->fetchAll() as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
    $totalTasks += (int) $row['total'];
}

$soonStatement = $pdo->prepare(
    'SELECT t.id, t.title, t.deadline, p.id AS project_id, p.name AS project_name,
            u.full_name AS assignee_name
     FROM tasks t
     JOIN projects p ON p.id = t.project_id
     JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
     LEFT JOIN users u ON u.id = t.assignee_id
     WHERE t.status <> "done" AND t.deadline IS NOT NULL
       AND t.deadline BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
     ORDER BY t.deadline ASC, t.id ASC'
);
$soonStatement->execute([$userId]);
$soonTasks = $soonStatement->fetchAll();

$overdueStatement = $pdo->prepare(
    'SELECT t.id, t.title, t.deadline, p.id AS project_id, p.name AS project_name,
            u.full_name AS assignee_name
     FROM tasks t
     JOIN projects p ON p.id = t.project_id
     JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
     LEFT JOIN users u ON u.id = t.assignee_id
     WHERE t.status <> "done" AND t.deadline IS NOT NULL
       AND t.deadline < CURDATE()
     ORDER BY t.deadline ASC, t.id ASC'
);
$overdueStatement->execute([$userId]);
$overdueTasks = $overdueStatement->fetchAll();

$statusCards = [
    ['key' => 'todo', 'label' => 'Chờ xử lý', 'class' => 'todo', 'icon' => '◷'],
    ['key' => 'in_progress', 'label' => 'Đang thực hiện', 'class' => 'progress', 'icon' => '↻'],
    ['key' => 'review', 'label' => 'Chờ review', 'class' => 'review', 'icon' => '✓'],
    ['key' => 'done', 'label' => 'Đã hoàn thành', 'class' => 'done', 'icon' => '●'],
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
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
                        <span class="page-eyebrow">Tổng quan</span>
                        <h1>Dashboard</h1>
                    </div>
                </div>

                <section class="stat-grid" aria-label="Thống kê công việc">
                    <article class="stat-card primary">
                        <span class="stat-icon" aria-hidden="true">▦</span>
                        <div><small>Tổng số dự án</small><strong><?php echo $projectCount; ?></strong></div>
                    </article>
                    <article class="stat-card neutral">
                        <span class="stat-icon" aria-hidden="true">≡</span>
                        <div><small>Tổng số task</small><strong><?php echo $totalTasks; ?></strong></div>
                    </article>
                    <?php foreach ($statusCards as $card): ?>
                        <article class="stat-card <?php echo e($card['class']); ?>">
                            <span class="stat-icon" aria-hidden="true"><?php echo e($card['icon']); ?></span>
                            <div><small><?php echo e($card['label']); ?></small><strong><?php echo $statusCounts[$card['key']]; ?></strong></div>
                        </article>
                    <?php endforeach; ?>
                </section>

                <section class="deadline-grid">
                    <article class="content-card">
                        <div class="section-heading">
                            <h2>Task sắp đến hạn</h2>
                            <span class="count-badge warning"><?php echo count($soonTasks); ?></span>
                        </div>
                        <?php if ($soonTasks): ?>
                            <div class="deadline-list">
                                <?php foreach ($soonTasks as $task): ?>
                                    <a class="deadline-item warning-item" href="<?php echo e(app_url('tasks/detail/?id=' . (int) $task['id'])); ?>">
                                        <div>
                                            <strong><?php echo e($task['title']); ?></strong>
                                            <small><?php echo e($task['project_name']); ?> · <?php echo e($task['assignee_name'] ?? 'Chưa giao'); ?></small>
                                        </div>
                                        <time datetime="<?php echo e($task['deadline']); ?>"><?php echo e($task['deadline']); ?></time>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">Không có task sắp đến hạn trong 3 ngày tới.</div>
                        <?php endif; ?>
                    </article>

                    <article class="content-card">
                        <div class="section-heading">
                            <h2>Task quá hạn</h2>
                            <span class="count-badge danger"><?php echo count($overdueTasks); ?></span>
                        </div>
                        <?php if ($overdueTasks): ?>
                            <div class="deadline-list overdue-highlight">
                                <?php foreach ($overdueTasks as $task): ?>
                                    <a class="deadline-item danger-item" href="<?php echo e(app_url('tasks/detail/?id=' . (int) $task['id'])); ?>">
                                        <div>
                                            <strong><?php echo e($task['title']); ?></strong>
                                            <small><?php echo e($task['project_name']); ?> · <?php echo e($task['assignee_name'] ?? 'Chưa giao'); ?></small>
                                        </div>
                                        <time datetime="<?php echo e($task['deadline']); ?>"><?php echo e($task['deadline']); ?></time>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">Không có task quá hạn.</div>
                        <?php endif; ?>
                    </article>
                </section>
            </main>
            <?php require __DIR__ . '/../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>
