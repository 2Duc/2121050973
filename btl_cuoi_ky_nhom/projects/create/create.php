<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/notifications.php';

require_login();
$userId = current_user_id();
$errors = [];
$old = ['name' => '', 'description' => ''];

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
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO projects (name, description, owner_id, status, created_at)
                 VALUES (?, ?, ?, "active", NOW())'
            );
            $stmt->execute([$old['name'], $old['description'], $userId]);
            $projectId = (int)$pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO project_members (project_id, user_id, role, joined_at)
                 VALUES (?, ?, "owner", NOW())'
            );
            $stmt->execute([$projectId, $userId]);

            notify_project_members(
                $projectId,
                'project_created',
                'Dự án mới: ' . $old['name'],
                'tasks/board/?project_id=' . $projectId
            );

            $pdo->commit();
            flash('success', 'Tạo dự án thành công');
            redirect('projects/');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Project creation failed: ' . $ex->getMessage());
            $errors[] = 'Lỗi tạo dự án, vui lòng thử lại';
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tạo dự án</title>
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
                        <h1>Tạo dự án</h1>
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
                            <button type="submit" class="button">Tạo dự án</button>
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