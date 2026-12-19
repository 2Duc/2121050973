<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/db.php';

if (is_logged_in()) {
    redirect('');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../includes/csrf.php';
    require_valid_csrf();

    $username = sanitize((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id, username, password, full_name FROM users WHERE username = ? LIMIT 1'
        );
        $statement->execute([$username]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            redirect('');
        }

        $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập</title>
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body class="auth-page">
    <main class="auth-card">
        <h1>Đăng nhập</h1>
        <?php if ($error !== ''): ?>
            <p class="form-alert" role="alert"><?php echo e($error); ?></p>
        <?php endif; ?>
        <form method="post" action="">
            <?php echo csrf_field(); ?>
            <label>
                Tên đăng nhập
                <input type="text" name="username" value="<?php echo e($_POST['username'] ?? ''); ?>" required>
            </label>
            <label>
                Mật khẩu
                <input type="password" name="password" required>
            </label>
            <button class="button" type="submit">Đăng nhập</button>
        </form>
    </main>
</body>
</html>
