<?php

declare(strict_types=1);

require_once __DIR__ . '/csrf.php';

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isDashboard = str_contains($scriptName, '/dashboard/');
$isProjects = str_contains($scriptName, '/projects/');
$isNotifications = str_contains($scriptName, '/notifications/');
$isIndex = !$isDashboard && !$isProjects && !$isNotifications
    && preg_match('#/btl_cuoi_ky_nhom/?$#', $scriptName) === 1;
?>
<aside class="app-sidebar" id="app-sidebar">
    <div class="sidebar-brand">
        <a href="<?php echo e(app_url('')); ?>" class="brand-link" aria-label="Trang chủ">
            <span class="brand-mark" aria-hidden="true">TM</span>
            <span>Task Manager</span>
        </a>
    </div>
    <nav class="sidebar-nav" aria-label="Menu chính">
        <a class="<?php echo $isIndex || $isDashboard ? 'active' : ''; ?>" href="<?php echo e(app_url('dashboard/')); ?>">
            <span class="nav-icon" aria-hidden="true">⌂</span>
            <span>Dashboard</span>
        </a>
        <a class="<?php echo $isProjects ? 'active' : ''; ?>" href="<?php echo e(app_url('projects/')); ?>">
            <span class="nav-icon" aria-hidden="true">▦</span>
            <span>Dự án</span>
        </a>
        <a class="<?php echo $isNotifications ? 'active' : ''; ?>" href="<?php echo e(app_url('notifications/')); ?>">
            <span class="nav-icon" aria-hidden="true">◉</span>
            <span>Thông báo</span>
        </a>
    </nav>
    <form class="sidebar-logout" method="post" action="<?php echo e(app_url('auth/logout/')); ?>">
        <?php echo csrf_field(); ?>
        <button type="submit">
            <span class="nav-icon" aria-hidden="true">↪</span>
            <span>Đăng xuất</span>
        </button>
    </form>
</aside>
