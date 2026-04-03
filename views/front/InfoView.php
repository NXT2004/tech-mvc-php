<?php
if (!isset($data)) {
    $data = [];
}
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/Markdown.php';

$page = $data['page'] ?? null;
$contentHtml = $page ? markdown_to_html($page['content'] ?? '') : '';
?>
<div class="container py-4">
    <?php if ($page): ?>
        <div class="bg-white p-3 rounded shadow-sm markdown-body">
            <?= $contentHtml ?: '<span class="text-muted">Chưa có nội dung.</span>' ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">Hiện chưa có thông tin nào được cập nhật. Vui lòng quý khách quay lại sau!</div>
    <?php endif; ?>
</div>

<style>
    .markdown-body h1, .markdown-body h2, .markdown-body h3, .markdown-body h4 { margin-top: 1.25rem; }
    .markdown-body p { margin-bottom: 0.75rem; }
    .markdown-body ul, .markdown-body ol { padding-left: 1.2rem; margin-bottom: 0.75rem; }
    .markdown-body img { max-width: 100%; height: auto; }
</style>

<?php render_footer(); ?>
