<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
$userId = (int) $_SESSION['user_id'];
$projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);

if (!$projectId) {
    $firstStatement = $pdo->prepare(
        'SELECT project_id FROM project_members WHERE user_id = ? ORDER BY joined_at ASC, id ASC LIMIT 1'
    );
    $firstStatement->execute([$userId]);
    $firstProjectId = $firstStatement->fetchColumn();
    if ($firstProjectId) {
        redirect('tasks/board/?project_id=' . (int) $firstProjectId);
    }
    http_response_code(404);
    exit('Bạn chưa tham gia dự án nào.');
}

if (!can_do($userId, (int) $projectId, 'view')) {
    http_response_code(403);
    exit('Bạn không có quyền xem dự án này.');
}

$projectStatement = $pdo->prepare('SELECT id, name FROM projects WHERE id = ?');
$projectStatement->execute([$projectId]);
$project = $projectStatement->fetch();
if (!$project) {
    http_response_code(404);
    exit('Không tìm thấy dự án.');
}

$canCreateTask = can_do($userId, (int) $projectId, 'task.create');
$canUpdateTask = can_do($userId, (int) $projectId, 'task.update');
$canDeleteTask = can_do($userId, (int) $projectId, 'task.delete');
$role = project_role($pdo, $userId, (int) $projectId);
$isOwner = $role === 'owner';

$taskStatement = $pdo->prepare(
    'SELECT t.id, t.title, t.status, t.priority, t.deadline, u.full_name AS assignee_name
     FROM tasks t
     LEFT JOIN users u ON u.id = t.assignee_id
     WHERE t.project_id = ?
     ORDER BY t.position ASC, t.id ASC'
);
$taskStatement->execute([$projectId]);
$tasks = $taskStatement->fetchAll();

$view = ($_GET['view'] ?? '') === 'list' ? 'list' : 'kanban';
$statusColumns = [
    'todo' => ['label' => 'Chờ xử lý', 'class' => 'todo'],
    'in_progress' => ['label' => 'Đang làm', 'class' => 'progress'],
    'review' => ['label' => 'Chờ review', 'class' => 'review'],
    'done' => ['label' => 'Hoàn thành', 'class' => 'done'],
];
$tasksByStatus = array_fill_keys(array_keys($statusColumns), []);
foreach ($tasks as $task) {
    $tasksByStatus[$task['status']][] = $task;
}

$priorityLabels = [
    'low' => 'Low',
    'medium' => 'Medium',
    'high' => 'High',
    'urgent' => 'Urgent',
];
$statusLabels = [
    'todo' => 'Chờ xử lý',
    'in_progress' => 'Đang làm',
    'review' => 'Chờ review',
    'done' => 'Hoàn thành',
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bảng công việc - <?php echo e($project['name']); ?></title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/board.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../../includes/header.php'; ?>
            <main class="main-content board-page">
                <div class="page-heading board-heading">
                    <div>
                        <span class="page-eyebrow">Bảng công việc</span>
                        <h1><?php echo e($project['name']); ?></h1>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
                        <div class="view-switcher" aria-label="Chế độ hiển thị">

                            <a class="<?php echo $view === 'kanban' ? 'active' : ''; ?>" href="<?php echo e(app_url('tasks/board/?project_id=' . (int) $projectId)); ?>">Bảng</a>

                            <a class="<?php echo $view === 'kanban' ? 'active' : ''; ?>" href="<?php echo e(app_url('tasks/board/?project_id=' . (int) $projectId)); ?>">Bảng trạng thái</a>

                            <a class="<?php echo $view === 'list' ? 'active' : ''; ?>" href="<?php echo e(app_url('tasks/board/?project_id=' . (int) $projectId . '&view=list')); ?>">Danh sách</a>
                        </div>
                        <?php if ($canCreateTask): ?>
                            <a class="btn btn-primary" href="<?php echo e(app_url('tasks/create/?project_id=' . (int) $projectId)); ?>">+ Tạo task</a>
                        <?php endif; ?>
                        <?php if ($isOwner): ?>
                            <a class="button button-secondary button-small" href="<?php echo e(app_url('projects/edit/edit.php?project_id=' . (int) $projectId)); ?>">Sửa dự án</a>
                            <a class="button button-secondary button-small" href="<?php echo e(app_url('projects/members/?project_id=' . (int) $projectId)); ?>">Thành viên</a>
                        <?php elseif (can_do($userId, (int) $projectId, 'member.add')): ?>
                            <a class="button button-secondary button-small" href="<?php echo e(app_url('projects/members/?project_id=' . (int) $projectId)); ?>">Thành viên</a>
                        <?php endif; ?>
                    </div>
                </div>

                <?php $flash = flash('success'); if ($flash): ?>
                    <div class="alert alert-success"><?php echo e($flash); ?></div>
                <?php endif; ?>
                <?php $flash = flash('error'); if ($flash): ?>
                    <div class="alert alert-error"><?php echo e($flash); ?></div>
                <?php endif; ?>

                <?php if ($view === 'kanban'): ?>
                    <section class="kanban-board" aria-label="Bảng công việc theo trạng thái">
                        <?php foreach ($statusColumns as $status => $column): ?>
                            <article class="kanban-column <?php echo e($column['class']); ?>">
                                <div class="kanban-column-header">
                                    <div><span class="status-dot"></span><h2><?php echo e($column['label']); ?></h2></div>
                                    <span class="count-badge"><?php echo count($tasksByStatus[$status]); ?></span>
                                </div>
                                <div class="task-card-list">
                                    <?php foreach ($tasksByStatus[$status] as $task): ?>
                                        <?php
                                        $isOverdue = $task['deadline'] && $task['status'] !== 'done'
                                            && $task['deadline'] < date('Y-m-d');
                                        ?>
                                        <article class="task-card <?php echo $isOverdue ? 'overdue-task' : ''; ?>">
                                            <div class="task-card-top">
                                                <span class="priority-badge <?php echo e($task['priority']); ?>"><?php echo e($priorityLabels[$task['priority']] ?? $task['priority']); ?></span>
                                                <span class="status-badge <?php echo e($task['status']); ?>"><?php echo e($statusLabels[$task['status']]); ?></span>
                                            </div>
                                            <h3><?php echo e($task['title']); ?></h3>
                                            <dl class="task-meta">
                                                <div><dt>Người được giao</dt><dd><?php echo e($task['assignee_name'] ?? 'Chưa giao'); ?></dd></div>
                                                <div><dt>Deadline</dt><dd><?php echo e($task['deadline'] ?: 'Không có'); ?></dd></div>
                                            </dl>
                                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;align-items:center;">
                                                <a class="task-detail-link" href="<?php echo e(app_url('tasks/detail/?id=' . (int) $task['id'])); ?>">Xem chi tiết →</a>
                                                <?php if ($canUpdateTask): ?>
                                                    <a class="button button-small button-secondary" href="<?php echo e(app_url('tasks/edit/?id=' . (int) $task['id'])); ?>">Sửa</a>
                                                <?php endif; ?>
                                                <?php if ($canDeleteTask): ?>
                                                    <form method="POST" action="<?php echo e(app_url('tasks/delete/delete.php')); ?>" style="display:inline;" onsubmit="return confirm('Xóa task này?');">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                                                        <button type="submit" class="button button-small" style="background:#ef4444;color:#fff;border:none;cursor:pointer;">Xóa</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                    <?php if (!$tasksByStatus[$status]): ?>
                                        <div class="empty-column">Không có task</div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php else: ?>
                    <section class="table-card">
                        <div class="table-scroll">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>STT</th>
                                        <th>Tiêu đề task</th>
                                        <th>Người được giao</th>
                                        <th>Trạng thái</th>
                                        <th>Deadline</th>
                                        <th>Độ ưu tiên</th>
                                        <th>Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tasks as $index => $task): ?>
                                        <tr class="<?php echo $task['deadline'] && $task['status'] !== 'done' && $task['deadline'] < date('Y-m-d') ? 'overdue-row' : ''; ?>">
                                            <td><?php echo $index + 1; ?></td>
                                            <td><strong><?php echo e($task['title']); ?></strong></td>
                                            <td><?php echo e($task['assignee_name'] ?? 'Chưa giao'); ?></td>
                                            <td><span class="status-badge <?php echo e($task['status']); ?>"><?php echo e($statusLabels[$task['status']]); ?></span></td>
                                            <td><?php echo e($task['deadline'] ?: 'Không có'); ?></td>
                                            <td><span class="priority-badge <?php echo e($task['priority']); ?>"><?php echo e($priorityLabels[$task['priority']] ?? $task['priority']); ?></span></td>
                                            <td>
                                                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                                    <a class="button button-small" href="<?php echo e(app_url('tasks/detail/?id=' . (int) $task['id'])); ?>">Chi tiết</a>
                                                    <?php if ($canUpdateTask): ?>
                                                        <a class="button button-small button-secondary" href="<?php echo e(app_url('tasks/edit/?id=' . (int) $task['id'])); ?>">Sửa</a>
                                                    <?php endif; ?>
                                                    <?php if ($canDeleteTask): ?>
                                                        <form method="POST" action="<?php echo e(app_url('tasks/delete/')); ?>" style="display:inline;" onsubmit="return confirm('Xóa task này?');">
                                                            <?php echo csrf_field(); ?>
                                                            <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                                                            <button type="submit" class="button button-small" style="background:#ef4444;color:#fff;border:none;cursor:pointer;">Xóa</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$tasks): ?>
                                        <tr><td colspan="7"><div class="empty-state">Chưa có task trong dự án này.</div></td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>
            </main>
            <?php require __DIR__ . '/../../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>