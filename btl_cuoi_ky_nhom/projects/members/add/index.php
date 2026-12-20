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

$projectId = filter_input(INPUT_POST, 'project_id', FILTER_VALIDATE_INT);
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$role = (string) ($_POST['role'] ?? 'member');
$actorId = (int) $_SESSION['user_id'];

if (!$projectId || !$userId || !in_array($role, ['manager', 'member'], true)) {
    http_response_code(400);
    exit('Dữ liệu không hợp lệ.');
}

if (!can_do($actorId, (int) $projectId, 'member.add')) {
    http_response_code(403);
    exit('Chỉ owner hoặc manager mới được thêm thành viên.');
}

$projectStatement = $pdo->prepare('SELECT name FROM projects WHERE id = ?');
$projectStatement->execute([$projectId]);
$project = $projectStatement->fetch();
$userStatement = $pdo->prepare('SELECT id FROM users WHERE id = ?');
$userStatement->execute([$userId]);

if (!$project || !$userStatement->fetch()) {
    http_response_code(404);
    exit('Không tìm thấy dự án hoặc người dùng.');
}

$checkStatement = $pdo->prepare(
    'SELECT id FROM project_members WHERE project_id = ? AND user_id = ?'
);
$checkStatement->execute([$projectId, $userId]);
if ($checkStatement->fetch()) {
    http_response_code(409);
    exit('Người dùng đã là thành viên của dự án.');
}

$pdo->beginTransaction();
try {
    $insertStatement = $pdo->prepare(
        'INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, ?)'
    );
    $insertStatement->execute([$projectId, $userId, $role]);

    create_notification(
        (int) $userId,
        'added_to_project',
        'Bạn đã được thêm vào dự án ' . $project['name'] . ' với vai trò ' . $role,
        'projects/'
    );

    notify_project_members(
        (int) $projectId,
        'added_to_project',
        'Một thành viên mới đã được thêm vào dự án ' . $project['name'] . '.',
        'projects/members/?project_id=' . (int) $projectId,
        (int) $userId
    );

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $ex;
}

redirect('projects/members/?project_id=' . (int) $projectId);
