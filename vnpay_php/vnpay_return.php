<?php

$vnpayConfig = require __DIR__ . '/bootstrap.php';
VnpayBootstrap::ensureSessionStarted();

$paymentService = new VnpayPaymentService();
$result = $paymentService->handleReturn($_GET, $_SESSION, $vnpayConfig);

if (!empty($result['redirectUrl'])) {
    header('Location: ' . $result['redirectUrl']);
    exit;
}

$inputData = isset($result['inputData']) && is_array($result['inputData']) ? $result['inputData'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VNPAY RESPONSE</title>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/bootstrap.min.css" rel="stylesheet"/>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/jumbotron-narrow.css" rel="stylesheet">
    <script src="<?= APP_BASE ?>/vnpay_php/assets/jquery-1.11.3.min.js"></script>
</head>
<body>
<div class="container">
    <div class="header clearfix">
        <h3 class="text-muted">VNPAY RESPONSE</h3>
    </div>
    <div class="table-responsive">
        <div class="form-group">
            <label>Mã đơn hàng:</label>
            <label><?= htmlspecialchars($result['txnRef'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Số tiền:</label>
            <label><?= htmlspecialchars($inputData['vnp_Amount'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Nội dung thanh toán:</label>
            <label><?= htmlspecialchars($inputData['vnp_OrderInfo'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Mã phản hồi (vnp_ResponseCode):</label>
            <label><?= htmlspecialchars($inputData['vnp_ResponseCode'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Mã GD tại VNPAY:</label>
            <label><?= htmlspecialchars($inputData['vnp_TransactionNo'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Mã Ngân hàng:</label>
            <label><?= htmlspecialchars($inputData['vnp_BankCode'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Thời gian thanh toán:</label>
            <label><?= htmlspecialchars($inputData['vnp_PayDate'] ?? '') ?></label>
        </div>
        <div class="form-group">
            <label>Kết quả:</label>
            <label><?= htmlspecialchars($result['message'] ?? '') ?></label>
        </div>
    </div>
    <p>&nbsp;</p>
    <footer class="footer">
        <p>&copy; VNPAY <?= date('Y') ?></p>
    </footer>
</div>
</body>
</html>
