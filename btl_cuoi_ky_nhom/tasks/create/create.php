<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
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

if (!can_do($userId, $projectId, 'task.create')) {
    flash('error', 'Không có quyền tạo task');
    redirect('tasks/board/?project_id=' . $projectId);
}

// Thành viên dự án cho select assignee
$stmt = $pdo->prepare(
    'SELECT u.id, u.full_name
     FROM project_members pm
     JOIN users u ON u.id = pm.user_id
     WHERE pm.project_id = ?
     ORDER BY u.full_name'
);
$stmt->execute([$projectId]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$old = [
    'title' => '', 'description' => '', 'assignee_id' => '',
    'priority' => 'medium', 'deadline' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $old['title']       = trim((string)($_POST['title'] ?? ''));
    $old['description'] = trim((string)($_POST['description'] ?? ''));
    $old['assignee_id'] = ($_POST['assignee_id'] ?? '') !== '' ? (int)$_POST['assignee_id'] : null;
    $old['priority']    = (string)($_POST['priority'] ?? 'medium');
    $old['deadline']    = trim((string)($_POST['deadline'] ?? ''));

    if ($old['title'] === '') {
        $errors[] = 'Tiêu đề bắt buộc';
    } elseif (mb_strlen($old['title']) > 200) {
        $errors[] = 'Tiêu đề tối đa 200 ký tự';
    }

    if (!in_array($old['priority'], ['low','medium','high','urgent'], true)) {
        $old['priority'] = 'medium';
    }

    if ($old['deadline'] !== '' && $old['deadline'] < date('Y-m-d')) {
        $errors[] = 'Deadline phải từ hôm nay trở đi';
    }

    if ($old['assignee_id'] !== null) {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM project_members WHERE project_id = ? AND user_id = ?'
        );
        $stmt->execute([$projectId, $old['assignee_id']]);
        if (!$stmt->fetchColumn()) {
            $errors[] = 'Người được giao không thuộc dự án';
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO tasks
                 (project_id, title, description, assignee_id, creator_id,
                  status, priority, deadline, position, created_at)
                 VALUES (?, ?, ?, ?, ?, "todo", ?, ?, 0, NOW())'
            );
            $stmt->execute([
                $projectId, $old['title'], $old['description'],
                $old['assignee_id'], $userId,
                $old['priority'],
                $old['deadline'] !== '' ? $old['deadline'] : null,
            ]);
            $taskId = (int)$pdo->lastInsertId();

            $assigneeId = $old['assignee_id'] !== null
                ? (int) $old['assignee_id']
                : null;
            $assignmentNotificationSent = $assigneeId !== null
                && $assigneeId !== $userId;

            if ($assignmentNotificationSent) {
                create_notification(
                    $assigneeId,
                    'task_assigned',
                    "Bạn được giao task {$old['title']}",
                    'tasks/detail/?id=' . $taskId
                );
            }

            notify_project_members(
                $projectId,
                'task_created',
                'Task mới được tạo: ' . $old['title'],
                'tasks/detail/?id=' . $taskId,
                $assignmentNotificationSent ? $assigneeId : null
            );

            $stmt = $pdo->prepare(
                'INSERT INTO activity_logs (user_id, project_id, task_id, action, description, created_at)
                 VALUES (?, ?, ?, "create_task", "Tạo task mới", NOW())'
            );
            $stmt->execute([$userId, $projectId, $taskId]);

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        flash('success', 'Tạo task thành công');
        redirect('tasks/detail/?id=' . $taskId);
    }
}

require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
?>

<main class="app-main">
    <h1>Tạo task — <?php echo e($project['name']); ?></h1>

    <?php foreach ($errors as $err): ?>
        <div class="alert alert-error"><?php echo e($err); ?></div>
    <?php endforeach; ?>

    <form method="POST" class="form">
        <?php echo csrf_field(); ?>

        <label>Tiêu đề:</label>
        <input type="text" name="title" value="<?php echo e($old['title']); ?>" required maxlength="200">

        <label>Mô tả:</label>
        <textarea name="description"><?php echo e($old['description']); ?></textarea>

        <label>Người được giao:</label>
        <select name="assignee_id">
            <option value="">-- Chưa giao --</option>
            <?php foreach ($members as $m): ?>
                <option value="<?php echo (int)$m['id']; ?>"
                    <?php echo ($old['assignee_id'] == $m['id']) ? 'selected' : ''; ?>>
                    <?php echo e($m['full_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Độ ưu tiên:</label>
        <select name="priority">
            <?php
            $priorities = ['low'=>'Thấp','medium'=>'Trung bình','high'=>'Cao','urgent'=>'Khẩn cấp'];
            foreach ($priorities as $val => $label): ?>
                <option value="<?php echo $val; ?>"
                    <?php echo ($old['priority'] === $val) ? 'selected' : ''; ?>>
                    <?php echo e($label); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Deadline:</label>
        <input type="date" name="deadline" value="<?php echo e($old['deadline']); ?>">

        <button type="submit" class="btn btn-primary">Tạo</button>
        <a href="<?php echo e(app_url('tasks/board/?project_id=' . $projectId)); ?>">Hủy</a>
    </form>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>