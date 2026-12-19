<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/notifications.php';

require_login();

$statement = $pdo->prepare(
    'SELECT id, type, message, link, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC'
);
$statement->execute([$_SESSION['user_id']]);
$notifications = $statement->fetchAll();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thông báo</title>
</head>
<body>
    <?php require __DIR__ . '/../includes/header.php'; ?>
    <h1>Thông báo</h1>
    <form method="post" action="<?php echo e(app_url('notifications/read-all/')); ?>">
        <?php echo csrf_field(); ?>
        <button type="submit">Đọc tất cả</button>
    </form>

    <?php foreach ($notifications as $notification): ?>
        <article style="<?php echo $notification['is_read'] ? 'background:white' : 'background:#fff3cd'; ?>">
            <?php if (!$notification['is_read']): ?><strong>•</strong><?php endif; ?>
            <?php if (!empty($notification['link'])): ?>
                <a href="<?php echo e(app_url($notification['link'])); ?>"><?php echo e($notification['message']); ?></a>
            <?php else: ?>
                <?php echo e($notification['message']); ?>
            <?php endif; ?>
            <small><?php echo e($notification['created_at']); ?></small>
            <?php if (!$notification['is_read']): ?>
                <form method="post" action="<?php echo e(app_url('notifications/read/')); ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="notification_id" value="<?php echo (int) $notification['id']; ?>">
                    <button type="submit">Đánh dấu đã đọc</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</body>
</html>
