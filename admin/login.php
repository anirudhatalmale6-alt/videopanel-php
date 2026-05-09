<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Already logged in
if (is_admin_logged_in()) {
    header('Location: ' . ADMIN_PATH . '/');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        if (admin_login($username, $password)) {
            header('Location: ' . ADMIN_PATH . '/');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login - <?= SITE_NAME ?> Admin</title>
    <link rel="stylesheet" href="/public/css/style.css">
    <style>
        body { background: #0a0a0a; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
        .login-container { width: 100%; max-width: 400px; padding: 20px; }
        .login-card { background: #1a1a1a; border: 1px solid #2a2a2a; border-radius: 12px; padding: 40px; }
        .login-brand { text-align: center; margin-bottom: 30px; }
        .login-brand h1 { color: #f97316; font-size: 1.75rem; margin: 0 0 5px; }
        .login-brand p { color: #9ca3af; margin: 0; font-size: 0.875rem; }
        .login-error { background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.3); color: #ef4444; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.875rem; text-align: center; }
        .login-form label { display: block; color: #9ca3af; font-size: 0.875rem; margin-bottom: 6px; font-weight: 500; }
        .login-form .form-group { margin-bottom: 20px; }
        .login-form input[type="text"],
        .login-form input[type="password"] { width: 100%; padding: 12px 16px; background: #0a0a0a; border: 1px solid #2a2a2a; border-radius: 8px; color: #fff; font-size: 1rem; outline: none; transition: border-color 0.2s; box-sizing: border-box; }
        .login-form input:focus { border-color: #f97316; }
        .login-form button { width: 100%; padding: 12px; background: #f97316; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background 0.2s; }
        .login-form button:hover { background: #ea580c; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-brand">
                <h1><?= SITE_NAME ?></h1>
                <p>Admin Panel</p>
            </div>

            <?php if ($error): ?>
                <div class="login-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($username ?? '') ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">Sign In</button>
            </form>
        </div>
    </div>
</body>
</html>
