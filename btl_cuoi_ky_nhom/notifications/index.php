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
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/notifications.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../includes/header.php'; ?>
            <main class="main-content">
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Cập nhật</span>
                        <h1>Thông báo</h1>
                    </div>
                    <?php if ($notifications): ?>
                        <form method="post" action="<?php echo e(app_url('notifications/read-all/')); ?>">
                            <?php echo csrf_field(); ?>
                            <button class="button button-secondary" type="submit">Đọc tất cả</button>
                        </form>
                    <?php endif; ?>
                </div>
                <section class="notification-list">
                    <?php foreach ($notifications as $notification): ?>
                        <article class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?>">
                            <div>
                                <?php if (!$notification['is_read']): ?><strong class="notification-dot" aria-hidden="true">•</strong><?php endif; ?>
                                <?php if (!empty($notification['link'])): ?>
                                    <a href="<?php echo e(app_url($notification['link'])); ?>"><?php echo e($notification['message']); ?></a>
                                <?php else: ?>
                                    <span><?php echo e($notification['message']); ?></span>
                                <?php endif; ?>
                                <small><?php echo e($notification['created_at']); ?></small>
                            </div>
                            <?php if (!$notification['is_read']): ?>
                                <form method="post" action="<?php echo e(app_url('notifications/read/')); ?>">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="notification_id" value="<?php echo (int) $notification['id']; ?>">
                                    <button class="button button-small" type="submit">Đánh dấu đã đọc</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                    <?php if (!$notifications): ?>
                        <div class="empty-state">Bạn chưa có thông báo nào.</div>
                    <?php endif; ?>
                </section>
            </main>
            <?php require __DIR__ . '/../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>
