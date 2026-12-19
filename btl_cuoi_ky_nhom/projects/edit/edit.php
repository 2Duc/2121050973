<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/permissions.php';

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

// Chỉ owner được sửa (dùng project_role)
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
        $stmt = $pdo->prepare(
            'UPDATE projects SET name = ?, description = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$old['name'], $old['description'], $projectId]);

        flash('success', 'Cập nhật dự án thành công');
        redirect('projects/');
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="app-main">
    <h1>Sửa dự án</h1>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?php echo e($err); ?></div>
    <?php endforeach; ?>

    <form method="POST" class="form">
        <?php echo csrf_field(); ?>

        <label>Tên dự án:</label>
        <input type="text" name="name" value="<?php echo e($old['name']); ?>" required maxlength="150">

        <label>Mô tả:</label>
        <textarea name="description"><?php echo e($old['description']); ?></textarea>

        <button type="submit" class="btn btn-primary">Lưu</button>
        <a href="<?php echo e(app_url('projects/')); ?>">Hủy</a>
    </form>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>