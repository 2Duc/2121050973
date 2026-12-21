<?php

declare(strict_types=1);

if (!isset($pdo)) {
    require_once __DIR__ . '/../config/db.php';
}
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/csrf.php';

$headerManagedProjects = [];

if (is_logged_in()) {
    $headerProjectStatement = $pdo->prepare(
        "SELECT p.id, p.name, pm.role
         FROM projects p
         JOIN project_members pm ON pm.project_id = p.id
         WHERE pm.user_id = ?
         AND pm.role IN ('owner', 'manager')
         ORDER BY p.name"
    );

    $headerProjectStatement->execute([
        (int) $_SESSION['user_id']
    ]);

    $headerManagedProjects = $headerProjectStatement->fetchAll();
}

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
        <details class="account-menu">

    <summary class="user-profile">
        <span class="user-avatar" aria-hidden="true">
            <?= e($initial) ?>
        </span>

        <span class="user-name">
            <?= e($fullName) ?>
        </span>

        <span class="account-arrow">▾</span>
    </summary>

    <div class="account-dropdown">

        <strong><?= e($fullName) ?></strong>

        <?php if (!empty($headerManagedProjects)): ?>

            <div class="account-menu-heading">
                Quản lý thành viên
            </div>

            <?php foreach ($headerManagedProjects as $managedProject): ?>

                <a href="<?= e(app_url(
                    'projects/members/?project_id='
                    . $managedProject['id']
                )) ?>">
                    👥 <?= e($managedProject['name']) ?>
                </a>

            <?php endforeach; ?>

        <?php endif; ?>

        
        <form method="POST"
              action="<?= e(app_url('auth/logout/')) ?>">

            <?= csrf_field() ?>

            <button type="submit" class="account-logout">
                Đăng xuất
            </button>

        </form>

    </div>

</details>
    </div>
</header>
