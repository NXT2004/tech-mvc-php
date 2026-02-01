<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';

$productTypes = $data["productTypeData"] ?? [];
$keyword = $data["keyword"] ?? '';
$total = $data["total"] ?? count($productTypes);
$page = $data["page_num"] ?? 1;
$perPage = $data["per_page"] ?? 15;
?>

<div class="container">
    <h2 class="mb-4">Quản lý Loại Sản Phẩm</h2>

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            Thêm loại sản phẩm mới
        </div>
        <div class="card-body">
            <form method="post" action="<?= APP_URL ?>/ProductType/insert" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">ID</label>
                    <input type="text" name="id" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Tên loại</label>
                    <input type="text" name="tenLoaiSP" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Mô tả</label>
                    <input type="text" name="moTaLoaiSP" class="form-control">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Thêm</button>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Danh sách loại sản phẩm</h5>
        <form class="row g-2" method="get" action="<?= APP_URL ?>/ProductType/show">
            <div class="col-auto">
                <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="form-control" placeholder="Tìm theo ID hoặc tên loại">
            </div>
            <div class="col-auto">
                <button class="btn btn-outline-primary" type="submit">Tìm</button>
            </div>
        </form>
    </div>

    <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/ProductType/show', ['q' => $keyword]) ?>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-striped table-bordered m-0">
                <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Tên loại</th>
                    <th>Mô tả</th>
                    <th>Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!empty($productTypes)): ?>
                    <?php foreach ($productTypes as $pt): ?>
                        <tr>
                            <form method="post" action="<?= APP_URL ?>/ProductType/update" class="d-flex">
                                <td class="align-middle">
                                    <?= htmlspecialchars($pt["id"]) ?>
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($pt["id"]) ?>">
                                </td>
                                <td class="align-middle">
                                    <input type="text" name="tenLoaiSP"
                                           value="<?= htmlspecialchars($pt["tenLoaiSP"]) ?>"
                                           class="form-control">
                                </td>
                                <td class="align-middle">
                                    <input type="text" name="moTaLoaiSP"
                                           value="<?= htmlspecialchars($pt["moTaLoaiSP"]) ?>"
                                           class="form-control">
                                </td>
                                <td class="align-middle">
                                    <div class="btn-group">
                                        <button type="submit" class="btn btn-sm btn-warning">Sửa</button>
                                        <a href="<?= APP_URL ?>/ProductType/delete/<?= htmlspecialchars($pt["id"]) ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Bạn có chắc muốn xóa?')">Xóa</a>
                                    </div>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="text-center">Chưa có loại sản phẩm nào</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?= renderAdminPagination($page, $total, $perPage, APP_URL . '/ProductType/show', ['q' => $keyword]) ?>
</div>
