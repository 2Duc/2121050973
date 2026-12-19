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
</head>
<body>
    <p>Xin chào, <?php echo e($_SESSION['full_name'] ?? 'người dùng'); ?>.</p>
    <p>Đăng nhập thành công.</p>
    <form method="post" action="<?php echo e(app_url('auth/logout/')); ?>">
        <?php echo csrf_field(); ?>
        <button type="submit">Đăng xuất</button>
    </form>
</body>
</html>