<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../models/HomeSettingModel.php';
require_once __DIR__ . '/../models/ProductTypeModel.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$currentUrl = APP_URL . ($_SERVER['REQUEST_URI'] ?? '/Home/show');
$seoTitle = 'VFresh Fruits | Trái cây sạch, giao nhanh, giá tốt';
$seoDesc = 'Mua trái cây sạch, tươi mới mỗi ngày tại VFresh Fruits. Giao nhanh, giá tốt, nhiều khuyến mãi và công thức chế biến hấp dẫn.';

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $q) {
        $cartCount += (int)$q;
    }
}
$user = isset($_SESSION['user']) ? $_SESSION['user'] : null;

$homeSettingModel = new HomeSettingModel();
$homeSettings = $homeSettingModel->getSettings();
$siteLogo = !empty($homeSettings['logo_path']) ? (APP_URL . '/public/' . $homeSettings['logo_path']) : null;

$typeModel = new ProductTypeModel();
$navTypes = $typeModel->getAllTypes();
usort($navTypes, function ($a, $b) {
    return strcasecmp($a['tenLoaiSP'] ?? '', $b['tenLoaiSP'] ?? '');
});
$typeColumns = array_chunk($navTypes, 10);
$searchBaseUrl = APP_URL . '/?url=Search/index';
$showHero = isset($showHero) ? (bool)$showHero : false;

if (!function_exists('render_footer')) {
    function render_footer($settings = [])
    {
        static $rendered = false;
        if ($rendered) return;
        $rendered = true;
        $year = date('Y');
        $logoPath = !empty($settings['logo_path']) ? (APP_URL . '/public/' . $settings['logo_path']) : null;
        ?>
        </main>
        <footer class="bg-dark text-light mt-auto pt-5 pb-4">
            <div class="container">
                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <?php if ($logoPath): ?>
                                <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo" style="height:50px;" class="bg-white p-2 rounded">
                            <?php endif; ?>
                            <div>
                                <div class="fw-bold fs-6">VFresh Fruits Shop</div>
                                <div class="text-white-50 small">VFresh Fruits Shop l&agrave; th&#432;&#417;ng hi&#7879;u nh&#7853;p kh&#7849;u tr&aacute;i c&acirc;y uy t&iacute;n h&agrave;ng &#273;&#7847;u Vi&#7879;t Nam v&#7899;i h&#417;n 5 n&#259;m tr&ecirc;n th&#7883; tr&#432;&#7901;ng.</div>
                            </div>
                        </div>
                        <ul class="list-unstyled small text-white-50 mb-0">
                            <li><strong>&#272;&#7883;a ch&#7881;:</strong> H&#224; N&#7897;i, Vi&#7879;t Nam</li>
                            <li><strong>Email:</strong> info@mail.com</li>
                            <li><strong>Hotline:</strong> 0123 456 789</li>
                        </ul>
                    </div>
                    <div class="col-md-3">
                        <div class="fw-semibold mb-3">Li&ecirc;n k&#7871;t nhanh</div>
                        <ul class="list-unstyled text-white-50 small mb-0">
                            <li class="mb-2"><a class="text-white text-decoration-none" href="#">B&#224;i vi&#7871;t</a></li>
                            <li class="mb-2"><a class="text-white text-decoration-none" href="#">Th&#244;ng tin</a></li>
                            <li><a class="text-white text-decoration-none" href="#">Ph&#7843;n h&#7891;i</a></li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-semibold mb-3">Ph&#432;&#417;ng th&#7913;c thanh to&#225;n</div>
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge bg-light text-dark border">Visa</span>
                            <span class="badge bg-light text-dark border">MasterCard</span>
                            <span class="badge bg-light text-dark border">COD</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-light text-dark border">VNPay</span>
                        </div>
                    </div>
                </div>
                <div class="border-top border-secondary mt-4 pt-3 d-flex justify-content-center text-center small text-white-50 flex-wrap gap-2">
                    <span>&copy; <?= $year ?> vfreshfruitsshop.vn. All rights reserved.</span>
                </div>
            </div>
        </footer>
        <script src="<?= APP_BASE ?>/public/js/bootstrap.bundle.min.js"></script>
        </body>
        </html>
        <?php
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($seoTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($seoDesc) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="canonical" href="<?= htmlspecialchars($currentUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($seoTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($seoDesc) ?>">
    <meta property="og:url" content="<?= htmlspecialchars($currentUrl) ?>">
    <?php if (!empty($siteLogo)): ?>
        <meta property="og:image" content="<?= htmlspecialchars($siteLogo) ?>">
    <?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seoTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($seoDesc) ?>">
    <link rel="stylesheet" href="<?= APP_BASE ?>/public/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= APP_BASE ?>/public/css/theme-f5.css">
    <style>
        .navbar-brand-logo { height: 42px; object-fit: contain; }
        .mega-dropdown { min-width: 420px; }
        @media (min-width: 768px) { .mega-dropdown { min-width: 520px; } }
        .mega-col a { display: block; padding: 4px 0; color: var(--f5-text); text-decoration: none; }
        .mega-col a:hover { text-decoration: underline; color: var(--f5-green-dark); }
        .hero-banner {
            margin: 22px 0 36px;
            width: 100%;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
            padding: clamp(18px, 3vw, 36px) 0;
            display: flex;
            justify-content: center;
            overflow-x: hidden;
        }
        .hero-banner .f5-hero {
            max-width: 1280px;
            width: min(96vw, 1320px);
            margin: 0 auto;
            padding: clamp(36px, 5.5vw, 72px);
        }
        .top-header {
            background: linear-gradient(90deg, #e8f7ef 0%, #f4fff8 100%);
            color: #0f5132;
            border-bottom: 1px solid #d6f0e3;
            font-size: 0.95rem;
        }
        .top-header a {
            color: #0f5132;
            font-weight: 600;
        }
        .top-header .slogan {
            color: #0a3622;
            font-weight: 600;
            letter-spacing: 0.1px;
        }
        @media (max-width: 767.98px) {
            .top-header .slogan { font-size: 0.85rem; }
        }
    </style>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "VFresh Fruits",
        "url": "<?= htmlspecialchars(APP_URL) ?>",
        "logo": "<?= htmlspecialchars($siteLogo ?: (APP_URL . '/public/img/hoaqua.jpg')) ?>",
        "description": "Trái cây sạch, tươi mới, giao nhanh mỗi ngày."
        "contactPoint": {
            "@type": "ContactPoint",
            "contactType": "customer support",
            "areaServed": "VN",
            "availableLanguage": "Vietnamese"
        }
    }
    </script>
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Top Header -->
    <header class="top-header">
        <div class="container-fluid py-2">
            <div class="d-flex flex-column flex-md-row align-items-center gap-2">
                <div class="flex-md-grow-1 text-md-start text-center">
                    <span class="fw-semibold me-1">Hotline:</span>
                    <a class="text-decoration-none" href="tel:0123456789">0123456789</a>
                </div>
                <div class="flex-md-grow-1 text-center small slogan px-2">
                    Hoa qu&#7843; t&#432;&#417;i ngon m&#7895;i ng&#224;y &ndash; Giao nhanh t&#7853;n c&#7917;a nh&#7853;n li&#7873;n tay
                </div>
                <div class="flex-md-grow-1 text-md-end text-center">
                    <span class="fw-semibold me-1">Email:</span>
                    <a class="text-decoration-none" href="mailto:info@mail.com">info@mail.com</a>
                </div>
            </div>
        </div>
    </header>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>/Home/show">
                <?php if ($siteLogo): ?>
                    <img src="<?= htmlspecialchars($siteLogo) ?>" alt="Logo" class="navbar-brand-logo bg-white p-1 rounded">
                <?php endif; ?>
                <span>Trang chủ</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Sản phẩm
                        </a>
                        <div class="dropdown-menu p-3 mega-dropdown">
                             <div class="mb-2"><a class="fw-semibold text-decoration-none" href="<?= htmlspecialchars($searchBaseUrl) ?>">Danh sách sản phẩm</a></div>
                            <div class="dropdown-divider"></div>
                            <?php if (!empty($typeColumns)): ?>
                                <div class="row g-3">
                                    <?php foreach ($typeColumns as $col): ?>
                                        <div class="col-6 col-md-4 mega-col">
                                            <?php foreach ($col as $type): ?>
                                                <a href="<?= htmlspecialchars($searchBaseUrl . '&type=' . urlencode($type['id'])) ?>">
                                                    <?= htmlspecialchars($type['tenLoaiSP']) ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                 <div class="text-muted small">Chưa có loại sản phẩm.</div>
                            <?php endif; ?>
                        </div>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/Post/listPosts">Bài viết</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/Info/show">Thông tin</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/Feedback/show">Phản hồi</a></li>
                </ul>
                <form id="navbarSearch" class="d-flex me-3" role="search" action="<?= APP_URL ?>/" method="get">
                    <input type="hidden" name="url" value="Search/index" />
                    <input class="form-control me-2" type="search" name="q" placeholder="Tìm sản phẩm..." aria-label="Search">
                    <button class="btn btn-outline-light" type="submit">Tìm</button>
                </form>

                <?php if ($user): ?>
                    <div class="d-flex align-items-center me-3">
                        <div class="dropdown">
                            <button class="btn btn-outline-light dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                <?= htmlspecialchars($user['username']) ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/Wishlist/show">Yêu thích</a></li>
                                <li><a class="dropdown-item" href="<?= APP_URL ?>/Order/history">Đơn hàng</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/Auth/logout">Đăng xuất</a></li>
                            </ul>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center me-3">
                        <a class="btn btn-outline-light me-2" href="<?= APP_URL ?>/Auth/login">Đăng nhập</a>
                        <a class="btn btn-sm btn-light" href="<?= APP_URL ?>/Auth/register">Đăng ký</a>
                    </div>
                <?php endif; ?>

                <a href="<?= APP_URL ?>/Cart/show" class="btn btn-outline-light position-relative">
                    Giỏ hàng
                    <span class="badge bg-danger position-absolute top-0 start-100 translate-middle" style="font-size:0.75rem;"><?= $cartCount ?></span>
                </a>
            </div>
        </div>
    </nav>
    <main class="flex-fill">
        <?php if ($showHero): ?>
        <div class="container hero-banner">
            <div class="f5-hero hero-layout">
                <div class="hero-copy">
                    <div class="section-title">Tươi ngon - Sạch sẽ - Nguồn gốc rõ ràng</div>
                    <h1 class="mt-3">VFresh Fruit - Trái cây sạch mỗi ngày</h1>
                    <p class="text-muted lead mb-4">Giỏ trái cây tuyển chọn, giao nhanh trong ngày, nhiều ưu đãi lớn cùng Best Friday.</p>
                    <div class="d-flex gap-3 flex-wrap hero-actions">
                        <a class="btn btn-orange btn-lg" href="<?= htmlspecialchars($searchBaseUrl) ?>">Mua ngay</a>
                        <a class="btn btn-f5 btn-lg" href="<?= APP_URL ?>/Post/listPosts">Khám phá công thức</a>
                    </div>
                </div>
                <div class="hero-visual text-center mt-4 mt-lg-0">
                    <img src="<?= APP_URL ?>/public/img/tao.jpg" alt="VFresh Fruits" style="filter: drop-shadow(0 20px 30px rgba(12,98,56,0.18)); border-radius: 18px;">
                </div>
            </div>
        </div>
        <?php endif; ?>

