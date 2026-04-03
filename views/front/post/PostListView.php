<?php
if (!isset($data)) {
    $data = [];
}
require_once __DIR__ . '/../../../app/config.php';
require_once __DIR__ . '/../../../app/Markdown.php';
//Trang danh sach bai viet
$posts = $data['posts'] ?? [];
$total = isset($data['total']) ? (int)$data['total'] : count($posts);
$page = isset($data['page']) ? (int)$data['page'] : 1;
$perPage = isset($data['per_page']) ? (int)$data['per_page'] : 10;
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$sort = $filters['sort'] ?? 'date_desc';
$from = $filters['from'] ?? '';
$to = $filters['to'] ?? '';
$totalPages = max(1, (int)ceil($total / max(1, $perPage)));

$buildUrl = function ($pageNum) use ($keyword, $sort, $from, $to, $perPage) {
    $params = ['page' => $pageNum, 'per_page' => $perPage];
    if ($keyword !== '') $params['q'] = $keyword;
    if ($from !== '') $params['from'] = $from;
    if ($to !== '') $params['to'] = $to;
    if ($sort !== '') $params['sort'] = $sort;
    $query = http_build_query($params);
    return APP_URL . '/Post/listPosts' . ($query ? '?' . $query : '');
};
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="mb-0">Danh sách bộ sưu tập</h2>
        <a href="<?= APP_URL ?>/Home/show" class="btn btn-outline-secondary btn-sm">Về trang chủ</a>
    </div>

    <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Post/listPosts">
        <div class="col-md-4">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo tiêu đề">
        </div>
        <div class="col-md-2">
            <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control" placeholder="Từ ngày">
        </div>
        <div class="col-md-2">
            <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control" placeholder="Đến ngày">
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-select">
                <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Ngày mới nhất</option>
                <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Ngày cũ nhất</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tiêu đề A-Z</option>
                <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Tiêu đề Z-A</option>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-primary" type="submit">Lọc</button>
        </div>
        <input type="hidden" name="per_page" value="<?= htmlspecialchars($perPage) ?>">
    </form>

    <?php if ($total > 0): ?>
        <div class="text-muted small mb-3">
            Đang hiển thị <?= count($posts) ?> / <?= $total ?> bài viết<?= $keyword ? ' cho từ khóa "' . htmlspecialchars($keyword) . '"' : '' ?>.
        </div>
    <?php endif; ?>

    <?php if (empty($posts)): ?>
        <div class="alert alert-info">Hiện chưa có bộ sưu tập nào. WoodFlow sẽ sớm cập nhật những chia sẻ mới về nội thất và đồ gỗ mỹ nghệ hiện đại.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($posts as $post): ?>
                <?php
                $publishedAt = !empty($post['ngayDang']) ? date('d/m/Y H:i', strtotime($post['ngayDang'])) : '';
                $previewHtml = markdown_to_html($post['noiDung'] ?? '');
                $excerpt = htmlspecialchars(mb_substr(strip_tags($previewHtml), 0, 100));
                ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <a href="<?= APP_URL ?>/Post/detail/<?= htmlspecialchars($post['id']) ?>" class="text-decoration-none text-dark">
                        <div class="card h-100 shadow-sm">
                            <?php if (!empty($post['hinhAnh'])): ?>
                                <img src="<?= APP_URL ?>/public/<?= htmlspecialchars($post['hinhAnh']) ?>" class="card-img-top" alt="<?= htmlspecialchars($post['tieuDe']) ?>" style="height:180px;object-fit:cover;">
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title mb-2"><?= htmlspecialchars($post['tieuDe']) ?></h5>
                                <?php if ($publishedAt): ?>
                                    <small class="text-muted d-block mb-2">Đăng ngày <?= htmlspecialchars($publishedAt) ?></small>
                                <?php endif; ?>
                                <p class="card-text text-muted small mb-0"><?= $excerpt ?>...</p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-4">
                <ul class="pagination mb-0">
                    <?php if ($totalPages > 5): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($buildUrl(1)) ?>">&laquo;</a></li>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($p = $start; $p < $page; $p++): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($buildUrl($p)) ?>"><?= $p ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item active"><span class="page-link"><?= $page ?></span></li>
                    <?php for ($p = $page + 1; $p <= $end; $p++): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($buildUrl($p)) ?>"><?= $p ?></a></li>
                    <?php endfor; ?>
                    <?php if ($totalPages > 5): ?>
                        <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($buildUrl($totalPages)) ?>">&raquo;</a></li>
                    <?php endif; ?>
                </ul>
                <span class="text-muted small">Trang <?= $page ?> / <?= $totalPages ?></span>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
