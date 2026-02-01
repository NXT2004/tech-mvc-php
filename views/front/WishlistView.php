<?php
$items = $data['items'] ?? [];
$types = $data['types'] ?? [];
$suppliers = $data['suppliers'] ?? [];
$filter = $data['filter'] ?? [];
$alert = $data['alert'] ?? null;
?>
//Danh sách yêu thích
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="mb-0">Danh sách yêu thích</h3>
        <a class="btn btn-outline-primary" href="<?= APP_URL ?>/Home/show">Tiếp tục mua sắm</a>
    </div>

    <?php if ($alert): ?>
        <div class="alert alert-info"><?= htmlspecialchars($alert) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form class="row g-3" method="get" action="<?= APP_URL ?>/Wishlist/show">
                <div class="col-md-4">
                    <label class="form-label">Tìm theo tên</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($filter['q'] ?? '') ?>" class="form-control" placeholder="Nhập tên sản phẩm...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Loại sản phẩm</label>
                    <select name="type" class="form-select">
                        <option value="">Tất cả</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= htmlspecialchars($t['id']) ?>" <?= (!empty($filter['type']) && $filter['type'] == $t['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['tenLoaiSP'] ?? $t['id']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nhà cung cấp</label>
                    <select name="supplier" class="form-select">
                        <option value="">Tất cả</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= htmlspecialchars($s['id']) ?>" <?= (!empty($filter['supplier']) && $filter['supplier'] == $s['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['tenNCC'] ?? $s['id']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="promo" value="1" id="promoOnly" <?= !empty($filter['promo']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="promoOnly">Chỉ khuyến mại</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Sắp xếp</label>
                    <select name="sort" class="form-select">
                        <option value="">Mặc định (mới thêm)</option>
                        <option value="name_asc" <?= ($filter['sort'] ?? '') === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                        <option value="name_desc" <?= ($filter['sort'] ?? '') === 'name_desc' ? 'selected' : '' ?>>Tên Z-A</option>
                        <option value="price_asc" <?= ($filter['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Giá tăng dần</option>
                        <option value="price_desc" <?= ($filter['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Giá giảm dần</option>
                        <option value="discount_desc" <?= ($filter['sort'] ?? '') === 'discount_desc' ? 'selected' : '' ?>>Khuyến mại cao nhất</option>
                        <option value="discount_asc" <?= ($filter['sort'] ?? '') === 'discount_asc' ? 'selected' : '' ?>>Khuyến mại thấp nhất</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button class="btn btn-primary" type="submit">Áp dụng</button>
                    <a class="btn btn-outline-secondary" href="<?= APP_URL ?>/Wishlist/show">Đặt lại</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($items)): ?>
        <div class="alert alert-secondary">Danh sách yêu thích của bạn đang trống.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Hình</th>
                        <th>Tên</th>
                        <th>Loại</th>
                        <th>Nhà cung cấp</th>
                        <th>Giá ưu đãi</th>
                        <th>Giá gốc</th>
                        <th>Khuyến mại</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td style="width:80px;">
                            <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($item['product_id']) ?>">
                                <img src="<?= APP_URL ?>/<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="img-fluid rounded" style="max-height:70px;object-fit:cover;">
                            </a>
                        </td>
                        <td>
                            <a class="fw-semibold text-decoration-none" href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($item['product_id']) ?>">
                                <?= htmlspecialchars($item['name']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($item['category'] ?? '') ?></td>
                        <td><?= htmlspecialchars($item['supplier'] ?? '') ?></td>
                        <td class="text-danger fw-bold"><?= number_format($item['price'], 0, ',', '.') ?>đ</td>
                        <td class="text-muted text-decoration-line-through"><?= number_format($item['original_price'], 0, ',', '.') ?>đ</td>
                        <td><?= htmlspecialchars($item['discount']) ?>%</td>
                        <td class="text-end">
                            <div class="btn-group">
                                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($item['product_id']) ?>">Xem</a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= APP_URL ?>/Wishlist/remove/<?= htmlspecialchars($item['product_id']) ?>" onclick="return confirm('Xóa sản phẩm này khỏi yêu thích?')">Xóa</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
