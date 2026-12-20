<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();

$userId = current_user_id();
$error = '';

$pageTitle = 'Tạo công việc';

// Lấy danh sách dự án có quyền tạo công việc
$stmt = $pdo->prepare("
    SELECT p.id, p.name
    FROM projects p
    INNER JOIN project_members pm
        ON p.id = pm.project_id
    WHERE pm.user_id = ?
        AND pm.role IN ('owner', 'manager')
        AND p.status = 'active'
    ORDER BY p.name
");

$stmt->execute([$userId]);
$projects = $stmt->fetchAll();

// Lấy dữ liệu từ form
$projectId = (int) ($_POST['project_id']
    ?? $_GET['project_id']
    ?? 0);

$title = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$assigneeId = (int) ($_POST['assignee_id'] ?? 0);
$status = $_POST['status'] ?? 'todo';
$priority = $_POST['priority'] ?? 'medium';
$deadline = $_POST['deadline'] ?? '';

// Danh sách trạng thái
$statuses = [
    'todo' => 'Chưa thực hiện',
    'in_progress' => 'Đang thực hiện',
    'review' => 'Đang kiểm tra',
    'done' => 'Hoàn thành'
];

// Danh sách mức độ ưu tiên
$priorities = [
    'low' => 'Thấp',
    'medium' => 'Trung bình',
    'high' => 'Cao',
    'urgent' => 'Khẩn cấp'
];

// Kiểm tra dự án hợp lệ
$allowedProjectIds = array_map(
    'intval',
    array_column($projects, 'id')
);

$validProject = in_array(
    $projectId,
    $allowedProjectIds,
    true
);

// Lấy thành viên thuộc dự án
$members = [];

if ($validProject) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.username
        FROM project_members pm
        INNER JOIN users u ON pm.user_id = u.id
        WHERE pm.project_id = ?
        ORDER BY u.full_name
    ");

    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();
}

// Xử lý khi gửi form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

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

    if (
        !$validProject ||
        !can_do($userId, $projectId, 'task.create')
    ) {

        $error = 'Bạn không có quyền tạo công việc trong dự án này.';

    } elseif ($title === '') {

        $error = 'Vui lòng nhập tên công việc.';

    } elseif (!array_key_exists($status, $statuses)) {

        $error = 'Trạng thái không hợp lệ.';

    } elseif (!array_key_exists($priority, $priorities)) {

        $error = 'Mức độ ưu tiên không hợp lệ.';

    } elseif (
        $assigneeId !== 0 &&
        !in_array($assigneeId, $memberIds, true)
    ) {

        $error = 'Người được giao không thuộc dự án.';

    } elseif (!$validDeadline) {

        $error = 'Hạn hoàn thành không hợp lệ.';

    } else {

        try {
            $stmt = $pdo->prepare("
                INSERT INTO tasks (
                    project_id,
                    title,
                    description,
                    assignee_id,
                    creator_id,
                    status,
                    priority,
                    deadline
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $projectId,
                $title,
                $description,
                $assigneeId ?: null,
                $userId,
                $status,
                $priority,
                $deadline !== '' ? $deadline : null
            ]);

            $taskId = (int) $pdo->lastInsertId();

            flash(
                'success',
                'Tạo công việc thành công!'
            );

            redirect('tasks/detail/?id=' . $taskId);

        } catch (PDOException $exception) {

            error_log($exception->getMessage());

            $error = 'Không thể tạo công việc. Vui lòng thử lại.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">

    <link rel="stylesheet" href="<?= e(app_url('assets/css/task-form.css')) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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

                        <h1>Tạo công việc mới</h1>
                    </div>
                </div>

                <div class="content-card task-form-card">

                    <?php if ($error !== ''): ?>

                        <div class="form-alert">
                            <?= e($error) ?>
                        </div>

                    <?php endif; ?>

                    <?php if (empty($projects)): ?>

                        <div class="empty-state">
                            Bạn chưa có dự án nào được phép
                            tạo công việc.
                        </div>

                    <?php else: ?>

                        <form method="POST" class="task-form">

                            <?= csrf_field() ?>

                            <!-- Dự án -->
                            <div class="task-form-group">

                                <label for="project_id">
                                    Dự án
                                    <span class="task-form-required">*</span>
                                </label>

                                <select name="project_id" id="project_id" required>

                                    <option value="">
                                        -- Chọn dự án --
                                    </option>

                                    <?php foreach ($projects as $project): ?>

                                        <option value="<?= e($project['id']) ?>" <?= $projectId === (int) $project['id']
                                              ? 'selected' : '' ?>>

                                            <?= e($project['name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <small>
                                    Chọn dự án để tải danh sách thành viên.
                                </small>

                            </div>

                            <!-- Tên công việc -->
                            <div class="task-form-group">

                                <label for="title">
                                    Tên công việc
                                    <span class="task-form-required">*</span>
                                </label>

                                <input type="text" name="title" id="title" value="<?= e($title) ?>"
                                    placeholder="Nhập tên công việc" required>

                            </div>

                            <!-- Mô tả -->
                            <div class="task-form-group">

                                <label for="description">
                                    Mô tả công việc
                                </label>

                                <textarea name="description" id="description"
                                    placeholder="Nhập nội dung mô tả..."><?= e($description) ?></textarea>

                            </div>

                            <!-- Người được giao -->
                            <div class="task-form-group">

                                <label for="assignee_id">
                                    Người được giao
                                </label>

                                <select name="assignee_id" id="assignee_id">

                                    <option value="0">
                                        -- Chưa phân công --
                                    </option>

                                    <?php foreach ($members as $member): ?>

                                        <option value="<?= e($member['id']) ?>" <?= $assigneeId === (int) $member['id']
                                              ? 'selected' : '' ?>>

                                            <?= e($member['full_name']) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>

                            <div class="task-form-row">

                                <!-- Trạng thái -->
                                <div class="task-form-group">

                                    <label for="status">
                                        Trạng thái
                                    </label>

                                    <select name="status" id="status">

                                        <?php foreach ($statuses as $key => $label): ?>

                                            <option value="<?= e($key) ?>" <?= $status === $key
                                                  ? 'selected' : '' ?>>

                                                <?= e($label) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <!-- Mức độ ưu tiên -->
                                <div class="task-form-group">

                                    <label for="priority">
                                        Mức độ ưu tiên
                                    </label>

                                    <select name="priority" id="priority">

                                        <?php foreach ($priorities as $key => $label): ?>

                                            <option value="<?= e($key) ?>" <?= $priority === $key
                                                  ? 'selected' : '' ?>>

                                                <?= e($label) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                            </div>

                            <!-- Deadline -->
                            <div class="task-form-group">

                                <label for="deadline">
                                    Hạn hoàn thành
                                </label>

                               <input type="text"
       name="deadline"
       id="deadline"
       placeholder="dd/mm/yyyy"
       value="<?= e($deadline) ?>">

<small>Nhập ngày trực tiếp hoặc chọn từ lịch.</small>

                            </div>

                            <!-- Nút chức năng -->
                            <div class="task-form-actions">

                                <a class="button button-secondary" href="<?= e(app_url('projects/')) ?>">
                                    Hủy
                                </a>

                                <button type="submit" class="button">
                                    Tạo công việc
                                </button>

                            </div>

                        </form>

                    <?php endif; ?>

                </div>

            </main>

            <?php require __DIR__ . '/../../includes/footer.php'; ?>

        </div>

    </div>

    <script>
        const projectSelect = document.getElementById('project_id');

        if (projectSelect) {
            projectSelect.addEventListener('change', function () {
                const url = new URL(window.location.href);

                url.searchParams.set('project_id', this.value);

                window.location.href = url.toString();
            });
        }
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
    <script>
const deadlineText = document.getElementById('deadline_text');
const deadlineDate = document.getElementById('deadline');

if (deadlineText && deadlineDate) {
    deadlineText.addEventListener('input', function () {
        const value = this.value.trim();

        this.setCustomValidity('');
        deadlineDate.value = '';

        if (value === '') return;

        const match = value.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);

        if (match) {
            const iso = `${match[3]}-${match[2]}-${match[1]}`;
            deadlineDate.value = iso;

            if (deadlineDate.value === iso) return;
        }

        this.setCustomValidity('Vui lòng nhập ngày hợp lệ (dd/mm/yyyy).');
    });

    deadlineDate.addEventListener('change', function () {
        deadlineText.value = this.value
            ? this.value.split('-').reverse().join('/')
            : '';

        deadlineText.setCustomValidity('');
    });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<script>
flatpickr("#deadline", {
    dateFormat: "Y-m-d",
    altInput: true,
    altFormat: "d/m/Y",
    allowInput: true,
    disableMobile: true,
    position: "below",

    onReady: function (selectedDates, dateStr, instance) {
        instance.altInput.placeholder = "dd/mm/yyyy";
        instance.altInput.maxLength = 10;
        instance.altInput.inputMode = "numeric";

        instance.altInput.addEventListener("input", function () {
            this.value = this.value.replace(/[^0-9/]/g, "");
        });
    }
});
</script>
</body>

</html>