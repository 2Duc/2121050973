<?php

declare(strict_types=1);

require_once __DIR__ . '/notifications.php';

$unreadCount = is_logged_in() ? count_unread((int) $_SESSION['user_id']) : 0;
?>
<header>
    <a href="<?php echo e(app_url('notifications/')); ?>">Thông báo (<?php echo (int) $unreadCount; ?> chưa đọc)</a>
</header>
