<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/notifications.php';

require_login();
$userId = current_user_id();

$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
$stmt->execute([$projectId]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    flash('error', 'Dự án không tồn tại');
    redirect('projects/');
}

$role = project_role($pdo, $userId, $projectId);
if ($role !== 'owner') {
    flash('error', 'Chỉ Owner được sửa dự án');
    redirect('projects/');
}

$errors = [];
$old = ['name' => $project['name'], 'description' => $project['description']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $old['name'] = trim((string)($_POST['name'] ?? ''));
    $old['description'] = trim((string)($_POST['description'] ?? ''));

    if ($old['name'] === '') {
        $errors[] = 'Tên dự án bắt buộc';
    } elseif (mb_strlen($old['name']) > 150) {
        $errors[] = 'Tên dự án tối đa 150 ký tự';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE projects SET name = ?, description = ?, updated_at = NOW() WHERE id = ?'
            );
            $stmt->execute([$old['name'], $old['description'], $projectId]);

            notify_project_members(
                $projectId,
                'project_updated',
                'Thông tin dự án ' . $old['name'] . ' đã được cập nhật.',
                'tasks/board/?project_id=' . $projectId
            );

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        flash('success', 'Cập nhật dự án thành công');
        redirect('projects/');
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sửa dự án</title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../../includes/header.php'; ?>
            <main class="main-content">
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Quản lý</span>
                        <h1>Sửa dự án</h1>
                    </div>
                    <a class="button button-secondary" href="<?php echo e(app_url('projects/')); ?>">← Quay lại</a>
                </div>

                <?php foreach ($errors as $err): ?>
                    <div class="form-alert error"><?php echo e($err); ?></div>
                <?php endforeach; ?>

                <section class="content-card" style="max-width:640px;">
                    <form method="POST">
                        <?php echo csrf_field(); ?>

                        <label for="name">Tên dự án</label>
                        <input id="name" type="text" name="name" value="<?php echo e($old['name']); ?>" required maxlength="150">

                        <label for="description">Mô tả</label>
                        <textarea id="description" name="description" rows="5"><?php echo e($old['description']); ?></textarea>

                        <div style="display:flex;gap:10px;margin-top:16px;">
                            <button type="submit" class="button">Lưu thay đổi</button>
                            <a class="button button-secondary" href="<?php echo e(app_url('projects/')); ?>">Hủy</a>
                        </div>
                    </form>
                </section>
            </main>
            <?php require __DIR__ . '/../../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>