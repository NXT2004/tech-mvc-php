<?php
require_once __DIR__ . '/../../../app/config.php';
$error = isset($data['error']) ? $data['error'] : '';
$success = isset($data['success']) ? $data['success'] : '';
?>
<div class="container py-4">
    <h2>Khôi phục mật khẩu</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= APP_URL ?>/Auth/recover">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <button class="btn btn-primary" type="submit">Gửi yêu cầu</button>
    </form>
</div>

<?php render_footer(); ?>

