<?php
require_once __DIR__ . '/../../../app/config.php';
$error = isset($data['error']) ? $data['error'] : '';
$success = isset($data['success']) ? $data['success'] : '';
$token = isset($data['token']) ? $data['token'] : '';
?>
<div class="container py-4">
    <h2>Đặt lại mật khẩu</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (empty($success)): ?>
        <form method="post" action="<?= APP_URL ?>/Auth/reset/<?= htmlspecialchars($token) ?>">
            <div class="mb-3">
                <label for="password" class="form-label">Mật khẩu mới</label>
                <input id="password" type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="confirm" class="form-label">Xác nhận mật khẩu</label>
                <input id="confirm" type="password" name="confirm" class="form-control" required>
            </div>
            <button class="btn btn-primary" type="submit">Cập nhật mật khẩu</button>
        </form>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
