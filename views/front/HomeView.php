<?php
require_once __DIR__ . '/../../app/Markdown.php';
$modules = $data['modules'] ?? [];
$viewMoreProductsUrl = $data['viewMoreProductsUrl'] ?? (APP_URL . '/?url=Search/index&hide_filters=1');
$settings = $data['settings'] ?? [];

$renderProductCard = function($product) {
    $price = number_format($product['price'], 0, ',', '.');
    $priceBefore = number_format($product['priceBeforeSale'], 0, ',', '.');
    $sale = isset($product['sale']) ? (int)$product['sale'] : 0;
    ?>
    <div class="card h-100 shadow-sm product-card">
        <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($product['id']) ?>">
            <img src="<?= APP_URL ?>/<?= htmlspecialchars($product['image']) ?>"
                 class="card-img-top"
                 alt="<?= htmlspecialchars($product['name']) ?>">
        </a>
        <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start">
                <h5 class="card-title mb-1 flex-grow-1">
                    <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($product['id']) ?>" class="text-decoration-none text-dark">
                        <?= htmlspecialchars($product['name']) ?>
                    </a>
                </h5>
                <?php if ($sale > 0): ?>
                    <span class="badge badge-sale">-<?= $sale ?>%</span>
                <?php endif; ?>
            </div>
            <div class="mb-2">
                <span class="fw-bold text-danger"><?= $price ?>đ</span>
                <span class="text-muted text-decoration-line-through ms-2"><?= $priceBefore ?>đ</span>
            </div>
            <div class="mt-auto d-flex gap-2">
                <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($product['id']) ?>" class="btn btn-sm btn-primary w-50">Xem</a>
                <a href="<?= APP_URL ?>/Cart/add/<?= htmlspecialchars($product['id']) ?>" class="btn btn-sm btn-outline-success w-50">Thêm</a>
            </div>
        </div>
    </div>
    <?php
};

$renderPostCard = function($post) {
    $title = htmlspecialchars($post['tieuDe'] ?? '');
    $contentHtml = markdown_to_html($post['noiDung'] ?? '');
    $content = htmlspecialchars(mb_substr(strip_tags($contentHtml), 0, 110));
    $img = !empty($post['hinhAnh']) ? APP_URL . '/public/' . $post['hinhAnh'] : null;
    ?>
    <div class="card h-100 shadow-sm">
        <?php if ($img): ?>
            <img src="<?= $img ?>" class="card-img-top" alt="<?= $title ?>" style="height:180px;object-fit:cover;">
        <?php endif; ?>
        <div class="card-body d-flex flex-column">
            <h5 class="card-title"><?= $title ?></h5>
            <p class="card-text text-muted small flex-grow-1">
                <?= $content ?>...
            </p>
            <a href="<?= APP_URL ?>/Post/detail/<?= htmlspecialchars($post['id']) ?>" class="btn btn-sm btn-outline-primary mt-auto">Đọc tiếp</a>
        </div>
    </div>
    <?php
};
?>

<style>
.home-hero {
    background-size: cover;
    background-position: center;
    min-height: 320px;
    color: #fff;
    border-radius: 24px;
    overflow: hidden;
    position: relative;
}
.home-hero .overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(120deg, rgba(0,0,0,0.6), rgba(0,0,0,0.2));
}
.home-hero .hero-content {
    position: relative;
    z-index: 2;
}
.product-card img { height: 190px; object-fit: cover; }
.scroll-row {
    display: flex;
    gap: 1rem;
    overflow-x: auto;
    padding-bottom: 0.5rem;
}
.scroll-row::-webkit-scrollbar { height: 8px; }
.scroll-row::-webkit-scrollbar-thumb { background: #ced4da; border-radius: 999px; }
.spotlight-card img { height: 100%; object-fit: cover; border-radius: 16px; }
.module-block { background: #fff; border: 1px solid #e9ecef; border-radius: 18px; padding: 18px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
.module-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
.module-header .title { margin: 0; }
.module-label { font-size: 13px; text-transform: uppercase; letter-spacing: .4px; color: #6c757d; }
.module-hero { border-radius: 20px; overflow: hidden; position: relative; min-height: 260px; background-size: cover; background-position: center; }
.module-hero.mode-contain { background-size: contain; background-repeat: no-repeat; background-color: #f8f9fa; }
.module-hero.mode-sketch { border: 2px dashed #ced4da; box-shadow: inset 0 0 0 1px rgba(0,0,0,0.03); }
.module-hero .content { position: absolute; bottom: 0; left: 0; right: 0; padding: 20px; background: linear-gradient(180deg, rgba(0,0,0,0) 0%, rgba(0,0,0,0.6) 100%); color: #fff; }
.module-hero .content h2 { margin: 0 0 8px 0; }
.module-hero img { width: 100%; height: 100%; object-fit: contain; display: block; }
</style>

<div class="container py-4">
    <?php if (empty($modules)): ?>
        <div class="alert alert-info">Chưa có module trang chủ. Thêm module trong trang Quản lý Trang chủ (Admin).</div>
    <?php else: ?>
        <?php foreach ($modules as $module): ?>
            <?php $type = $module['type'] ?? 'image'; ?>
            <?php if ($type === 'image'):
                $imgPath = $module['config']['image_path'] ?? 'img/default.png';
                $imgUrl = APP_URL . '/public/' . $imgPath;
                $mode = $module['config']['mode'] ?? 'fill';
                $caption = $module['config']['text'] ?? '';
                ?>
                <section class="mb-5">
                    <div class="module-block p-0">
                        <div class="module-hero mode-<?= htmlspecialchars($mode) ?>" style="background-image: url('<?= htmlspecialchars($imgUrl) ?>');">
                            <?php if ($mode === 'contain'): ?>
                                <img src="<?= htmlspecialchars($imgUrl) ?>" alt="<?= htmlspecialchars($module['title']) ?>">
                            <?php endif; ?>
                            <div class="content">
                                <?php if (!empty($module['title'])): ?>
                                    <h2 class="h3"><?= htmlspecialchars($module['title']) ?></h2>
                                <?php endif; ?>
                                <?php if (!empty($caption)): ?>
                                    <p class="mb-0"><?= htmlspecialchars($caption) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
                <?php elseif ($type === 'product_list'):
                    $products = $module['products'] ?? [];
                    $mode = $module['config']['mode'] ?? 'grid';
                ?>
                <section class="mb-5 module-block">
                    <div class="module-header mb-3">
                        <div>
                            <!-- Title -->
                            <h3 class="h4 title mb-1 fw-bold">Sản phẩm nổi bật</h3>
                        </div>

                        <!-- Button -->
                        <a href="<?= htmlspecialchars($viewMoreProductsUrl) ?>" class="btn btn-outline-primary btn-sm">
                            Xem thêm sản phẩm
                        </a>
                    </div>

                    <?php if (empty($products)): ?>
                        <!-- Empty message -->
                        <div class="alert alert-light border">
                            Chưa có sản phẩm. Hãy khám phá thêm các sản phẩm đồ gỗ mỹ nghệ hiện đại và bền đẹp
                        </div>
                    <?php else: ?>
                        <?php if ($mode === 'carousel'): ?>
                            <div class="scroll-row">
                                <?php foreach ($products as $product): ?>
                                    <div style="min-width:260px; max-width:260px;">
                                        <?php $renderProductCard($product); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($mode === 'spotlight'): ?>
                            <div class="row g-3">
                                <?php $first = $products[0]; ?>
                                <div class="col-12 col-lg-6">
                                    <div class="position-relative h-100">
                                        <img src="<?= APP_URL ?>/<?= htmlspecialchars($first['image']) ?>" alt="<?= htmlspecialchars($first['name']) ?>" class="w-100 h-100 spotlight-card">
                                        <div class="position-absolute bottom-0 start-0 end-0 p-3 p-lg-4 text-white" style="background: linear-gradient(180deg, rgba(0,0,0,0) 0%, rgba(0,0,0,0.65) 100%); border-radius: 16px;">
                                            <h3 class="h4 mb-2"><?= htmlspecialchars($first['name']) ?></h3>
                                            <div class="d-flex align-items-center gap-2 mb-3">
                                                <span class="fw-bold fs-5"><?= number_format($first['price'], 0, ',', '.') ?>đ</span>
                                                <span class="text-decoration-line-through text-light small"><?= number_format($first['priceBeforeSale'], 0, ',', '.') ?>đ</span>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <a href="<?= APP_URL ?>/Home/detail/<?= htmlspecialchars($first['id']) ?>" class="btn btn-light btn-sm text-dark">Xem chi tiết</a>
                                                <a href="<?= APP_URL ?>/Cart/add/<?= htmlspecialchars($first['id']) ?>" class="btn btn-outline-light btn-sm">Thêm giỏ hàng</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <div class="row g-3">
                                        <?php foreach (array_slice($products, 1) as $product): ?>
                                            <div class="col-12 col-md-6">
                                                <?php $renderProductCard($product); ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($products as $product): ?>
                                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                        <?php $renderProductCard($product); ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>
                <?php elseif ($type === 'post_list'):
                    $postsList = $module['posts'] ?? [];
                ?>
                <section class="mb-5 module-block">
                    <div class="module-header mb-3">
                        <div>
                            <!-- Title -->
                            <h3 class="h4 title mb-1 fw-bold">Tạp chí đồ gỗ</h3>
                            <!-- Subtitle -->
                            <div class="text-muted small">
                                Xu hướng thiết kế & cảm hứng nội thất
                            </div>
                        </div>

                        <!-- Button -->
                        <a href="<?= APP_URL ?>/Post/listPosts" class="btn btn-outline-secondary btn-sm">
                            Xem tất cả bộ sưu tập
                        </a>
                    </div>

                    <?php if (empty($postsList)): ?>
                        <div class="alert alert-light border">
                            Chưa có bộ sưu tập nào được đăng.
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($postsList as $post): ?>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <?php $renderPostCard($post); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php render_footer($settings); ?>
