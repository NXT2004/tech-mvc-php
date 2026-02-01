<?php
require_once "app/Controller.php";
require_once __DIR__ . '/../app/MailService.php';

class Wishlist extends Controller
{
    public function index()
    {
        $this->show();
    }

    /**
     * Trang danh sách yêu thích của người dùng
     * @return void
     */
    public function show()
    {
        $this->requireLogin(APP_URL . '/Wishlist/show');
        $user = $_SESSION['user'];

        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        $type = isset($_GET['type']) && $_GET['type'] !== '' ? $_GET['type'] : null;
        $supplier = isset($_GET['supplier']) && $_GET['supplier'] !== '' ? $_GET['supplier'] : null;
        $hasDiscount = !empty($_GET['promo']);
        $sort = isset($_GET['sort']) ? $_GET['sort'] : null;

        $wishlistModel = $this->model('WishlistModel');
        $typesModel = $this->model('ProductTypeModel');
        $supplierModel = $this->model('NhaCungCapModel');

        $itemsRaw = $wishlistModel->listItems($user['id'], [
            'q' => $q,
            'type' => $type,
            'supplier' => $supplier,
            'has_discount' => $hasDiscount,
            'sort' => $sort
        ]);

        $items = [];
        foreach ($itemsRaw as $row) {
            $giaGoc = isset($row['giaXuat']) ? (float)$row['giaXuat'] : 0;
            $km = isset($row['khuyenMai']) ? (int)$row['khuyenMai'] : 0;
            $giaSau = $row['effective_price'] ?? ($giaGoc * (100 - $km) / 100);
            $items[] = [
                'product_id' => $row['product_id'],
                'name' => $row['tenSP'],
                'category' => $row['category_name'] ?? $row['idLoaiSP'],
                'supplier' => $row['supplier_name'] ?? $row['idNCC'],
                'price' => $giaSau,
                'original_price' => $giaGoc,
                'discount' => $km,
                'image' => !empty($row['hinhAnh']) ? 'public/' . $row['hinhAnh'] : 'public/img/products/default.png',
                'note' => $row['note'] ?? '',
                'added_at' => $row['added_at'] ?? ''
            ];
        }

        $types = $typesModel->getAllTypes();
        $suppliers = $supplierModel->getAll();

        $alert = isset($_SESSION['wishlist_alert']) ? $_SESSION['wishlist_alert'] : null;
        unset($_SESSION['wishlist_alert']);

        require_once './views/home.php';
        $this->view('front/WishlistView', [
            'items' => $items,
            'types' => $types,
            'suppliers' => $suppliers,
            'filter' => [
                'q' => $q,
                'type' => $type,
                'supplier' => $supplier,
                'promo' => $hasDiscount,
                'sort' => $sort
            ],
            'alert' => $alert
        ]);
    }

    /**
     * Thêm sản phẩm vào danh sách yêu thích
     * @param string|null $productId
     * @return void
     */
    public function add($productId = null)
    {
        $this->requireLogin(APP_URL . '/Wishlist/show');
        if (!$productId) {
            header('Location: ' . APP_URL . '/Wishlist/show');
            exit;
        }

        $productModel = $this->model('ProductModel');
        $product = $productModel->find('sp', $productId);
        if (!$product) {
            $_SESSION['wishlist_alert'] = 'Sản phẩm không tồn tại.';
            header('Location: ' . APP_URL . '/Wishlist/show');
            exit;
        }

        $wishlistModel = $this->model('WishlistModel');
        $ok = $wishlistModel->addItem($_SESSION['user']['id'], $productId);
        $_SESSION['wishlist_alert'] = $ok ? 'Đã thêm vào danh sách yêu thích.' : 'Không thể thêm vào danh sách yêu thích.';

        // Nếu sản phẩm đang có khuyến mại thì gửi email thông báo ngay
        $km = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
        if ($ok && $km > 0) {
            $userEmail = $_SESSION['user']['email'] ?? null;
            if (!$userEmail) {
                $userModel = $this->model('UserModel');
                $userData = $userModel->getById($_SESSION['user']['id']);
                $userEmail = $userData['email'] ?? null;
            }
            if ($userEmail) {
                $giaGoc = isset($product['giaXuat']) ? (float)$product['giaXuat'] : 0;
                $giaSau = $giaGoc * (100 - $km) / 100;
                $subject = 'Sản phẩm yêu thích đang giảm ' . $km . '%';
                $body = '<p>Chào ' . htmlspecialchars($_SESSION['user']['username'] ?? '', ENT_QUOTES, 'UTF-8') . ',</p>'
                    . '<p>Sản phẩm <strong>' . htmlspecialchars($product['tenSP'] ?? $productId, ENT_QUOTES, 'UTF-8') . '</strong> trong danh sách yêu thích đang có khuyến mại.</p>'
                    . '<p>Giá ưu đãi: <strong>' . number_format($giaSau, 0, ',', '.') . 'đ</strong>'
                    . ' (Giá gốc: ' . number_format($giaGoc, 0, ',', '.') . 'đ, giảm ' . $km . '%)</p>'
                    . '<p>Xem sản phẩm tại: <a href="' . APP_URL . '/Home/detail/' . urlencode($productId) . '">' . APP_URL . '/Home/detail/' . htmlspecialchars($productId) . '</a></p>';
                MailService::send($userEmail, $subject, $body);
            }
        }

        header('Location: ' . APP_URL . '/Wishlist/show');
        exit;
    }

    /**
     * Xóa sản phẩm khỏi danh sách yêu thích
     * @param string|null $productId
     * @return void
     */
    public function remove($productId = null)
    {
        $this->requireLogin(APP_URL . '/Wishlist/show');
        if (!$productId) {
            header('Location: ' . APP_URL . '/Wishlist/show');
            exit;
        }
        $wishlistModel = $this->model('WishlistModel');
        $wishlistModel->removeItem($_SESSION['user']['id'], $productId);
        $_SESSION['wishlist_alert'] = 'Đã xóa sản phẩm khỏi danh sách yêu thích.';
        header('Location: ' . APP_URL . '/Wishlist/show');
        exit;
    }
}
