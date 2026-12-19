<?php

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/csrf.php';
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../includes/permissions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không hợp lệ.');
}

require_valid_csrf();

$commentId = filter_input(INPUT_POST, 'comment_id', FILTER_VALIDATE_INT);
$userId = (int) $_SESSION['user_id'];

if (!$commentId) {
    http_response_code(400);
    exit('Comment không hợp lệ.');
}

$statement = $pdo->prepare(
    'SELECT c.id, c.user_id, c.task_id, t.project_id
     FROM comments c
     JOIN tasks t ON t.id = c.task_id
     WHERE c.id = ?'
);
$statement->execute([$commentId]);
$comment = $statement->fetch();

if (!$comment) {
    http_response_code(404);
    exit('Không tìm thấy comment.');
}

$role = project_role($pdo, $userId, (int) $comment['project_id']);
$canDelete = (int) $comment['user_id'] === $userId
    || in_array($role, ['manager', 'owner'], true);

if (!$canDelete) {
    http_response_code(403);
    exit('Bạn không có quyền xóa comment này.');
}

$deleteStatement = $pdo->prepare('DELETE FROM comments WHERE id = ?');
$deleteStatement->execute([$commentId]);

redirect('tasks/detail/?id=' . (int) $comment['task_id']);
