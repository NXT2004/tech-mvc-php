<?php

class VnpayPaymentService
{
    /** @var OrderModel */
    private $orderModel;

    /** @var OrderDetailModel */
    private $orderDetailModel;

    /** @var CartModel */
    private $cartModel;

    /** @var InventoryModel */
    private $inventoryModel;

    /** @var DiscountModel */
    private $discountModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->orderDetailModel = new OrderDetailModel();
        $this->cartModel = new CartModel();
        $this->inventoryModel = new InventoryModel();
        $this->discountModel = new DiscountModel();
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $session
     * @param VnpayConfig $config
     * @return array<string, mixed>
     */
    public function handleReturn(array $query, array &$session, VnpayConfig $config)
    {
        VnpayLogger::log('vnpay_return', 'INFO', 'RETURN_RECEIVED', [
            'GET' => $query,
            'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        $verification = VnpaySupport::verifySignature($query, $config->hashSecret());
        $inputData = $verification['inputData'];
        $txnRef = VnpaySupport::normalizeTxnRef($query['vnp_TxnRef'] ?? $query['vnp_OrderInfo'] ?? null);
        $reportedAmount = VnpaySupport::getReportedAmount($inputData);

        $result = [
            'message' => '',
            'orderId' => null,
            'redirectUrl' => null,
            'txnRef' => $txnRef,
            'reportedAmount' => $reportedAmount,
            'inputData' => $inputData,
        ];

        if (!$verification['valid']) {
            $result['message'] = 'Chu ky khong hop le';
            VnpayLogger::log('vnpay_return', 'ERROR', 'VNPAY_SECUREHASH_MISMATCH', [
                'computed' => $verification['computedHash'],
                'received' => $verification['receivedHash'],
            ]);

            return $result;
        }

        if (!VnpaySupport::isSuccessfulResponse($inputData)) {
            $result['message'] = 'Giao dich khong thanh cong';
            $this->markOrderFailedByCode($txnRef, 'vnpay_return', $inputData);
            VnpayLogger::log('vnpay_return', 'ERROR', 'VNPAY_RESPONSE_NOT_OK', [
                'vnp_ResponseCode' => $inputData['vnp_ResponseCode'] ?? null,
                'vnp_TransactionStatus' => $inputData['vnp_TransactionStatus'] ?? null,
            ]);

            return $result;
        }

        $pendingOrder = $this->getPendingOrderFromSession($session, $txnRef);
        $existingOrder = $txnRef ? $this->orderModel->findByOrderCode($txnRef) : false;

        if (!$existingOrder && $pendingOrder) {
            $created = $this->createOrderFromPendingSession($pendingOrder, 'vnpay_return');
            if (!$created['success']) {
                $result['message'] = $created['message'];
                VnpayLogger::log('vnpay_return', 'ERROR', 'ORDER_CREATE_FAILED_SESSION', [
                    'txnRef' => $txnRef,
                    'message' => $created['message'],
                ]);

                return $result;
            }

            $existingOrder = $created['order'];
        }

        if (!$existingOrder) {
            $result['message'] = 'Khong tim thay don hang cho giao dich nay.';
            VnpayLogger::log('vnpay_return', 'WARNING', 'ORDER_NOT_FOUND_FOR_RETURN', [
                'txnRef' => $txnRef,
                'session_pending' => $session['pending_order'] ?? null,
            ]);

            return $result;
        }

        $finalized = $this->finalizeStoredOrder($existingOrder, $reportedAmount, $pendingOrder, $session, 'vnpay_return');
        $result['message'] = $finalized['message'];
        $result['orderId'] = $finalized['orderId'] ?? null;

        if ($finalized['success']) {
            $result['redirectUrl'] = APP_URL . '/Order/success/' . $finalized['orderId'];
        }

        VnpayLogger::log('vnpay_return', 'INFO', 'RETURN_PROCESS_COMPLETE', [
            'txnRef' => $txnRef,
            'message' => $result['message'],
            'orderId' => $result['orderId'],
        ]);

        return $result;
    }

    /**
     * @param array<string, mixed> $query
     * @param VnpayConfig $config
     * @return array<string, string>
     */
    public function handleIpn(array $query, VnpayConfig $config)
    {
        VnpayLogger::log('vnpay_ipn', 'INFO', 'IPN_RECEIVED', [
            'GET' => $query,
            'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        $verification = VnpaySupport::verifySignature($query, $config->hashSecret());
        $inputData = $verification['inputData'];
        $txnRef = VnpaySupport::normalizeTxnRef($query['vnp_TxnRef'] ?? $query['vnp_OrderInfo'] ?? null);

        if (!$verification['valid']) {
            VnpayLogger::log('vnpay_ipn', 'ERROR', 'INVALID_SIGNATURE', [
                'txnRef' => $txnRef,
                'computed' => $verification['computedHash'],
                'received' => $verification['receivedHash'],
            ]);

            return [
                'RspCode' => '97',
                'Message' => 'Invalid signature',
            ];
        }

        if (!$txnRef) {
            return [
                'RspCode' => '01',
                'Message' => 'Order not found',
            ];
        }

        $order = $this->orderModel->findByOrderCode($txnRef);
        if (!$order) {
            VnpayLogger::log('vnpay_ipn', 'WARNING', 'ORDER_NOT_FOUND', ['txnRef' => $txnRef]);

            return [
                'RspCode' => '01',
                'Message' => 'Order not found',
            ];
        }

        $reportedAmount = VnpaySupport::getReportedAmount($inputData);
        if (!VnpaySupport::amountsMatch($order['tongTien'] ?? 0, $reportedAmount)) {
            VnpayLogger::log('vnpay_ipn', 'ERROR', 'INVALID_AMOUNT', [
                'txnRef' => $txnRef,
                'expected' => $order['tongTien'] ?? null,
                'reported' => $reportedAmount,
            ]);

            return [
                'RspCode' => '04',
                'Message' => 'invalid amount',
            ];
        }

        if (!VnpaySupport::isSuccessfulResponse($inputData)) {
            $this->markOrderFailedByCode($txnRef, 'vnpay_ipn', $inputData);

            return [
                'RspCode' => '00',
                'Message' => 'Confirm Success',
            ];
        }

        $session = [];
        $finalized = $this->finalizeStoredOrder($order, $reportedAmount, null, $session, 'vnpay_ipn');

        if (!empty($finalized['alreadyPaid'])) {
            return [
                'RspCode' => '02',
                'Message' => 'Order already confirmed',
            ];
        }

        if (!$finalized['success']) {
            return [
                'RspCode' => '99',
                'Message' => 'Unknow error',
            ];
        }

        return [
            'RspCode' => '00',
            'Message' => 'Confirm Success',
        ];
    }

    /**
     * @param string|null $txnRef
     * @param string $channel
     * @param array<string, string> $inputData
     * @return void
     */
    private function markOrderFailedByCode($txnRef, $channel, array $inputData)
    {
        if (!$txnRef) {
            return;
        }

        $order = $this->orderModel->findByOrderCode($txnRef);
        if (!$order) {
            return;
        }

        if (($order['transaction_info'] ?? '') !== 'paid') {
            $this->orderModel->updateTransactionInfo($order['id'], 'failed');
        }

        VnpayLogger::log($channel, 'INFO', 'ORDER_MARKED_FAILED', [
            'txnRef' => $txnRef,
            'orderId' => $order['id'],
            'vnp_ResponseCode' => $inputData['vnp_ResponseCode'] ?? null,
            'vnp_TransactionStatus' => $inputData['vnp_TransactionStatus'] ?? null,
        ]);
    }

    /**
     * @param array<string, mixed> $session
     * @param string|null $txnRef
     * @return array<string, mixed>|null
     */
    private function getPendingOrderFromSession(array $session, $txnRef)
    {
        if (empty($session['pending_order']) || !is_array($session['pending_order'])) {
            return null;
        }

        $pendingOrder = $session['pending_order'];
        $pendingCode = VnpaySupport::normalizeTxnRef($pendingOrder['orderCode'] ?? null);

        if ($txnRef === null || $pendingCode === $txnRef) {
            return $pendingOrder;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $pendingOrder
     * @param string $channel
     * @return array<string, mixed>
     */
    private function createOrderFromPendingSession(array $pendingOrder, $channel)
    {
        $orderCode = isset($pendingOrder['orderCode']) ? (string)$pendingOrder['orderCode'] : '';
        $orderId = $this->orderModel->createOrderWithShipping(
            $pendingOrder['userId'] ?? '',
            $pendingOrder['email'] ?? '',
            $orderCode,
            $pendingOrder['total'] ?? 0,
            $pendingOrder['receiver'] ?? '',
            $pendingOrder['phone'] ?? '',
            $pendingOrder['address'] ?? '',
            'pending'
        );

        if (!$orderId) {
            return [
                'success' => false,
                'message' => 'Tao don hang sau khi thanh toan khong thanh cong.',
            ];
        }

        if (!$this->hydrateOrderDetailsFromPending($orderId, $pendingOrder, $channel)) {
            return [
                'success' => false,
                'message' => 'Tao chi tiet don hang khong thanh cong.',
            ];
        }

        $order = $this->orderModel->find('orders', $orderId);
        if (!$order) {
            return [
                'success' => false,
                'message' => 'Khong tai lai duoc don hang vua tao.',
            ];
        }

        VnpayLogger::log($channel, 'INFO', 'ORDER_CREATED_FROM_PENDING_SESSION', [
            'orderId' => $orderId,
            'orderCode' => $orderCode,
        ]);

        return [
            'success' => true,
            'order' => $order,
        ];
    }

    /**
     * @param string $orderId
     * @param array<string, mixed> $pendingOrder
     * @param string $channel
     * @return bool
     */
    private function hydrateOrderDetailsFromPending($orderId, array $pendingOrder, $channel)
    {
        if (empty($pendingOrder['items']) || !is_array($pendingOrder['items'])) {
            return true;
        }

        foreach ($pendingOrder['items'] as $item) {
            if (empty($item['product']) || !is_array($item['product'])) {
                VnpayLogger::log($channel, 'ERROR', 'INVALID_PENDING_ORDER_ITEM', [
                    'orderId' => $orderId,
                    'item' => $item,
                ]);

                return false;
            }

            $product = $item['product'];
            $added = $this->orderDetailModel->addOrderDetail(
                $orderId,
                $product['id'] ?? '',
                $product['idLoaiSP'] ?? '',
                $product['tenSP'] ?? '',
                $product['hinhAnh'] ?? '',
                isset($item['qty']) ? (int)$item['qty'] : 0,
                isset($item['unitPrice']) ? (float)$item['unitPrice'] : 0,
                isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0,
                isset($item['subtotal']) ? (float)$item['subtotal'] : 0
            );

            if (!$added) {
                VnpayLogger::log($channel, 'ERROR', 'ORDER_DETAIL_CREATE_FAILED', [
                    'orderId' => $orderId,
                    'productId' => $product['id'] ?? null,
                ]);

                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $order
     * @param float $reportedAmount
     * @param array<string, mixed>|null $pendingOrder
     * @param array<string, mixed> $session
     * @param string $channel
     * @return array<string, mixed>
     */
    private function finalizeStoredOrder(array $order, $reportedAmount, $pendingOrder, array &$session, $channel)
    {
        if (!VnpaySupport::amountsMatch($order['tongTien'] ?? 0, $reportedAmount)) {
            VnpayLogger::log($channel, 'ERROR', 'ORDER_AMOUNT_MISMATCH', [
                'orderId' => $order['id'] ?? null,
                'expected' => $order['tongTien'] ?? null,
                'reported' => $reportedAmount,
            ]);

            return [
                'success' => false,
                'message' => 'So tien thanh toan khong hop le.',
            ];
        }

        if (($order['transaction_info'] ?? '') === 'paid') {
            $this->clearSuccessfulPaymentState($session, $order['maOrder'] ?? null);

            return [
                'success' => true,
                'alreadyPaid' => true,
                'orderId' => $order['id'],
                'message' => 'Don hang da duoc xac nhan truoc do.',
            ];
        }

        $details = $this->orderDetailModel->getOrderDetails($order['id']);
        if (empty($details) && $pendingOrder) {
            if (!$this->hydrateOrderDetailsFromPending($order['id'], $pendingOrder, $channel)) {
                return [
                    'success' => false,
                    'message' => 'Khong the bo sung chi tiet don hang.',
                ];
            }

            $details = $this->orderDetailModel->getOrderDetails($order['id']);
        }

        if (!$this->orderModel->updateTransactionInfo($order['id'], 'paid')) {
            VnpayLogger::log($channel, 'ERROR', 'ORDER_MARK_PAID_FAILED', [
                'orderId' => $order['id'],
            ]);

            return [
                'success' => false,
                'message' => 'Khong cap nhat duoc trang thai thanh toan.',
            ];
        }

        $this->syncInventoryForPaidOrder($order['id'], $details, $channel);
        $this->recordDiscountUsage($pendingOrder, $channel);
        $this->clearSuccessfulPaymentState($session, $order['maOrder'] ?? null);
        $this->clearCartState($order, $session, $channel);
        $this->sendOrderConfirmation($order['id'], $channel);

        VnpayLogger::log($channel, 'INFO', 'ORDER_CONFIRMED_PAID', [
            'orderId' => $order['id'],
            'orderCode' => $order['maOrder'] ?? null,
        ]);

        return [
            'success' => true,
            'alreadyPaid' => false,
            'orderId' => $order['id'],
            'message' => 'Thanh toan thanh cong.',
        ];
    }

    /**
     * @param string $orderId
     * @param array<int, array<string, mixed>> $details
     * @param string $channel
     * @return void
     */
    private function syncInventoryForPaidOrder($orderId, array $details, $channel)
    {
        foreach ($details as $detail) {
            $productId = $detail['idSP'] ?? null;
            $quantity = isset($detail['soLuong']) ? (int)$detail['soLuong'] : 0;

            if (!$productId || $quantity <= 0) {
                continue;
            }

            $updated = $this->inventoryModel->adjustStock($productId, -$quantity, 'export', 'Order ' . $orderId);
            if (!$updated) {
                VnpayLogger::log($channel, 'ERROR', 'INVENTORY_SYNC_FAILED', [
                    'orderId' => $orderId,
                    'productId' => $productId,
                    'quantity' => $quantity,
                ]);
            }
        }
    }

    /**
     * @param array<string, mixed>|null $pendingOrder
     * @param string $channel
     * @return void
     */
    private function recordDiscountUsage($pendingOrder, $channel)
    {
        if (!$pendingOrder || empty($pendingOrder['discount']['code']) || empty($pendingOrder['userId'])) {
            return;
        }

        $recorded = $this->discountModel->recordUsage($pendingOrder['discount']['code'], $pendingOrder['userId']);
        if (!$recorded) {
            VnpayLogger::log($channel, 'WARNING', 'DISCOUNT_USAGE_NOT_RECORDED', [
                'discountCode' => $pendingOrder['discount']['code'],
                'userId' => $pendingOrder['userId'],
            ]);
        }
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $session
     * @param string $channel
     * @return void
     */
    private function clearCartState(array $order, array &$session, $channel)
    {
        if (!empty($order['idUser'])) {
            $cleared = $this->cartModel->clearCart($order['idUser']);
            if (!$cleared) {
                VnpayLogger::log($channel, 'WARNING', 'CART_CLEAR_FAILED', [
                    'orderId' => $order['id'] ?? null,
                    'userId' => $order['idUser'],
                ]);
            }
        }

        unset($session['cart']);
    }

    /**
     * @param array<string, mixed> $session
     * @param string|null $orderCode
     * @return void
     */
    private function clearSuccessfulPaymentState(array &$session, $orderCode)
    {
        if (
            isset($session['pending_order'])
            && is_array($session['pending_order'])
            && (!isset($session['pending_order']['orderCode']) || $session['pending_order']['orderCode'] === $orderCode)
        ) {
            unset($session['pending_order']);
        }

        unset($session['discount_pending']);
    }

    /**
     * @param string $orderId
     * @param string $channel
     * @return void
     */
    private function sendOrderConfirmation($orderId, $channel)
    {
        $order = $this->orderModel->find('orders', $orderId);
        if (!$order || empty($order['email'])) {
            return;
        }

        $details = $this->orderDetailModel->getOrderDetails($orderId);
        $order['transaction_info'] = 'paid';

        $subject = 'Thanh toan thanh cong - ' . (($order['maOrder'] ?? '') ?: $orderId);
        $body = MailService::buildOrderCreatedBody($order, $details, 'Thanh toan VNPAY');

        try {
            MailService::send($order['email'], $subject, $body);
        } catch (Throwable $throwable) {
            VnpayLogger::log($channel, 'ERROR', 'CONFIRMATION_EMAIL_FAILED', [
                'orderId' => $orderId,
                'error' => $throwable->getMessage(),
            ]);
        }
    }
}
