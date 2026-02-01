<?php
if (!isset($data)) {
    $data = [];
}
require_once __DIR__ . '/../../../app/config.php';
require_once __DIR__ . '/../../../app/Markdown.php';
//Trang chi tiet bai viet
$post = $data['post'] ?? null;
if (!$post) {
    echo '<div class="container py-4"><div class="alert alert-danger">Bài viết không tìm thấy.</div></div>';
    render_footer();
    return;
}
$publishedAt = !empty($post['ngayDang']) ? date('d/m/Y H:i', strtotime($post['ngayDang'])) : '';
$contentHtml = markdown_to_html($post['noiDung'] ?? '');
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <a href="<?= APP_URL ?>/Post/listPosts" class="btn btn-outline-secondary btn-sm">← Quay lại danh sách</a>
                <div class="text-muted small">
                    <span class="me-2">Mã: <?= htmlspecialchars($post['id'] ?? '') ?></span>
                    <?php if ($publishedAt): ?>
                        <span>Đăng: <?= htmlspecialchars($publishedAt) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <h1 class="h3 fw-bold mb-2"><?= htmlspecialchars($post['tieuDe'] ?? '') ?></h1>
            <?php if ($publishedAt): ?>
                <div class="text-muted mb-3">Đăng ngày <?= htmlspecialchars($publishedAt) ?></div>
            <?php endif; ?>

            <?php if (!empty($post['hinhAnh'])): ?>
                <img src="<?= APP_URL ?>/public/<?= htmlspecialchars($post['hinhAnh']) ?>" class="img-fluid rounded mb-3" alt="<?= htmlspecialchars($post['tieuDe'] ?? '') ?>">
            <?php endif; ?>

            <div class="bg-white p-3 rounded shadow-sm">
                <?= $contentHtml ?: '<span class="text-muted">Ch’øa cA3 nAÿi dung</span>' ?>
            </div>
        </div>
    </div>
</div>

<?php render_footer(); ?>
