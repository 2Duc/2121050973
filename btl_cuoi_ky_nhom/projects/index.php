<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/statistics.php';

require_login();
$userId = current_user_id();

$search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';

// Lấy dự án user là thành viên
$sql = "SELECT p.*,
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

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="app-main">
    <div class="page-header">
        <h1>Danh sách dự án</h1>
        <a class="btn btn-primary" href="<?php echo e(app_url('projects/create/')); ?>">+ Tạo dự án</a>
    </div>

    <?php $flash = flash('success'); if ($flash): ?>
        <div class="alert alert-success"><?php echo e($flash); ?></div>
    <?php endif; ?>
    <?php $flash = flash('error'); if ($flash): ?>
        <div class="alert alert-error"><?php echo e($flash); ?></div>
    <?php endif; ?>

    <form method="GET" class="search-form">
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Tìm dự án...">
        <button type="submit">Tìm</button>
    </form>

    <?php if (empty($projects)): ?>
        <p>Chưa có dự án nào.</p>
    <?php else: ?>
        <div class="project-list">
            <?php foreach ($projects as $p): ?>
                <div class="project-card">
                    <h3><?php echo e($p['name']); ?></h3>
                    <p><?php echo e($p['description']); ?></p>
                    <p class="meta">
                        Thành viên: <?php echo (int)$p['member_count']; ?> |
                        Task: <?php echo (int)$p['task_count']; ?> |
                        Tiến độ: <?php echo project_progress((int)$p['id']); ?>%
                    </p>
                    <a href="<?php echo e(app_url('tasks/board/?project_id=' . $p['id'])); ?>">Vào dự án</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>