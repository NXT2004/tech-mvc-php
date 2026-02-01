<?php
$po = $data['purchaseOrder'] ?? null;
if (!function_exists('label_po_status')) {
    function label_po_status($status) {
        $map = [
            'draft' => 'Nháp',
            'ordered' => 'Đã đặt',
            'received' => 'Đã nhận',
            'cancelled' => 'Đã hủy'
        ];
        return $map[$status] ?? $status;
    }
}
if (!$po) {
    echo "<div class='alert alert-danger'>Không tìm thấy đơn hàng nhập.</div>";
    return;
}
?>
<div class="container">
    <div class="mb-3">
        <a href="<?= APP_URL ?>/Order/adminList" class="btn btn-secondary btn-sm">← Quay lại</a>
    </div>
    <h3>Chi tiết đơn hàng nhập</h3>
    <div class="card mb-3">
        <div class="card-body">
            <p><strong>ID:</strong> <?= htmlspecialchars($po['id']) ?></p>
            <p><strong>Nhà cung cấp:</strong> <?= htmlspecialchars($po['tenNCC'] ?? $po['supplier_id']) ?></p>
            <p><strong>Ngày đặt:</strong> <?= htmlspecialchars($po['order_date']) ?></p>
            <p><strong>Ngày nhận dự kiến:</strong> <?= htmlspecialchars($po['expected_date'] ?? '') ?></p>
            <p><strong>Trạng thái:</strong> <?= htmlspecialchars(label_po_status($po['status'] ?? '')) ?></p>
            <p><strong>Tổng tiền:</strong> <?= number_format($po['total_amount'] ?? 0, 0, ',', '.') ?>đ</p>
            <?php if (!empty($po['note'])): ?>
                <p><strong>Ghi chú:</strong> <?= nl2br(htmlspecialchars($po['note'])) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <form method="post" action="<?= APP_URL ?>/PurchaseOrder/updateStatus" class="mb-3">
        <input type="hidden" name="po_id" value="<?= htmlspecialchars($po['id']) ?>">
        <div class="row g-2 align-items-center">
            <div class="col-auto">
                <label class="col-form-label">Cập nhật trạng thái</label>
            </div>
            <div class="col-auto">
                <select name="status" class="form-select">
                    <?php foreach (['draft','ordered','received','cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($po['status'] === $st) ? 'selected' : '' ?>><?= label_po_status($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card-header">Sản phẩm</div>
        <div class="card-body p-0">
            <table class="table table-bordered m-0">
                <thead class="table-light">
                <tr>
                    <th>ID SP</th>
                    <th>Tên</th>
                    <th>Số lượng</th>
                    <th>Giá nhập</th>
                    <th>Tổng</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!empty($po['items'])): ?>
                    <?php foreach ($po['items'] as $it): ?>
                        <tr>
                            <td><?= htmlspecialchars($it['product_id']) ?></td>
                            <td><?= htmlspecialchars($it['tenSP'] ?? '') ?></td>
                            <td><?= htmlspecialchars($it['quantity']) ?></td>
                            <td><?= number_format($it['cost_price'], 0, ',', '.') ?>đ</td>
                            <td><?= number_format($it['subtotal'], 0, ',', '.') ?>đ</td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center text-muted">Không có sản phẩm</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
