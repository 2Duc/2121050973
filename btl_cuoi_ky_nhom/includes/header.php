<?php

declare(strict_types=1);

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/csrf.php';

$unreadCount = is_logged_in() ? count_unread((int) $_SESSION['user_id']) : 0;
$fullName = $_SESSION['full_name'] ?? 'Người dùng';
$initial = function_exists('mb_substr')
    ? mb_substr($fullName, 0, 1, 'UTF-8')
    : substr($fullName, 0, 1);
?>
<header class="app-header">
    <div class="header-left">
        <button class="sidebar-toggle" type="button" aria-label="Mở hoặc đóng menu" aria-controls="app-sidebar" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <div>
            <span class="header-eyebrow">Hệ thống</span>
            <strong class="header-title">Quản lý công việc nhóm</strong>
        </div>
    </div>
    <div class="header-actions">
        <a class="notification-link" href="<?php echo e(app_url('notifications/')); ?>" aria-label="<?php echo (int) $unreadCount; ?> thông báo chưa đọc">
            <span class="notification-icon" aria-hidden="true">🔔</span>
            <span class="notification-badge"><?php echo (int) $unreadCount; ?></span>
        </a>
        <div class="user-profile">
            <span class="user-avatar" aria-hidden="true"><?php echo e($initial); ?></span>
            <span class="user-name"><?php echo e($fullName); ?></span>
        </div>
    </div>
</header>
