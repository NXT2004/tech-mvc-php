<?php
require_once __DIR__ . '/../../app/config.php';
$order = $data['order'] ?? null;
$details = $data['details'] ?? [];
?>
<div class="container">
    <h2 class="mb-3">Chi tiết đơn hàng (Admin)</h2>

    <?php if (!$order): ?>
        <div class="alert alert-danger">Đơn hàng không tồn tại.</div>
    <?php else: ?>
        <div class="card mb-3">
            <div class="card-header">Thông tin đơn hàng</div>
            <div class="card-body">
                <p><strong>ID:</strong> <?= htmlspecialchars($order['id']) ?></p>
                <p><strong>Mã đơn:</strong> <?= htmlspecialchars($order['maOrder'] ?: $order['id']) ?></p>
                <p><strong>Người nhận:</strong> <?= htmlspecialchars($order['nguoiNhan']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
                <p><strong>Điện thoại:</strong> <?= htmlspecialchars($order['dienThoai']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= nl2br(htmlspecialchars($order['diaChi'])) ?></p>
                <p><strong>Tổng tiền:</strong> <?= number_format($order['tongTien'],0,',','.') ?>₫</p>
                <p><strong>Ngày:</strong> <?= htmlspecialchars($order['created_at']) ?></p>
                <p><strong>Trạng thái:</strong> <?= htmlspecialchars($order['info'] ?? '') ?></p>
            </div>
        </div>

        <h5>Chi tiết sản phẩm</h5>
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>Hình</th>
                <th>Tên sản phẩm</th>
                <th>Nhà cung cấp</th>
                <th>Số lượng</th>
                <th>Đơn giá</th>
                <th>Thành tiền</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td style="width:100px;"><img src="<?= APP_URL ?>/public/<?= htmlspecialchars($d['hinhAnh']) ?>" alt="" style="max-width:80px;"></td>
                    <td><?= htmlspecialchars($d['tenSP']) ?></td>
                    <td><?= htmlspecialchars($d['provider']['tenNCC'] ?? '') ?></td>
                    <td><?= htmlspecialchars($d['soLuong']) ?></td>
                    <td><?= number_format($d['gia'],0,',','.') ?>₫</td>
                    <td><?= number_format($d['tongTien'],0,',','.') ?>₫</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <a href="<?= APP_URL ?>/Order/adminList" class="btn btn-secondary">Quay lại danh sách</a>
    <?php endif; ?>
</div>
