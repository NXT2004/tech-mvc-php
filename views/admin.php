<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$admin = $_SESSION['admin_user'] ?? null;
if (!$admin || (isset($admin['role']) && (int)$admin['role'] === 0)) {
    header('Location: ' . APP_URL . '/BackAuth/login');
    exit;
}
$role = isset($admin['role']) ? (int)$admin['role'] : 0;
if (!function_exists('admin_fallback_url_view')) {
    function admin_fallback_url_view($role) {
        if ($role === 3) {
            return APP_URL . '/Post/show';
        }
        if (in_array($role, [1,2,4], true)) {
            return APP_URL . '/Admin/show';
        }
        return APP_URL . '/BackAuth/login';
    }
}
$canStats = in_array($role, [1,2,4], true);
$canHomeSettings = in_array($role, [1,2,4], true);
$canProductType = in_array($role, [1,2], true);
$canProduct = in_array($role, [1,2], true);
$canSupplier = in_array($role, [1,2], true);
$canOrder = in_array($role, [1,2], true);
$canDiscount = in_array($role, [1,4], true);
$canPost = in_array($role, [1,3], true);
$canFeedback = in_array($role, [1,3], true);
$canUser = ($role === 1);
$currentPage = isset($data['page']) ? $data['page'] : '';
$roleLabels = [
    1 => 'Quản trị viên',
    2 => 'Quản lý vận hành',
    3 => 'Biên tập viên',
    4 => 'Marketing'
];
$roleLabel = $roleLabels[$role] ?? 'Thành viên';
$logicSteps = [
    [
        'label' => 'Tầng 1',
        'title' => 'Tổng quan & Trang chủ',
        'desc' => 'Theo dõi số liệu và chỉnh sửa giao diện trang.',
        'items' => [
            ['text' => 'Tổng quan', 'href' => APP_URL . '/Admin/show', 'pages' => ['StatsView'], 'hint' => 'Biểu đồ & KPI', 'can' => $canStats],
            ['text' => 'Trang & Banner', 'href' => APP_URL . '/HomeSettings/show', 'pages' => ['HomeSettingsView'], 'hint' => 'Nội dung trang chủ', 'can' => $canHomeSettings],
        ],
    ],
    [
        'label' => 'Tầng 2',
        'title' => 'Danh mục & Sản phẩm',
        'desc' => 'Chuẩn hóa danh mục, sản phẩm và nhà cung cấp.',
        'items' => [
            ['text' => 'Loại sản phẩm', 'href' => APP_URL . '/ProductType/show', 'pages' => ['ProductTypeView'], 'hint' => 'Cấu trúc danh mục', 'can' => $canProductType],
            ['text' => 'Sản phẩm', 'href' => APP_URL . '/Product/show', 'pages' => ['ProductView'], 'hint' => 'Kho sản phẩm', 'can' => $canProduct],
            ['text' => 'Nhà cung cấp', 'href' => APP_URL . '/NhaCungCap/show', 'pages' => ['NhaCungCapView'], 'hint' => 'Nguồn hàng', 'can' => $canSupplier],
        ],
    ],
    [
        'label' => 'Tầng 3',
        'title' => 'Đơn hàng & Nhập kho',
        'desc' => 'Xử lý đơn bán và phiếu nhập kho.',
        'items' => [
            ['text' => 'Đơn hàng', 'href' => APP_URL . '/Order/adminList', 'pages' => ['OrderAdminView', 'OrderDetailView'], 'hint' => 'Trạng thái & giao hàng', 'can' => $canOrder],
            ['text' => 'Phiếu nhập', 'href' => APP_URL . '/PurchaseOrder/createPage', 'pages' => ['PurchaseOrderCreateView', 'PurchaseOrderDetailView'], 'hint' => 'Nhập hàng & kiểm kho', 'can' => $canOrder],
        ],
    ],
    [
        'label' => 'Tầng 4',
        'title' => 'Marketing & Nội dung',
        'desc' => 'Ưu đãi, bài viết, phản hồi khách hàng.',
        'items' => [
            ['text' => 'Mã giảm giá', 'href' => APP_URL . '/Discount/show', 'pages' => ['DiscountView', 'DiscountForm'], 'hint' => 'Khuyến mãi', 'can' => $canDiscount],
            ['text' => 'Bài viết', 'href' => APP_URL . '/Post/show', 'pages' => ['PostView'], 'hint' => 'Tin tức & blog', 'can' => $canPost],
            ['text' => 'Phản hồi & Đánh giá', 'href' => APP_URL . '/Feedback/admin', 'pages' => ['FeedbackView', 'RatingView'], 'hint' => 'CSKH', 'can' => $canFeedback],
        ],
    ],
    [
        'label' => 'Tầng 5',
        'title' => 'Khách hàng & Quyền',
        'desc' => 'Quản lý người dùng và phân quyền.',
        'items' => [
            ['text' => 'Người dùng', 'href' => APP_URL . '/User/adminList', 'pages' => ['UserView', 'UserDetailView'], 'hint' => 'Thông tin & quyền', 'can' => $canUser],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang Quản trị</title>
    <meta name="robots" content="noindex,nofollow">
    <link href="<?= APP_BASE ?>/public/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= APP_BASE ?>/public/css/theme-f5.css" rel="stylesheet">
    <script>
        const APP_URL = '<?= APP_URL ?>';
    </script>
</head>
<body class="admin-page">
<div class="admin-shell">
    <header class="admin-header shadow-sm">
        <div class="container-fluid d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="avatar-circle bg-success text-white fw-bold">QT</div>
                <div>
                    <div class="text-muted small mb-1">Luồng thao tác logic</div>
                    <div class="h5 mb-0">Bảng điều khiển</div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="text-end">
                    <div class="fw-semibold mb-0">Xin chào, <?= htmlspecialchars($admin['username'] ?? 'Admin') ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($roleLabel) ?></div>
                </div>
                <a class="btn btn-outline-secondary btn-sm" href="<?= APP_URL ?>/BackAuth/logout">Đăng xuất</a>
            </div>
        </div>
    </header>

    <div class="container-fluid pb-5">
        <div class="row g-4">
            <div class="col-lg-4 col-xl-3">
                <div class="admin-ladder shadow-soft">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="fw-semibold">Luồng quản trị</div>
                            <div class="text-muted small">Đi theo từng tầng để thao tác mạch lạc.</div>
                        </div>
                        <span class="badge bg-light text-dark border">Logic</span>
                    </div>
                    <?php foreach ($logicSteps as $index => $step): ?>
                        <?php
                        $visibleItems = array_filter($step['items'], function ($item) {
                            return $item['can'];
                        });
                        if (!$visibleItems) {
                            continue;
                        }
                        $groupActive = false;
                        foreach ($visibleItems as $item) {
                            if ($currentPage && in_array($currentPage, $item['pages'], true)) {
                                $groupActive = true;
                                break;
                            }
                        }
                        ?>
                        <div class="ladder-step <?= $groupActive ? 'active' : '' ?>">
                            <div class="step-number"><?= ($index + 1) ?></div>
                            <div class="step-meta">
                                <div class="step-label"><?= htmlspecialchars($step['label']) ?></div>
                                <div class="step-title"><?= htmlspecialchars($step['title']) ?></div>
                                <p class="step-desc mb-2"><?= htmlspecialchars($step['desc']) ?></p>
                            </div>
                            <div class="step-links">
                                <?php foreach ($visibleItems as $item): ?>
                                    <?php $itemActive = $currentPage && in_array($currentPage, $item['pages'], true); ?>
                                    <a class="ladder-link <?= $itemActive ? 'active' : '' ?>" href="<?= $item['href'] ?>">
                                        <span><?= htmlspecialchars($item['text']) ?></span>
                                        <span class="text-muted small"><?= htmlspecialchars($item['hint']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-lg-8 col-xl-9">
                <div class="admin-workspace">
                    <?php
                    if (isset($data["page"]))
                    {
                        $allowedPages = [
                            'StatsView' => [1,2,4],
                            'ProductTypeView' => [1,2],
                            'ProductView' => [1,2],
                            'NhaCungCapView' => [1,2],
                            'OrderAdminView' => [1,2],
                            'OrderDetailView' => [1,2],
                            'PurchaseOrderCreateView' => [1,2],
                            'PurchaseOrderDetailView' => [1,2],
                            'DiscountView' => [1,4],
                            'DiscountForm' => [1,4],
                            'PostView' => [1,3],
                            'RatingView' => [1,3],
                            'FeedbackView' => [1,3],
                            'UserView' => [1],
                            'UserDetailView' => [1],
                            'HomeSettingsView' => [1,2,4]
                        ];
                        $page = $data["page"];
                        if (isset($allowedPages[$page]) && !in_array($role, $allowedPages[$page], true)) {
                            header('Location: ' . admin_fallback_url_view($role));
                            exit;
                        }
                        require_once "back/" . $page . ".php";
                    }
                    else
                    {
                        echo "<h4>Chọn một tầng để bắt đầu</h4><p class='text-muted mb-0'>Hãy chọn chức năng trong luồng thang bên trái để điều hướng nhanh.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= APP_BASE ?>/public/js/bootstrap.bundle.min.js"></script>
</body>
</html>
