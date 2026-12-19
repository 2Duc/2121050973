<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Phương thức không hợp lệ.');
}

require_valid_csrf();
$notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
if (!$notificationId) {
    http_response_code(400);
    exit('Thông báo không hợp lệ.');
}

$statement = $pdo->prepare(
    'UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?'
);
$statement->execute([$notificationId, $_SESSION['user_id']]);
redirect('notifications/');
