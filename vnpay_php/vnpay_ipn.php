<?php

$vnpayConfig = require __DIR__ . '/bootstrap.php';

$paymentService = new VnpayPaymentService();
$response = $paymentService->handleIpn($_GET, $vnpayConfig);

header('Content-Type: application/json; charset=UTF-8');
echo json_encode($response);
