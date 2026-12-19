<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';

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
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO projects (name, description, owner_id, status, created_at)
                 VALUES (?, ?, ?, "active", NOW())'
            );
            $stmt->execute([$old['name'], $old['description'], $userId]);
            $projectId = (int)$pdo->lastInsertId();

            // Thêm owner vào project_members
            $stmt = $pdo->prepare(
                'INSERT INTO project_members (project_id, user_id, role, joined_at)
                 VALUES (?, ?, "owner", NOW())'
            );
            $stmt->execute([$projectId, $userId]);

            $pdo->commit();
            flash('success', 'Tạo dự án thành công');
            redirect('projects/');
        } catch (Throwable $ex) {
            $pdo->rollBack();
            $errors[] = 'Lỗi tạo dự án, vui lòng thử lại';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="app-main">
    <h1>Tạo dự án</h1>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?php echo e($err); ?></div>
    <?php endforeach; ?>

    <form method="POST" class="form">
        <?php echo csrf_field(); ?>

        <label>Tên dự án:</label>
        <input type="text" name="name" value="<?php echo e($old['name']); ?>" required maxlength="150">

        <label>Mô tả:</label>
        <textarea name="description"><?php echo e($old['description']); ?></textarea>

        <button type="submit" class="btn btn-primary">Tạo</button>
    </form>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>