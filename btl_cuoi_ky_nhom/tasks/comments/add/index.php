<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/csrf.php';
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/notifications.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không hợp lệ.');
}

require_valid_csrf();

$taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
$content = sanitize((string) ($_POST['content'] ?? ''));
$userId = (int) $_SESSION['user_id'];

if (!$taskId || $content === '') {
    http_response_code(400);
    exit('Task hoặc nội dung comment không hợp lệ.');
}

$taskStatement = $pdo->prepare(
    'SELECT id, project_id, title, assignee_id, creator_id
     FROM tasks WHERE id = ?'
);
$taskStatement->execute([$taskId]);
$task = $taskStatement->fetch();

if (!$task) {
    http_response_code(404);
    exit('Không tìm thấy task.');
}

if (!can_do($userId, (int) $task['project_id'], 'comment')) {
    http_response_code(403);
    exit('Bạn không phải thành viên của dự án.');
}

$insertStatement = $pdo->prepare(
    'INSERT INTO comments (task_id, user_id, content) VALUES (?, ?, ?)'
);
$insertStatement->execute([$taskId, $userId, $content]);

$userStatement = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
$userStatement->execute([$userId]);
$commenterName = (string) $userStatement->fetchColumn();
$recipients = [];

if (!empty($task['assignee_id'])) {
    $recipients[(int) $task['assignee_id']] = true;
}
$recipients[(int) $task['creator_id']] = true;

foreach (array_keys($recipients) as $recipientId) {
    if ($recipientId === $userId) {
        continue;
    }

    create_notification(
        $recipientId,
        'comment_added',
        $commenterName . ' đã bình luận trong task ' . $task['title'],
        'tasks/detail/?id=' . (int) $taskId
    );
}

redirect('tasks/detail/?id=' . (int) $taskId);
