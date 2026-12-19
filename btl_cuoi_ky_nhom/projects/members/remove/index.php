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

$projectId = filter_input(INPUT_POST, 'project_id', FILTER_VALIDATE_INT);
$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$actorId = (int) $_SESSION['user_id'];

if (!$projectId || !$userId) {
    http_response_code(400);
    exit('Dữ liệu không hợp lệ.');
}

$actorRole = project_role($pdo, $actorId, (int) $projectId);
if (!in_array($actorRole, ['owner', 'manager'], true) || !can_do($actorId, (int) $projectId, 'member.remove')) {
    http_response_code(403);
    exit('Bạn không có quyền xóa thành viên.');
}

$memberStatement = $pdo->prepare(
    'SELECT role FROM project_members WHERE project_id = ? AND user_id = ?'
);
$memberStatement->execute([$projectId, $userId]);
$targetRole = $memberStatement->fetchColumn();

if ($targetRole === false) {
    http_response_code(404);
    exit('Không tìm thấy thành viên.');
}

if ($targetRole === 'owner') {
    if ($actorRole !== 'owner') {
        http_response_code(403);
        exit('Manager không được xóa owner.');
    }

    $ownerCountStatement = $pdo->prepare(
        "SELECT COUNT(*) FROM project_members WHERE project_id = ? AND role = 'owner'"
    );
    $ownerCountStatement->execute([$projectId]);
    if ((int) $ownerCountStatement->fetchColumn() <= 1) {
        http_response_code(409);
        exit('Không thể xóa owner cuối cùng.');
    }
}

$deleteStatement = $pdo->prepare(
    'DELETE FROM project_members WHERE project_id = ? AND user_id = ?'
);
$deleteStatement->execute([$projectId, $userId]);

redirect('projects/members/?project_id=' . (int) $projectId);
