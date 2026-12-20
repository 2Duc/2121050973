<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();

$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$taskId) {
    http_response_code(400);
    exit('Task không hợp lệ.');
}

$taskStatement = $pdo->prepare(
    'SELECT t.*, p.name AS project_name
     FROM tasks t
     JOIN projects p ON p.id = t.project_id
     WHERE t.id = ?'
);
$taskStatement->execute([$taskId]);
$task = $taskStatement->fetch();
if (!$task) {
    http_response_code(404);
    exit('Không tìm thấy task.');
}

$userId = (int) $_SESSION['user_id'];
$projectId = (int) $task['project_id'];

if (!can_do($userId, $projectId, 'view')) {
    http_response_code(403);
    exit('Bạn không có quyền xem task này.');
}

$commentStatement = $pdo->prepare(
    'SELECT c.id, c.user_id, c.content, c.created_at, u.full_name
     FROM comments c
     JOIN users u ON u.id = c.user_id
     WHERE c.task_id = ?
     ORDER BY c.created_at ASC, c.id ASC'
);
$commentStatement->execute([$taskId]);
$comments = $commentStatement->fetchAll();
$role = project_role($pdo, $userId, $projectId);
$canUpdateTask = can_do($userId, $projectId, 'task.update');
$canDeleteTask = can_do($userId, $projectId, 'task.delete');

$statusLabels = [
    'todo' => 'Chờ xử lý',
    'in_progress' => 'Đang làm',
    'review' => 'Chờ review',
    'done' => 'Hoàn thành',
];
$priorityLabels = [
    'low' => 'Thấp',
    'medium' => 'Trung bình',
    'high' => 'Cao',
    'urgent' => 'Khẩn cấp',
];
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($task['title']); ?></title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../../includes/header.php'; ?>
            <main class="main-content">
                <div class="page-heading" style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;align-items:flex-start;">
                    <div>
                        <span class="page-eyebrow">Chi tiết công việc</span>
                        <h1><?php echo e($task['title']); ?></h1>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <a class="button button-secondary button-small" href="<?php echo e(app_url('tasks/board/?project_id=' . $projectId)); ?>">← Quay lại board</a>
                        <?php if ($canUpdateTask): ?>
                            <a class="button button-small" href="<?php echo e(app_url('tasks/edit/?task_id=' . (int) $taskId)); ?>">Sửa task</a>
                        <?php endif; ?>
                        <?php if ($canDeleteTask): ?>
                            <form method="POST" action="<?php echo e(app_url('tasks/delete/')); ?>" style="display:inline;" onsubmit="return confirm('Bạn chắc chắn muốn xóa task này?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="task_id" value="<?php echo (int) $taskId; ?>">
                                <button type="submit" class="button button-small" style="background:#ef4444;color:#fff;border:none;cursor:pointer;">Xóa task</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php $flash = flash('success'); if ($flash): ?>
                    <div class="alert alert-success"><?php echo e($flash); ?></div>
                <?php endif; ?>
                <?php $flash = flash('error'); if ($flash): ?>
                    <div class="alert alert-error"><?php echo e($flash); ?></div>
                <?php endif; ?>

                <p><strong>Dự án:</strong> <?php echo e($task['project_name']); ?></p>
                <p><strong>Trạng thái:</strong> <?php echo e($statusLabels[$task['status']] ?? $task['status']); ?></p>
                <p><strong>Độ ưu tiên:</strong> <?php echo e($priorityLabels[$task['priority']] ?? $task['priority']); ?></p>
                <p><strong>Deadline:</strong> <?php echo e($task['deadline'] ?: 'Không có'); ?></p>
                <p><?php echo nl2br(e($task['description'] ?? '')); ?></p>

                <h2>Bình luận</h2>
                <?php foreach ($comments as $comment): ?>
                    <article style="margin-bottom:12px;padding:10px;background:#fff;border:1px solid #e4e7ec;border-radius:8px;">
                        <strong><?php echo e($comment['full_name']); ?></strong>
                        <small><?php echo e($comment['created_at']); ?></small>
                        <p><?php echo nl2br(e($comment['content'])); ?></p>
                        <?php if ((int) $comment['user_id'] === $userId || in_array($role, ['manager', 'owner'], true)): ?>
                            <form method="post" action="<?php echo e(app_url('tasks/comments/delete/')); ?>">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="comment_id" value="<?php echo (int) $comment['id']; ?>">
                                <button type="submit" data-confirm="Xóa comment này?">Xóa</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>

                <form method="post" action="<?php echo e(app_url('tasks/comments/add/')); ?>" style="margin-top:16px;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="task_id" value="<?php echo (int) $taskId; ?>">
                    <label>Nội dung comment
                        <textarea name="content" required maxlength="5000"></textarea>
                    </label>
                    <button type="submit">Gửi comment</button>
                </form>
            </main>
            <?php require __DIR__ . '/../../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>