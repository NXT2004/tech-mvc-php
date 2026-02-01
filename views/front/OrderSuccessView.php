<?php
require_once __DIR__ . '/../../app/config.php';
$order = isset($data['order']) ? $data['order'] : null;
$details = isset($data['details']) ? $data['details'] : [];
if (!function_exists('label_order_status')) {
    function label_order_status($status) {
        $map = [
            'requesting' => 'Chờ xử lý',
            'shipping' => 'Đang giao',
            'done' => 'Hoàn tất',
            'cancelled' => 'Đã hủy'
        ];
        return $map[$status] ?? $status;
    }
}
?>
<div class="container py-4">
    <div class="alert alert-success">
        <h4>Đặt hàng thành công!</h4>
        <p>Mã đơn hàng: <strong><?= htmlspecialchars($order['maOrder'] ?? $order['id'] ?? '') ?></strong></p>
    </div>

    <?php if ($order): ?>
        <div class="card mb-3">
            <div class="card-header">Thông tin đơn hàng</div>
            <div class="card-body">
                <p><strong>Người nhận:</strong> <?= htmlspecialchars($order['nguoiNhan']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= nl2br(htmlspecialchars($order['diaChi'])) ?></p>
                <p><strong>Điện thoại:</strong> <?= htmlspecialchars($order['dienThoai']) ?></p>
                <p><strong>Tổng tiền:</strong> <?= number_format($order['tongTien'],0,',','.') ?>₫</p>
                <p><strong>Ngày:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
                <p><strong>Trạng thái:</strong> <?= htmlspecialchars(label_order_status($order['info'] ?? '')) ?></p>
            </div>
        </div>

        <h5>Chi tiết đơn hàng</h5>
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Số lượng</th>
                <th>Đơn giá</th>
                <th>Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($d['tenSP']) ?>
                        <?php if (!empty($d['provider'])): ?>
                            <div class="text-muted small">Nhà cung cấp: <?= htmlspecialchars($d['provider']['tenNCC'] ?? '') ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($d['soLuong']) ?></td>
                    <td><?= number_format($d['gia'],0,',','.') ?>₫</td>
                    <td><?= number_format($d['tongTien'],0,',','.') ?>₫</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="<?= APP_URL ?>/Home/show" class="btn btn-primary">Về trang chủ</a>
    <a href="<?= APP_URL ?>/Order/history" class="btn btn-secondary">Xem lịch sử đơn hàng</a>
</div>

<?php render_footer(); ?>
