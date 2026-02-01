<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';
require_once __DIR__ . '/../../app/Markdown.php';
if (!function_exists('label_inventory_change')) {
    function label_inventory_change($type) {
        $map = [
            'adjust' => 'Điều chỉnh',
            'export' => 'Xuất kho',
            'import' => 'Nhập kho'
        ];
        return $map[$type] ?? $type;
    }
}

$productTypes = $data["productTypes"] ?? [];
$products = $data["productData"] ?? [];
$providers = $data["providers"] ?? [];
$stockTable = $data['stockTable'] ?? [];
$stockHistory = $data['stockHistory'] ?? [];
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$catFilter = $filters['cat'] ?? '';
$supplierFilter = $filters['supplier'] ?? '';
$sort = $filters['sort'] ?? 'date_desc';
$page = $filters['page'] ?? 1;
$perPage = $filters['per_page'] ?? 15;
$total = $filters['total'] ?? count($products);
?>
<link rel="stylesheet" href="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.css">
<script src="<?= APP_URL ?>/app/libraries/simplemde-markdown-editor/simplemde.min.js"></script>

<div class="container">
    <h2 class="mb-4">Quản lý sản phẩm</h2>

    <ul class="nav nav-tabs mb-3" role="tablist" id="productTabNav">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-products" type="button" role="tab">Sản phẩm</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-inventory" type="button" role="tab">Quản lý tồn kho</button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Products tab -->
        <div class="tab-pane fade show active" id="tab-products" role="tabpanel">
            <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Product/show">
        <div class="col-md-4">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo ID hoặc tên sản phẩm">
                </div>
                <div class="col-md-3">
                    <select name="cat" class="form-select">
                        <option value="">-- Tất cả loại --</option>
                        <?php foreach ($productTypes as $type): ?>
                            <option value="<?= htmlspecialchars($type['id']) ?>" <?= ($catFilter == $type['id']) ? 'selected' : '' ?>><?= htmlspecialchars($type['tenLoaiSP']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="supplier" class="form-select">
                        <option value="">-- Tất cả NCC --</option>
                        <?php foreach ($providers as $p): ?>
                            <option value="<?= htmlspecialchars($p['id']) ?>" <?= ($supplierFilter == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['tenNCC'] ?? $p['id']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
        <div class="col-md-2">
            <select name="sort" class="form-select">
                <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Tên Z-A</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá tăng</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá giảm</option>
                <option value="discount_desc" <?= $sort === 'discount_desc' ? 'selected' : '' ?>>KM cao</option>
                <option value="discount_asc" <?= $sort === 'discount_asc' ? 'selected' : '' ?>>KM thấp</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="created_from" value="<?= htmlspecialchars($filters['created_from'] ?? '') ?>" class="form-control" placeholder="Từ ngày">
        </div>
        <div class="col-md-2">
            <input type="date" name="created_to" value="<?= htmlspecialchars($filters['created_to'] ?? '') ?>" class="form-control" placeholder="Đến ngày">
        </div>
        <input type="hidden" name="per_page" value="<?= htmlspecialchars($perPage) ?>">
    </form>

            <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/Product/show', ['q' => $keyword, 'cat' => $catFilter, 'supplier' => $supplierFilter, 'sort' => $sort, 'per_page' => $perPage]) ?>

            <div class="card">
                <div class="card-header bg-secondary text-white">
                    Danh sách sản phẩm
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped table-bordered m-0">
                        <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Loại</th>
                            <th>Tên</th>
                            <th>Hình</th>
                            <th>Tồn kho</th>
                            <th>Giá nhập</th>
                            <th>Giá xuất</th>
                            <th>Khuyến mại</th>
                            <th>Mô tả</th>
                            <th>Ngày tạo</th>
                            <th>Nhà cung cấp</th>
                            <th>Hành động</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $sp): ?>
                                <tr>
                                    <td class="align-middle"><?= htmlspecialchars($sp["id"]) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["idLoaiSP"]) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["tenSP"]) ?></td>
                                    <td class="align-middle">
                                        <?php if (!empty($sp["hinhAnh"])): ?>
                                            <img src="<?= APP_URL ?>/public/<?= htmlspecialchars($sp["hinhAnh"]) ?>" alt="Hình"
                                                 style="max-width:60px;max-height:60px;">
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["soLuong"]) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["giaNhap"]) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["giaXuat"]) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["khuyenMai"]) ?></td>
                                    <td class="align-middle text-center">
                                        <?php
                                        $previewHtml = markdown_to_html($sp["moTaSP"] ?? '');
                                        $hasDescription = trim((string)($sp["moTaSP"] ?? '')) !== '';
                                        ?>
                                        <?php if ($hasDescription): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#markdownPreviewModal"
                                                    data-md-title="<?= htmlspecialchars($sp["tenSP"]) ?>"
                                                    data-md-preview="<?= htmlspecialchars($previewHtml) ?>">
                                                Xem Markdown
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small">Ch’øa cA3</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["ngayTao"]) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars($sp["idNCC"] ?? '') ?></td>
                                    <td class="align-middle">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#suaSPModal<?= $sp["id"] ?>">Sửa</button>
                                            <a href="<?= APP_URL ?>/Product/delete/<?= htmlspecialchars($sp["id"]) ?>"
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>
                                        </div>
                                    </td>
                                </tr>

                                <div class="modal fade" id="suaSPModal<?= $sp["id"] ?>" tabindex="-1" aria-labelledby="suaSPLabel<?= $sp["id"] ?>" aria-hidden="true">
                                    <div class="modal-dialog modal-xl">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning text-dark">
                                                <h5 class="modal-title" id="suaSPLabel<?= $sp["id"] ?>">Sửa sản phẩm</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="post" action="<?= APP_URL ?>/Product/update" enctype="multipart/form-data">
                                                <div class="modal-body">
                                                    <input type="hidden" name="id" value="<?= htmlspecialchars($sp["id"]) ?>">
                                                    <div class="row">
                                                        <div class="col-md-4 text-center">
                                                            <label class="form-label d-block">Hình ảnh</label>
                                                            <div class="border p-2 rounded bg-light">
                                                                <img id="preview<?= $sp["id"] ?>"
                                                                     src="<?= APP_URL ?>/public/<?= htmlspecialchars($sp["hinhAnh"]) ?>"
                                                                     alt="Preview"
                                                                     style="max-width:100%; max-height:300px; object-fit:contain;">
                                                            </div>
                                                            <input type="file" name="hinhAnhFile" class="form-control mt-2" accept="image/*"
                                                                   onchange="previewImage(this, 'preview<?= $sp["id"] ?>')">
                                                            <input type="hidden" name="hinhAnh" value="<?= htmlspecialchars($sp["hinhAnh"]) ?>">
                                                        </div>

                                                        <div class="col-md-8">
                                                            <div class="row g-3">
                                                                <div class="col-md-6">
                                                                    <label class="form-label">Loại SP</label>
                                                                    <select name="idLoaiSP" class="form-control" required>
                                                                        <option value="">-- Chọn loại sản phẩm --</option>
                                                                        <?php foreach ($productTypes as $type): ?>
                                                                            <option value="<?= htmlspecialchars($type["id"]) ?>" <?= $sp["idLoaiSP"] == $type["id"] ? 'selected' : '' ?>>
                                                                                <?= htmlspecialchars($type["id"]) ?> - <?= htmlspecialchars($type["tenLoaiSP"]) ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label">Tên SP</label>
                                                                    <input type="text" name="tenSP" class="form-control" value="<?= htmlspecialchars($sp["tenSP"]) ?>" required>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label">Số lượng</label>
                                                                    <input type="number" name="soLuong" class="form-control" min="0" value="<?= htmlspecialchars($sp["soLuong"]) ?>" required>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label">Giá nhập</label>
                                                                    <input type="number" name="giaNhap" class="form-control" min="0" value="<?= htmlspecialchars($sp["giaNhap"]) ?>" required>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label">Giá xuất</label>
                                                                    <input type="number" name="giaXuat" class="form-control" min="0" value="<?= htmlspecialchars($sp["giaXuat"]) ?>" required>
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label">Khuyến mãi (%)</label>
                                                                    <input type="number" name="khuyenMai" class="form-control" min="0" value="<?= htmlspecialchars($sp["khuyenMai"]) ?>">
                                                                </div>
                                                                <div class="col-md-8">
                                                                    <label class="form-label">Mô tả (SimpleMDE)</label>
                                                                    <textarea name="moTaSP" class="form-control js-simplemde" data-no-media="1" rows="3" placeholder="Tiêu đề, đoạn in đậm, danh sách..."><?= htmlspecialchars($sp["moTaSP"]) ?></textarea>
                                                                    <div class="form-text">Nội dung sẽ được hiển thị với markdown trong trang chi tiết và popup xem trước.</div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label">Nhà cung cấp</label>
                                                                    <select name="idNCC" class="form-control">
                                                                        <option value="">-- Không chọn --</option>
                                                                        <?php foreach ($providers as $p): ?>
                                                                            <option value="<?= htmlspecialchars($p['id']) ?>" <?= (isset($sp['idNCC']) && $sp['idNCC'] == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['tenNCC']) ?></option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                                                <button type="submit" class="btn btn-success">Cập nhật</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="12" class="text-center">Chưa có sản phẩm</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/Product/show', ['q' => $keyword, 'cat' => $catFilter, 'supplier' => $supplierFilter, 'sort' => $sort, 'per_page' => $perPage, 'created_from' => $filters['created_from'] ?? '', 'created_to' => $filters['created_to'] ?? '']) ?>

        <!-- Inventory tab -->
        <div class="tab-pane fade" id="tab-inventory" role="tabpanel">
            <ul class="nav nav-tabs mb-3" role="tablist" id="inventoryTabNav">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-stock-products" type="button" role="tab">Quản lý sản phẩm tồn kho</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-stock-history" type="button" role="tab">Lịch sử tồn kho</button>
                </li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-stock-products" role="tabpanel">
                    <div class="card mb-3">
                        <div class="card-header">Tồn kho theo sản phẩm</div>
                        <div class="card-body">
                            <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Product/show#tab-inventory">
                                <div class="col-md-4">
                                    <select name="cat" class="form-select">
                                        <option value="">-- Tất cả danh mục --</option>
                                        <?php foreach ($productTypes as $type): ?>
                                            <option value="<?= htmlspecialchars($type['id']) ?>" <?= (isset($_GET['cat']) && $_GET['cat'] == $type['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($type['tenLoaiSP']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3 form-check ms-2 d-flex align-items-center">
                                    <input class="form-check-input me-2" type="checkbox" name="low" value="1" <?= isset($_GET['low']) && $_GET['low'] == '1' ? 'checked' : '' ?>>
                                    <label class="form-check-label">Chỉ hiển thị sắp hết hàng</label>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-secondary w-100" type="submit">Lọc</button>
                                </div>
                            </form>

                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Tên</th>
                                        <th>Danh mục</th>
                                        <th>Tồn kho</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (!empty($stockTable)): ?>
                                        <?php foreach ($stockTable as $row): ?>
                                            <tr class="<?= (int)($row['stock'] ?? $row['soLuong']) <= 5 ? 'table-warning' : '' ?>">
                                                <td><?= htmlspecialchars($row['id']) ?></td>
                                                <td><?= htmlspecialchars($row['tenSP']) ?></td>
                                                <td><?= htmlspecialchars($row['tenLoaiSP'] ?? '') ?></td>
                                                <td><?= htmlspecialchars($row['stock'] ?? $row['soLuong']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" class="text-center text-muted">Không có dữ liệu</td></tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="tab-stock-history" role="tabpanel">
                    <div class="card">
                        <div class="card-header">Lịch sử tồn kho</div>
                        <div class="card-body p-0">
                            <form class="row g-2 p-3" method="get" action="<?= APP_URL ?>/Product/show#tab-stock-history">
                                <div class="col-md-3">
                                    <input type="text" name="hist_product" value="<?= htmlspecialchars($_GET['hist_product'] ?? '') ?>" class="form-control" placeholder="Tên sản phẩm">
                                </div>
                                <div class="col-md-3">
                                    <select name="hist_type" class="form-select">
                                        <option value="">-- Loại thay đổi --</option>
                                        <?php foreach (['adjust','export','import'] as $opt): ?>
                                            <option value="<?= $opt ?>" <?= (isset($_GET['hist_type']) && $_GET['hist_type'] === $opt) ? 'selected' : '' ?>><?= label_inventory_change($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="hist_from" value="<?= htmlspecialchars($_GET['hist_from'] ?? '') ?>" class="form-control" placeholder="Từ ngày">
                                </div>
                                <div class="col-md-2">
                                    <input type="date" name="hist_to" value="<?= htmlspecialchars($_GET['hist_to'] ?? '') ?>" class="form-control" placeholder="Đến ngày">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-secondary w-100" type="submit">Lọc</button>
                                </div>
                                <input type="hidden" name="tab" value="inventory">
                                <input type="hidden" name="hist_per" value="<?= htmlspecialchars($_GET['hist_per'] ?? 15) ?>">
                                <input type="hidden" name="hist_page" value="<?= htmlspecialchars($_GET['hist_page'] ?? 1) ?>">
                            </form>
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered m-0">
                                    <thead class="table-light">
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Sản phẩm</th>
                                        <th>Loại</th>
                                        <th>Số lượng</th>
                                        <th>Ghi chú</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (!empty($stockHistory)): ?>
                                        <?php foreach ($stockHistory['data'] ?? $stockHistory as $log): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($log['created_at']) ?></td>
                                                <td><?= htmlspecialchars($log['tenSP'] ?? $log['product_id']) ?></td>
                                                <td><?= htmlspecialchars(label_inventory_change($log['change_type'] ?? '')) ?></td>
                                                <td><?= htmlspecialchars($log['quantity']) ?></td>
                                                <td><?= htmlspecialchars($log['note'] ?? '') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="5" class="text-center text-muted">Chưa có lịch sử</td></tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (!empty($stockHistory) && isset($stockHistory['total'])): ?>
                                <?= renderAdminPagination(
                                    $_GET['hist_page'] ?? 1,
                                    $stockHistory['total'],
                                    $_GET['hist_per'] ?? 15,
                                    APP_URL . '/Product/show',
                                    [
                                        'hist_product' => $_GET['hist_product'] ?? '',
                                        'hist_type' => $_GET['hist_type'] ?? '',
                                        'hist_from' => $_GET['hist_from'] ?? '',
                                        'hist_to' => $_GET['hist_to'] ?? '',
                                        'hist_per' => $_GET['hist_per'] ?? 15,
                                        'tab' => 'inventory',
                                        'anchor' => 'tab-stock-history'
                                    ],
                                    'hist_page'
                                ) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="markdownPreviewModal" tabindex="-1" aria-hidden="true">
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
    const mdEditors = [];
    function initSimpleMDEEditors() {
        if (typeof SimpleMDE === 'undefined') return;
        document.querySelectorAll('.js-simplemde').forEach((el) => {
            if (el.dataset.mdBound) return;
            el.dataset.mdBound = '1';
            const noMedia = el.dataset.noMedia === '1';
            const toolbar = noMedia ? [
                'bold', 'italic', 'heading', '|',
                'unordered-list', 'ordered-list', '|',
                'quote', 'code', 'table', 'horizontal-rule', '|',
                'preview', 'side-by-side', 'fullscreen', 'guide'
            ] : undefined;
            mdEditors.push(new SimpleMDE({
                element: el,
                spellChecker: false,
                status: false,
                autosave: false,
                toolbar
            }));
        });
    }

    function previewImage(input, targetId) {
        if (input.files && input.files[0]) {
            let reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById(targetId).src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSimpleMDEEditors();

        const tabKey = 'product-admin-active-tab';
        const tabNav = document.getElementById('productTabNav');
        const invTabKey = 'inventory-sub-tab';
        const invNav = document.getElementById('inventoryTabNav');

        if (tabNav) {
            const tabs = tabNav.querySelectorAll('button[data-bs-toggle="tab"]');

            tabs.forEach((btn) => {
                btn.addEventListener('shown.bs.tab', (event) => {
                    const target = event.target.getAttribute('data-bs-target');
                    if (target) {
                        localStorage.setItem(tabKey, target);
                    }
                });
            });

            const saved = localStorage.getItem(tabKey);
            if (saved) {
                const trigger = tabNav.querySelector(`button[data-bs-target="${saved}"]`);
                if (trigger) {
                    const tab = bootstrap.Tab.getOrCreateInstance(trigger);
                    tab.show();
                }
            }
        }

        if (invNav) {
            const tabs = invNav.querySelectorAll('button[data-bs-toggle="tab"]');
            tabs.forEach((btn) => {
                btn.addEventListener('shown.bs.tab', (event) => {
                    const target = event.target.getAttribute('data-bs-target');
                    if (target) localStorage.setItem(invTabKey, target);
                });
            });
            const saved = localStorage.getItem(invTabKey);
            if (saved) {
                const trigger = invNav.querySelector(`button[data-bs-target="${saved}"]`);
                if (trigger) {
                    const tab = bootstrap.Tab.getOrCreateInstance(trigger);
                    tab.show();
                }
            }
        }
    });

    // Markdown preview in product list
    document.querySelectorAll('[data-md-preview]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById('markdownPreviewModal');
            if (!modal) return;
            const body = modal.querySelector('.modal-body');
            const title = modal.querySelector('.modal-title');
            if (title) {
                title.textContent = btn.dataset.mdTitle || 'Xem trước Markdown';
            }
            if (body) {
                const html = btn.dataset.mdPreview || '<div class="text-muted">Chưa có nội dung.</div>';
                body.innerHTML = html;
            }
        });
    });
</script>

