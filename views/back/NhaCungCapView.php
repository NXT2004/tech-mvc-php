<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';

$nccList = $data['nccData'] ?? [];
$filters = $data['filters'] ?? [];
$keyword = $filters['keyword'] ?? '';
$status = $filters['status'] ?? 'all';
$sort = $filters['sort'] ?? 'created_desc';
$page = $filters['page'] ?? 1;
$perPage = $filters['per_page'] ?? 15;
$total = $filters['total'] ?? count($nccList);
$contract = $filters['contract'] ?? '';
?>

<div class="container">
    <h2 class="mb-4">Quản lý Nhà cung cấp</h2>

    <form method="get" action="<?= APP_URL ?>/NhaCungCap/show">

        <!-- Hàng 1: Ô tìm kiếm -->
        <div class="row g-2 mb-2">
            <div class="col-md-6">
                <input type="text"
                       name="q"
                       value="<?= htmlspecialchars($keyword) ?>"
                       class="form-control"
                       placeholder="Tìm theo tên/email/điện thoại/địa chỉ">
            </div>
        </div>

        <!-- Hàng 2: Các nút lọc -->
        <div class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
                </select>
            </div>

            <div class="col-md-3">
                <select name="sort" class="form-select">
                    <option value="created_desc" <?= $sort === 'created_desc' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="created_asc" <?= $sort === 'created_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                    <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Tên A-Z</option>
                    <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Tên Z-A</option>
                </select>
            </div>

            <div class="col-md-3">
                <select name="contract" class="form-select">
                    <option value="" <?= $contract === '' ? 'selected' : '' ?>>Tất cả hợp đồng</option>
                    <option value="yes" <?= $contract === 'yes' ? 'selected' : '' ?>>Đã cập nhật hợp đồng</option>
                    <option value="no" <?= $contract === 'no' ? 'selected' : '' ?>>Chưa có hợp đồng</option>
                </select>
            </div>

            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100" type="submit">Lọc</button>
            </div>
        </div>

        <input type="hidden" name="per_page" value="<?= htmlspecialchars($perPage) ?>">
    </form>

    <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/NhaCungCap/show', ['q' => $keyword, 'status' => $status, 'sort' => $sort, 'per_page' => $perPage, 'contract' => $contract]) ?>

    <div class="card">
        <div class="card-header bg-secondary text-white">Danh sách nhà cung cấp</div>
        <div class="card-body p-0">
            <table class="table table-striped table-bordered m-0">
                <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Email</th>
                    <th>Điện thoại</th>
                    <th>Địa chỉ</th>
                    <th>Hợp đồng</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!empty($nccList)): ?>
                    <?php foreach ($nccList as $ncc): ?>
                        <tr>
                            <form method="post" action="<?= APP_URL ?>/NhaCungCap/update" enctype="multipart/form-data">
                                <td class="align-middle">
                                    <?= htmlspecialchars($ncc['id']) ?>
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($ncc['id']) ?>">
                                </td>
                                <td class="align-middle"><input type="text" name="tenNCC" value="<?= htmlspecialchars($ncc['tenNCC']) ?>" class="form-control"></td>
                                <td class="align-middle"><input type="email" name="email" value="<?= htmlspecialchars($ncc['email']) ?>" class="form-control"></td>
                                <td class="align-middle"><input type="text" name="dienThoai" value="<?= htmlspecialchars($ncc['dienThoai']) ?>" class="form-control"></td>
                                <td class="align-middle"><input type="text" name="diaChi" value="<?= htmlspecialchars($ncc['diaChi']) ?>" class="form-control"></td>
                                <td class="align-middle">
                                    <?php if (!empty($ncc['hopDong'])): ?>
                                        <div class="mb-2">
                                            <button type="button"
                                                    class="btn btn-sm btn-info w-100"
                                                    onclick="window.open('<?= APP_URL ?>/public/<?= htmlspecialchars($ncc['hopDong']) ?>', '_blank');">
                                                Xem hợp đồng
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <input type="file" name="hopDongFile" class="form-control form-control-sm">
                                    <input type="hidden" name="hopDong_old" value="<?= htmlspecialchars($ncc['hopDong'] ?? '') ?>">
                                </td>
                                <td class="align-middle">
                                    <select name="trangThai" class="form-control">
                                        <option value="active" <?= ($ncc['trangThai'] ?? '') == 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                                        <option value="inactive" <?= ($ncc['trangThai'] ?? '') == 'inactive' ? 'selected' : '' ?>>Ngừng hoạt động</option>
                                    </select>
                                </td>
                                <td class="align-middle">
                                    <div class="btn-group">
                                        <button type="submit" class="btn btn-sm btn-warning">Sửa</button>
                                        <a href="<?= APP_URL ?>/NhaCungCap/delete/<?= htmlspecialchars($ncc['id']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>
                                    </div>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">Chưa có nhà cung cấp nào</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/NhaCungCap/show', ['q' => $keyword, 'status' => $status, 'sort' => $sort, 'per_page' => $perPage]) ?>
</div>
