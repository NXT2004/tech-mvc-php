<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';
require_once __DIR__ . '/../../app/Markdown.php';

$ratings = $data['ratings'] ?? [];
$total = isset($data['total']) ? (int)$data['total'] : 0;
$page_num = isset($data['page_num']) ? (int)$data['page_num'] : 1;
$per_page = isset($data['per_page']) ? (int)$data['per_page'] : 15;
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$productId = $filters['product_id'] ?? '';
$visible = $filters['visible'] ?? '';
$sort = $filters['sort'] ?? 'date_desc';
?>
<div class="container">
    <h2 class="mb-4">Quản lý đánh giá <small class="text-muted">(<?= $total ?>)</small></h2>

    <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Rating/adminList">
        <div class="col-md-3">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo nội dung/người dùng/sản phẩm">
        </div>
        <div class="col-md-2">
            <input type="text" name="product_id" value="<?= htmlspecialchars($productId) ?>" class="form-control" placeholder="Product ID">
        </div>
        <div class="col-md-2">
            <select name="visible" class="form-select">
                <option value="" <?= $visible === '' ? 'selected' : '' ?>>Tất cả</option>
                <option value="1" <?= $visible === '1' ? 'selected' : '' ?>>Hiển thị</option>
                <option value="0" <?= $visible === '0' ? 'selected' : '' ?>>Ẩn</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-select">
                <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                <option value="rating_desc" <?= $sort === 'rating_desc' ? 'selected' : '' ?>>Sao cao đến thấp</option>
                <option value="rating_asc" <?= $sort === 'rating_asc' ? 'selected' : '' ?>>Sao thấp đến cao</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
        </div>
        <input type="hidden" name="per_page" value="<?= htmlspecialchars($per_page) ?>">
    </form>

    <?= renderAdminPagination($page_num, $total, $per_page, APP_URL . '/Rating/adminList', ['q' => $keyword, 'product_id' => $productId, 'visible' => $visible, 'sort' => $sort, 'per_page' => $per_page]) ?>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-striped table-bordered m-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Sản phẩm</th>
                        <th>Người dùng</th>
                        <th>Sao</th>
                        <th>Nội dung</th>
                        <th>Ảnh</th>
                        <th>Hiển thị</th>
                        <th>Ngày tạo</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($ratings)): ?>
                    <?php foreach ($ratings as $r): ?>
                        <tr>
                            <td class="align-middle"><?= htmlspecialchars($r['id']) ?></td>
                            <td class="align-middle"><a href="<?= APP_URL ?>/Home/detail/<?= rawurlencode($r['product_id']) ?>"><?= htmlspecialchars($r['product_id']) ?></a></td>
                            <td class="align-middle"><?= htmlspecialchars($r['user_id'] ?? 'Khách') ?></td>
                            <td class="align-middle"><?= (int)$r['rating'] ?></td>
                            <td class="align-middle text-center">
                                <?php
                                $commentHtml = markdown_to_html($r['comment'] ?? '');
                                $hasComment = trim((string)($r['comment'] ?? '')) !== '';
                                ?>
                                <?php if ($hasComment): ?>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#ratingPreviewModal"
                                            data-md-title="Đánh giá #<?= htmlspecialchars($r['id']) ?>"
                                            data-md-preview="<?= htmlspecialchars($commentHtml) ?>">
                                        Xem Markdown
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">Chưa có</span>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle">
                                <?php if (!empty($r['images'])): ?>
                                    <?php foreach ($r['images'] as $img): ?>
                                        <a href="<?= APP_URL ?>/<?= htmlspecialchars($img['file_path']) ?>" target="_blank">
                                            <img src="<?= APP_URL ?>/<?= htmlspecialchars($img['file_path']) ?>" alt="img" style="max-height:60px;" class="me-1 rounded">
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle"><?= !empty($r['is_visible']) ? '<span class="badge bg-success">Có</span>' : '<span class="badge bg-warning text-dark">Ẩn</span>' ?></td>
                            <td class="align-middle"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                            <td class="align-middle">
                                <div class="btn-group" role="group">
                                    <form method="post" action="<?= APP_URL ?>/Rating/hide" style="display:inline;">
                                        <input type="hidden" name="rating_id" value="<?= htmlspecialchars($r['id']) ?>">
                                        <input type="hidden" name="action" value="<?= $r['is_visible'] ? 'hide' : 'show' ?>">
                                        <button type="submit" class="btn btn-sm <?= $r['is_visible'] ? 'btn-warning' : 'btn-success' ?>">
                                            <?= $r['is_visible'] ? 'Ẩn' : 'Hiển thị' ?>
                                        </button>
                                    </form>
                                    <form method="post" action="<?= APP_URL ?>/Rating/delete" style="display:inline;" onsubmit="return confirm('Xóa đánh giá?');">
                                        <input type="hidden" name="rating_id" value="<?= htmlspecialchars($r['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center">Chưa có đánh giá nào</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= renderAdminPagination($page_num, $total, $per_page, APP_URL . '/Rating/adminList', ['q' => $keyword, 'product_id' => $productId, 'visible' => $visible, 'sort' => $sort, 'per_page' => $per_page]) ?>
</div>

<div class="modal fade" id="ratingPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Xem trước Markdown</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-muted">Chưa có nội dung.</div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('[data-md-preview]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const modal = document.getElementById('ratingPreviewModal');
        if (!modal) return;
        const titleNode = modal.querySelector('.modal-title');
        const body = modal.querySelector('.modal-body');
        if (titleNode) {
            titleNode.textContent = btn.dataset.mdTitle || 'Xem trước Markdown';
        }
        if (body) {
            body.innerHTML = btn.dataset.mdPreview || '<div class="text-muted">Chưa có nội dung.</div>';
        }
    });
});
</script>
