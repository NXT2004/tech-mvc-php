<?php
require_once "app/Controller.php";

class Cart extends Controller
{
    /**
     * Hiển thị giỏ hàng
     * @return void
     */
    public function show()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $alert = isset($_SESSION['cart_alert']) ? $_SESSION['cart_alert'] : null;
        unset($_SESSION['cart_alert']);

        $cart = [];
        // If user logged in, load cart from DB and sync to session
        if (isset($_SESSION['user'])) {
            $userId = $_SESSION['user']['id'];
            $cartModel = $this->model('CartModel');
            $dbCart = $cartModel->getCartItemsByUser($userId);
            // if session cart exists (guest) and dbCart empty, persist session cart
            if (isset($_SESSION['cart']) && !empty($_SESSION['cart']) && empty($dbCart)) {
                $cartModel->saveCartItems($userId, $_SESSION['cart']);
                $dbCart = $_SESSION['cart'];
            }
            // session should reflect DB cart for logged-in user
            $_SESSION['cart'] = $dbCart;
            $cart = $_SESSION['cart'] ?? [];
        } else {
            // guest
            $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
        }

        $items = [];
        $total = 0.0;
        $warnings = [];

        $productModel = $this->model('ProductModel');

        foreach ($cart as $id => $qty) {
            $product = $productModel->find('sp', $id);
            if (!$product) continue;

            $available = isset($product['soLuong']) ? (int)$product['soLuong'] : 0;
            if ($available <= 0) {
                $warnings[] = 'Sản phẩm "' . ($product['tenSP'] ?? $id) . '" đã hết hàng.';
            } elseif ($qty > $available) {
                $warnings[] = 'Số lượng "' . ($product['tenSP'] ?? $id) . '" vượt quá tồn kho (còn ' . $available . ').';
            }

            $giaGoc = $product['giaXuat'];
            $khuyenMai = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
            $giaSauSale = $giaGoc;
            if ($khuyenMai > 0) {
                $giaSauSale = $giaGoc * (100 - $khuyenMai) / 100;
            }

            $subtotal = $giaSauSale * $qty;
            $total += $subtotal;

            $items[] = [
                'id' => $product['id'],
                'tenSP' => $product['tenSP'],
                'image' => !empty($product['hinhAnh']) ? 'public/' . $product['hinhAnh'] : 'public/img/products/default.png',
                'price' => $giaSauSale,
                'priceBefore' => $giaGoc,
                'sale' => $khuyenMai,
                'quantity' => $qty,
                'subtotal' => $subtotal,
                'available' => $available,
            ];
        }

        require_once './views/home.php';
        $finalAlert = $alert;
        if (!$finalAlert && !empty($warnings)) {
            $finalAlert = implode(' ', $warnings);
        }
        $this->view('front/CartView', ['items' => $items, 'total' => $total, 'alert' => $finalAlert]);
    }

    /**
     * Thêm sản phẩm vào giỏ
     * @param string|null $id
     * @return void
     */
    public function add($id = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!$id) {
            header('Location: ' . APP_URL . '/Home/show');
            exit;
        }

        $productModel = $this->model('ProductModel');
        $product = $productModel->find('sp', $id);
        if (!$product) {
            header('Location: ' . APP_URL . '/Home/show');
            exit;
        }

        $stock = isset($product['soLuong']) ? (int)$product['soLuong'] : 0;
        if ($stock <= 0) {
            $_SESSION['cart_alert'] = 'Sản phẩm "' . ($product['tenSP'] ?? $id) . '" đã hết hàng.';
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }

        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        $currentQty = isset($_SESSION['cart'][$id]) ? (int)$_SESSION['cart'][$id] : 0;
        $newQty = $currentQty + 1;
        if ($newQty > $stock) {
            $newQty = $stock;
            $_SESSION['cart_alert'] = 'Số lượng "' . ($product['tenSP'] ?? $id) . '" được điều chỉnh theo tồn kho (' . $stock . ').';
        }
        $_SESSION['cart'][$id] = $newQty;

        // if user logged in, persist to DB as well
        if (isset($_SESSION['user'])) {
            $cartModel = $this->model('CartModel');
            $cartModel->setItemQuantity($_SESSION['user']['id'], $id, $newQty);
            // ensure session reflects DB
            $_SESSION['cart'] = $cartModel->getCartItemsByUser($_SESSION['user']['id']);
        }

        header('Location: ' . APP_URL . '/Cart/show');
        exit;
    }

    /**
     * Xóa sản phẩm khỏi giỏ
     * @param string|null $id
     * @return void
     */
    public function delete($id = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!$id) {
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }

        if (isset($_SESSION['cart'][$id])) {
            unset($_SESSION['cart'][$id]);
        }

        // if user logged in, remove from DB too
        if (isset($_SESSION['user'])) {
            $cartModel = $this->model('CartModel');
            $cartModel->removeItem($_SESSION['user']['id'], $id);
            // ensure session reflects DB
            $_SESSION['cart'] = $cartModel->getCartItemsByUser($_SESSION['user']['id']);
        }

        header('Location: ' . APP_URL . '/Cart/show');
        exit;
    }

    /**
     * Cập nhật số lượng sản phẩm trong giỏ
     * @return void
     */
    public function updateQuantity()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }

        $id = isset($_POST['product_id']) ? $_POST['product_id'] : null;
        $qty = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
        $qty = max(1, $qty);

        if (!$id) {
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }

        $productModel = $this->model('ProductModel');
        $product = $productModel->find('sp', $id);
        if (!$product) {
            $_SESSION['cart_alert'] = 'Sản phẩm không tồn tại.';
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }

        $stock = isset($product['soLuong']) ? (int)$product['soLuong'] : 0;
        if ($stock <= 0) {
            // remove item if no stock
            if (isset($_SESSION['cart'][$id])) {
                unset($_SESSION['cart'][$id]);
            }
            if (isset($_SESSION['user'])) {
                $cartModel = $this->model('CartModel');
                $cartModel->setItemQuantity($_SESSION['user']['id'], $id, 0);
            }
            $_SESSION['cart_alert'] = 'Sản phẩm "' . ($product['tenSP'] ?? $id) . '" đã hết hàng và bị gỡ khỏi giỏ.';
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }

        if ($qty > $stock) {
            $qty = $stock;
            $_SESSION['cart_alert'] = 'Số lượng "' . ($product['tenSP'] ?? $id) . '" đã được giảm xuống ' . $stock . ' do giới hạn tồn kho.';
        }

        $_SESSION['cart'][$id] = $qty;
        if (isset($_SESSION['user'])) {
            $cartModel = $this->model('CartModel');
            $cartModel->setItemQuantity($_SESSION['user']['id'], $id, $qty);
            $_SESSION['cart'] = $cartModel->getCartItemsByUser($_SESSION['user']['id']);
        }

        header('Location: ' . APP_URL . '/Cart/show');
        exit;
    }

    /**
     * Chuyển đến chi tiết sản phẩm
     * @param string|null $id
     * @return void
     */
    public function detail($id = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!$id) {
            header('Location: ' . APP_URL . '/Cart/show');
            exit;
        }
        header('Location: ' . APP_URL . '/Home/detail/' . $id);
        exit;
    }
}
