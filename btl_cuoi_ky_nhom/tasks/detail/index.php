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

if (!can_do((int) $_SESSION['user_id'], (int) $task['project_id'], 'view')) {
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
$role = project_role($pdo, (int) $_SESSION['user_id'], (int) $task['project_id']);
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
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Chi tiết công việc</span>
                        <h1><?php echo e($task['title']); ?></h1>
                    </div>
                </div>
    <p>Dự án: <?php echo e($task['project_name']); ?></p>
    <p><?php echo nl2br(e($task['description'] ?? '')); ?></p>

    <h2>Bình luận</h2>
    <?php foreach ($comments as $comment): ?>
        <article>
            <strong><?php echo e($comment['full_name']); ?></strong>
            <small><?php echo e($comment['created_at']); ?></small>
            <p><?php echo nl2br(e($comment['content'])); ?></p>
            <?php if ((int) $comment['user_id'] === (int) $_SESSION['user_id'] || in_array($role, ['manager', 'owner'], true)): ?>
                <form method="post" action="<?php echo e(app_url('tasks/comments/delete/')); ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="comment_id" value="<?php echo (int) $comment['id']; ?>">
                    <button type="submit" data-confirm="Xóa comment này?">Xóa</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <form method="post" action="<?php echo e(app_url('tasks/comments/add/')); ?>">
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
