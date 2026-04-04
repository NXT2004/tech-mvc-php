<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>VNPAY RESPONSE</title>
    <?php require_once(__DIR__ . '/../app/config.php'); ?>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/bootstrap.min.css" rel="stylesheet"/>
    <link href="<?= APP_BASE ?>/vnpay_php/assets/jumbotron-narrow.css" rel="stylesheet">
    <script src="<?= APP_BASE ?>/vnpay_php/assets/jquery-1.11.3.min.js"></script>
</head>
<body>
<?php
session_start();
require_once(__DIR__ . '/../app/composer_autoload.php');
require_once(__DIR__ . "/../app/config.php");
require_once(__DIR__ . "/../app/MailService.php");
require_once(__DIR__ . "/../models/OrderModel.php");
require_once(__DIR__ . "/../models/OrderDetailModel.php");
require_once(__DIR__ . "/../models/CartModel.php");

require_once("./config.php");
// ensure vnp config variables are available
$vnp_HashSecret = isset($vnp_HashSecret) ? $vnp_HashSecret : '';
$vnp_TmnCode = isset($vnp_TmnCode) ? $vnp_TmnCode : '';
$vnp_Url = isset($vnp_Url) ? $vnp_Url : '';
$vnp_Returnurl = isset($vnp_Returnurl) ? $vnp_Returnurl : '';
$vnp_SecureHash = isset($_GET['vnp_SecureHash']) ? $_GET['vnp_SecureHash'] : '';

// --- simple server-side logging helper ---
$vnpay_log_dir = __DIR__ . '/../logs';
if (!is_dir($vnpay_log_dir)) {
    @mkdir($vnpay_log_dir, 0777, true);
}
$vnpay_log_file = $vnpay_log_dir . '/vnpay_return.log';
function vnpay_log($level, $message, $data = []) {
    global $vnpay_log_file;
    $entry = [
        'ts' => date('Y-m-d H:i:s'),
        'level' => $level,
        'message' => $message,
        'data' => $data
    ];
    @file_put_contents($vnpay_log_file, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Log incoming return request
vnpay_log('INFO', 'RETURN_RECEIVED', ['GET' => $_GET, 'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR']]);

$inputData = array();
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) == "vnp_") {
        $inputData[$key] = $value;
    }
}

unset($inputData['vnp_SecureHash']);
ksort($inputData);
$hashData = "";
$i = 0;
foreach ($inputData as $key => $value) {
    if ($i == 1) {
        $hashData = $hashData . '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashData = $hashData . urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

$secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);

$processed = false;
$message = '';

if ($secureHash == $vnp_SecureHash) {
    if (isset($_GET['vnp_ResponseCode']) && $_GET['vnp_ResponseCode'] == '00') {
        // Success - try to create order from pending session or lookup by txn ref
        $txnRef = isset($_GET['vnp_TxnRef']) ? trim($_GET['vnp_TxnRef']) : (isset($_GET['vnp_OrderInfo']) ? trim($_GET['vnp_OrderInfo']) : null);
        $txnRef = is_string($txnRef) ? urldecode($txnRef) : $txnRef;

        if ($txnRef && isset($_SESSION['pending_order']) && isset($_SESSION['pending_order']['orderCode']) && $_SESSION['pending_order']['orderCode'] === $txnRef) {
            vnpay_log('INFO', 'PENDING_ORDER_MATCH_SESSION', ['txnRef' => $txnRef]);
            $pending = $_SESSION['pending_order'];
            $orderModel = new OrderModel();
            $orderDetailModel = new OrderDetailModel();
            $orderId = $orderModel->createOrderWithShipping(
                $pending['userId'],
                $pending['email'],
                $pending['orderCode'],
                $pending['total'],
                $pending['receiver'],
                $pending['phone'],
                $pending['address'],
                'paid'
            );
            if ($orderId) {
                vnpay_log('INFO', 'ORDER_CREATED_FROM_SESSION', ['orderId' => $orderId, 'orderCode' => $pending['orderCode']]);
                foreach ($pending['items'] as $it) {
                    $p = $it['product'];
                    $orderDetailModel->addOrderDetail(
                        $orderId,
                        $p['id'],
                        $p['idLoaiSP'],
                        $p['tenSP'],
                        $p['hinhAnh'],
                        $it['qty'],
                        $it['unitPrice'],
                        isset($p['khuyenMai']) ? (int)$p['khuyenMai'] : 0,
                        $it['subtotal']
                    );
                }
                // Clear pending and cart
                unset($_SESSION['pending_order']);
                if (!empty($pending['userId'])) {
                    $cartModel = new CartModel();
                    $cartModel->clearCart($pending['userId']);
                }
                unset($_SESSION['cart']);

                // Send confirmation mail
                $detailsForMail = $orderDetailModel->getOrderDetails($orderId);
                $mailOrder = [
                    'id' => $orderId,
                    'maOrder' => $pending['orderCode'],
                    'tongTien' => $pending['total'],
                    'nguoiNhan' => $pending['receiver'],
                    'email' => $pending['email'],
                    'dienThoai' => $pending['phone'],
                    'diaChi' => $pending['address'],
                    'info' => 'requesting',
                    'transaction_info' => 'paid'
                ];
                if (!empty($pending['email'])) {
                    $subject = 'Thanh toán thành công - ' . ($pending['orderCode'] ?: $orderId);
                    $body = MailService::buildOrderCreatedBody($mailOrder, $detailsForMail, 'Thanh toán VNPAY');
                    MailService::send($pending['email'], $subject, $body);
                }

                header('Location: ' . APP_URL . '/Order/success/' . $orderId);
                exit;
            } else {
                $message = 'Tạo đơn hàng sau khi thanh toán không thành công.';
                vnpay_log('ERROR', 'ORDER_CREATE_FAILED_SESSION', ['orderCode' => $pending['orderCode']]);
            }
        } else {
            // Session missing or mismatch - try to find existing pending order in DB by maOrder
            $orderModel = new OrderModel();
            if ($txnRef) {
                vnpay_log('INFO', 'LOOKUP_BY_TXNREF', ['txnRef' => $txnRef]);
                $existing = $orderModel->findByOrderCode($txnRef);
                if ($existing) {
                    // Mark as paid
                    $updateOk = $orderModel->updateTransactionInfo($existing['id'], 'paid');
                    vnpay_log('INFO', 'MARK_ORDER_PAID_DB', ['orderId' => $existing['id'], 'updated' => $updateOk]);
                    if ($updateOk) {
                        if (!empty($existing['idUser'])) {
                            $cartModel = new CartModel();
                            $cartModel->clearCart($existing['idUser']);
                        }
                        unset($_SESSION['cart']);
                    }
                    if ($updateOk && !empty($existing['email'])) {
                        $detailModel = new OrderDetailModel();
                        $details = $detailModel->getOrderDetails($existing['id']);
                        $existing['transaction_info'] = 'paid';
                        $subject = 'Thanh toán thành công - ' . (($existing['maOrder'] ?? '') ?: $existing['id']);
                        $body = MailService::buildOrderCreatedBody($existing, $details, 'Thanh toán VNPAY');
                        MailService::send($existing['email'], $subject, $body);
                    }
                    header('Location: ' . APP_URL . '/Order/success/' . $existing['id']);
                    exit;
                }
            }
            $message = 'Không tìm thấy đơn hàng cho giao dịch này.';
            vnpay_log('WARNING', 'PENDING_ORDER_NOT_FOUND_OR_MISMATCH', ['txnRef' => $txnRef, 'session_pending' => isset($_SESSION['pending_order']) ? $_SESSION['pending_order'] : null]);
        }
    } else {
        $message = 'Giao dịch không thành công';
        vnpay_log('ERROR', 'VNPAY_RESPONSE_NOT_OK', ['vnp_ResponseCode' => isset($_GET['vnp_ResponseCode']) ? $_GET['vnp_ResponseCode'] : null]);
    }
} else {
    $message = 'Chữ ký không hợp lệ';
    vnpay_log('ERROR', 'VNPAY_SECUREHASH_MISMATCH', ['computed' => $secureHash, 'received' => $vnp_SecureHash]);
}

// Log final message/state
vnpay_log('INFO', 'RETURN_PROCESS_COMPLETE', ['message' => $message]);
?>
<!--Begin display -->
<div class="container">
    <div class="header clearfix">
        <h3 class="text-muted">VNPAY RESPONSE</h3>
    </div>
    <div class="table-responsive">
        <div class="form-group">
            <label>Mã đơn hàng:</label>
            <label><?php echo isset($_GET['vnp_TxnRef']) ? htmlspecialchars($_GET['vnp_TxnRef']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Số tiền:</label>
            <label><?php echo isset($_GET['vnp_Amount']) ? htmlspecialchars($_GET['vnp_Amount']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Nội dung thanh toán:</label>
            <label><?php echo isset($_GET['vnp_OrderInfo']) ? htmlspecialchars($_GET['vnp_OrderInfo']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Mã phản hồi (vnp_ResponseCode):</label>
            <label><?php echo isset($_GET['vnp_ResponseCode']) ? htmlspecialchars($_GET['vnp_ResponseCode']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Mã GD tại VNPAY:</label>
            <label><?php echo isset($_GET['vnp_TransactionNo']) ? htmlspecialchars($_GET['vnp_TransactionNo']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Mã Ngân hàng:</label>
            <label><?php echo isset($_GET['vnp_BankCode']) ? htmlspecialchars($_GET['vnp_BankCode']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Thời gian thanh toán:</label>
            <label><?php echo isset($_GET['vnp_PayDate']) ? htmlspecialchars($_GET['vnp_PayDate']) : ''; ?></label>
        </div>
        <div class="form-group">
            <label>Kết quả:</label>
            <label><?php echo htmlspecialchars($message); ?></label>
        </div>
    </div>
    <p>&nbsp;</p>
    <footer class="footer">
        <p>&copy; VNPAY <?php echo date('Y') ?></p>
    </footer>
</div>
</body>
</html>
