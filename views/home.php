<?php
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../models/HomeSettingModel.php';
require_once __DIR__ . '/../models/ProductTypeModel.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$siteName = 'WoodFlow';
$siteTagline = 'Đồ gỗ mỹ nghệ hiện đại, tinh tế cho mọi không gian';
$seoTitle = 'WoodFlow | Đồ gỗ mỹ nghệ hiện đại, tinh tế cho không gian sống';
$seoDesc = 'Khám phá nội thất và đồ gỗ mỹ nghệ hiện đại tại WoodFlow. Thiết kế tinh tế, chất liệu cao cấp, nâng tầm không gian sống và làm việc với phong cách sang trọng, bền vững.';

if (!function_exists('current_page_url')) {
    function current_page_url(): string
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/Home/show';

        if (preg_match('#^https?://#i', $requestUri)) {
            return $requestUri;
        }

        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO']
            ?? ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http');

        $host = $_SERVER['HTTP_HOST'] ?? (parse_url(APP_URL, PHP_URL_HOST) ?: '');

        if ($host !== '') {
            return rtrim($scheme . '://' . $host, '/') . $requestUri;
        }

        return rtrim(APP_URL, '/') . '/Home/show';
    }
}

if (!function_exists('public_asset_exists')) {
    function public_asset_exists(?string $path): bool
    {
        $path = trim((string)$path);

        if ($path === '') {
            return false;
        }

        if (preg_match('#^https?://#i', $path)) {
            return true;
        }

        $path = ltrim($path, '/');

        if (stripos($path, 'public/') === 0) {
            $path = substr($path, 7);
        }

        return is_file(dirname(__DIR__) . '/public/' . $path);
    }
}

if (!function_exists('public_asset_url')) {
    function public_asset_url(?string $path = null, bool $absolute = false, string $default = 'img/WL.png'): string
    {
        $base = rtrim($absolute ? APP_URL : APP_BASE, '/');
        $path = trim((string)$path);

        if ($path !== '' && preg_match('#^https?://#i', $path)) {
            return $path;
        }

        if ($path === '' || !public_asset_exists($path)) {
            $path = $default;
        }

        $path = ltrim($path, '/');

        if (stripos($path, 'public/') === 0) {
            return $base . '/' . $path;
        }

        return $base . '/public/' . $path;
    }
}

$currentUrl = current_page_url();

$cartCount = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $q) {
        $cartCount += (int)$q;
    }
}

$user = $_SESSION['user'] ?? null;

/*
|------------------------------------------------------------
| Giữ nguyên 2 dòng khởi tạo model để tránh ảnh hưởng file khác
| Chỉ bổ sung kiểm tra kiểu dữ liệu sau khi gọi hàm
|------------------------------------------------------------
*/
$homeSettingModel = new HomeSettingModel();
$homeSettings = $homeSettingModel->getSettings();
$homeSettings = is_array($homeSettings) ? $homeSettings : [];

$typeModel = new ProductTypeModel();
$navTypes = $typeModel->getAllTypes();
$navTypes = is_array($navTypes) ? $navTypes : [];

usort($navTypes, function ($a, $b) {
    return strcasecmp($a['tenLoaiSP'] ?? '', $b['tenLoaiSP'] ?? '');
});

$typeColumns = !empty($navTypes) ? array_chunk($navTypes, 10) : [];
$searchBaseUrl = rtrim(APP_URL, '/') . '/?url=Search/index';
$showHero = isset($showHero) ? (bool)$showHero : false;

/*
|------------------------------------------------------------
| Logo mặc định khi DB chưa có dữ liệu
| Hỗ trợ cả các kiểu lưu path như:
| - uploads/logo.png
| - /uploads/logo.png
| - public/uploads/logo.png
| - full URL
|------------------------------------------------------------
*/
$siteLogo = public_asset_url($homeSettings['logo_path'] ?? null, false, 'img/WL.png');
$siteLogoAbsolute = public_asset_url($homeSettings['logo_path'] ?? null, true, 'img/WL.png');

/*
|------------------------------------------------------------
| Ảnh hero mặc định cho WoodFlow
| Nếu chưa có file WL.jpg thì fallback về WL.png
|------------------------------------------------------------
*/
$heroImage = public_asset_url('img/WL.jpg', false, 'img/WL.png');
$heroImageAbsolute = public_asset_url('img/WL.jpg', true, 'img/WL.png');

$organizationSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $siteName,
    'url' => rtrim(APP_URL, '/'),
    'logo' => $siteLogoAbsolute,
    'description' => $seoDesc,
    'email' => 'contact@woodflow.vn',
    'telephone' => '+84 988 888 888',
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'contactType' => 'customer support',
        'telephone' => '+84 988 888 888',
        'areaServed' => 'VN',
        'availableLanguage' => ['Vietnamese']
    ]
];

if (!function_exists('render_footer')) {
    function render_footer($settings = [])
    {
        static $rendered = false;
        if ($rendered) {
            return;
        }

        $rendered = true;
        $year = date('Y');
        $logoPath = public_asset_url($settings['logo_path'] ?? null, false, 'img/WL.png');
        ?>
        </main>

        <footer class="bg-dark text-light mt-auto pt-5 pb-4">
            <div class="container">
                <div class="row g-4">
                    <div class="col-md-5">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="<?= htmlspecialchars($logoPath) ?>" alt="WoodFlow Logo" style="height:50px;" class="bg-white p-2 rounded">
                            <div>
                                <div class="fw-bold fs-6">WoodFlow</div>
                                <div class="text-white-50 small">
                                    WoodFlow là thương hiệu chuyên cung cấp đồ gỗ mỹ nghệ hiện đại, mang đến những thiết kế tinh tế, bền đẹp và phù hợp với nhiều không gian sống.
                                </div>
                            </div>
                        </div>

                        <ul class="list-unstyled small text-white-50 mb-0">
                            <li><strong>&#272;&#7883;a ch&#7881;:</strong> Hà Nội, Việt Nam</li>
                            <li><strong>Email:</strong> contact@woodflow.vn</li>
                            <li><strong>Hotline:</strong> 0988 888 888</li>
                        </ul>
                    </div>

                    <div class="col-md-3">
                        <div class="fw-semibold mb-3">Liên kết nhanh</div>
                        <ul class="list-unstyled text-white-50 small mb-0">
                            <li class="mb-2"><a class="text-white text-decoration-none" href="<?= APP_URL ?>/Post/listPosts">Bộ sưu tập</a></li>
                            <li class="mb-2"><a class="text-white text-decoration-none" href="<?= APP_URL ?>/Info/show">Giới thiệu</a></li>
                            <li><a class="text-white text-decoration-none" href="<?= APP_URL ?>/Feedback/show">Liên hệ</a></li>
                        </ul>
                    </div>

                    <div class="col-md-4">
                        <div class="fw-semibold mb-3">Phương thức thanh toán</div>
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
                    <span>&copy; <?= $year ?> woodflow.vn. All rights reserved.</span>
                </div>
            </div>
        </footer>

        <script src="<?= APP_BASE ?>/public/js/bootstrap.bundle.min.js"></script>

        <script>
        (function(){if(!window.chatbase||window.chatbase("getState")!=="initialized"){window.chatbase=(...arguments)=>{if(!window.chatbase.q){window.chatbase.q=[]}window.chatbase.q.push(arguments)};window.chatbase=new Proxy(window.chatbase,{get(target,prop){if(prop==="q"){return target.q}return(...args)=>target(prop,...args)}})}const onLoad=function(){const script=document.createElement("script");script.src="https://www.chatbase.co/embed.min.js";script.id="PnOlq4jklE5nxvO9S_7ZU";script.domain="www.chatbase.co";document.body.appendChild(script)};if(document.readyState==="complete"){onLoad()}else{window.addEventListener("load",onLoad)}})();
        </script>
        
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
    <meta property="og:image" content="<?= htmlspecialchars($heroImageAbsolute) ?>">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seoTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($seoDesc) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($heroImageAbsolute) ?>">

    <link rel="stylesheet" href="<?= APP_BASE ?>/public/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= APP_BASE ?>/public/css/theme-f5.css">

    <style>
        .navbar-brand-logo { height: 42px; width: auto; object-fit: contain; }
        .mega-dropdown { min-width: 420px; }
        @media (min-width: 768px) { .mega-dropdown { min-width: 520px; } }

        .mega-col a {
            display: block;
            padding: 4px 0;
            color: var(--f5-text);
            text-decoration: none;
        }

        .mega-col a:hover {
            text-decoration: underline;
            color: var(--f5-green-dark);
        }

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
            
            /* --- THÊM ĐOẠN NÀY ĐỂ SỬA LỖI GIỎ HÀNG --- */
            .btn-cart-container {
                position: relative !important;
                display: inline-flex !important;
            }
            .badge-cart-fixed {
                position: absolute !important;
                top: 0 !important;
                right: 0 !important;
                transform: translate(50%, -50%) !important;
                z-index: 10 !important;
            }
    </style>

    <script type="application/ld+json"><?= json_encode($organizationSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?></script>
</head>

<body class="d-flex flex-column min-vh-100">
    <header class="top-header">
        <div class="container-fluid py-2">
            <div class="d-flex flex-column flex-md-row align-items-center gap-2">
                <div class="flex-md-grow-1 text-md-start text-center">
                    <span class="fw-semibold me-1">Hotline:</span>
                    <a class="text-decoration-none" href="tel:0988888888">0988 888 888</a>
                </div>

                <div class="flex-md-grow-1 text-center small slogan px-2">
                    <?= htmlspecialchars($siteName) ?> - <?= htmlspecialchars($siteTagline) ?>
                </div>

                <div class="flex-md-grow-1 text-md-end text-center">
                    <span class="fw-semibold me-1">Email:</span>
                    <a class="text-decoration-none" href="mailto:contact@woodflow.vn">contact@woodflow.vn</a>
                </div>
            </div>
        </div>
    </header>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>/Home/show">
                <img src="<?= htmlspecialchars($siteLogo) ?>" alt="WoodFlow Logo" class="navbar-brand-logo bg-white p-1 rounded">
                <span><?= htmlspecialchars($siteName) ?></span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= APP_URL ?>/Home/show">Trang chủ</a>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Sản phẩm
                        </a>

                        <div class="dropdown-menu p-3 mega-dropdown">
                            <div class="mb-2">
                                <a class="fw-semibold text-decoration-none" href="<?= htmlspecialchars($searchBaseUrl) ?>">Danh sách sản phẩm</a>
                            </div>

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

                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/Post/listPosts">Bộ sưu tập</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/Info/show">Giới thiệu</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= APP_URL ?>/Feedback/show">Liên hệ</a></li>
                </ul>

                <form id="navbarSearch" class="d-flex me-3" role="search" action="<?= APP_URL ?>/" method="get">
                    <input type="hidden" name="url" value="Search/index">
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

                <a href="<?= APP_URL ?>/Cart/show" class="btn btn-outline-light btn-cart-container">
                    Giỏ hàng
                    <span class="badge bg-danger badge-cart-fixed" style="font-size:0.75rem;">
                        <?= $cartCount ?>
                    </span>
                </a>
            </div>
        </div>
    </nav>

    <main class="flex-fill">
        <?php if ($showHero): ?>
            <div class="container hero-banner">
                <div class="f5-hero hero-layout">
                    <div class="hero-copy">
                        <div class="section-title">Gỗ cao cấp - Thiết kế hiện đại - Hoàn thiện tỉ mỉ</div>
                        <h1 class="mt-3">WoodFlow - Tinh hoa đồ gỗ mỹ nghệ hiện đại</h1>
                        <p class="text-muted lead mb-4">
                            Khám phá bộ sưu tập đồ gỗ mỹ nghệ hiện đại với thiết kế sang trọng, đường nét tinh tế và chất liệu bền đẹp, giúp nâng tầm không gian sống của bạn.
                        </p>
                        <div class="d-flex gap-3 flex-wrap hero-actions">
                            <a class="btn btn-orange btn-lg" href="<?= htmlspecialchars($searchBaseUrl) ?>">Khám phá ngay</a>
                            <a class="btn btn-f5 btn-lg" href="<?= APP_URL ?>/Post/listPosts">Xem bộ sưu tập</a>
                        </div>
                    </div>

                    <div class="hero-visual text-center mt-4 mt-lg-0">
                        <img
                            src="<?= htmlspecialchars($heroImage) ?>"
                            alt="WoodFlow - Bộ sưu tập đồ gỗ mỹ nghệ hiện đại"
                            style="filter: drop-shadow(0 20px 30px rgba(80, 50, 20, 0.18)); border-radius: 18px;"
                        >
                    </div>
                </div>
            </div>
        <?php endif; ?>