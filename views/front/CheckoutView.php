<?php
require_once __DIR__ . '/../../app/config.php';
$items = isset($data['items']) ? $data['items'] : [];
$total = isset($data['total']) ? $data['total'] : 0;
$error = isset($data['error']) ? $data['error'] : '';
$discountInfo = isset($data['discountInfo']) ? $data['discountInfo'] : null;
?>
<div class="container py-4">
    <h2>Thanh toán</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div class="alert alert-info">Giỏ hàng trống. Vui lòng thêm sản phẩm trước khi thanh toán.</div>
        <a href="<?= APP_URL ?>/Home/show" class="btn btn-primary">Tiếp tục mua sắm</a>
    <?php else: ?>
        <div class="row">
            <div class="col-md-6">
                <form id="checkoutForm" method="post" action="<?= APP_URL ?>/Order/checkout">
                    <div class="mb-3">
                        <label class="form-label" for="receiver">Người nhận</label>
                        <input id="receiver" type="text" name="receiver" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="phone">Điện thoại</label>
                        <input id="phone" type="text" name="phone" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="address">Địa chỉ</label>
                        <textarea id="address" name="address" class="form-control" rows="3" required></textarea>
                    </div>

                    <!-- Discount code -->
                    <div class="mb-3">
                        <label class="form-label" for="discount_code">Mã khuyến mãi</label>
                        <div class="input-group">
                            <input id="discount_code" type="text" name="discount_code" class="form-control" placeholder="Nhập mã khuyến mãi nếu có" value="<?= htmlspecialchars($discountInfo['code'] ?? '') ?>">
                            <button class="btn btn-outline-secondary" id="applyDiscountBtn" type="button">Áp dụng</button>
                        </div>
                        <div id="discountMessage" class="small mt-1 <?= !empty($discountInfo['amount']) ? 'text-success' : 'text-danger' ?>">
                            <?= htmlspecialchars($discountInfo['message'] ?? '') ?>
                        </div>
                        <div id="discountApplied" class="small text-success mt-1" style="display: <?= !empty($discountInfo['amount']) ? 'block' : 'none' ?>;">Áp dụng: -<span id="discountAmountDisplay"><?= number_format($discountInfo['amount'] ?? 0, 0, ',', '.') ?></span>₫</div>
                    </div>

                    <!-- Payment method -->
                    <div class="mb-3">
                        <label class="form-label">Phương thức thanh toán</label>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="pm_cod" value="cod" checked>
                            <label class="form-check-label" for="pm_cod">Tiền mặt (COD)</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="pm_vnpay" value="vnpay">
                            <label class="form-check-label" for="pm_vnpay">VNPAY</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success">Xác nhận</button>
                    <a href="<?= APP_URL ?>/Cart/show" class="btn btn-secondary">Quay lại giỏ hàng</a>
                </form>
            </div>

            <div class="col-md-6">
                <h5>Đơn hàng</h5>
                <ul class="list-group mb-3">
                    <?php foreach ($items as $it): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <?= htmlspecialchars($it['product']['tenSP']) ?>
                                <div class="small text-muted">Số lượng: <?= htmlspecialchars($it['qty']) ?></div>
                            </div>
                            <span><?= number_format($it['subtotal'],0,',','.') ?>₫</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="text-end">
                    <?php $discountAmount = isset($discountInfo['amount']) ? $discountInfo['amount'] : 0; ?>
                    <div>Giá gốc: <strong id="originalTotal"><?= number_format($total,0,',','.') ?>₫</strong></div>
                    <div id="discountRow" style="display: <?= $discountAmount > 0 ? 'block' : 'none' ?>;">Khuyến mãi: <strong>-<span id="discountAmountInline"><?= number_format($discountAmount,0,',','.') ?></span>₫</strong></div>
                    <div class="mt-2">Tổng thanh toán: <strong id="finalTotal"><?= number_format(max(0, $total - $discountAmount),0,',','.') ?>₫</strong></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="<?= APP_BASE ?>/vnpay_php/assets/jquery-1.11.3.min.js"></script>
<script>
(function(){
    const applyBtn = document.getElementById('applyDiscountBtn');
    const codeInput = document.getElementById('discount_code');
    const msg = document.getElementById('discountMessage');
    const appliedDiv = document.getElementById('discountApplied');
    const discountAmountDisplay = document.getElementById('discountAmountDisplay');
    const discountRow = document.getElementById('discountRow');
    const discountInline = document.getElementById('discountAmountInline');
    const finalTotalEl = document.getElementById('finalTotal');
    const originalTotalEl = document.getElementById('originalTotal');

    function parseMoney(str) {
        // parse formatted number like 1.234.567₫ -> 1234567
        // remove all non-digit and non-minus characters (strip thousands separators and currency symbols)
        const cleaned = String(str).replace(/[^0-9\-]/g, '');
        // parse as integer
        const n = parseInt(cleaned, 10);
        return Number.isNaN(n) ? 0 : n;
    }

    function formatMoney(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    applyBtn.addEventListener('click', function(){
        const code = codeInput.value.trim();
        const original = parseMoney(originalTotalEl.textContent);
        if (!code) {
            msg.textContent = 'Vui lòng nhập mã khuyến mãi.';
            msg.className = 'small text-danger mt-1';
            return;
        }
        // AJAX POST to Discount/validateAjax
        $.post('<?= APP_BASE ?>/Discount/validateAjax', { code: code, total: original })
            .done(function(resp){
                if (resp.ok) {
                    msg.textContent = resp.message || 'Áp dụng mã thành công.';
                    msg.className = 'small text-success mt-1';
                    appliedDiv.style.display = 'block';
                    discountAmountDisplay.textContent = formatMoney(Math.round(resp.amount));
                    discountRow.style.display = 'block';
                    discountInline.textContent = formatMoney(Math.round(resp.amount));
                    const final = Math.max(0, original - Math.round(resp.amount));
                    finalTotalEl.textContent = formatMoney(final) + '₫';
                } else {
                    msg.textContent = resp.message || 'Mã không hợp lệ.';
                    msg.className = 'small text-danger mt-1';
                    appliedDiv.style.display = 'none';
                    discountRow.style.display = 'none';
                    discountInline.textContent = '';
                    finalTotalEl.textContent = originalTotalEl.textContent;
                }
            })
            .fail(function(){
                msg.textContent = 'Lỗi khi kiểm tra mã, thử lại.';
                msg.className = 'small text-danger mt-1';
            });
    });
})();
</script>

<?php render_footer(); ?>
