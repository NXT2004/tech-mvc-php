<?php
if (!isset($data)) $data = [];
require_once __DIR__ . '/../../../app/config.php';
$error = $data['error'] ?? null;
$username = $data['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập quản trị</title>
    <link rel="stylesheet" href="<?= APP_BASE ?>/public/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= APP_BASE ?>/public/css/theme-f5.css">
    <style>
        body { background-color: #f5fff7; }
        .login-box { max-width: 420px; margin: 6rem auto; }
    </style>
</head>
<body class="admin-page">
<div class="container login-box">
    <div class="card shadow-sm">
        <div class="card-body">
            <h4 class="card-title mb-3">Đăng nhập quản trị</h4>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= APP_URL ?>/BackAuth/login">
                <div class="mb-3">
                    <label class="form-label" for="back_username">Tên người dùng</label>
                    <input id="back_username" type="text" name="username" class="form-control" value="<?= htmlspecialchars($username) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="back_password">Mật khẩu</label>
                    <input id="back_password" type="password" name="password" class="form-control" required>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <button class="btn btn-primary" type="submit">Đăng nhập</button>
                    <a href="<?= APP_URL ?>/Home/show" class="btn btn-link">Trở về trang chủ</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="<?= APP_BASE ?>/public/js/bootstrap.bundle.min.js"></script>
</body>
</html>
