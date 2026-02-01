<?php
require_once __DIR__ . '/../../../app/config.php';
$error = isset($data['error']) ? $data['error'] : '';
?>
<div class="container py-4">
    <h2>Đăng ký</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= APP_URL ?>/Auth/register">
        <div class="mb-3">
            <label class="form-label">Tên đăng nhập</label>
            <input type="text" name="username" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button class="btn btn-primary" type="submit">Đăng ký</button>
    </form>
</div>

<?php render_footer(); ?>

