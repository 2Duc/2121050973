<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();

$userId = current_user_id();
$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$taskId) {
    http_response_code(400);
    exit('Công việc không hợp lệ.');
}

$taskStatement = $pdo->prepare(
    'SELECT t.*, 
            p.name AS project_name,
            p.status AS project_status,
            a.full_name AS assignee_name,
            c.full_name AS creator_name
     FROM tasks t
     JOIN projects p ON p.id = t.project_id
     LEFT JOIN users a ON a.id = t.assignee_id
     JOIN users c ON c.id = t.creator_id
     WHERE t.id = ?'
);

$taskStatement->execute([$taskId]);
$task = $taskStatement->fetch();

if (!$task) {
    http_response_code(404);
    exit('Không tìm thấy công việc.');
}
$userId = (int) $_SESSION['user_id'];
$projectId = (int) $task['project_id'];

if (!can_do($userId, $projectId, 'view')) {
    http_response_code(403);
    exit('Bạn không có quyền xem công việc này.');
}

$pageTitle = 'Chi tiết công việc';

$role = project_role($pdo, $userId, $projectId);

$canEdit = can_do($userId, $projectId, 'task.update')
    && $task['project_status'] === 'active';

$canComment = can_do($userId, $projectId, 'comment');

$statuses = [
    'todo' => 'Chưa thực hiện',
    'in_progress' => 'Đang thực hiện',
    'review' => 'Đang kiểm tra',
    'done' => 'Hoàn thành'
];

$priorities = [
    'low' => 'Thấp',
    'medium' => 'Trung bình',
    'high' => 'Cao',
    'urgent' => 'Khẩn cấp'
];

$commentStatement = $pdo->prepare(
    'SELECT c.id, c.user_id, c.content,
            c.created_at, u.full_name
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


$historyStatement = $pdo->prepare(
    'SELECT h.old_status, h.new_status,
            h.changed_at, u.full_name
     FROM task_status_history h
     JOIN users u ON u.id = h.changed_by
     WHERE h.task_id = ?
     ORDER BY h.changed_at DESC, h.id DESC'
);

$historyStatement->execute([$taskId]);
$history = $historyStatement->fetchAll();
$success = flash('success');
$error = flash('error');

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title><?= e($task['title']) ?></title>

    <link rel="stylesheet"
          href="<?= e(app_url('assets/css/style.css')) ?>">

    <link rel="stylesheet"
          href="<?= e(app_url('assets/css/task-detail.css')) ?>">
</head>

<body class="app-body">

<div class="app-shell">

    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="app-main">

        <?php require __DIR__ . '/../../includes/header.php'; ?>

        <main class="main-content">

            <div class="page-heading">

                <div>
                    <span class="page-eyebrow">
                        Chi tiết công việc
                    </span>

                    <h1><?= e($task['title']) ?></h1>
                </div>

                <div class="task-detail-actions">

                    <a class="button button-secondary"
                       href="<?= e(app_url('projects/')) ?>">
                        Quay lại dự án
                    </a>

                    <?php if ($canEdit): ?>

                        <a class="button"
                           href="<?= e(app_url('tasks/edit/?id=' . $taskId)) ?>">
                            Chỉnh sửa
                        </a>

                    <?php endif; ?>

                </div>

            </div>

            <?php if ($success): ?>

                <div class="task-success">
                    <?= e($success) ?>
                </div>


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
                            <form method="POST" action="<?php echo e(app_url('tasks/delete/delete.php')); ?>" style="display:inline;" onsubmit="return confirm('Bạn chắc chắn muốn xóa task này?');">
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

<div class="app-shell">

    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="app-main">

        <?php require __DIR__ . '/../../includes/header.php'; ?>

        <main class="main-content">

            <div class="page-heading">

                <div>
                    <span class="page-eyebrow">
                        Chi tiết công việc
                    </span>

                    <h1><?= e($task['title']) ?></h1>
                </div>

                <div class="task-detail-actions">

                    <a class="button button-secondary"
                       href="<?= e(app_url('projects/')) ?>">
                        Quay lại dự án
                    </a>

                    <?php if ($canEdit): ?>

                        <a class="button"
                           href="<?= e(app_url('tasks/edit/?id=' . $taskId)) ?>">
                            Chỉnh sửa
                        </a>

                    <?php endif; ?>

                </div>

            </div>

            <?php if ($success): ?>

                <div class="task-success">
                    <?= e($success) ?>
                </div>


            <?php endif; ?>

            <?php if ($error): ?>

                <div class="form-alert">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <section class="content-card task-detail-card">

                <div class="section-heading">
                    <h2>Thông tin công việc</h2>
                </div>

                <div class="task-detail-grid">

                    <div class="task-detail-item">
                        <small>Dự án</small>
                        <strong>
                            <?= e($task['project_name']) ?>
                        </strong>
                    </div>

                    <div class="task-detail-item">
                        <small>Trạng thái</small>

                        <span class="task-badge task-status-<?= e($task['status']) ?>">
                            <?= e($statuses[$task['status']] ?? $task['status']) ?>
                        </span>
                    </div>

                    <div class="task-detail-item">
                        <small>Người được giao</small>

                        <strong>
                            <?= e($task['assignee_name'] ?? 'Chưa phân công') ?>
                        </strong>
                    </div>

                    <div class="task-detail-item">
                        <small>Mức độ ưu tiên</small>

                        <span class="task-badge task-priority-<?= e($task['priority']) ?>">
                            <?= e($priorities[$task['priority']] ?? $task['priority']) ?>
                        </span>
                    </div>

                    <div class="task-detail-item">
                        <small>Người tạo</small>

                        <strong>
                            <?= e($task['creator_name']) ?>
                        </strong>
                    </div>

                    <div class="task-detail-item">
                        <small>Hạn hoàn thành</small>

                        <strong>
                            <?= $task['deadline']
                                ? e(date('d/m/Y', strtotime($task['deadline'])))
                                : 'Chưa đặt thời hạn' ?>
                        </strong>
                    </div>

                    <div class="task-detail-item">
                        <small>Ngày tạo</small>

                        <strong>
                            <?= e(date('d/m/Y H:i', strtotime($task['created_at']))) ?>
                        </strong>
                    </div>

                    <div class="task-detail-item">
                        <small>Cập nhật lần cuối</small>

                        <strong>
                            <?= e(date('d/m/Y H:i', strtotime($task['updated_at']))) ?>
                        </strong>
                    </div>

                </div>

                <div class="section-heading">
                    <h2>Mô tả công việc</h2>
                </div>

                <div class="task-description">

                    <?= nl2br(e(
                        $task['description'] !== null
                        && trim($task['description']) !== ''
                            ? $task['description']
                            : 'Chưa có mô tả công việc.'
                    )) ?>

                </div>

            </section>

<section class="content-card task-history">

    <div class="section-heading">
        <h2>Lịch sử thay đổi trạng thái</h2>
    </div>

    <?php
    $historyLabels = [
        'todo' => 'Chưa thực hiện',
        'in_progress' => 'Đang thực hiện',
        'review' => 'Đang xem xét',
        'done' => 'Hoàn thành'
    ];
    ?>

    <?php if (empty($history)): ?>
        <div class="empty-state">
            Chưa có lịch sử thay đổi trạng thái.
        </div>
    <?php endif; ?>

    <?php foreach ($history as $item): ?>
        <div class="task-history-item">

            <strong><?= e($item['full_name']) ?></strong>

            <small>
                <?= e(date('d/m/Y H:i',
                    strtotime($item['changed_at']))) ?>
            </small>

            <p>
                <?= e($historyLabels[$item['old_status']] ?? 'Khởi tạo') ?>
                →
                <?= e($historyLabels[$item['new_status']] ?? $item['new_status']) ?>
            </p>
        </div>
    <?php endforeach; ?>

</section>

            <section class="content-card task-comments">

                <div class="section-heading">
                    <h2>Bình luận (<?= count($comments) ?>)</h2>
                </div>

                <?php if (empty($comments)): ?>

                    <div class="empty-state">
                        Chưa có bình luận nào.
                    </div>

                <?php endif; ?>

                <?php foreach ($comments as $comment): ?>

                    <article class="task-comment">

                        <div class="section-heading">

                            <strong>
                                <?= e($comment['full_name']) ?>
                            </strong>

                            <small>
                                <?= e(date(
                                    'd/m/Y H:i',
                                    strtotime($comment['created_at'])
                                )) ?>
                            </small>

                        </div>

                        <p><?= nl2br(e($comment['content'])) ?></p>

                        <?php if (
                            (int) $comment['user_id'] === $userId
                            || in_array($role, ['manager', 'owner'], true)
                        ): ?>

                            <form method="post"
                                  action="<?= e(app_url('tasks/comments/delete/')) ?>">

                                <?= csrf_field() ?>

                                <input type="hidden"
                                       name="comment_id"
                                       value="<?= (int) $comment['id'] ?>">

                                <button type="submit"
                                        class="button button-secondary button-small"
                                        data-confirm="Bạn có chắc muốn xóa bình luận này?">
                                    Xóa bình luận
                                </button>

                            </form>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

                <?php if ($canComment): ?>

                    <form method="post"
                          class="task-comment-form"
                          action="<?= e(app_url('tasks/comments/add/')) ?>">

                        <?= csrf_field() ?>

                        <input type="hidden"
                               name="task_id"
                               value="<?= (int) $taskId ?>">

                        <label for="content">
                            <strong>Thêm bình luận</strong>
                        </label>

                        <textarea name="content"
                                  id="content"
                                  placeholder="Nhập nội dung bình luận..."
                                  required
                                  maxlength="5000"></textarea>

                        <button type="submit" class="button">
                            Gửi bình luận
                        </button>

                    </form>

                <?php endif; ?>

            </section>

        </main>

        <?php require __DIR__ . '/../../includes/footer.php'; ?>

    </div>

</div>

<script src="<?= e(app_url('assets/js/main.js')) ?>" defer></script>

</body>
</html>