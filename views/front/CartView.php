<?php
require_once __DIR__ . '/../../app/config.php';
$items = isset($data['items']) ? $data['items'] : [];
$total = isset($data['total']) ? $data['total'] : 0;
$alert = isset($data['alert']) ? $data['alert'] : null;
?>
<div class="container py-4">
    <h2>Giỏ hàng của bạn</h2>

    <?php if (!empty($alert)): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($alert) ?></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div class="alert alert-info">Giỏ hàng trống.</div>
        <a href="<?= APP_URL ?>/Home/show" class="btn btn-primary">Tiếp tục mua sắm</a>
    <?php else: ?>
        <table class="table table-bordered align-middle">
            <thead class="table-light">
            <tr>
                <th>Hình</th>
                <th>Sản phẩm</th>
                <th>Đơn giá</th>
                <th>Số lượng</th>
                <th>Thành tiền</th>
                <th>Hành động</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td style="width:120px;">
                        <img src="<?= APP_URL ?>/<?= htmlspecialchars($it['image']) ?>" alt="" style="max-width:100px;">
                    </td>
                    <td>
                        <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($it['id']) ?>"><?= htmlspecialchars($it['tenSP']) ?></a>
                    </td>
                    <td><?= number_format($it['price'],0,',','.') ?>₫</td>
                    <td>
                        <form action="<?= APP_URL ?>/Cart/updateQuantity" method="post" class="d-flex flex-column gap-1">
                            <input type="hidden" name="product_id" value="<?= htmlspecialchars($it['id']) ?>">
                            <div class="d-flex align-items-center gap-2">
                                <input type="number" name="quantity" min="1" class="form-control form-control-sm" style="width:90px"
                                       value="<?= htmlspecialchars($it['quantity']) ?>" <?= (isset($it['available']) && (int)$it['available'] <= 0) ? 'disabled' : '' ?>>
                                <?php if (!isset($it['available']) || (int)$it['available'] > 0): ?>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Cập nhật</button>
                                <?php else: ?>
                                    <span class="badge bg-danger">Hết hàng</span>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted">Còn lại: <?= htmlspecialchars(isset($it['available']) ? max(0, (int)$it['available']) : 0) ?></small>
                        </form>
                    </td>
                    <td><?= number_format($it['subtotal'],0,',','.') ?>₫</td>
                    <td>
                        <a href="<?= APP_URL ?>/Cart/delete/<?= htmlspecialchars($it['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa sản phẩm khỏi giỏ hàng?')">Xóa</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <td colspan="4" class="text-end"><strong>Tổng cộng:</strong></td>
                <td colspan="2"><strong><?= number_format($total,0,',','.') ?>₫</strong></td>
            </tr>
            </tfoot>
        </table>

        <a href="<?= APP_URL ?>/Home/show" class="btn btn-secondary">Tiếp tục mua sắm</a>
        <a href="<?= APP_URL ?>/Order/checkout" class="btn btn-primary">Thanh toán</a>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
