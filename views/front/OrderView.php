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
    <h2>Chi tiết đơn hàng</h2>

    <?php if (!$order): ?>
        <div class="alert alert-danger">Đơn hàng không tồn tại.</div>
        <a href="<?= APP_URL ?>/Order/history" class="btn btn-secondary">Quay lại lịch sử</a>
    <?php else: ?>
        <div class="card mb-4">
            <div class="card-body">
                <p><strong>Mã đơn:</strong> <?= htmlspecialchars($order['maOrder'] ?? $order['id'] ?? '') ?></p>
                <p><strong>Người nhận:</strong> <?= htmlspecialchars($order['nguoiNhan'] ?? '') ?></p>
                <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($order['diaChi'] ?? '') ?></p>
                <p><strong>Trạng thái:</strong> <?= htmlspecialchars(label_order_status($order['info'] ?? '')) ?></p>
            </div>
        </div>

        <table class="table table-bordered align-middle">
            <thead class="table-light">
            <tr>
                <th>Hình</th>
                <th>Sản phẩm</th>
                <th>Giá</th>
                <th>SL</th>
                <th>Tổng</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td style="width:120px;">
                        <?php if (!empty($d['hinhAnh'])): ?>
                            <img src="<?= APP_URL ?>/public/<?= htmlspecialchars($d['hinhAnh']) ?>" alt="" style="max-width:100px;">
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($d['tenSP'] ?? '') ?></td>
                    <td><?= number_format($d['gia'] ?? 0, 0, ',', '.') ?>đ</td>
                    <td><?= htmlspecialchars($d['soLuong'] ?? 0) ?></td>
                    <td><?= number_format($d['tongTien'] ?? 0, 0, ',', '.') ?>đ</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <a href="<?= APP_URL ?>/Order/history" class="btn btn-secondary">Quay lại lịch sử</a>
        <a href="<?= APP_URL ?>/Home/show" class="btn btn-primary">Về trang chủ</a>
    <?php endif; ?>
</div>

<?php render_footer(); ?>
