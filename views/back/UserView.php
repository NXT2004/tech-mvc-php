<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/components/pagination.php';

$users = $data['users'] ?? [];
$admins = $data['admins'] ?? [];
$filters = $data['filters'] ?? [];
$totals = $data['totals'] ?? [];

$uKeyword = $filters['u_keyword'] ?? '';
$uStatus = $filters['u_status'] ?? 'all';
$uSort = $filters['u_sort'] ?? 'date_desc';
$uPage = $filters['u_page'] ?? 1;
$uPer = $filters['u_per_page'] ?? 15;
$uTotal = $totals['users'] ?? count($users);

$aKeyword = $filters['a_keyword'] ?? '';
$aStatus = $filters['a_status'] ?? 'all';
$aSort = $filters['a_sort'] ?? 'date_desc';
$aPage = $filters['a_page'] ?? 1;
$aPer = $filters['a_per_page'] ?? 15;
$aRole = $filters['a_role'] ?? '';
$aTotal = $totals['admins'] ?? count($admins);

$activeTab = isset($_GET['tab']) && $_GET['tab'] === 'admins' ? 'admins' : 'users';

$currentAdmin = $_SESSION['admin_user'] ?? null;
$currentAdminRole = isset($currentAdmin['role']) ? (int)$currentAdmin['role'] : 0;
$currentAdminId = isset($currentAdmin['id']) ? (int)$currentAdmin['id'] : null;
$roleLabels = [
    0 => 'Người dùng',
    1 => 'Admin',
    2 => 'Quản lý sản phẩm',
    3 => 'Quản lý nội dung',
    4 => 'Quản lý tài chính'
];
$canManageRole = ($currentAdminRole === 1);

$baseUrl = APP_URL . '/User/adminList';
function buildReturnUrl($base, array $params) {
    $qs = http_build_query(array_filter($params, fn($v) => $v !== null && $v !== ''));
    return $qs ? ($base . '?' . $qs) : $base;
}

$usersReturnTo = buildReturnUrl($baseUrl, [
    'tab' => 'users',
    'u_q' => $uKeyword,
    'u_status' => $uStatus,
    'u_sort' => $uSort,
    'u_page' => $uPage,
    'u_per_page' => $uPer
]);
$adminsReturnTo = buildReturnUrl($baseUrl, [
    'tab' => 'admins',
    'a_q' => $aKeyword,
    'a_status' => $aStatus,
    'a_sort' => $aSort,
    'a_page' => $aPage,
    'a_per_page' => $aPer,
    'a_role' => $aRole
]);
?>

<div class="mb-3">
    <h3>Quản lý tài khoản</h3>
</div>

<ul class="nav nav-tabs mb-3" role="tablist" id="userTabNav">
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'users' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-users" type="button" role="tab">Người dùng</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link <?= $activeTab === 'admins' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tab-admins" type="button" role="tab">Quản trị</button>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade <?= $activeTab === 'users' ? 'show active' : '' ?>" id="tab-users" role="tabpanel">
        <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/User/adminList">
            <input type="hidden" name="tab" value="users">
            <div class="col-md-3">
                <input type="text" name="u_q" value="<?= htmlspecialchars($uKeyword) ?>" class="form-control" placeholder="Tìm theo tên đăng nhập/email">
            </div>
            <div class="col-md-3">
                <select name="u_status" class="form-select">
                    <option value="all" <?= $uStatus === 'all' ? 'selected' : '' ?>>Tất cả</option>
                    <option value="active" <?= $uStatus === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="disabled" <?= $uStatus === 'disabled' ? 'selected' : '' ?>>Đã khóa</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="u_sort" class="form-select">
                    <option value="date_desc" <?= $uSort === 'date_desc' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="date_asc" <?= $uSort === 'date_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                    <option value="name_asc" <?= $uSort === 'name_asc' ? 'selected' : '' ?>>Username A-Z</option>
                    <option value="name_desc" <?= $uSort === 'name_desc' ? 'selected' : '' ?>>Username Z-A</option>
                    <option value="email_asc" <?= $uSort === 'email_asc' ? 'selected' : '' ?>>Email A-Z</option>
                    <option value="email_desc" <?= $uSort === 'email_desc' ? 'selected' : '' ?>>Email Z-A</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100" type="submit">Tìm kiếm</button>
            </div>
            <input type="hidden" name="u_per_page" value="<?= htmlspecialchars($uPer) ?>">
        </form>

        <?= renderAdminPagination($uPage, $uTotal, $uPer, $baseUrl, ['tab' => 'users', 'u_q' => $uKeyword, 'u_status' => $uStatus, 'u_sort' => $uSort, 'u_per_page' => $uPer], 'u_page') ?>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Ngày tạo</th>
                    <th>Đã xác thực</th>
                    <th>Role</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Không có người dùng.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <?php $isSelf = $currentAdminId !== null && $currentAdminId === (int)$u['id']; ?>
                        <?php $userRole = isset($u['role']) ? (int)$u['role'] : 0; ?>
                        <tr>
                            <td><?= htmlspecialchars($u['id']) ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['created_at'] ?? '') ?></td>
                            <td><?= !empty($u['is_verified']) ? 'Có' : 'Chưa' ?></td>
                            <td>
                                <?php if ($canManageRole && !$isSelf): ?>
                                    <form action="<?= APP_URL ?>/User/updateRole/<?= htmlspecialchars($u['id']) ?>" method="post" class="d-flex align-items-center gap-2">
                                        <select name="role" class="form-select form-select-sm">
                                            <?php foreach ($roleLabels as $val => $label): ?>
                                                <option value="<?= $val ?>" <?= $userRole === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($usersReturnTo) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
                                    </form>
                                <?php else: ?>
                                    <?= htmlspecialchars($roleLabels[$userRole] ?? 'Người dùng') ?><?= $isSelf ? ' (bạn)' : '' ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($u['is_disabled'])): ?>
                                    <span class="badge bg-danger">Đã khóa</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Hoạt động</span>
                                <?php endif; ?>
                            </td>
                            <td class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/User/detail/<?= htmlspecialchars($u['id']) ?>?tab=users">Chi tiết</a>
                                <form action="<?= APP_URL ?>/User/toggleDisable/<?= htmlspecialchars($u['id']) ?>" method="post" onsubmit="return confirm('Xác nhận thay đổi trạng thái tài khoản?');">
                                    <input type="hidden" name="disable" value="<?= !empty($u['is_disabled']) ? '0' : '1' ?>">
                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($usersReturnTo) ?>">
                                    <button type="submit" class="btn btn-sm <?= !empty($u['is_disabled']) ? 'btn-success' : 'btn-warning' ?>">
                                        <?= !empty($u['is_disabled']) ? 'Mở khóa' : 'Khóa' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= renderAdminPagination($uPage, $uTotal, $uPer, $baseUrl, ['tab' => 'users', 'u_q' => $uKeyword, 'u_status' => $uStatus, 'u_sort' => $uSort, 'u_per_page' => $uPer], 'u_page') ?>
    </div>

    <div class="tab-pane fade <?= $activeTab === 'admins' ? 'show active' : '' ?>" id="tab-admins" role="tabpanel">
        <form class="row g-2 mb-3" method="get" action="<?= APP_URL ?>/User/adminList">
            <input type="hidden" name="tab" value="admins">
            <div class="col-md-3">
                <input type="text" name="a_q" value="<?= htmlspecialchars($aKeyword) ?>" class="form-control" placeholder="Tìm theo tên đăng nhập/email">
            </div>
            <div class="col-md-2">
                <select name="a_status" class="form-select">
                    <option value="all" <?= $aStatus === 'all' ? 'selected' : '' ?>>Tất cả</option>
                    <option value="active" <?= $aStatus === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="disabled" <?= $aStatus === 'disabled' ? 'selected' : '' ?>>Đã khóa</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="a_role" class="form-select">
                    <option value="">Tất cả vai trò</option>
                    <?php foreach ($roleLabels as $val => $label): if ($val === 0) continue; ?>
                        <option value="<?= $val ?>" <?= ((string)$aRole === (string)$val) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="a_sort" class="form-select">
                    <option value="date_desc" <?= $aSort === 'date_desc' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="date_asc" <?= $aSort === 'date_asc' ? 'selected' : '' ?>>Cũ nhất</option>
                    <option value="name_asc" <?= $aSort === 'name_asc' ? 'selected' : '' ?>>Username A-Z</option>
                    <option value="name_desc" <?= $aSort === 'name_desc' ? 'selected' : '' ?>>Username Z-A</option>
                    <option value="email_asc" <?= $aSort === 'email_asc' ? 'selected' : '' ?>>Email A-Z</option>
                    <option value="email_desc" <?= $aSort === 'email_desc' ? 'selected' : '' ?>>Email Z-A</option>
                    <option value="role_desc" <?= $aSort === 'role_desc' ? 'selected' : '' ?>>Role cao đến thấp</option>
                    <option value="role_asc" <?= $aSort === 'role_asc' ? 'selected' : '' ?>>Role thấp đến cao</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">Tìm kiếm</button>
            </div>
            <input type="hidden" name="a_per_page" value="<?= htmlspecialchars($aPer) ?>">
        </form>

        <?= renderAdminPagination($aPage, $aTotal, $aPer, $baseUrl, [
            'tab' => 'admins',
            'a_q' => $aKeyword,
            'a_status' => $aStatus,
            'a_sort' => $aSort,
            'a_per_page' => $aPer,
            'a_role' => $aRole
        ], 'a_page') ?>

        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Ngày tạo</th>
                    <th>Đã xác thực</th>
                    <th>Role</th>
                    <th>Trạng thái</th>
                    <th>Hành động</th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($admins)): ?>
                    <tr><td colspan="8" class="text-center text-muted">Không có tài khoản quản trị.</td></tr>
                <?php else: ?>
                    <?php foreach ($admins as $u): ?>
                        <?php
                        $userRole = isset($u['role']) ? (int)$u['role'] : 0;
                        $isSelf = $currentAdminId !== null && $currentAdminId === (int)$u['id'];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($u['id']) ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= htmlspecialchars($u['created_at'] ?? '') ?></td>
                            <td><?= !empty($u['is_verified']) ? 'Có' : 'Chưa' ?></td>
                            <td>
                                <?php if ($canManageRole && !$isSelf): ?>
                                    <form action="<?= APP_URL ?>/User/updateRole/<?= htmlspecialchars($u['id']) ?>" method="post" class="d-flex align-items-center gap-2">
                                        <select name="role" class="form-select form-select-sm">
                                            <?php foreach ($roleLabels as $val => $label): ?>
                                                <option value="<?= $val ?>" <?= $userRole === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="return_to" value="<?= htmlspecialchars($adminsReturnTo) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
                                    </form>
                                <?php else: ?>
                                    <?= htmlspecialchars($roleLabels[$userRole] ?? 'Người dùng') ?><?= $isSelf ? ' (bạn)' : '' ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($u['is_disabled'])): ?>
                                    <span class="badge bg-danger">Đã khóa</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Hoạt động</span>
                                <?php endif; ?>
                            </td>
                            <td class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="<?= APP_URL ?>/User/detail/<?= htmlspecialchars($u['id']) ?>?tab=admins">Chi tiết</a>
                                <form action="<?= APP_URL ?>/User/toggleDisable/<?= htmlspecialchars($u['id']) ?>" method="post" onsubmit="return confirm('Xác nhận thay đổi trạng thái tài khoản?');">
                                    <input type="hidden" name="disable" value="<?= !empty($u['is_disabled']) ? '0' : '1' ?>">
                                    <input type="hidden" name="return_to" value="<?= htmlspecialchars($adminsReturnTo) ?>">
                                    <button type="submit" class="btn btn-sm <?= !empty($u['is_disabled']) ? 'btn-success' : 'btn-warning' ?>">
                                        <?= !empty($u['is_disabled']) ? 'Mở khóa' : 'Khóa' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabKey = 'user-admin-tab';
        const tabNav = document.getElementById('userTabNav');
        if (tabNav) {
            const tabs = tabNav.querySelectorAll('button[data-bs-toggle="tab"]');
            tabs.forEach((btn) => {
                btn.addEventListener('shown.bs.tab', (event) => {
                    const target = event.target.getAttribute('data-bs-target');
                    if (target) localStorage.setItem(tabKey, target);
                });
            });
            const saved = localStorage.getItem(tabKey);
            if (saved) {
                const trigger = tabNav.querySelector(`button[data-bs-target="${saved}"]`);
                if (trigger) {
                    bootstrap.Tab.getOrCreateInstance(trigger).show();
                }
            }
        }
    });
</script>
