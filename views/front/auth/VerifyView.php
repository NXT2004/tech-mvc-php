<?php
require_once __DIR__ . '/../../../app/config.php';
$error = isset($data['error']) ? $data['error'] : '';
$email = isset($data['email']) ? $data['email'] : '';
?>
<div class="container py-4">
    <h2>Xác thực tài khoản</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <p>Mã xác thực đã được gửi tới: <strong><?= htmlspecialchars($email) ?></strong></p>
    <form method="post" action="<?= APP_URL ?>/Auth/verify">
        <div class="mb-3">
            <label class="form-label">Mã xác thực (OTP)</label>
            <input type="text" name="token" class="form-control" required>
        </div>
        <button class="btn btn-primary" type="submit">Xác thực</button>
    </form>
</div>

<?php render_footer(); ?>

