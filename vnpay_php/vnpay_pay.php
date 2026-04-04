<?php

$vnpayConfig = require __DIR__ . '/bootstrap.php';

$prefillAmount = isset($_GET['amount']) ? (float)$_GET['amount'] : 10000;
if ($prefillAmount < 0) {
    $prefillAmount = 0;
}

$prefillOrderCode = isset($_GET['orderCode']) ? (string)$_GET['orderCode'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Tạo mới đơn hàng</title>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/bootstrap.min.css" rel="stylesheet"/>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/jumbotron-narrow.css" rel="stylesheet">
    <script src="<?= APP_BASE ?>/vnpay_php/assets/jquery-1.11.3.min.js"></script>
</head>
<body>
<div class="container">
    <h3>Tạo mới đơn hàng</h3>
    <div class="table-responsive">
        <form action="<?= APP_BASE ?>/vnpay_php/vnpay_create_payment.php" id="frmCreateOrder" method="post">
            <div class="form-group">
                <label for="amount">Số tiền</label>
                <input class="form-control" id="amount_display" type="text" value="<?= number_format($prefillAmount, 0, ',', '.') ?>₫" readonly />
                <input type="hidden" id="amount" name="amount" value="<?= htmlspecialchars((string)$prefillAmount) ?>" />
            </div>
            <input type="hidden" name="orderCode" value="<?= htmlspecialchars($prefillOrderCode) ?>" />
            <h4>Chọn phương thức thanh toán</h4>
            <div class="form-group">
                <h5>Cách 1: Chuyển hướng sang Cổng VNPAY chọn phương thức thanh toán</h5>
                <input type="radio" checked id="bankCode" name="bankCode" value="">
                <label for="bankCode">Cổng thanh toán VNPAYQR</label><br>

                <h5>Cách 2: Tách phương thức tại site của đơn vị kết nối</h5>
                <input type="radio" id="bankCode_vnpayqr" name="bankCode" value="VNPAYQR">
                <label for="bankCode_vnpayqr">Thanh toán bằng ứng dụng hỗ trợ VNPAYQR</label><br>

                <input type="radio" id="bankCode_vnbank" name="bankCode" value="VNBANK">
                <label for="bankCode_vnbank">Thanh toán qua thẻ ATM/Tài khoản nội địa</label><br>

                <input type="radio" id="bankCode_intcard" name="bankCode" value="INTCARD">
                <label for="bankCode_intcard">Thanh toán qua thẻ quốc tế</label><br>
            </div>
            <div class="form-group">
                <h5>Chọn ngôn ngữ giao diện thanh toán:</h5>
                <input type="radio" id="language_vn" checked name="language" value="vn">
                <label for="language_vn">Tiếng việt</label><br>
                <input type="radio" id="language_en" name="language" value="en">
                <label for="language_en">Tiếng anh</label><br>
            </div>
            <button type="submit" class="btn btn-default">Thanh toán</button>
        </form>
    </div>
    <p>&nbsp;</p>
    <footer class="footer">
        <p>&copy; VNPAY <?= date('Y') ?></p>
    </footer>
</div>
</body>
</html>
