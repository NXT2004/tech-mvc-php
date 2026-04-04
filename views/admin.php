<?php
$layout = $data['layout'] ?? [];
$page = $data['page'] ?? '';
$pageFile = $data['pageFile'] ?? null;
$pageData = $data['pageData'] ?? [];
$admin = $layout['admin'] ?? null;
$roleLabel = $layout['roleLabel'] ?? 'Thành viên';
$logicSteps = $layout['logicSteps'] ?? [];
$currentPage = $layout['currentPage'] ?? $page;

require __DIR__ . '/back/components/pagination.php';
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
                        $visibleItems = array_filter($step['items'], static function ($item) {
                            return !empty($item['can']);
                        });
                        if (empty($visibleItems)) {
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
                    $data = is_array($pageData) ? $pageData : [];
                    if (is_string($pageFile) && is_file($pageFile)) {
                        require $pageFile;
                    } else {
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
