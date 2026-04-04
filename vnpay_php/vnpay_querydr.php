<?php

$vnpayConfig = require __DIR__ . '/bootstrap.php';

$responseBody = null;
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'vnp_RequestId' => VnpaySupport::createRequestId(),
        'vnp_Version' => '2.1.0',
        'vnp_Command' => 'querydr',
        'vnp_TmnCode' => $vnpayConfig->tmnCode(),
        'vnp_TxnRef' => isset($_POST['txnRef']) ? trim((string)$_POST['txnRef']) : '',
        'vnp_OrderInfo' => 'Query transaction',
        'vnp_TransactionDate' => isset($_POST['transactionDate']) ? trim((string)$_POST['transactionDate']) : '',
        'vnp_CreateDate' => date('YmdHis'),
        'vnp_IpAddr' => VnpaySupport::getClientIp(),
    ];

    $payload['vnp_SecureHash'] = VnpaySupport::buildPipeHash(
        $payload,
        [
            'vnp_RequestId',
            'vnp_Version',
            'vnp_Command',
            'vnp_TmnCode',
            'vnp_TxnRef',
            'vnp_TransactionDate',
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
        VnpayLogger::log('vnpay_querydr', 'INFO', 'QUERY_EXECUTED', [
            'txnRef' => $payload['vnp_TxnRef'],
            'status' => $apiResponse['status'],
        ]);
    } catch (RuntimeException $runtimeException) {
        $errorMessage = $runtimeException->getMessage();
        VnpayLogger::log('vnpay_querydr', 'ERROR', 'QUERY_FAILED', [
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
    <title>Tra cứu giao dịch</title>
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
        <h3>Querydr</h3>
    </div>
    <div style="width: 100% ;border-bottom: 2px solid black;padding-bottom: 20px">
        <form action="<?= APP_BASE ?>/vnpay_php/vnpay_querydr.php" id="frmCreateOrder" method="post">
            <div class="form-group">
                <label>Mã GD thanh toán cần quy vấn (vnp_TxnRef):</label>
                <input class="form-control" data-val="true" name="txnRef" type="text" value="<?= htmlspecialchars($_POST['txnRef'] ?? '') ?>" />
            </div>
            <div class="form-group">
                <label>Thời gian khởi tạo GD thanh toán (vnp_TransactionDate):</label>
                <input class="form-control" data-val="true" name="transactionDate" type="text" placeholder="yyyyMMddHHmmss" value="<?= htmlspecialchars($_POST['transactionDate'] ?? '') ?>" />
            </div>
            <input type="submit" class="btn btn-default" value="Querydr" />
        </form>
    </div>

    <?php if ($responseBody !== null): ?>
        <div>
            <label>API Response:</label>
            <pre><?= htmlspecialchars($responseBody) ?></pre>
        </div>
    <?php elseif ($errorMessage !== null): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>
</div>
</body>
</html>
