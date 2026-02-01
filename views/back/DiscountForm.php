<?php
$mode = isset($data['mode']) ? $data['mode'] : 'create';
$discount = isset($data['discount']) ? $data['discount'] : null;
$action = $mode === 'create' ? APP_URL . '/Discount/create' : APP_URL . '/Discount/edit/' . urlencode($discount['id']);

// load lists for selects
require_once __DIR__ . '/../../app/config.php';
$productModel = $this->model('ProductModel');
$products = method_exists($productModel,'getAllProducts') ? $productModel->getAllProducts() : [];
$ptModel = $this->model('ProductTypeModel');
$types = method_exists($ptModel,'getAllTypes') ? $ptModel->getAllTypes() : [];
$nccModel = $this->model('NhaCungCapModel');
$suppliers = method_exists($nccModel,'getAll') ? $nccModel->getAll() : [];

// get currently linked items if editing
$linkedProducts = [];
$linkedCategories = [];
$linkedSuppliers = [];
if ($mode === 'edit' && $discount) {
    $dm = $this->model('DiscountModel');
    $linkedProducts = $dm->getLinkedProducts($discount['id']);
    $linkedCategories = $dm->getLinkedCategories($discount['id']);
    $linkedSuppliers = $dm->getLinkedSuppliers($discount['id']);
}
?>
<div class="card">
    <div class="card-body">
        <h3 class="card-title mb-4"><?= $mode === 'create' ? 'Tạo khuyến mãi mới' : 'Sửa khuyến mãi' ?></h3>
        <form method="post" action="<?= $action ?>">
            <?php if ($mode === 'create'): ?>
                <div class="mb-3">
                    <label for="discount_id" class="form-label">Mã (code)</label>
                    <input id="discount_id" class="form-control" name="id" required />
                </div>
            <?php else: ?>
                <div class="mb-3">
                    <label for="discount_id" class="form-label">Mã (code)</label>
                    <input id="discount_id" class="form-control" name="id" value="<?= htmlspecialchars($discount['id']) ?>" disabled />
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label for="tenKM" class="form-label">Tên khuyến mãi</label>
                <input id="tenKM" class="form-control" name="tenKM" value="<?= htmlspecialchars($discount['tenKM'] ?? '') ?>" />
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="loaiKM" class="form-label">Loại</label>
                    <select id="loaiKM" class="form-select" name="loaiKM">
                        <option value="percent" <?= ($discount['loaiKM'] ?? '') === 'percent' ? 'selected' : '' ?>>Phần trăm (%)</option>
                        <option value="flat_money" <?= ($discount['loaiKM'] ?? '') === 'flat_money' ? 'selected' : '' ?>>Số tiền</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="giaTri" class="form-label">Giá trị</label>
                    <input id="giaTri" class="form-control" name="giaTri" type="number" step="0.01" value="<?= htmlspecialchars($discount['giaTri'] ?? '') ?>" />
                </div>
                <div class="col-md-4 mb-3">
                    <label for="total_uses" class="form-label">Tổng lượt ( -1 = không giới hạn )</label>
                    <input id="total_uses" class="form-control" name="total_uses" type="number" min="-1" value="<?= htmlspecialchars($discount['total_uses'] ?? -1) ?>" />
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="per_user_limit" class="form-label">Giới hạn mỗi người ( -1 = không giới hạn )</label>
                    <input id="per_user_limit" class="form-control" name="per_user_limit" type="number" min="-1" value="<?= htmlspecialchars($discount['per_user_limit'] ?? 1) ?>" />
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ngayBatDau" class="form-label">Ngày bắt đầu</label>
                    <input id="ngayBatDau" class="form-control" name="ngayBatDau" type="date" value="<?= htmlspecialchars($discount['ngayBatDau'] ?? '') ?>" />
                </div>
                <div class="col-md-4 mb-3">
                    <label for="ngayketThuc" class="form-label">Ngày kết thúc</label>
                    <input id="ngayketThuc" class="form-control" name="ngayketThuc" type="date" value="<?= htmlspecialchars($discount['ngayketThuc'] ?? '') ?>" />
                </div>
            </div>

            <div class="mb-3">
                <label for="products" class="form-label">Áp dụng cho sản phẩm (chọn nhiều nếu cần)</label>
                <select id="products" name="products[]" multiple class="form-select">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= htmlspecialchars($p['id']) ?>" <?= in_array($p['id'], $linkedProducts) ? 'selected' : '' ?>><?= htmlspecialchars($p['tenSP']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="categories" class="form-label">Áp dụng cho loại sản phẩm (chọn nhiều nếu cần)</label>
                <select id="categories" name="categories[]" multiple class="form-select">
                    <?php foreach ($types as $t): ?>
                        <option value="<?= htmlspecialchars($t['id']) ?>" <?= in_array($t['id'], $linkedCategories) ? 'selected' : '' ?>><?= htmlspecialchars($t['tenLoaiSP'] ?? $t['tenLoai'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="suppliers" class="form-label">Áp dụng cho nhà cung cấp (chọn nhiều nếu cần)</label>
                <select id="suppliers" name="suppliers[]" multiple class="form-select">
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= htmlspecialchars($s['id']) ?>" <?= in_array($s['id'], $linkedSuppliers) ? 'selected' : '' ?>><?= htmlspecialchars($s['tenNCC']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="trangThai" class="form-label">Trạng thái</label>
                <select id="trangThai" class="form-select" name="trangThai">
                    <option value="active" <?= ($discount['trangThai'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="expired" <?= ($discount['trangThai'] ?? '') === 'expired' ? 'selected' : '' ?>>Expired</option>
                </select>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">Lưu</button>
                <a class="btn btn-secondary" href="<?= APP_URL ?>/Discount/show">Hủy</a>
            </div>
        </form>
    </div>
</div>
