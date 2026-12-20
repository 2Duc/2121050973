<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_login();

$userId = current_user_id();
$taskId = (int) ($_GET['id'] ?? 0);
$pageTitle = 'Chỉnh sửa công việc';
$error = '';

$stmt = $pdo->prepare("
    SELECT t.*, p.name AS project_name,
           p.status AS project_status
    FROM tasks t
    INNER JOIN projects p ON t.project_id = p.id
    WHERE t.id = ?
");

$stmt->execute([$taskId]);
$task = $stmt->fetch();

if (!$task) {
    http_response_code(404);
    exit('Không tìm thấy công việc.');
}

$projectId = (int) $task['project_id'];

if (!can_do($userId, $projectId, 'task.update')) {
    http_response_code(403);
    exit('Bạn không có quyền chỉnh sửa công việc.');
}

if ($task['project_status'] !== 'active') {
    http_response_code(403);
    exit('Dự án đã được lưu trữ.');
}

$statuses = [
    'todo' => 'Chưa thực hiện',
    'in_progress' => 'Đang thực hiện',
    'review' => 'Đang kiểm tra',
    'done' => 'Hoàn thành'
];

$priorities = [
    'low' => 'Thấp',
    'medium' => 'Trung bình',
    'high' => 'Cao',
    'urgent' => 'Khẩn cấp'
];

$stmt = $pdo->prepare("
    SELECT u.id, u.full_name
    FROM project_members pm
    INNER JOIN users u ON pm.user_id = u.id
    WHERE pm.project_id = ?
    ORDER BY u.full_name
");

$stmt->execute([$projectId]);
$members = $stmt->fetchAll();

$title = $task['title'];
$description = $task['description'] ?? '';
$assigneeId = (int) ($task['assignee_id'] ?? 0);
$status = $task['status'];
$priority = $task['priority'];
$deadline = $task['deadline'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    require_valid_csrf();

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigneeId = (int) ($_POST['assignee_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $deadline = $_POST['deadline'] ?? '';

    $memberIds = array_map(
        'intval',
        array_column($members, 'id')
    );

    $validDeadline = true;

    if ($deadline !== '') {
        $date = DateTime::createFromFormat(
            '!Y-m-d',
            $deadline
        );

        $validDeadline = $date !== false
            && $date->format('Y-m-d') === $deadline;
    }

    if ($title === '') {
        $error = 'Vui lòng nhập tên công việc.';

    } elseif (mb_strlen($title) > 200) {
        $error = 'Tên công việc không được quá 200 ký tự.';

    } elseif (!array_key_exists($status, $statuses)) {
        $error = 'Trạng thái không hợp lệ.';

    } elseif (!array_key_exists($priority, $priorities)) {
        $error = 'Mức độ ưu tiên không hợp lệ.';

    } elseif ($assigneeId !== 0 &&
        !in_array($assigneeId, $memberIds, true)) {

        $error = 'Người được giao không thuộc dự án.';

    } elseif (!$validDeadline) {
        $error = 'Hạn hoàn thành không hợp lệ.';

    } else {

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT status
                FROM tasks
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->execute([$taskId]);
            $oldStatus = $stmt->fetchColumn();

            if ($oldStatus === false) {
                throw new RuntimeException(
                    'Công việc không còn tồn tại.'
                );
            }

            $stmt = $pdo->prepare("
                UPDATE tasks
                SET title = ?,
                    description = ?,
                    assignee_id = ?,
                    status = ?,
                    priority = ?,
                    deadline = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $title,
                $description,
                $assigneeId ?: null,
                $status,
                $priority,
                $deadline !== '' ? $deadline : null,
                $taskId
            ]);

            // Lưu lịch sử thay đổi trạng thái
            if ($oldStatus !== $status) {

                $stmt = $pdo->prepare("
                    INSERT INTO task_status_history
                    (task_id, changed_by, old_status, new_status)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $taskId,
                    $userId,
                    $oldStatus,
                    $status
                ]);
            }

            $pdo->commit();

            flash(
                'success',
                'Cập nhật công việc thành công!'
            );

            redirect('tasks/detail/?id=' . $taskId);

        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($exception->getMessage());

            $error = 'Không thể cập nhật công việc.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet"
          href="<?= e(app_url('assets/css/style.css')) ?>">

    <link rel="stylesheet"
          href="<?= e(app_url('assets/css/task-form.css')) ?>">
</head>

<body>

<div class="app-shell">

    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="app-main">

        <?php require __DIR__ . '/../../includes/header.php'; ?>

        <main class="main-content">

            <div class="page-heading">
                <div>
                    <span class="page-eyebrow">
                        Quản lý công việc
                    </span>
                    <h1>Chỉnh sửa công việc</h1>
                </div>
            </div>

            <div class="content-card task-form-card">

                <?php if ($error !== ''): ?>
                    <div class="form-alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="task-form">

                    <?= csrf_field() ?>

                    <div class="task-form-group">
                        <label>Dự án</label>
                        <input type="text"
                               value="<?= e($task['project_name']) ?>"
                               readonly>
                    </div>

                    <div class="task-form-group">
                        <label for="title">
                            Tên công việc
                            <span class="task-form-required">*</span>
                        </label>

                        <input type="text"
                               name="title"
                               id="title"
                               maxlength="200"
                               value="<?= e($title) ?>"
                               required>
                    </div>

                    <div class="task-form-group">
                        <label for="description">
                            Mô tả công việc
                        </label>

                        <textarea name="description"
                                  id="description"><?= e($description) ?></textarea>
                    </div>

                    <div class="task-form-group">
                        <label for="assignee_id">
                            Người được giao
                        </label>

                        <select name="assignee_id" id="assignee_id">

                            <option value="0">
                                -- Chưa phân công --
                            </option>

                            <?php foreach ($members as $member): ?>

                                <option
                                    value="<?= e($member['id']) ?>"
                                    <?= $assigneeId === (int) $member['id']
                                        ? 'selected' : '' ?>>

                                    <?= e($member['full_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="task-form-row">

                        <div class="task-form-group">
                            <label for="status">Trạng thái</label>

                            <select name="status" id="status">

                                <?php foreach ($statuses as $key => $label): ?>

                                    <option value="<?= e($key) ?>"
                                        <?= $status === $key
                                            ? 'selected' : '' ?>>

                                        <?= e($label) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="task-form-group">
                            <label for="priority">
                                Mức độ ưu tiên
                            </label>

                            <select name="priority" id="priority">

                                <?php foreach ($priorities as $key => $label): ?>

                                    <option value="<?= e($key) ?>"
                                        <?= $priority === $key
                                            ? 'selected' : '' ?>>

                                        <?= e($label) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                    </div>

                    <div class="task-form-group">
                        <label for="deadline">
                            Hạn hoàn thành
                        </label>

                        <input type="date"
                               name="deadline"
                               id="deadline"
                               value="<?= e($deadline) ?>">
                    </div>

                    <div class="task-form-actions">

                        <a class="button button-secondary"
                           href="<?= e(app_url('tasks/detail/?id=' . $taskId)) ?>">
                            Hủy
                        </a>

                        <button type="submit" class="button">
                            Lưu thay đổi
                        </button>

                    </div>

                </form>

            </div>

        </main>

        <?php require __DIR__ . '/../../includes/footer.php'; ?>

    </div>

</div>
<script>
    const titleInput = document.querySelector('input[name="title"]');

    if (titleInput && titleInput.form) {
        titleInput.addEventListener('input', function () {
            this.setCustomValidity('');
        });

        titleInput.form.addEventListener('submit', function (event) {
            if (titleInput.value.trim() === '') {
                event.preventDefault();
                titleInput.setCustomValidity('Vui lòng nhập tên công việc.');
                titleInput.reportValidity();
            }
        });
    }
</script>
</body>
</html>
