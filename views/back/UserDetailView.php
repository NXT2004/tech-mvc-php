<?php
$user = $data['user'] ?? null;
if (!$user) {
    echo '<div class="alert alert-danger">Không tìm thấy người dùng.</div>';
    return;
}
$orderStats = $data['order_stats'] ?? null;
$from = $data['from'] ?? null;
$to = $data['to'] ?? null;
$returnTab = $data['tab'] ?? null;
$backUrl = APP_URL . '/User/adminList' . ($returnTab ? '?tab=' . urlencode($returnTab) : '');
$daily = $orderStats['daily'] ?? [];
$maxAmount = 0;
foreach ($daily as $d) {
    $maxAmount = max($maxAmount, (float)($d['amount'] ?? 0));
}
$maxAmount = $maxAmount > 0 ? $maxAmount : 1;
?>
<div class="mb-3">
    <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary btn-sm">← Danh sách</a>
</div>

<h3>Thông tin người dùng</h3>
<div class="card mb-3">
    <div class="card-body">
        <p><strong>ID:</strong> <?= htmlspecialchars($user['id']) ?></p>
        <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        <p><strong>Ngày tạo:</strong> <?= htmlspecialchars($user['created_at'] ?? '') ?></p>
        <p><strong>Đã xác thực:</strong> <?= !empty($user['is_verified']) ? 'Có' : 'Chưa' ?></p>
        <p><strong>Role:</strong> <?= isset($user['role']) && (int)$user['role'] !== 0 ? 'Quản trị' : 'Người dùng' ?></p>
        <p><strong>Trạng thái:</strong>
            <?php if (!empty($user['is_disabled'])): ?>
                <span class="badge bg-danger">Đã khóa</span>
            <?php else: ?>
                <span class="badge bg-success">Hoạt động</span>
            <?php endif; ?>
        </p>
    </div>
</div>

<?php if (!empty($orderStats)): ?>
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Thống kê đơn hàng (không tính đơn hủy)</span>
            <form class="d-flex gap-2" method="get" action="<?= APP_URL ?>/User/detail/<?= htmlspecialchars($user['id']) ?>">
                <?php if ($returnTab): ?>
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($returnTab) ?>">
                <?php endif; ?>
                <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control form-control-sm">
                <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control form-control-sm">
                <button class="btn btn-sm btn-primary" type="submit">Lọc</button>
            </form>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <span class="badge bg-primary me-2">Đơn: <?= (int)$orderStats['order_count'] ?></span>
                <span class="badge bg-success">Tổng chi tiêu: <?= number_format((float)$orderStats['total_spent'], 0, ',', '.') ?>đ</span>
            </div>
            <?php if (!empty($daily)): ?>
                <div class="mb-2 fw-semibold">Biểu đồ lượt mua</div>
                <div class="d-flex flex-column gap-1">
                    <?php foreach ($daily as $d): ?>
                        <?php
                        $amount = (float)($d['amount'] ?? 0);
                        $width = min(100, ($amount / $maxAmount) * 100);
                        ?>
                        <div>
                            <div class="d-flex justify-content-between small text-muted">
                                <span><?= htmlspecialchars($d['day']) ?> (<?= (int)$d['orders'] ?> đơn)</span>
                                <span><?= number_format($amount, 0, ',', '.') ?>đ</span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-info" role="progressbar" style="width: <?= $width ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted">Không có đơn nào trong khoảng thời gian đã chọn.</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form action="<?= APP_URL ?>/User/toggleDisable/<?= htmlspecialchars($user['id']) ?>" method="post" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái tài khoản này?');">
    <input type="hidden" name="disable" value="<?= !empty($user['is_disabled']) ? '0' : '1' ?>">
    <input type="hidden" name="return_to" value="<?= htmlspecialchars(APP_URL . '/User/detail/' . $user['id'] . ($returnTab ? '?tab=' . urlencode($returnTab) : '')) ?>">
    <button class="btn <?= !empty($user['is_disabled']) ? 'btn-success' : 'btn-warning' ?>" type="submit">
        <?= !empty($user['is_disabled']) ? 'Mở khóa' : 'Khóa tài khoản' ?>
    </button>
</form>
