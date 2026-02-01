<?php
require_once __DIR__ . '/../../../app/config.php';
$error = isset($data['error']) ? $data['error'] : '';
?>
<div class="container py-4">
    <h2>Đăng nhập</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= APP_URL ?>/Auth/login<?php if (isset($_GET['return'])) echo '?return=' . urlencode($_GET['return']); ?>">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button class="btn btn-primary" type="submit">Đăng nhập</button>
        <a href="<?= APP_URL ?>/Auth/recover" class="ms-3">Quên mật khẩu</a>
    </form>
</div>

<?php render_footer(); ?>

