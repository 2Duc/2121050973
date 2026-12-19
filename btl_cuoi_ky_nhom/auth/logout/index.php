<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Vui lòng đăng xuất bằng nút xác nhận.');
}

require_valid_csrf();
logout_user();
redirect('auth/login/');
