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
                <div class="page-heading welcome-heading">
                    <div>
                        <span class="page-eyebrow">Không gian làm việc của bạn</span>
                        <h1>Xin chào, <?php echo e($_SESSION['full_name'] ?? 'người dùng'); ?></h1>
                        <p>Quản lý công việc và theo dõi tiến độ nhóm thật dễ dàng.</p>
                    </div>
                </div>

                <section class="welcome-hero" aria-labelledby="welcome-hero-title">
                    <div class="welcome-hero-copy">
                        <span class="welcome-kicker"><span aria-hidden="true"></span> Bắt đầu ngày mới</span>
                        <h2 id="welcome-hero-title">Mọi việc trong tầm tay.</h2>
                        <p>Xem nhanh tiến độ, sắp xếp ưu tiên và cùng nhóm hoàn thành mục tiêu hôm nay.</p>
                        <div class="welcome-hero-actions">
                            <a class="button" href="<?php echo e(app_url('dashboard/')); ?>">
                                Mở Dashboard <span aria-hidden="true">→</span>
                            </a>
                            <a class="button button-secondary" href="<?php echo e(app_url('projects/')); ?>">
                                Xem dự án
                            </a>
                        </div>
                    </div>

                    <div class="welcome-art" aria-hidden="true">
                        <div class="welcome-art-glow"></div>
                        <div class="welcome-art-panel">
                            <div class="welcome-art-heading">
                                <span class="welcome-art-eyebrow">QUẢN LÝ CÔNG VIỆC</span>
                                <div class="welcome-art-title-line">
                                    <strong class="welcome-section-title">Kế hoạch rõ ràng</strong>
                                </div>
                            </div>
                            <div class="welcome-art-row">
                                <strong class="welcome-section-title">Ưu tiên rõ ràng</strong>
                            </div>
                            <div class="welcome-art-row">
                                <strong class="welcome-section-title">Phối hợp nhịp nhàng</strong>
                            </div>
                            <div class="welcome-art-row">
                                <strong class="welcome-section-title">Theo dõi tiến độ</strong>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="welcome-shortcuts" aria-labelledby="welcome-shortcuts-title">
                    <div class="section-heading">
                        <h2 class="welcome-section-title" id="welcome-shortcuts-title">Truy cập nhanh</h2>
                        <p>Đi thẳng đến khu vực bạn cần.</p>
                    </div>
                    <div class="welcome-shortcut-grid">
                        <a class="welcome-shortcut" href="<?php echo e(app_url('projects/')); ?>">
                            <span class="welcome-shortcut-icon projects-icon" aria-hidden="true">▦</span>
                            <span class="welcome-shortcut-copy">
                                <strong>Dự án</strong>
                                <small>Xem và quản lý các dự án của bạn</small>
                            </span>
                            <span class="welcome-shortcut-arrow" aria-hidden="true">↗</span>
                        </a>
                        <a class="welcome-shortcut" href="<?php echo e(app_url('notifications/')); ?>">
                            <span class="welcome-shortcut-icon notifications-icon" aria-hidden="true">◉</span>
                            <span class="welcome-shortcut-copy">
                                <strong>Thông báo</strong>
                                <small>Cập nhật mới từ nhóm của bạn</small>
                            </span>
                            <span class="welcome-shortcut-arrow" aria-hidden="true">↗</span>
                        </a>
                    </div>
                </section>
            </main>
            <?php require __DIR__ . '/includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>