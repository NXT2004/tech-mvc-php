<?php
require_once "app/Controller.php";
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/MailService.php';

class Order extends Controller
{
    /**
     * Xử lý trang thanh toán (hiển thị form GET hoặc xử lý POST)
     * @return void
     */
    public function checkout()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user'])) {
            $return = APP_URL . '/Order/checkout';
            header('Location: ' . APP_URL . '/Auth/login?return=' . urlencode($return));
            exit;
        }
        $cartModel = null;
        if (isset($_SESSION['user'])) {
            $cartModel = $this->model('CartModel');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $receiver = isset($_POST['receiver']) ? trim($_POST['receiver']) : '';
            // Email is taken from logged-in user
            $email = isset($_SESSION['user']['email']) ? trim($_SESSION['user']['email']) : '';
            $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
            $address = isset($_POST['address']) ? trim($_POST['address']) : '';

            if (empty($email) || empty($receiver) || empty($phone) || empty($address)) {
                $error = 'Vui lòng nhập đầy đủ thông tin giao hàng.';
                require_once './views/home.php';
                $this->view('front/CheckoutView', ['error' => $error]);
                return;
            }

            $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
            if ($cartModel) {
                $_SESSION['cart'] = $cartModel->getCartItemsByUser($_SESSION['user']['id']);
                $cart = $_SESSION['cart'];
            }
            if (empty($cart)) {
                header('Location: ' . APP_URL . '/Cart/show');
                exit;
            }

            $productModel = $this->model('ProductModel');
            $inventoryModel = $this->model('InventoryModel');
            $orderModel = $this->model('OrderModel');
            $orderDetailModel = $this->model('OrderDetailModel');
            $discountModel = $this->model('DiscountModel');

            $total = 0;
            $items = [];
            foreach ($cart as $id => $qty) {
                $product = $productModel->find('sp', $id);
                if (!$product) {
                    $_SESSION['cart_alert'] = 'Một sản phẩm trong giỏ không còn tồn tại. Vui lòng kiểm tra lại.';
                    header('Location: ' . APP_URL . '/Cart/show');
                    exit;
                }
                $available = isset($product['soLuong']) ? (int)$product['soLuong'] : 0;
                if ($available <= 0) {
                    $_SESSION['cart_alert'] = 'Sản phẩm "' . ($product['tenSP'] ?? $id) . '" Đã hết hàng. Vui lòng cập nhật giỏ.';
                    header('Location: ' . APP_URL . '/Cart/show');
                    exit;
                }
                if ($qty > $available) {
                    $_SESSION['cart_alert'] = 'Số lượng "' . ($product['tenSP'] ?? $id) . '" vượt quá tồn kho (còn ' . $available . '). Vui lòng cập nhật giỏ hàng.';
                    header('Location: ' . APP_URL . '/Cart/show');
                    exit;
                }
                $giaGoc = $product['giaXuat'];
                $khuyenMai = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
                $giaSauSale = $giaGoc;
                if ($khuyenMai > 0) $giaSauSale = $giaGoc * (100 - $khuyenMai) / 100;
                $subtotal = $giaSauSale * $qty;
                $total += $subtotal;

                $items[] = ['product' => $product, 'qty' => $qty, 'unitPrice' => $giaSauSale, 'subtotal' => $subtotal];
            }

            // If user clicked Apply Discount button
            if (isset($_POST['action_apply_discount']) && !empty($_POST['discount_code'])) {
                $code = trim($_POST['discount_code']);
                // Use extended validation so applicability per item, supplier, category and per-user limits are checked
                $userIdForValidation = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
                $res = $discountModel->validateCodeExtended($code, $total, $items, $userIdForValidation);
                $discountInfo = ['code' => $code];
                if ($res['ok']) {
                    $discountInfo['amount'] = $res['amount'];
                    $discountInfo['message'] = 'Áp dụng mã thành công.';
                    // store in session so it persists when user completes checkout
                    $_SESSION['discount_pending'] = ['code' => $code, 'amount' => $res['amount'], 'discount' => $res['discount']];
                } else {
                    $discountInfo['amount'] = 0;
                    $discountInfo['message'] = $res['message'];
                    // clear any previous pending discount
                    unset($_SESSION['discount_pending']);
                }

                require_once './views/home.php';
                $this->view('front/CheckoutView', ['items' => $items, 'total' => $total, 'discountInfo' => $discountInfo]);
                return;
            }

            $orderCode = 'ORD' . date('YmdHis');

            $userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : '';
            // Handle payment method
            $paymentMethod = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'cod';

            // Apply discount if present in session
            $discountAmount = 0;
            $discountRow = null;
            if (isset($_SESSION['discount_pending'])) {
                $discountAmount = (float)$_SESSION['discount_pending']['amount'];
                $discountRow = $_SESSION['discount_pending']['discount'];
            }

            $finalTotal = max(0, $total - $discountAmount);

            if ($paymentMethod === 'vnpay') {
                // Store pending order in session and redirect to vnpay page
                $_SESSION['pending_order'] = [
                    'userId' => $userId,
                    'email' => $email,
                    'receiver' => $receiver,
                    'phone' => $phone,
                    'address' => $address,
                    'orderCode' => $orderCode,
                    'total' => $finalTotal,
                    'items' => $items,
                    'discount' => $discountRow ? ['code' => $discountRow['id'], 'amount' => $discountAmount] : null
                ];

                // Redirect to vnpay payment page with amount and orderCode
                header('Location: ' . APP_URL . '/vnpay_php/vnpay_pay.php?amount=' . urlencode($finalTotal) . '&orderCode=' . urlencode($orderCode));
                exit;
            }

            // Default: COD -> create order immediately with transaction_info='pending'
            $orderId = $orderModel->createOrderWithShipping($userId, $email, $orderCode, $finalTotal, $receiver, $phone, $address, 'pending');
            if (!$orderId) {
                require_once './views/home.php';
                $this->view('front/CheckoutView', ['error' => 'Đã có lỗi xảy ra khi tạo đơn hàng. Vui lòng thử lại.']);
                return;
            }

            foreach ($items as $it) {
                $p = $it['product'];
                $qty = $it['qty'];
                $unitPrice = $it['unitPrice'];
                $subtotal = $it['subtotal'];
                                $orderDetailModel->addOrderDetail(
                    $orderId,
                    $p['id'],
                    $p['idLoaiSP'],
                    $p['tenSP'],
                    $p['hinhAnh'],
                    $qty,
                    $unitPrice,
                    isset($p['khuyenMai']) ? (int)$p['khuyenMai'] : 0,
                    $subtotal
                );
                // reduce stock and log
                $inventoryModel->adjustStock($p['id'], -$qty, 'export', 'Order ' . $orderId);
            }

            // Optionally store applied discount in order metadata - the schema doesn't have a field so we skip storing.
            // Record discount usage if applicable
            if ($discountRow && !empty($discountRow['id']) && !empty($userId)) {
                try {
                    $discountModel->recordUsage($discountRow['id'], $userId);
                } catch (Exception $e) {
                    // ignore errors recording usage
                }
            }

            // Clear cart (session + DB) and pending discount
            if (isset($_SESSION['user'])) {
                $cartModel = $cartModel ?: $this->model('CartModel');
                $cartModel->clearCart($_SESSION['user']['id']);
            }
            unset($_SESSION['cart']);
            unset($_SESSION['discount_pending']);

            // Gửi mail xác nhận đơn COD
            $orderMailData = [
                'id' => $orderId,
                'maOrder' => $orderCode,
                'tongTien' => $finalTotal,
                'nguoiNhan' => $receiver,
                'email' => $email,
                'dienThoai' => $phone,
                'diaChi' => $address,
                'info' => 'requesting',
                'transaction_info' => 'pending'
            ];
            $mailDetails = $orderDetailModel->getOrderDetails($orderId);
            if (!empty($email)) {
                $subject = 'Đặt hàng thành công - ' . ($orderCode ?: $orderId);
                $body = MailService::buildOrderCreatedBody($orderMailData, $mailDetails, 'Thanh toán tiền mặt (COD)');
                MailService::send($email, $subject, $body);
            }

            header('Location: ' . APP_URL . '/Order/success/' . $orderId);
            exit;
        }

        // GET: render form
        $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
        if ($cartModel) {
            $_SESSION['cart'] = $cartModel->getCartItemsByUser($_SESSION['user']['id']);
            $cart = $_SESSION['cart'];
        }
        $items = [];
        $total = 0;
        $productModel = $this->model('ProductModel');
        foreach ($cart as $id => $qty) {
            $product = $productModel->find('sp', $id);
            if (!$product) continue;
            $giaGoc = $product['giaXuat'];
            $khuyenMai = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
            $giaSauSale = $giaGoc;
            if ($khuyenMai > 0) $giaSauSale = $giaGoc * (100 - $khuyenMai) / 100;
            $subtotal = $giaSauSale * $qty;
            $total += $subtotal;
            $items[] = ['product' => $product, 'qty' => $qty, 'unitPrice' => $giaSauSale, 'subtotal' => $subtotal];
        }

        // If there is a pending discount in session, prepare discountInfo for the view
        $discountInfo = null;
        if (isset($_SESSION['discount_pending'])) {
            $discountInfo = ['code' => $_SESSION['discount_pending']['code'], 'amount' => $_SESSION['discount_pending']['amount']];
        }

        require_once './views/home.php';
        $this->view('front/CheckoutView', ['items' => $items, 'total' => $total, 'discountInfo' => $discountInfo]);
    }

    /**
     * Hiển thị trang thành công của đơn hàng
     * @param string|null $orderId
     * @return void
     */
    public function success($orderId = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!$orderId) {
            header('Location: ' . APP_URL . '/Home/show');
            exit;
        }
        $orderModel = $this->model('OrderModel');
        $order = $orderModel->find('orders', $orderId);
        $orderDetailModel = $this->model('OrderDetailModel');
        $details = $orderDetailModel->getOrderDetails($orderId);

        // enrich details with provider info when possible
        $productModel = $this->model('ProductModel');
        $nccModel = $this->model('NhaCungCapModel');
        foreach ($details as &$d) {
            if (!empty($d['idSP'])) {
                $prod = $productModel->find('sp', $d['idSP']);
                if ($prod && !empty($prod['idNCC'])) {
                    $prov = $nccModel->getById($prod['idNCC']);
                    $d['provider'] = $prov;
                }
            }
        }
        unset($d);

        require_once './views/home.php';
        $this->view('front/OrderSuccessView', ['order' => $order, 'details' => $details]);
    }

    /**
     * Hiển thị lịch sử đơn hàng cho người dùng hiện tại (yêu cầu đăng nhập)
     * @return void
     */
    public function history()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user'])) {
            $return = APP_URL . '/Order/history';
            header('Location: ' . APP_URL . '/Auth/login?return=' . urlencode($return));
            exit;
        }

        $orderModel = $this->model('OrderModel');
        $userId = $_SESSION['user']['id'];
        $orders = $orderModel->getOrdersByUser($userId);
        require_once './views/home.php';
        $this->view('front/OrderHistoryView', ['orders' => $orders, 'email' => $_SESSION['user']['email']]);
    }

    /**
     * Hiển thị chi tiết đơn hàng cho người dùng hiện tại (yêu cầu đăng nhập)
     * @param string|null $orderId
     * @return void
     */
    public function detail($orderId = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user'])) {
            $return = APP_URL . '/Order/detail/' . $orderId;
            header('Location: ' . APP_URL . '/Auth/login?return=' . urlencode($return));
            exit;
        }

        if (!$orderId) {
            header('Location: ' . APP_URL . '/Order/history');
            exit;
        }
        $orderModel = $this->model('OrderModel');
        $order = $orderModel->find('orders', $orderId);
        $orderDetailModel = $this->model('OrderDetailModel');
        $details = $orderDetailModel->getOrderDetails($orderId);

        // attach provider info per detail
        $productModel = $this->model('ProductModel');
        $nccModel = $this->model('NhaCungCapModel');
        foreach ($details as &$d) {
            if (!empty($d['idSP'])) {
                $prod = $productModel->find('sp', $d['idSP']);
                if ($prod && !empty($prod['idNCC'])) {
                    $prov = $nccModel->getById($prod['idNCC']);
                    $d['provider'] = $prov;
                }
            }
        }
        unset($d);

        require_once './views/home.php';
        $this->view('front/OrderView', ['order' => $order, 'details' => $details]);
    }

    // Admin: list orders
    public function adminList()
    {
        $this->requireAdminRole([1,2]);

        $model = $this->model('OrderModel');
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
        $dateFrom = isset($_GET['from']) ? $_GET['from'] : null;
        $dateTo = isset($_GET['to']) ? $_GET['to'] : null;
        $res = $model->getAllOrders($page, $perPage, $keyword, $status, $sort, $dateFrom, $dateTo);
        $poModel = $this->model('PurchaseOrderModel');
        $poPage = isset($_GET['po_page']) ? max(1, (int)$_GET['po_page']) : 1;
        $poPer = isset($_GET['po_per']) ? max(1, (int)$_GET['po_per']) : 15;
        $poStatus = isset($_GET['po_status']) ? $_GET['po_status'] : '';
        $poSupplier = isset($_GET['po_supplier']) ? $_GET['po_supplier'] : '';
        $poFrom = isset($_GET['po_from']) ? $_GET['po_from'] : null;
        $poTo = isset($_GET['po_to']) ? $_GET['po_to'] : null;
        $purchaseOrders = $poModel->search($poSupplier, $poStatus, $poFrom, $poTo, $poPage, $poPer);

        $this->view('admin', [
            'page' => 'OrderAdminView',
            'orders' => $res['data'],
            'total' => $res['total'],
            'page_num' => $page,
            'per_page' => $perPage,
            'purchase_orders' => $purchaseOrders['data'],
            'po_total' => $purchaseOrders['total'],
            'po_page' => $poPage,
            'po_per' => $poPer,
            'filters' => [
                'keyword' => $keyword,
                'status' => $status,
                'sort' => $sort,
                'from' => $dateFrom,
                'to' => $dateTo,
                'po_status' => $poStatus,
                'po_supplier' => $poSupplier,
                'po_from' => $poFrom,
                'po_to' => $poTo
            ]
        ]);
    }

    // Admin: update info field (POST)
    public function updateInfo()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_URL . '/Order/adminList'); exit; }
        $this->requireAdminRole([1,2]);

        $orderId = isset($_POST['order_id']) ? $_POST['order_id'] : null;
        $info = isset($_POST['info']) ? $_POST['info'] : null;
        if (!$orderId || !$info) { header('Location: ' . APP_URL . '/Order/adminList'); exit; }

        $model = $this->model('OrderModel');
        $current = $model->find('orders', $orderId);
        $updated = $model->updateInfo($orderId, $info);
        if ($current && $current['info'] !== 'cancelled' && $info === 'cancelled') {
            $detailModel = $this->model('OrderDetailModel');
            $inventoryModel = $this->model('InventoryModel');
            $details = $detailModel->getOrderDetails($orderId);
            foreach ($details as $d) {
                $inventoryModel->adjustStock($d['idSP'], (int)$d['soLuong'], 'adjust', 'Cancel order ' . $orderId);
            }
        }
        if ($updated && $current && (($current['info'] ?? null) !== $info)) {
            $detailModel = $this->model('OrderDetailModel');
            $details = $detailModel->getOrderDetails($orderId);
            $orderForMail = $model->find('orders', $orderId);
            if (!empty($orderForMail['email'])) {
                $subject = 'Cập nhật trạng thái đơn hàng - ' . (($orderForMail['maOrder'] ?? '') ?: $orderId);
                $body = MailService::buildStatusChangedBody($orderForMail, $details, $current['info'] ?? null);
                MailService::send($orderForMail['email'], $subject, $body);
            }
        }
        header('Location: ' . APP_URL . '/Order/adminList');
        exit;
    }

    // Admin detail view
    public function adminDetail($orderId = null)
    {
        $this->requireAdminRole([1,2]);
        if (!$orderId) { header('Location: ' . APP_URL . '/Order/adminList'); exit; }

        $orderModel = $this->model('OrderModel');
        $order = $orderModel->find('orders', $orderId);
        $orderDetailModel = $this->model('OrderDetailModel');
        $details = $orderDetailModel->getOrderDetails($orderId);

        // attach provider info per detail
        $productModel = $this->model('ProductModel');
        $nccModel = $this->model('NhaCungCapModel');
        foreach ($details as &$d) {
            if (!empty($d['idSP'])) {
                $prod = $productModel->find('sp', $d['idSP']);
                if ($prod && !empty($prod['idNCC'])) {
                    $prov = $nccModel->getById($prod['idNCC']);
                    $d['provider'] = $prov;
                }
            }
        }
        unset($d);

        $this->view('admin', [ 'page' => 'OrderDetailView', 'order' => $order, 'details' => $details ] );
    }
}


