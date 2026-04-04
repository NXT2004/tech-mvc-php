<?php
$footerSettings = $layout['footerSettings'] ?? [];
$footerLogo = !empty($footerSettings['logo_path']) ? (APP_URL . '/public/' . $footerSettings['logo_path']) : null;
$footerYear = date('Y');
?>
    </main>
    <footer class="bg-dark text-light mt-auto pt-5 pb-4">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-5">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php if ($footerLogo): ?>
                            <img src="<?= htmlspecialchars($footerLogo) ?>" alt="Logo" style="height:50px;" class="bg-white p-2 rounded">
                        <?php endif; ?>
                        <div>
                            <div class="fw-bold fs-6">WoodFlow</div>
                            <div class="text-white-50 small">WoodFlow là thương hiệu chuyên cung cấp đồ gỗ mỹ nghệ hiện đại, mang đến những thiết kế tinh tế, bền đẹp và phù hợp với nhiều không gian sống.</div>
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
                        <li class="mb-2"><a class="text-white text-decoration-none" href="#">Bộ sưu tập</a></li>
                        <li class="mb-2"><a class="text-white text-decoration-none" href="#">Giới thiệu</a></li>
                        <li><a class="text-white text-decoration-none" href="#">Liên hệ</a></li>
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
                <span>&copy; <?= $footerYear ?> woodflow.vn. All rights reserved.</span>
            </div>
        </div>
    </footer>
    <script src="<?= APP_BASE ?>/public/js/bootstrap.bundle.min.js"></script>
</body>
</html>
