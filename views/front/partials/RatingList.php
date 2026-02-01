<?php
require_once __DIR__ . '/../../../app/Markdown.php';
// expects $ratings (array), $total (int), $page, $per_page
if (!isset($ratings) || !is_array($ratings))
{
    $ratings = [];
}
$total = isset($total) ? (int)$total : 0;
$page = isset($page) ? (int)$page : 1;
$per_page = isset($per_page) ? (int)$per_page : 10;
?>
<div class="container mt-3">
    <h5>Đánh giá (<?= (int)$total ?>)</h5>
    <?php if (count($ratings) === 0): ?>
        <div class="text-muted">Chưa có đánh giá nào.</div>
    <?php else: ?>
        <?php foreach ($ratings as $r): ?>
            <div class="card mb-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <?php for ($s=1;$s<=5;$s++): ?>
                                <?php if ($s <= (int)$r['rating']): ?>
                                    <span style="color:#f5c542;">★</span>
                                <?php else: ?>
                                    <span style="color:#ccc;">★</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <strong class="ms-2"><?= htmlspecialchars($r['title'] ?? '') ?></strong>
                        </div>
                        <div class="text-muted small"><?= htmlspecialchars($r['created_at']) ?></div>
                    </div>
                    <div class="mt-2 mb-1 markdown-body">
                        <?= markdown_to_html($r['comment'] ?? '') ?>
                    </div>
                    <?php if (!empty($r['images'])): ?>
                        <div class="mt-2">
                            <?php foreach ($r['images'] as $img): ?>
                                <a href="<?= APP_URL ?>/<?= htmlspecialchars($img['file_path']) ?>" target="_blank">
                                    <img src="<?= APP_URL ?>/<?= htmlspecialchars($img['file_path']) ?>" alt="rating image" style="max-height:80px;" class="me-2 rounded" />
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php // simple pagination ?>
        <?php $pages = max(1, ceil($total / $per_page)); ?>
        <?php if ($pages > 1): ?>
            <nav>
                <ul class="pagination">
                    <?php
                    // determine product id for pagination links
                    $pid_for_link = isset($product_id) ? $product_id : (isset($ratings[0]['product_id']) ? $ratings[0]['product_id'] : '');
                    if ($pid_for_link === '' && isset($_GET['product_id'])) $pid_for_link = $_GET['product_id'];
                    ?>
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <li class="page-item <?= $p==$page? 'active':'' ?>">
                            <a class="page-link" href="?url=Rating/listByProduct&product_id=<?= urlencode($pid_for_link) ?>&page=<?= $p ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
