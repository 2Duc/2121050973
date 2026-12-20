<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();

$projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);
if (!$projectId || !can_do((int) $_SESSION['user_id'], (int) $projectId, 'view')) {
    http_response_code(403);
    exit('Bạn không có quyền xem dự án này.');
}

$projectStatement = $pdo->prepare('SELECT id, name FROM projects WHERE id = ?');
$projectStatement->execute([$projectId]);
$project = $projectStatement->fetch();
if (!$project) {
    http_response_code(404);
    exit('Không tìm thấy dự án.');
}

$membersStatement = $pdo->prepare(
    'SELECT pm.id, pm.role, pm.joined_at, u.id AS user_id, u.full_name, u.email
     FROM project_members pm
     JOIN users u ON u.id = pm.user_id
     WHERE pm.project_id = ?
     ORDER BY FIELD(pm.role, "owner", "manager", "member"), u.full_name'
);
$membersStatement->execute([$projectId]);
$members = $membersStatement->fetchAll();

$availableStatement = $pdo->prepare(
    'SELECT u.id, u.full_name, u.email
     FROM users u
     WHERE NOT EXISTS (
         SELECT 1 FROM project_members pm
         WHERE pm.project_id = ? AND pm.user_id = u.id
     )
     ORDER BY u.full_name'
);
$availableStatement->execute([$projectId]);
$availableUsers = $availableStatement->fetchAll();

$canManageMembers = in_array(project_role($pdo, (int) $_SESSION['user_id'], (int) $projectId), ['owner', 'manager'], true);
$canChangeRoles = project_role($pdo, (int) $_SESSION['user_id'], (int) $projectId) === 'owner';
$base = app_url('projects/members/');
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thành viên dự án</title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/members.css')); ?>">
</head>
<body class="app-body">
    <div class="app-shell">
        <?php require __DIR__ . '/../../includes/sidebar.php'; ?>
        <div class="app-main">
            <?php require __DIR__ . '/../../includes/header.php'; ?>
            <main class="main-content members-page">
                <div class="page-heading">
                    <div>
                        <span class="page-eyebrow">Dự án</span>
                        <h1>Thành viên: <?php echo e($project['name']); ?></h1>
                    </div>
                </div>

    <?php if ($canManageMembers && $availableUsers): ?>
        <h2>Thêm thành viên</h2>
        <form method="post" action="<?php echo e(app_url('projects/members/add/')); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="project_id" value="<?php echo (int) $projectId; ?>">
            <label>Người dùng
                <select name="user_id" required>
                    <?php foreach ($availableUsers as $user): ?>
                        <option value="<?php echo (int) $user['id']; ?>"><?php echo e($user['full_name'] . ' (' . $user['email'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Vai trò
                <select name="role">
                    <option value="member">Member</option>
                    <option value="manager">Manager</option>
                </select>
            </label>
            <button type="submit">Thêm</button>
        </form>
    <?php endif; ?>

    <h2>Danh sách thành viên</h2>
    <table>
        <thead><tr><th>Tên</th><th>Email</th><th>Vai trò</th><th>Ngày tham gia</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($members as $member): ?>
            <tr>
                <td><?php echo e($member['full_name']); ?></td>
                <td><?php echo e($member['email']); ?></td>
                <td><?php echo e($member['role']); ?></td>
                <td><?php echo e($member['joined_at']); ?></td>
                <td>
                    <?php if ($canChangeRoles): ?>
                        <form class="inline-form" method="post" action="<?php echo e(app_url('projects/members/role/')); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="project_id" value="<?php echo (int) $projectId; ?>">
                            <input type="hidden" name="user_id" value="<?php echo (int) $member['user_id']; ?>">
                            <select name="role">
                                <?php foreach (['owner', 'manager', 'member'] as $role): ?>
                                    <option value="<?php echo e($role); ?>" <?php echo $member['role'] === $role ? 'selected' : ''; ?>><?php echo e($role); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Đổi vai trò</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($canManageMembers): ?>
                        <form class="inline-form" method="post" action="<?php echo e(app_url('projects/members/remove/')); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="project_id" value="<?php echo (int) $projectId; ?>">
                            <input type="hidden" name="user_id" value="<?php echo (int) $member['user_id']; ?>">
                            <button type="submit" data-confirm="Xóa thành viên khỏi dự án?">Xóa</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
            </main>
            <?php require __DIR__ . '/../../includes/footer.php'; ?>
        </div>
    </div>
    <script src="<?php echo e(app_url('assets/js/main.js')); ?>" defer></script>
</body>
</html>
