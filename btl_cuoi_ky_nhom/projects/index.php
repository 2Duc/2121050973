<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';

require_login();
$userId = (int) $_SESSION['user_id'];
$search = sanitize((string) ($_GET['search'] ?? ''));

$statement = $pdo->prepare(
    'SELECT p.id, p.name, p.description, p.status,
            COUNT(DISTINCT pm_all.id) AS member_count,
            COUNT(t.id) AS total_tasks,
            SUM(CASE WHEN t.status = "done" THEN 1 ELSE 0 END) AS done_tasks
     FROM projects p
     JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
     LEFT JOIN project_members pm_all ON pm_all.project_id = p.id
     LEFT JOIN tasks t ON t.project_id = p.id
     WHERE (? = "" OR p.name LIKE CONCAT("%", ?, "%"))
     GROUP BY p.id, p.name, p.description, p.status
     ORDER BY p.updated_at DESC, p.id DESC'
);
$statement->execute([$userId, $search, $search]);
$projects = $statement->fetchAll();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dự án</title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../includes/header.php'; ?>
            <main class="main-content">
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Danh mục</span>
                        <h1>Dự án của bạn</h1>
                    </div>
                </div>

                <form class="search-form" method="get" action="">
                    <label for="project-search">Tìm kiếm dự án</label>
                    <div class="search-row">
                        <input id="project-search" type="search" name="search" value="<?php echo e($search); ?>" placeholder="Nhập tên dự án">
                        <button class="button" type="submit">Tìm kiếm</button>
                    </div>
                </form>

                <?php if ($projects): ?>
                    <section class="project-grid">
                        <?php foreach ($projects as $project): ?>
                            <?php
                            $total = (int) $project['total_tasks'];
                            $done = (int) $project['done_tasks'];
                            $progress = $total > 0 ? (int) round($done * 100 / $total) : 0;
                            ?>
                            <article class="project-card">
                                <div class="project-card-header">
                                    <h2><?php echo e($project['name']); ?></h2>
                                    <span class="status-badge <?php echo e($project['status']); ?>"><?php echo $project['status'] === 'active' ? 'Đang hoạt động' : 'Đã lưu trữ'; ?></span>
                                </div>
                                <p><?php echo e($project['description'] ?: 'Chưa có mô tả dự án.'); ?></p>
                                <dl class="project-meta">
                                    <div><dt>Thành viên</dt><dd><?php echo (int) $project['member_count']; ?></dd></div>
                                    <div><dt>Tổng task</dt><dd><?php echo $total; ?></dd></div>
                                    <div><dt>Đã hoàn thành</dt><dd><?php echo $done; ?></dd></div>
                                </dl>
                                <div class="progress-label"><span>Tiến độ</span><strong><?php echo $progress; ?>%</strong></div>
                                <div class="progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo $progress; ?>">
                                    <span style="width:<?php echo $progress; ?>%"></span>
                                </div>
                                <a class="button button-full" href="<?php echo e(app_url('tasks/board/?project_id=' . (int) $project['id'])); ?>">Vào dự án</a>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php elseif ($search !== ''): ?>
                    <div class="empty-state">Không tìm thấy dự án nào khớp với "<?php echo e($search); ?>".</div>
                <?php else: ?>
                    <div class="empty-state">Bạn chưa tham gia dự án nào.</div>
                <?php endif; ?>
            </main>
            <?php require __DIR__ . '/../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>
