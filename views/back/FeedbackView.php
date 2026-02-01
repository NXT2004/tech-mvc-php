<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';
require_once __DIR__ . '/../../app/Markdown.php';

$activeTab = $data['active_tab'] ?? 'feedback';
$feedbackTab = $data['feedback_tab'] ?? 'list';

$feedback = $data['feedback'] ?? [];
$feedbackTotal = isset($data['feedback_total']) ? (int)$data['feedback_total'] : 0;
$feedbackPage = isset($data['feedback_page']) ? (int)$data['feedback_page'] : 1;
$feedbackPerPage = isset($data['feedback_per_page']) ? (int)$data['feedback_per_page'] : 15;
$feedbackFilters = $data['feedback_filters'] ?? [];

$categories = $data['categories'] ?? [];
$activeCategories = $data['active_categories'] ?? [];
$catFilters = $data['cat_filters'] ?? [];

$ratings = $data['ratings'] ?? [];
$ratingTotal = isset($data['rating_total']) ? (int)$data['rating_total'] : 0;
$ratingPage = isset($data['rating_page']) ? (int)$data['rating_page'] : 1;
$ratingPerPage = isset($data['rating_per_page']) ? (int)$data['rating_per_page'] : 15;
$ratingFilters = $data['rating_filters'] ?? [];

if (session_status() === PHP_SESSION_NONE) session_start();
$adminMsg = $_SESSION['feedback_admin_msg'] ?? null;
unset($_SESSION['feedback_admin_msg']);

$statusOptions = [
    'pending' => 'Chờ duyệt',
    'reviewing' => 'Đang xử lý',
    'resolved' => 'Đã giải quyết',
    'closed' => 'Đã đóng',
];
?>
<div class="container">
    <h2 class="mb-3">Phản hồi &amp; đánh giá</h2>
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'feedback' ? 'active' : '' ?>" href="<?= APP_URL ?>/Feedback/admin?tab=feedback">Phản hồi</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'ratings' ? 'active' : '' ?>" href="<?= APP_URL ?>/Feedback/admin?tab=ratings">Đánh giá sản phẩm</a>
        </li>
    </ul>

    <?php if ($adminMsg): ?>
        <div class="alert alert-info"><?= htmlspecialchars($adminMsg) ?></div>
    <?php endif; ?>

    <?php if ($activeTab === 'ratings'): ?>
        <div id="tab-ratings">
            <h5 class="mb-3">Quản lý đánh giá sản phẩm <small class="text-muted">(<?= $ratingTotal ?>)</small></h5>
            <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Feedback/admin">
                <input type="hidden" name="tab" value="ratings">
                <div class="col-md-3">
                    <input type="text" name="r_q" value="<?= htmlspecialchars($ratingFilters['keyword'] ?? '') ?>" class="form-control" placeholder="Tìm theo nội dung/người dùng/sản phẩm">
                </div>
                <div class="col-md-2">
                    <input type="text" name="r_product" value="<?= htmlspecialchars($ratingFilters['product_id'] ?? '') ?>" class="form-control" placeholder="Product ID">
                </div>
                <div class="col-md-2">
                    <select name="r_visible" class="form-select">
                        <option value="" <?= ($ratingFilters['visible'] ?? '') === '' ? 'selected' : '' ?>>Tất cả</option>
                        <option value="1" <?= ($ratingFilters['visible'] ?? '') === '1' ? 'selected' : '' ?>>Hiển thị</option>
                        <option value="0" <?= ($ratingFilters['visible'] ?? '') === '0' ? 'selected' : '' ?>>Ẩn</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="r_sort" class="form-select">
                        <option value="date_desc" <?= ($ratingFilters['sort'] ?? '') === 'date_desc' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="date_asc" <?= ($ratingFilters['sort'] ?? '') === 'date_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                        <option value="rating_desc" <?= ($ratingFilters['sort'] ?? '') === 'rating_desc' ? 'selected' : '' ?>>Sao cao đến thấp</option>
                        <option value="rating_asc" <?= ($ratingFilters['sort'] ?? '') === 'rating_asc' ? 'selected' : '' ?>>Sao thấp đến cao</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="hidden" name="r_per_page" value="<?= htmlspecialchars($ratingPerPage) ?>">
                    <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
                </div>
            </form>

            <?= renderAdminPagination(
                $ratingPage,
                $ratingTotal,
                $ratingPerPage,
                APP_URL . '/Feedback/admin',
                [
                    'tab' => 'ratings',
                    'r_q' => $ratingFilters['keyword'] ?? '',
                    'r_product' => $ratingFilters['product_id'] ?? '',
                    'r_visible' => $ratingFilters['visible'] ?? '',
                    'r_sort' => $ratingFilters['sort'] ?? '',
                    'r_per_page' => $ratingPerPage,
                ],
                'r_page'
            ) ?>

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

            <?= renderAdminPagination(
                $ratingPage,
                $ratingTotal,
                $ratingPerPage,
                APP_URL . '/Feedback/admin',
                [
                    'tab' => 'ratings',
                    'r_q' => $ratingFilters['keyword'] ?? '',
                    'r_product' => $ratingFilters['product_id'] ?? '',
                    'r_visible' => $ratingFilters['visible'] ?? '',
                    'r_sort' => $ratingFilters['sort'] ?? '',
                    'r_per_page' => $ratingPerPage,
                ],
                'r_page'
            ) ?>
        </div>
    <?php else: ?>
        <div id="tab-feedback">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <h5 class="mb-0">Phản hồi người dùng <small class="text-muted">(<?= $feedbackTotal ?>)</small></h5>
                <ul class="nav nav-pills">
                    <li class="nav-item"><a class="nav-link <?= $feedbackTab === 'list' ? 'active' : '' ?>" href="<?= APP_URL ?>/Feedback/admin?tab=feedback&fb_tab=list">Danh sách</a></li>
                    <li class="nav-item"><a class="nav-link <?= $feedbackTab === 'categories' ? 'active' : '' ?>" href="<?= APP_URL ?>/Feedback/admin?tab=feedback&fb_tab=categories">Danh mục</a></li>
                </ul>
            </div>

            <?php if ($feedbackTab === 'categories'): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="mb-3">Thêm danh mục</h6>
                        <form class="row g-2 align-items-end" action="<?= APP_URL ?>/Feedback/saveCategory" method="post">
                            <div class="col-md-3">
                                <label class="form-label">Key</label>
                                <input type="text" name="key_name" class="form-control" placeholder="home" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tiêu đề</label>
                                <input type="text" name="title" class="form-control" placeholder="Tên hiển thị" required>
                            </div>
                            <div class="col-md-2 form-check mt-4 pt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="cat_active_new" checked>
                                <label class="form-check-label" for="cat_active_new">Kích hoạt</label>
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary w-100" type="submit">Thêm danh mục</button>
                            </div>
                        </form>
                    </div>
                </div>

                <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Feedback/admin">
                    <input type="hidden" name="tab" value="feedback">
                    <input type="hidden" name="fb_tab" value="categories">
                    <div class="col-md-4">
                        <input type="text" name="cat_q" class="form-control" value="<?= htmlspecialchars($catFilters['keyword'] ?? '') ?>" placeholder="Tìm theo key hoặc tên">
                    </div>
                    <div class="col-md-3">
                        <select name="cat_sort" class="form-select">
                            <option value="title_asc" <?= ($catFilters['sort'] ?? '') === 'title_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                            <option value="title_desc" <?= ($catFilters['sort'] ?? '') === 'title_desc' ? 'selected' : '' ?>>Tên Z-A</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
                    </div>
                </form>

                <div class="card">
                    <div class="card-body p-0">
                        <table class="table table-striped table-bordered m-0">
                            <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Key</th>
                                <th>Tiêu đề</th>
                                <th>Trạng thái</th>
                                <th>Ngày tạo</th>
                                <th>Hành động</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!empty($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="align-middle"><?= htmlspecialchars($cat['id']) ?></td>
                                        <td class="align-middle"><?= htmlspecialchars($cat['key_name']) ?></td>
                                        <td class="align-middle"><?= htmlspecialchars($cat['title']) ?></td>
                                        <td class="align-middle"><?= !empty($cat['is_active']) ? '<span class="badge bg-success">Đang dùng</span>' : '<span class="badge bg-secondary">Tắt</span>' ?></td>
                                        <td class="align-middle"><?= htmlspecialchars($cat['created_at'] ?? '') ?></td>
                                        <td class="align-middle">
                                            <form class="row g-2 align-items-center mb-2" method="post" action="<?= APP_URL ?>/Feedback/saveCategory">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($cat['id']) ?>">
                                                <div class="col-lg-3">
                                                    <input type="text" name="key_name" class="form-control form-control-sm" value="<?= htmlspecialchars($cat['key_name']) ?>" required>
                                                </div>
                                                <div class="col-lg-4">
                                                    <input type="text" name="title" class="form-control form-control-sm" value="<?= htmlspecialchars($cat['title']) ?>" required>
                                                </div>
                                                <div class="col-lg-3 form-check">
                                                    <input class="form-check-input" type="checkbox" name="is_active" id="cat_active_<?= htmlspecialchars($cat['id']) ?>" <?= !empty($cat['is_active']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label small" for="cat_active_<?= htmlspecialchars($cat['id']) ?>">Kích hoạt</label>
                                                </div>
                                                <div class="col-lg-2">
                                                    <button class="btn btn-sm btn-outline-success w-100" type="submit">Lưu</button>
                                                </div>
                                            </form>
                                            <form method="post" action="<?= APP_URL ?>/Feedback/deleteCategory" onsubmit="return confirm('Xóa danh mục này?');">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($cat['id']) ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center">Chưa có danh mục.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Feedback/admin">
                    <input type="hidden" name="tab" value="feedback">
                    <input type="hidden" name="fb_tab" value="list">
                    <div class="col-md-3">
                        <input type="text" name="f_q" value="<?= htmlspecialchars($feedbackFilters['keyword'] ?? '') ?>" class="form-control" placeholder="Tìm theo tiêu đề">
                    </div>
                    <div class="col-md-2">
                        <select name="f_status" class="form-select">
                            <option value="">Tất cả trạng thái</option>
                            <?php foreach ($statusOptions as $key => $label): ?>
                                <option value="<?= $key ?>" <?= ($feedbackFilters['status'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="f_user" class="form-select">
                            <option value="">Khách & người dùng</option>
                            <option value="guest" <?= ($feedbackFilters['user_type'] ?? '') === 'guest' ? 'selected' : '' ?>>Khách</option>
                            <option value="user" <?= ($feedbackFilters['user_type'] ?? '') === 'user' ? 'selected' : '' ?>>Đã đăng nhập</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="f_category" class="form-select">
                            <option value="">Tất cả danh mục</option>
                            <?php foreach ($activeCategories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat['id']) ?>" <?= ($feedbackFilters['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="input-group">
                            <input type="date" name="f_from" class="form-control" value="<?= htmlspecialchars($feedbackFilters['from'] ?? '') ?>">
                            <input type="date" name="f_to" class="form-control" value="<?= htmlspecialchars($feedbackFilters['to'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <select name="f_sort" class="form-select">
                            <option value="date_desc" <?= ($feedbackFilters['sort'] ?? '') === 'date_desc' ? 'selected' : '' ?>>Mới nhất</option>
                            <option value="date_asc" <?= ($feedbackFilters['sort'] ?? '') === 'date_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="hidden" name="f_per_page" value="<?= htmlspecialchars($feedbackPerPage) ?>">
                        <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
                    </div>
                </form>

                <?= renderAdminPagination(
                    $feedbackPage,
                    $feedbackTotal,
                    $feedbackPerPage,
                    APP_URL . '/Feedback/admin',
                    [
                        'tab' => 'feedback',
                        'fb_tab' => 'list',
                        'f_q' => $feedbackFilters['keyword'] ?? '',
                        'f_status' => $feedbackFilters['status'] ?? '',
                        'f_from' => $feedbackFilters['from'] ?? '',
                        'f_to' => $feedbackFilters['to'] ?? '',
                        'f_user' => $feedbackFilters['user_type'] ?? '',
                        'f_sort' => $feedbackFilters['sort'] ?? '',
                        'f_category' => $feedbackFilters['category_id'] ?? '',
                        'f_per_page' => $feedbackPerPage,
                    ],
                    'f_page'
                ) ?>

                <div class="card">
                    <div class="card-body p-0">
                        <table class="table table-striped table-bordered m-0">
                            <thead class="table-dark">
                            <tr>
                                <th width="22%">Tiêu đề</th>
                                <th width="10%">Danh mục</th>
                                <th width="12%">Người gửi</th>
                                <th width="10%">Trạng thái</th>
                                <th width="12%">Ngày</th>
                                <th>Nội dung</th>
                                <th width="14%">Hành động</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!empty($feedback)): ?>
                                <?php foreach ($feedback as $fb): ?>
                                    <tr>
                                        <td class="align-middle"><?= htmlspecialchars($fb['title']) ?></td>
                                        <td class="align-middle"><?= htmlspecialchars($fb['category_title'] ?? '-') ?></td>
                                        <td class="align-middle">
                                            <?php if (!empty($fb['user_id'])): ?>
                                                <span class="badge bg-primary">User #<?= htmlspecialchars($fb['user_id']) ?></span>
                                                <div class="small text-muted"><?= htmlspecialchars($fb['user_name'] ?? '') ?></div>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Khách</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="align-middle">
                                            <span class="badge bg-info text-dark"><?= $statusOptions[$fb['status']] ?? htmlspecialchars($fb['status']) ?></span>
                                        </td>
                                        <td class="align-middle small"><?= htmlspecialchars($fb['created_at'] ?? '') ?></td>
                                        <td class="align-middle">
                                            <div class="text-truncate" style="max-width: 260px;" title="<?= htmlspecialchars($fb['message']) ?>">
                                                <?= nl2br(htmlspecialchars($fb['message'])) ?>
                                            </div>
                                        </td>
                                        <td class="align-middle">
                                            <form class="d-flex flex-column gap-2" method="post" action="<?= APP_URL ?>/Feedback/updateStatus">
                                                <input type="hidden" name="feedback_id" value="<?= htmlspecialchars($fb['id']) ?>">
                                                <select name="status" class="form-select form-select-sm">
                                                    <?php foreach ($statusOptions as $key => $label): ?>
                                                        <option value="<?= $key ?>" <?= ($fb['status'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="btn btn-sm btn-outline-success" type="submit">Cập nhật</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center">Chưa có phản hồi.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?= renderAdminPagination(
                    $feedbackPage,
                    $feedbackTotal,
                    $feedbackPerPage,
                    APP_URL . '/Feedback/admin',
                    [
                        'tab' => 'feedback',
                        'fb_tab' => 'list',
                        'f_q' => $feedbackFilters['keyword'] ?? '',
                        'f_status' => $feedbackFilters['status'] ?? '',
                        'f_from' => $feedbackFilters['from'] ?? '',
                        'f_to' => $feedbackFilters['to'] ?? '',
                        'f_user' => $feedbackFilters['user_type'] ?? '',
                        'f_sort' => $feedbackFilters['sort'] ?? '',
                        'f_category' => $feedbackFilters['category_id'] ?? '',
                        'f_per_page' => $feedbackPerPage,
                    ],
                    'f_page'
                ) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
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
