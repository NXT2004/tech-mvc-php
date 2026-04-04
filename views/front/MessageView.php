<?php
$type = $data['type'] ?? 'info';
$message = $data['message'] ?? 'Đã xảy ra lỗi.';
$actionUrl = $data['actionUrl'] ?? null;
$actionLabel = $data['actionLabel'] ?? null;
?>
<div class="container py-4">
    <div class="alert alert-<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($message) ?></div>
    <?php if ($actionUrl && $actionLabel): ?>
        <a href="<?= htmlspecialchars($actionUrl) ?>" class="btn btn-outline-secondary"><?= htmlspecialchars($actionLabel) ?></a>
    <?php endif; ?>
</div>
