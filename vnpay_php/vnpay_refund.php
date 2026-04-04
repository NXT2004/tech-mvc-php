<?php

$vnpayConfig = require __DIR__ . '/bootstrap.php';

$responseBody = null;
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'vnp_RequestId' => VnpaySupport::createRequestId(),
        'vnp_Version' => '2.1.0',
        'vnp_Command' => 'refund',
        'vnp_TmnCode' => $vnpayConfig->tmnCode(),
        'vnp_TransactionType' => isset($_POST['TransactionType']) ? (string)$_POST['TransactionType'] : '02',
        'vnp_TxnRef' => isset($_POST['TxnRef']) ? trim((string)$_POST['TxnRef']) : '',
        'vnp_Amount' => (string)(int)round(((float)($_POST['Amount'] ?? 0)) * 100),
        'vnp_OrderInfo' => 'Hoan Tien Giao Dich',
        'vnp_TransactionNo' => '0',
        'vnp_TransactionDate' => isset($_POST['TransactionDate']) ? trim((string)$_POST['TransactionDate']) : '',
        'vnp_CreateDate' => date('YmdHis'),
        'vnp_CreateBy' => isset($_POST['CreateBy']) ? trim((string)$_POST['CreateBy']) : '',
        'vnp_IpAddr' => VnpaySupport::getClientIp(),
    ];

    $payload['vnp_SecureHash'] = VnpaySupport::buildPipeHash(
        $payload,
        [
            'vnp_RequestId',
            'vnp_Version',
            'vnp_Command',
            'vnp_TmnCode',
            'vnp_TransactionType',
            'vnp_TxnRef',
            'vnp_Amount',
            'vnp_TransactionNo',
            'vnp_TransactionDate',
            'vnp_CreateBy',
            'vnp_CreateDate',
            'vnp_IpAddr',
            'vnp_OrderInfo',
        ],
        $vnpayConfig->hashSecret()
    );

    try {
        $client = new VnpayApiClient();
        $apiResponse = $client->postJson($vnpayConfig->apiUrl(), $payload);
        $responseBody = $apiResponse['body'];
        VnpayLogger::log('vnpay_refund', 'INFO', 'REFUND_EXECUTED', [
            'txnRef' => $payload['vnp_TxnRef'],
            'status' => $apiResponse['status'],
        ]);
    } catch (RuntimeException $runtimeException) {
        $errorMessage = $runtimeException->getMessage();
        VnpayLogger::log('vnpay_refund', 'ERROR', 'REFUND_FAILED', [
            'txnRef' => $payload['vnp_TxnRef'],
            'error' => $errorMessage,
        ]);
    }
}
?>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="">
    <meta name="author" content="">
    <title>Hoàn tiền giao dịch</title>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/bootstrap.min.css" rel="stylesheet" />
    <link href="<?= APP_BASE ?>/vnpay_php/assets/jumbotron-narrow.css" rel="stylesheet">
    <script src="<?= APP_BASE ?>/vnpay_php/assets/jquery-1.11.3.min.js"></script>
</head>
<body>
<div class="container">
    <div class="header clearfix">
        <h3 class="text-muted">VNPAY DEMO</h3>
    </div>
    <div style="width: 100%;padding-top:0px;font-weight: bold;color: #333333">
        <h3>Refund</h3>
    </div>
    <div style="width: 100% ;border-bottom: 2px solid black;padding-bottom: 20px">
        <form action="<?= APP_BASE ?>/vnpay_php/vnpay_refund.php" id="frmCreateOrder" method="post">
            <div class="form-group">
                <label>Mã GD thanh toán cần hoàn (vnp_TxnRef):</label>
                <input class="form-control" data-val="true" name="TxnRef" type="text" value="<?= htmlspecialchars($_POST['TxnRef'] ?? '') ?>" />
            </div>
            <div class="form-group">
                <label>Kiểu hoàn tiền (vnp_TransactionType):</label>
                <select name="TransactionType" id="trantype" class="form-control">
                    <option value="02" <?= (($_POST['TransactionType'] ?? '02') === '02') ? 'selected' : '' ?>>Hoàn tiền toàn phần</option>
                    <option value="03" <?= (($_POST['TransactionType'] ?? '') === '03') ? 'selected' : '' ?>>Hoàn tiền một phần</option>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Số tiền hoàn:</label>
                <input class="form-control" max="100000000" min="1" name="Amount" type="number" value="<?= htmlspecialchars($_POST['Amount'] ?? '') ?>" />
            </div>
            <div class="form-group">
                <label>Thời gian khởi tạo GD thanh toán (vnp_TransactionDate):</label>
                <input class="form-control" data-val="true" name="TransactionDate" type="text" placeholder="yyyyMMddHHmmss" value="<?= htmlspecialchars($_POST['TransactionDate'] ?? '') ?>" />
            </div>
            <div class="form-group">
                <label>User khởi tạo hoàn (vnp_CreateBy):</label>
                <input class="form-control" data-val="true" name="CreateBy" type="text" value="<?= htmlspecialchars($_POST['CreateBy'] ?? '') ?>" />
            </div>
            <input type="submit" class="btn btn-default" value="Refund" />
        </form>
    </div>

    <?php if ($responseBody !== null): ?>
        <div>
            <pre>
<label>API Response:</label>
<code class="language-html" data-lang="html"><?= htmlspecialchars($responseBody) ?></code>
            </pre>
        </div>
    <?php elseif ($errorMessage !== null): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>
</div>
</body>
</html>
