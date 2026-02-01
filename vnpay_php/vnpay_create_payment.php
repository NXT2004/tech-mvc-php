<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
date_default_timezone_set('Asia/Ho_Chi_Minh');

/**
 * 
 *
 * @author CTT VNPAY
 */
require_once("./config.php");

// Local fallbacks to avoid undefined variable issues
$tmn = isset($vnp_TmnCode) ? $vnp_TmnCode : '';
$hashSecret = isset($vnp_HashSecret) ? $vnp_HashSecret : '';
$paymentBaseUrl = isset($vnp_Url) ? $vnp_Url : 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';
$returnUrlVar = isset($vnp_Returnurl) ? $vnp_Returnurl : '';
$expireVar = isset($expire) ? $expire : date('YmdHis',strtotime('+15 minutes'));

// If orderCode is provided from our site, use it as txn ref so we can link payment to order
$vnp_TxnRef = isset($_POST['orderCode']) && $_POST['orderCode'] !== '' ? $_POST['orderCode'] : rand(1,10000); //Mã giao dịch thanh toán tham chiếu của merchant
$vnp_Amount = isset($_POST['amount']) ? $_POST['amount'] : 0; // Số tiền thanh toán
$vnp_Locale = isset($_POST['language']) ? $_POST['language'] : 'vn'; //Ngôn ngữ chuyển hướng thanh toán
$vnp_BankCode = isset($_POST['bankCode']) ? $_POST['bankCode'] : ''; //Mã phương thức thanh toán
$vnp_IpAddr = $_SERVER['REMOTE_ADDR']; //IP Khách hàng thanh toán
$inputData = array(
    "vnp_Version" => "2.1.0",
    "vnp_TmnCode" => $tmn,
    "vnp_Amount" => $vnp_Amount * 100,
    "vnp_Command" => "pay",
    "vnp_CreateDate" => date('YmdHis'),
    "vnp_CurrCode" => "VND",
    "vnp_IpAddr" => $vnp_IpAddr,
    "vnp_Locale" => $vnp_Locale,
    // Use orderCode as OrderInfo/TxnRef so we can identify the order on return
    "vnp_OrderInfo" => $vnp_TxnRef,
    "vnp_OrderType" => "other",
    "vnp_ReturnUrl" => $returnUrlVar,
    "vnp_TxnRef" => $vnp_TxnRef,
    "vnp_ExpireDate" => $expireVar
);

if (!empty($vnp_BankCode)) {
    $inputData['vnp_BankCode'] = $vnp_BankCode;
}

ksort($inputData);
$query = "";
$i = 0;
$hashdata = "";
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
    $query .= urlencode($key) . "=" . urlencode($value) . '&';
}

$paymentUrl = $paymentBaseUrl . "?" . $query;
if (!empty($hashSecret)) {
    $vnpSecureHash = hash_hmac('sha512', $hashdata, $hashSecret);
    $paymentUrl .= 'vnp_SecureHash=' . $vnpSecureHash;
}
header('Location: ' . $paymentUrl);
die();
