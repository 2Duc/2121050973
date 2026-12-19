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

$statement = $pdo->prepare(
    'UPDATE notifications SET is_read = 1 WHERE user_id = ?'
);
$statement->execute([$_SESSION['user_id']]);
redirect('notifications/');
