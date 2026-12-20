<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/statistics.php';

require_login();
$userId = current_user_id();

$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';

$sql = "SELECT p.*,
               pm.role AS my_role,
               (SELECT COUNT(*) FROM project_members pm2 WHERE pm2.project_id = p.id) AS member_count,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS task_count
        FROM projects p
        JOIN project_members pm ON pm.project_id = p.id
        WHERE pm.user_id = :user_id";
$params = ['user_id' => $userId];

if ($search !== '') {
    $sql .= " AND p.name LIKE :search";
    $params['search'] = '%' . $search . '%';
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Danh sách dự án</title>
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
                        <span class="page-eyebrow">Quản lý</span>
                        <h1>Danh sách dự án</h1>
                    </div>
                    <a class="button" href="<?php echo e(app_url('projects/create/create.php')); ?>">+ Tạo dự án</a>
                </div>

                <?php $flash = flash('success'); if ($flash): ?>
                    <div class="form-alert success"><?php echo e($flash); ?></div>
                <?php endif; ?>
                <?php $flash = flash('error'); if ($flash): ?>
                    <div class="form-alert error"><?php echo e($flash); ?></div>
                <?php endif; ?>

                <form method="GET" class="search-form">
                    <label for="search-project">Tìm dự án</label>
                    <div class="search-row">
                        <input id="search-project" type="text" name="search" value="<?php echo e($search); ?>" placeholder="Nhập tên dự án...">
                        <button type="submit" class="button">Tìm</button>
                    </div>
                </form>

                <?php if (empty($projects)): ?>
                    <div class="empty-state">Chưa có dự án nào.</div>
                <?php else: ?>
                    <div class="project-grid">
                        <?php foreach ($projects as $p): ?>
                            <?php
                            $isOwner = ($p['my_role'] ?? '') === 'owner';
                            $progress = project_progress((int)$p['id']);
                            ?>
                            <article class="project-card">
                                <div class="project-card-header">
                                    <h2><?php echo e($p['name']); ?></h2>
                                    <span class="count-badge"><?php echo e($p['my_role'] ?? ''); ?></span>
                                </div>
                                <p><?php echo e($p['description'] ?: 'Không có mô tả'); ?></p>
                                <dl class="project-meta">
                                    <div>
                                        <dt>Thành viên</dt>
                                        <dd><?php echo (int)$p['member_count']; ?></dd>
                                    </div>
                                    <div>
                                        <dt>Task</dt>
                                        <dd><?php echo (int)$p['task_count']; ?></dd>
                                    </div>
                                    <div>
                                        <dt>Tiến độ</dt>
                                        <dd><?php echo $progress; ?>%</dd>
                                    </div>
                                </dl>
                                <div class="progress-label">
                                    <span>Hoàn thành</span>
                                    <strong><?php echo $progress; ?>%</strong>
                                </div>
                                <div class="progress-track" aria-hidden="true">
                                    <span class="progress-fill" style="width: <?php echo max(0, min(100, $progress)); ?>%;"></span>
                                </div>
                                <div class="project-actions" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:auto;padding-top:14px;">
                                    <a class="button button-full" href="<?php echo e(app_url('tasks/board/?project_id=' . (int)$p['id'])); ?>">Vào dự án</a>
                                    <a class="button button-secondary button-small" href="<?php echo e(app_url('projects/members/?project_id=' . (int)$p['id'])); ?>">Thành viên</a>
                                    <?php if ($isOwner): ?>
                                        <a class="button button-secondary button-small" href="<?php echo e(app_url('projects/edit/edit.php?project_id=' . (int)$p['id'])); ?>">Sửa</a>
                                        <form method="POST" action="<?php echo e(app_url('projects/delete/delete.php')); ?>" style="display:inline;" onsubmit="return confirm('Bạn chắc chắn muốn xóa dự án này?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="project_id" value="<?php echo (int)$p['id']; ?>">
                                            <button type="submit" class="button button-small" style="background:#ef4444;border-color:#ef4444;">Xóa</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
            <?php require __DIR__ . '/../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>