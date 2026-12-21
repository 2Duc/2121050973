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
$newRole = (string) ($_POST['role'] ?? '');
$actorId = (int) $_SESSION['user_id'];

if (!$projectId || !$userId || !in_array($newRole, ['owner', 'manager', 'member'], true)) {
    http_response_code(400);
    exit('Dữ liệu không hợp lệ.');
}

if (project_role($pdo, $actorId, (int) $projectId) !== 'owner') {
    http_response_code(403);
    exit('Chỉ owner mới được phân quyền.');
}

$projectStatement = $pdo->prepare('SELECT name FROM projects WHERE id = ?');
$projectStatement->execute([$projectId]);
$project = $projectStatement->fetch();
$memberStatement = $pdo->prepare(
    'SELECT role FROM project_members WHERE project_id = ? AND user_id = ?'
);
$memberStatement->execute([$projectId, $userId]);
$oldRole = $memberStatement->fetchColumn();

if (!$project || $oldRole === false) {
    http_response_code(404);
    exit('Không tìm thấy dự án hoặc thành viên.');
}

if ((string) $oldRole === 'owner' && $newRole !== 'owner') {
    $ownerCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM project_members WHERE project_id = ? AND role = 'owner'"
    );
    $ownerCountStatement->execute([$projectId]);
    if ((int) $ownerCountStatement->fetchColumn() <= 1) {
        http_response_code(409);
        exit('Không thể bỏ vai trò owner cuối cùng.');
    }
}

$pdo->beginTransaction();
try {
    $updateStatement = $pdo->prepare(
        'UPDATE project_members SET role = ? WHERE project_id = ? AND user_id = ?'
    );
    $updateStatement->execute([$newRole, $projectId, $userId]);

    create_notification(
        (int) $userId,
        'role_changed',
        'Vai trò của bạn trong dự án ' . $project['name'] . ' đã đổi thành ' . $newRole,
        'projects/members/?project_id=' . (int) $projectId
    );

    notify_project_members(
        (int) $projectId,
        'role_changed',
        'Vai trò một thành viên trong dự án ' . $project['name'] . ' đã được cập nhật.',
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
