<?php
if (!isset($data)) {
    $data = [];
}

require_once __DIR__ . '/../../app/Markdown.php';

if (!isset($data['product'])) {
    require_once "views/home.php";
    echo '<div class="container py-4"><div class="alert alert-danger">Sản phẩm không tồn tại hoặc dữ liệu chưa được truyền.</div><a href="' . APP_URL . '/Home/show' . '" class="btn btn-primary">Quay lại</a></div>';
    render_footer();
    return;
}

$product = $data['product'];
$provider = $data['provider'] ?? null;
$giaGoc = isset($product['giaXuat']) ? $product['giaXuat'] : 0;
$khuyenMai = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
$giaSauSale = $giaGoc;
if ($khuyenMai > 0) {
    $giaSauSale = $giaGoc * (100 - $khuyenMai) / 100;
}
$stock = isset($product['soLuong']) ? (int)$product['soLuong'] : 0;
$descriptionHtml = markdown_to_html($product['moTaSP'] ?? '');
?>
<style>
    body { background-color: #f8f9fa; }
    .product-title { font-size: 1.8rem; font-weight: 600; }
    .price-current { font-size: 1.8rem; font-weight: bold; color: #dc3545; }
    .price-old { font-size: 1.1rem; text-decoration: line-through; color: #6c757d; }
    .product-info p { margin-bottom: 0.4rem; }
    .markdown-body p { margin-bottom: 0.5rem; }
    .markdown-body ul { padding-left: 1.2rem; margin-bottom: 0.75rem; }
</style>
<div class="container py-5">
    <div class="row bg-white shadow rounded p-4">
        <!-- Hình ảnh -->
        <div class="col-md-5 text-center">
            <img src="<?= APP_URL ?>/public/<?= htmlspecialchars($product['hinhAnh'] ?? 'img/products/default.png') ?>"
                 class="img-fluid rounded shadow-sm"
                 alt="<?= htmlspecialchars($product['tenSP'] ?? '') ?>">
        </div>

        <!-- Thông tin -->
        <div class="col-md-7 product-info">
            <h2 class="product-title mb-3"><?= htmlspecialchars($product['tenSP'] ?? '') ?></h2>

            <p><strong>ID loại SP:</strong> <?= htmlspecialchars($product['idLoaiSP'] ?? '') ?></p>
            <p class="<?= $stock <= 0 ? 'text-danger fw-semibold' : '' ?>">
                <strong>Tồn kho:</strong>
                <?= $stock <= 0 ? 'Hết hàng' : htmlspecialchars($stock) ?>
            </p>

            <!-- Giá -->
            <div class="my-3">
                <span class="price-current">
                    <?= number_format($giaSauSale, 0, ',', '.') ?>₫
                </span>
                <?php if ($khuyenMai > 0): ?>
                    <span class="price-old ms-2">
                        <?= number_format($giaGoc, 0, ',', '.') ?>₫
                    </span>
                    <span class="badge bg-success ms-2">-<?= $khuyenMai ?>%</span>
                <?php endif; ?>
            </div>

            <!-- Mô tả-->
            <p><strong>Mô tả</strong></p>
            <div class="markdown-body">
                <?= $descriptionHtml ?: '<span class="text-muted">Chua co noi dung</span>' ?>
            </div>
            <p><small class="text-muted"><strong>Ngày tạo:</strong> <?= htmlspecialchars($product['ngayTao'] ?? '') ?></small></p>

            <!-- Nhà cung cấp -->
            <?php if ($provider): ?>
                <div class="card mb-3">
                    <div class="card-body p-2">
                        <h6 class="mb-1">Nhà cung cấp</h6>
                        <p class="mb-0"><strong><?= htmlspecialchars($provider['tenNCC'] ?? '') ?></strong></p>
                        <?php if (!empty($provider['dienThoai'])): ?><p class="mb-0">SĐT: <?= htmlspecialchars($provider['dienThoai']) ?></p><?php endif; ?>
                        <?php if (!empty($provider['email'])): ?><p class="mb-0">Email: <?= htmlspecialchars($provider['email']) ?></p><?php endif; ?>
                        <?php if (!empty($provider['website'])): ?><p class="mb-0">Website: <a href="<?= htmlspecialchars($provider['website']) ?>" target="_blank"><?= htmlspecialchars($provider['website']) ?></a></p><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Nút hành động -->
            <div class="mt-4">
                <a href="<?= APP_URL ?>/Cart/add/<?= htmlspecialchars($product['id'] ?? '') ?>"
                   class="btn btn-primary btn-lg me-2 <?= $stock <= 0 ? 'disabled' : '' ?>"
                   aria-disabled="<?= $stock <= 0 ? 'true' : 'false' ?>">
                    <?= $stock <= 0 ? 'Hết hàng' : 'Thêm vào giỏ hàng' ?>
                </a>
                <a href="<?= APP_URL ?>/Wishlist/add/<?= htmlspecialchars($product['id'] ?? '') ?>"
                   class="btn btn-outline-danger btn-lg me-2">
                    Yêu thích
                </a>
                <a href="<?= APP_URL ?>/Home/show" class="btn btn-outline-secondary btn-lg">
                    Quay lại danh sách
                </a>
            </div>
        </div>
    </div>

    <?php // Ratings section ?>
    <?php $product_id = $product['id']; ?>
    <?php
    // simple server-side include of rating list (fetch before rendering form)
    $ratingModelPath = __DIR__ . '/../../models/RatingModel.php';
    $ratings = [];
    $total = 0;
    // use 'page' query parameter for rating pagination to match RatingList links
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $per_page = 10;
    if (file_exists(__DIR__ . '/../../models/RatingModel.php')) {
        require_once __DIR__ . '/../../models/RatingModel.php';
        $ratingModel = new RatingModel();
        $ratingsRes = $ratingModel->listByProduct($product_id, $page, $per_page, true);
        $ratings = $ratingsRes['data'];
        $total = $ratingsRes['total'];
        // render list first
        require_once __DIR__ . '/partials/RatingList.php';
    }

    // generate CSRF token using controller helper if available, otherwise fallback
    if (class_exists('Controller')) {
        $ctrl = new Controller();
        $csrf_token = $ctrl->generateCsrfToken();
    } else {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $csrf_token = $_SESSION['csrf_token'];
    }
    require_once __DIR__ . '/partials/RatingForm.php'; ?>
</div>

<?php render_footer(); ?>
