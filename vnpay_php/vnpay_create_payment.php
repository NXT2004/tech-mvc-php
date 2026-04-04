<?php

$vnpayConfig = require __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . APP_URL . '/vnpay_php/vnpay_pay.php');
    exit;
}

$amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
if ($amount <= 0) {
    http_response_code(400);
    exit('So tien thanh toan khong hop le.');
}

$txnRef = VnpaySupport::normalizeTxnRef($_POST['orderCode'] ?? null);
if ($txnRef === null) {
    $txnRef = VnpaySupport::createRequestId();
}

$inputData = [
    'vnp_Version' => '2.1.0',
    'vnp_TmnCode' => $vnpayConfig->tmnCode(),
    'vnp_Amount' => (string)(int)round($amount * 100),
    'vnp_Command' => 'pay',
    'vnp_CreateDate' => date('YmdHis'),
    'vnp_CurrCode' => 'VND',
    'vnp_IpAddr' => VnpaySupport::getClientIp(),
    'vnp_Locale' => !empty($_POST['language']) ? (string)$_POST['language'] : 'vn',
    'vnp_OrderInfo' => $txnRef,
    'vnp_OrderType' => 'other',
    'vnp_ReturnUrl' => $vnpayConfig->returnUrl(),
    'vnp_TxnRef' => $txnRef,
    'vnp_ExpireDate' => $vnpayConfig->expireDate(),
];

$bankCode = isset($_POST['bankCode']) ? trim((string)$_POST['bankCode']) : '';
if ($bankCode !== '') {
    $inputData['vnp_BankCode'] = $bankCode;
}

$paymentUrl = VnpaySupport::buildPaymentUrl($vnpayConfig, $inputData);
VnpayLogger::log('vnpay_create_payment', 'INFO', 'PAYMENT_URL_CREATED', [
    'txnRef' => $txnRef,
    'amount' => $amount,
]);

header('Location: ' . $paymentUrl);
exit;
