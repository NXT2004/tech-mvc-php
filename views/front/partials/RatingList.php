<?php
$ratings = $data['ratings'] ?? [];
$total = isset($data['ratingTotal']) ? (int)$data['ratingTotal'] : 0;
$page = isset($data['ratingPage']) ? (int)$data['ratingPage'] : 1;
$perPage = isset($data['ratingPerPage']) ? (int)$data['ratingPerPage'] : 10;
$pageUrl = $data['ratingPageUrl'] ?? null;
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
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <?php if ($s <= (int)$r['rating']): ?>
                                    <span style="color:#f5c542;">★</span>
                                <?php else: ?>
                                    <span style="color:#ccc;">★</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <strong class="ms-2"><?= htmlspecialchars($r['title'] ?? '') ?></strong>
                        </div>
                        <div class="text-muted small"><?= htmlspecialchars($r['created_at'] ?? '') ?></div>
                    </div>
                    <div class="mt-2 mb-1 markdown-body">
                        <?= Markdown::toHtml($r['comment'] ?? '') ?>
                    </div>
                    <?php if (!empty($r['images'])): ?>
                        <div class="mt-2">
                            <?php foreach ($r['images'] as $img): ?>
                                <a href="<?= APP_URL ?>/<?= htmlspecialchars($img['file_path']) ?>" target="_blank" rel="noreferrer">
                                    <img src="<?= APP_URL ?>/<?= htmlspecialchars($img['file_path']) ?>" alt="rating image" style="max-height:80px;" class="me-2 rounded" />
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php $pages = max(1, (int)ceil($total / max(1, $perPage))); ?>
        <?php if ($pages > 1 && $pageUrl): ?>
            <nav>
                <ul class="pagination">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <li class="page-item <?= $p == $page ? 'active' : '' ?>">
                            <?php $separator = strpos($pageUrl, '?') === false ? '?' : '&'; ?>
                            <a class="page-link" href="<?= htmlspecialchars($pageUrl . $separator . 'page=' . $p) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
