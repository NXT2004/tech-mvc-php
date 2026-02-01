<?php
$products = $data['products'] ?? [];
$q = $data['q'] ?? '';
$types = $data['types'] ?? [];
$suppliers = $data['suppliers'] ?? [];
$filter = $data['filter'] ?? [];
$pagination = $data['pagination'] ?? ['page' => 1, 'per_page' => 24, 'total' => count($products), 'total_pages' => 1];
$hideFilters = !empty($data['hideFilters']);
$currentPage = (int)($pagination['page'] ?? 1);
$totalPages = (int)($pagination['total_pages'] ?? 1);
?>
<div class="container py-4">
    <div class="row mb-2">
        <div class="col-12">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <form class="d-flex flex-wrap align-items-center gap-2 flex-grow-1"
                      id="topSearchForm" method="get" action="<?= APP_URL ?>/">

                    <input type="hidden" name="url" value="Search/index" />
                    <?php if ($hideFilters): ?>
                        <input type="hidden" name="hide_filters" value="1" />
                    <?php endif; ?>

                    <label for="topSearchQ" class="visually-hidden">Tìm sản phẩm</label>

                    <input id="topSearchQ"
                           class="form-control flex-grow-1"
                           type="search"
                           name="q"
                           placeholder="Tìm sản phẩm..."
                           value="<?= htmlspecialchars($q) ?>">

                    <button class="btn btn-primary" type="submit">Tìm</button>

                    <?php if (!$hideFilters): ?>
                        <button class="btn btn-outline-secondary"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#searchFilters"
                                aria-expanded="false"
                                aria-controls="searchFilters">
                            Bộ lọc
                        </button>
                    <?php endif; ?>

                    <div class="text-muted" id="resultsCount">
                        Kết quả: <?= (int)($pagination['total'] ?? 0) ?>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <?php if ($hideFilters): ?>
        <div class="alert alert-light border d-flex justify-content-between align-items-center">
            <span class="text-muted mb-0">Đang hiển thị tất cả sản phẩm. Bộ lọc đã ẩn.</span>
            <a class="btn btn-sm btn-outline-secondary" href="<?= APP_URL ?>/?url=Search/index">Hiện bộ lọc</a>
        </div>
    <?php else: ?>
        <div class="row mb-3">
            <div class="col-12">
                <div class="collapse" id="searchFilters">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">

                            <h5 class="card-title mb-3">Bộ lọc</h5>

                            <form id="filterForm" method="get" action="<?= APP_URL ?>/" class="row g-3">
                                <input type="hidden" name="url" value="Search/index" />
                                <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>" />

                                <div class="col-12 col-lg-3">
                                    <label class="form-label">Loại sản phẩm</label>
                                    <select id="filter_type"
                                            class="form-select"
                                            name="type"
                                            size="6"
                                            style="height:160px;">
                                        <option value="">Tất cả</option>
                                        <?php foreach ($types as $t): ?>
                                            <option value="<?= htmlspecialchars($t['id']) ?>"
                                                <?= (isset($filter['type']) && $filter['type'] == $t['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($t['tenLoaiSP'] ?? $t['tenLoai'] ?? $t['name'] ?? '') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-12 col-lg-9">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label" for="filter_supplier">Nhà cung cấp</label>
                                            <select id="filter_supplier" class="form-select" name="supplier">
                                                <option value="">Tất cả</option>
                                                <?php foreach ($suppliers as $s): ?>
                                                    <option value="<?= htmlspecialchars($s['id']) ?>"
                                                        <?= (!empty($filter['supplier']) && $filter['supplier'] == $s['id']) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($s['tenNCC'] ?? $s['id']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-12 col-md-4">
                                            <label class="form-label" for="sort">Sắp xếp</label>
                                            <select id="sort" class="form-select" name="sort">
                                                <option value="">Mặc định</option>
                                                <option value="name_asc"  <?= ($filter['sort'] ?? '') == 'name_asc'  ? 'selected' : '' ?>>Tên A-Z</option>
                                                <option value="name_desc" <?= ($filter['sort'] ?? '') == 'name_desc' ? 'selected' : '' ?>>Tên Z-A</option>
                                                <option value="price_asc" <?= ($filter['sort'] ?? '') == 'price_asc' ? 'selected' : '' ?>>Giá: Thấp → Cao</option>
                                                <option value="price_desc"<?= ($filter['sort'] ?? '') == 'price_desc'? 'selected' : '' ?>>Giá: Cao → Thấp</option>
                                                <option value="qty_desc"  <?= ($filter['sort'] ?? '') == 'qty_desc'  ? 'selected' : '' ?>>Tồn kho: Cao → Thấp</option>
                                                <option value="qty_asc"   <?= ($filter['sort'] ?? '') == 'qty_asc'   ? 'selected' : '' ?>>Tồn kho: Thấp → Cao</option>
                                            </select>
                                        </div>

                                        <div class="col-12 col-md-4 d-flex align-items-end">
                                            <div class="form-check">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       id="filter_stock"
                                                       name="in_stock"
                                                       value="1"
                                                        <?= !empty($filter['in_stock']) ? 'checked' : '' ?> />
                                                <label class="form-check-label" for="filter_stock">
                                                    Chỉ sản phẩm còn hàng
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="price_from">Giá (Từ)</label>
                                            <input id="price_from"
                                                   type="number"
                                                   class="form-control"
                                                   name="price_from"
                                                   value="<?= htmlspecialchars($filter['price_from'] ?? '') ?>" />
                                        </div>

                                        <div class="col-12 col-md-6">
                                            <label class="form-label" for="price_to">Giá (Đến)</label>
                                            <input id="price_to"
                                                   type="number"
                                                   class="form-control"
                                                   name="price_to"
                                                   value="<?= htmlspecialchars($filter['price_to'] ?? '') ?>" />
                                        </div>

                                        <div class="col-12">
                                            <div id="priceError" class="alert alert-danger mt-1 d-none"></div>
                                        </div>

                                        <div class="col-12 col-md-6 d-grid">
                                            <button class="btn btn-primary" type="submit">Áp dụng</button>
                                        </div>

                                        <div class="col-12 col-md-6 d-grid">
                                            <a class="btn btn-outline-secondary"
                                               id="resetFilters"
                                               href="<?= APP_URL ?>/?url=Search/index&q=<?= urlencode($q) ?>">
                                                Đặt lại
                                            </a>
                                        </div>

                                    </div>
                                </div>

                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-3" id="productsGrid">
        <?php if (empty($products)): ?>
            <div class="col-12"><div class="alert alert-info">Không tìm thấy sản phẩm phù hợp.</div></div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <?php
                $sale = isset($product['sale']) ? (int)$product['sale'] : 0;
                $hasSale = $sale > 0 && ($product['priceBeforeSale'] ?? 0) > ($product['price'] ?? 0);
                ?>
                <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="card h-100 shadow-sm">
                        <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($product['id']) ?>">
                            <img src="<?= APP_URL ?>/<?= htmlspecialchars($product['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>" style="height:180px;object-fit:cover;">
                        </a>
                        <div class="card-body">
                            <h5 class="card-title mb-2">
                                <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($product['id']) ?>" class="text-decoration-none text-dark"><?= htmlspecialchars($product['name']) ?></a>
                            </h5>
                            <div class="mb-2 d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-bold text-danger"><?= number_format($product['price'],0,',','.') ?>đ</span>
                                <?php if ($hasSale): ?>
                                    <span class="text-muted text-decoration-line-through"><?= number_format($product['priceBeforeSale'],0,',','.') ?>đ</span>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <?php if ($hasSale): ?>
                                    <span class="badge bg-success">Giảm: <?= htmlspecialchars($sale) ?>%</span>
                                <?php else: ?>
                                    <span class="text-muted small">Không khuyến mãi</span>
                                <?php endif; ?>
                                <small class="text-muted">Còn: <?= htmlspecialchars($product['qty'] ?? 0) ?></small>
                            </div>
                            <div class="mt-2 d-flex justify-content-between align-items-center gap-2">
                                <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($product['id']) ?>" class="btn btn-sm btn-primary">Xem</a>
                                <div class="btn-group" role="group" aria-label="Thêm và yêu thích">
                                    <a href="<?= APP_URL ?>/Cart/add/<?= htmlspecialchars($product['id']) ?>" class="btn btn-sm btn-outline-success">Thêm</a>
                                    <a href="<?= APP_URL ?>/Wishlist/add/<?= htmlspecialchars($product['id']) ?>" class="btn btn-sm btn-outline-danger">Yêu thích</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($pagination) && $totalPages > 1): ?>
        <nav aria-label="Search results pages" class="mt-4">
            <ul class="pagination">
                <?php
                $baseParams = [];
                if ($q !== '') $baseParams['q'] = $q;
                if (!empty($filter['type'])) $baseParams['type'] = $filter['type'];
                if (!empty($filter['supplier'])) $baseParams['supplier'] = $filter['supplier'];
                if (!empty($filter['in_stock'])) $baseParams['in_stock'] = 1;
                if (!empty($filter['price_from'])) $baseParams['price_from'] = $filter['price_from'];
                if (!empty($filter['price_to'])) $baseParams['price_to'] = $filter['price_to'];
                if (!empty($filter['sort'])) $baseParams['sort'] = $filter['sort'];
                if ($hideFilters) $baseParams['hide_filters'] = 1;
                if (!empty($pagination['per_page'])) $baseParams['per_page'] = (int)$pagination['per_page'];

                $buildPageUrl = function($p) use ($baseParams) {
                    $params = array_merge(['url' => 'Search/index'], $baseParams);
                    $params['page'] = $p;
                    return APP_URL . '/?' . http_build_query($params);
                };
                ?>

                <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $buildPageUrl(max(1, $currentPage-1)) ?>">&laquo;</a></li>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>"><a class="page-link" href="<?= $buildPageUrl($i) ?>"><?= $i ?></a></li>
                <?php endfor; ?>

                <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $buildPageUrl(min($totalPages, $currentPage+1)) ?>">&raquo;</a></li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<script>
(function(){
    var filterForm = document.getElementById('filterForm');
    var priceFrom = document.getElementById('price_from');
    var priceTo = document.getElementById('price_to');
    var priceError = document.getElementById('priceError');

    function hidePriceError() {
        if (!priceError) return;
        priceError.classList.add('d-none');
        priceError.textContent = '';
    }

    function showPriceError(message) {
        if (!priceError) return;
        priceError.textContent = message;
        priceError.classList.remove('d-none');
    }

    if (filterForm) {
        filterForm.addEventListener('submit', function(e){
            hidePriceError();
            var fromVal = priceFrom && priceFrom.value !== '' ? parseFloat(priceFrom.value) : null;
            var toVal = priceTo && priceTo.value !== '' ? parseFloat(priceTo.value) : null;

            if (fromVal !== null && toVal !== null && toVal < fromVal) {
                e.preventDefault();
                showPriceError('Giá \"Đến\" phải lớn hơn hoặc bằng giá \"Từ\".');
                if (priceTo) priceTo.focus();
            }
        });

        ['input', 'change'].forEach(function(evt){
            if (priceFrom) priceFrom.addEventListener(evt, hidePriceError);
            if (priceTo) priceTo.addEventListener(evt, hidePriceError);
        });
    }
})();
</script>

<?php render_footer(); ?>

