<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('projects/');
}

require_valid_csrf();

$taskId = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
$stmt->execute([$taskId]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    flash('error', 'Task không tồn tại');
    redirect('projects/');
}
$projectId = (int)$task['project_id'];

if (!can_do($userId, $projectId, 'task.delete')) {
    flash('error', 'Không có quyền xóa task');
    redirect('tasks/board/?project_id=' . $projectId);
}

$stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
$stmt->execute([$taskId]);

$stmt = $pdo->prepare(
    'INSERT INTO activity_logs (user_id, project_id, task_id, action, description, created_at)

     VALUES (?, ?, NULL, "delete_task", "Xóa task", NOW())'
);
$stmt->execute([$userId, $projectId]);

     VALUES (?, ?, ?, "delete_task", "Xóa task", NOW())'
);
$stmt->execute([$userId, $projectId, $taskId]);

flash('success', 'Đã xóa task');
redirect('tasks/board/?project_id=' . $projectId);