<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

if (!is_logged_in()) {
    redirect('auth/login/');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hệ thống quản lý công việc</title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/includes/header.php'; ?>
            <main class="main-content">
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Tổng quan</span>
                        <h1>Xin chào, <?php echo e($_SESSION['full_name'] ?? 'người dùng'); ?></h1>
                    </div>
                </div>
                <section class="content-card">
                    <h2>Đăng nhập thành công</h2>
                    <p>Chọn <strong>Dashboard</strong> để xem tổng quan công việc của bạn.</p>
                    <a class="button" href="<?php echo e(app_url('dashboard/')); ?>">Mở Dashboard</a>
                </section>
            </main>
            <?php require __DIR__ . '/includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>