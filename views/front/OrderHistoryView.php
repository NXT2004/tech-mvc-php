<?php
require_once __DIR__ . '/../../app/config.php';
$orders = isset($data['orders']) ? $data['orders'] : [];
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
    <h2>Lịch sử đơn hàng</h2>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info">Bạn chưa có đơn hàng nào.</div>
    <?php else: ?>
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Người nhận</th>
                <th>Tổng tiền</th>
                <th>Ngày</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td><?= htmlspecialchars($o['maOrder'] ?: $o['id']) ?></td>
                    <td><?= htmlspecialchars($o['nguoiNhan']) ?></td>
                    <td><?= number_format($o['tongTien'],0,',','.') ?>₫</td>
                    <td><?= htmlspecialchars($o['created_at']) ?></td>
                    <td><?= htmlspecialchars(label_order_status($o['info'] ?? '')) ?></td>
                    <td><a href="<?= APP_URL ?>/Order/detail/<?= htmlspecialchars($o['id']) ?>" class="btn btn-sm btn-primary">Xem</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="<?= APP_URL ?>/Home/show" class="btn btn-secondary">Về trang chủ</a>
</div>

<?php render_footer(); ?>
