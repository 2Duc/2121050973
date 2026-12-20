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

$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
$stmt->execute([$projectId]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    flash('error', 'Dự án không tồn tại');
    redirect('projects/');
}

if (project_role($pdo, $userId, $projectId) !== 'owner') {
    flash('error', 'Chỉ Owner được xóa dự án');
    redirect('projects/');
}

$stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
$stmt->execute([$projectId]);

flash('success', 'Đã xóa dự án');
redirect('projects/');