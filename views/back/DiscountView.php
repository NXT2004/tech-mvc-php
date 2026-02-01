<?php
$discounts = isset($data['discounts']) ? $data['discounts'] : [];
$total = $data['total'] ?? count($discounts);
$page = $data['page_num'] ?? 1;
$per_page = $data['per_page'] ?? 15;
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$status = $filters['status'] ?? '';
$sort = $filters['sort'] ?? 'start_desc';
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Chương trình khuyến mại</h3>
    <a class="btn btn-success" href="<?= APP_URL ?>/Discount/create">Tạo mới</a>
</div>

<form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/Discount/show">
    <div class="col-md-4">
        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo mã hoặc tên">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="" <?= $status === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
            <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Hết hạn</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="sort" class="form-select">
            <option value="start_desc" <?= $sort === 'start_desc' ? 'selected' : '' ?>>Ngày bắt đầu mới nhất</option>
            <option value="start_asc" <?= $sort === 'start_asc' ? 'selected' : '' ?>>Ngày bắt đầu cũ nhất</option>
            <option value="value_desc" <?= $sort === 'value_desc' ? 'selected' : '' ?>>Giá trị giảm dần</option>
            <option value="value_asc" <?= $sort === 'value_asc' ? 'selected' : '' ?>>Giá trị tăng dần</option>
            <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
            <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Tên Z-A</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
    </div>
    <input type="hidden" name="per_page" value="<?= htmlspecialchars($per_page) ?>">
</form>

<?= renderAdminPagination($page, $total, $per_page, APP_URL . '/Discount/show', ['q' => $keyword, 'status' => $status, 'sort' => $sort, 'per_page' => $per_page]) ?>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-dark">
                <tr>
                    <th scope="col">Mã</th>
                    <th scope="col">Tên</th>
                    <th scope="col">Loại</th>
                    <th scope="col">Giá trị</th>
                    <th scope="col">Ngày bắt đầu</th>
                    <th scope="col">Ngày kết thúc</th>
                    <th scope="col">Trạng thái</th>
                    <th scope="col" class="text-end">Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($discounts)): ?>
                    <tr><td colspan="8" class="text-center py-4">Chưa có chương trình khuyến mại nào.</td></tr>
                <?php else: ?>
                    <?php foreach ($discounts as $d): ?>
                        <tr>
                            <td class="align-middle"><?= htmlspecialchars($d['id']) ?></td>
                            <td class="align-middle"><?= htmlspecialchars($d['tenKM']) ?></td>
                            <td class="align-middle"><?= htmlspecialchars($d['loaiKM']) ?></td>
                            <td class="align-middle"><?= number_format((float)$d['giaTri'], 2, ',', '.') ?></td>
                            <td class="align-middle"><?= htmlspecialchars($d['ngayBatDau']) ?></td>
                            <td class="align-middle"><?= htmlspecialchars($d['ngayketThuc'] ?? $d['ngayKetThuc'] ?? '') ?></td>
                            <td class="align-middle">
                                <?php if (($d['trangThai'] ?? '') === 'active'): ?>
                                    <span class="badge bg-success">Đang hoạt động</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($d['trangThai'] ?? 'inactive') ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle text-end">
                                <a class="btn btn-sm btn-primary me-1" href="<?= APP_URL ?>/Discount/edit/<?= urlencode($d['id']) ?>">Sửa</a>
                                <a class="btn btn-sm btn-danger" href="<?= APP_URL ?>/Discount/delete/<?= urlencode($d['id']) ?>" onclick="return confirm('Xóa khuyến mại <?= htmlspecialchars($d['id']) ?>?')">Xóa</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= renderAdminPagination($page, $total, $per_page, APP_URL . '/Discount/show', ['q' => $keyword, 'status' => $status, 'sort' => $sort, 'per_page' => $per_page]) ?>
