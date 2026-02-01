<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';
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

$orders = $data['orders'] ?? [];
$total = $data['total'] ?? 0;
$page = $data['page_num'] ?? 1;
$per_page = $data['per_page'] ?? 15;
$purchaseOrders = $data['purchase_orders'] ?? [];
$po_total = $data['po_total'] ?? count($purchaseOrders);
$po_page = $data['po_page'] ?? 1;
$po_per = $data['po_per'] ?? 15;
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$statusFilter = $filters['status'] ?? '';
$sort = $filters['sort'] ?? 'date_desc';
$dateFrom = $filters['from'] ?? '';
$dateTo = $filters['to'] ?? '';
$poStatus = $filters['po_status'] ?? '';
$poSupplier = $filters['po_supplier'] ?? '';
$poFrom = $filters['po_from'] ?? '';
$poTo = $filters['po_to'] ?? '';
?>
<div class="container">
    <h2 class="mb-4">Quản lý đơn hàng</h2>

    <ul class="nav nav-tabs mb-3" role="tablist" id="orderTabNav">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-customer" type="button" role="tab">Đơn hàng khách</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-po" type="button" role="tab">Đơn hàng nhập</button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Customer orders -->
        <div class="tab-pane fade show active" id="tab-customer" role="tabpanel">
            <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Order/adminList">
                <div class="col-md-3">
                    <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo mã, người nhận, email">
                </div>
                <div class="col-md-2">
                    <input type="date" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="form-control" placeholder="Từ ngày">
                </div>
                <div class="col-md-2">
                    <input type="date" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="form-control" placeholder="Đến ngày">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="" <?= $statusFilter === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <option value="requesting" <?= $statusFilter === 'requesting' ? 'selected' : '' ?>><?= label_order_status('requesting') ?></option>
                        <option value="shipping" <?= $statusFilter === 'shipping' ? 'selected' : '' ?>><?= label_order_status('shipping') ?></option>
                        <option value="done" <?= $statusFilter === 'done' ? 'selected' : '' ?>><?= label_order_status('done') ?></option>
                        <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>><?= label_order_status('cancelled') ?></option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="sort" class="form-select">
                        <option value="date_desc" <?= $sort === 'date_desc' ? 'selected' : '' ?>>Ngày mới nhất</option>
                        <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Ngày cũ nhất</option>
                        <option value="total_desc" <?= $sort === 'total_desc' ? 'selected' : '' ?>>Tổng tiền giảm dần</option>
                        <option value="total_asc" <?= $sort === 'total_asc' ? 'selected' : '' ?>>Tổng tiền tăng dần</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Người nhận A-Z</option>
                        <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Người nhận Z-A</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
                </div>
                <input type="hidden" name="per_page" value="<?= htmlspecialchars($per_page) ?>">
            </form>

            <?= renderAdminPagination($page, $total, $per_page, APP_URL . '/Order/adminList', ['q' => $keyword, 'status' => $statusFilter, 'sort' => $sort, 'per_page' => $per_page, 'from' => $dateFrom, 'to' => $dateTo]) ?>

            <div class="card mb-3">
                <div class="card-body p-0">
                    <table class="table table-striped table-bordered m-0">
                        <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Mã đơn</th>
                            <th>Người nhận</th>
                            <th>Email</th>
                            <th>Tổng tiền</th>
                            <th>Ngày</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td><?= htmlspecialchars($o['id']) ?></td>
                                    <td><?= htmlspecialchars($o['maOrder'] ?: $o['id']) ?></td>
                                    <td><?= htmlspecialchars($o['nguoiNhan']) ?></td>
                                    <td><?= htmlspecialchars($o['email']) ?></td>
                                    <td><?= number_format($o['tongTien'],0,',','.') ?>đ</td>
                                    <td><?= htmlspecialchars($o['created_at']) ?></td>
                                    <td><?= htmlspecialchars(label_order_status($o['info'] ?? '')) ?></td>
                                    <td>
                                        <form method="post" action="<?= APP_URL ?>/Order/updateInfo" class="d-inline">
                                            <input type="hidden" name="order_id" value="<?= htmlspecialchars($o['id']) ?>">
                                            <select name="info" aria-label="Trạng thái đơn" class="form-select form-select-sm d-inline" style="width:auto;display:inline-block;">
                                                <option value="requesting" <?= ($o['info'] ?? '') == 'requesting' ? 'selected' : '' ?>><?= label_order_status('requesting') ?></option>
                                                <option value="shipping" <?= ($o['info'] ?? '') == 'shipping' ? 'selected' : '' ?>><?= label_order_status('shipping') ?></option>
                                                <option value="done" <?= ($o['info'] ?? '') == 'done' ? 'selected' : '' ?>><?= label_order_status('done') ?></option>
                                                <option value="cancelled" <?= ($o['info'] ?? '') == 'cancelled' ? 'selected' : '' ?>><?= label_order_status('cancelled') ?></option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary">Lưu</button>
                                        </form>
                                        <a href="<?= APP_URL ?>/Order/adminDetail/<?= htmlspecialchars($o['id']) ?>" class="btn btn-sm btn-secondary">Xem</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="text-center">Không có đơn hàng</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?= renderAdminPagination($page, $total, $per_page, APP_URL . '/Order/adminList', ['q' => $keyword, 'status' => $statusFilter, 'sort' => $sort, 'per_page' => $per_page, 'from' => $dateFrom, 'to' => $dateTo]) ?>
        </div>

        <!-- Purchase orders -->
        <div class="tab-pane fade" id="tab-po" role="tabpanel">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Danh sách đơn nhập</span>
                    <a href="<?= APP_URL ?>/PurchaseOrder/createPage" class="btn btn-primary btn-sm">+ Tạo đơn nhập</a>
                </div>
                <div class="card-body">
                    <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Order/adminList#tab-po">
                        <div class="col-md-3">
                            <input type="text" name="po_supplier" value="<?= htmlspecialchars($poSupplier) ?>" class="form-control" placeholder="Tìm theo mã/nhà cung cấp">
                        </div>
                        <div class="col-md-2">
                            <select name="po_status" class="form-select">
                                <option value="" <?= $poStatus === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                                <?php foreach (['draft','ordered','received','cancelled'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $poStatus === $st ? 'selected' : '' ?>><?= label_po_status($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="po_from" value="<?= htmlspecialchars($poFrom) ?>" class="form-control" placeholder="Từ ngày">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="po_to" value="<?= htmlspecialchars($poTo) ?>" class="form-control" placeholder="Đến ngày">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary w-100" type="submit">Lọc</button>
                        </div>
                        <input type="hidden" name="po_per" value="<?= htmlspecialchars($po_per) ?>">
                        <input type="hidden" name="tab" value="po">
                    </form>

                    <?= renderAdminPagination($po_page, $po_total, $po_per, APP_URL . '/Order/adminList', [
                        'po_supplier' => $poSupplier,
                        'po_status' => $poStatus,
                        'po_from' => $poFrom,
                        'po_to' => $poTo,
                        'po_per' => $po_per,
                        'tab' => 'po',
                        'anchor' => 'tab-po'
                    ], 'po_page') ?>

                    <table class="table table-bordered m-0">
                        <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nhà cung cấp</th>
                            <th>Ngày đặt</th>
                            <th>Ngày nhận dự kiến</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Hành động</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($purchaseOrders)): ?>
                            <?php foreach ($purchaseOrders as $po): ?>
                                <tr>
                                    <td><?= htmlspecialchars($po['id']) ?></td>
                                    <td><?= htmlspecialchars($po['tenNCC'] ?? $po['supplier_id']) ?></td>
                                    <td><?= htmlspecialchars($po['order_date']) ?></td>
                                    <td><?= htmlspecialchars($po['expected_date'] ?? '') ?></td>
                                    <td><?= number_format($po['total_amount'] ?? 0, 0, ',', '.') ?>đ</td>
                                    <td><?= htmlspecialchars(label_po_status($po['status'] ?? '')) ?></td>
                                    <td class="d-flex gap-2">
                                        <a class="btn btn-sm btn-secondary" href="<?= APP_URL ?>/PurchaseOrder/detail/<?= htmlspecialchars($po['id']) ?>">Xem</a>
                                        <form method="post" action="<?= APP_URL ?>/PurchaseOrder/updateStatus" class="d-flex gap-1">
                                            <input type="hidden" name="po_id" value="<?= htmlspecialchars($po['id']) ?>">
                                            <select name="status" class="form-select form-select-sm">
                                                <?php foreach (['draft','ordered','received','cancelled'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= ($po['status'] === $st) ? 'selected' : '' ?>><?= label_po_status($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm btn-primary" type="submit">Lưu</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7" class="text-center text-muted">Chưa có đơn nhập</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>

                    <?= renderAdminPagination($po_page, $po_total, $po_per, APP_URL . '/Order/adminList', [
                        'po_supplier' => $poSupplier,
                        'po_status' => $poStatus,
                        'po_from' => $poFrom,
                        'po_to' => $poTo,
                        'po_per' => $po_per,
                        'tab' => 'po',
                        'anchor' => 'tab-po'
                    ], 'po_page') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabKey = 'order-admin-active-tab';
        const tabNav = document.getElementById('orderTabNav');

        if (tabNav) {
            const tabs = tabNav.querySelectorAll('button[data-bs-toggle="tab"]');

            tabs.forEach((btn) => {
                btn.addEventListener('shown.bs.tab', (event) => {
                    const target = event.target.getAttribute('data-bs-target');
                    if (target) {
                        localStorage.setItem(tabKey, target);
                    }
                });
            });

            const saved = localStorage.getItem(tabKey);
            if (saved) {
                const trigger = tabNav.querySelector(`button[data-bs-target="${saved}"]`);
                if (trigger) {
                    const tab = bootstrap.Tab.getOrCreateInstance(trigger);
                    tab.show();
                }
            }
        }
    });
</script>
