<?php
require_once "app/Controller.php";
require_once __DIR__ . '/../app/MailService.php';

class Product extends Controller
{
    /**
     * Hiển thị trang quản lý sản phẩm
     * @return void
     */
    public function show()
    {
        $this->requireAdminRole([1,2]);
        $obj = $this->model("ProductModel");
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $catFilter = isset($_GET['cat']) ? $_GET['cat'] : null;
        $supplierFilter = isset($_GET['supplier']) ? $_GET['supplier'] : null;
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;
        $createdFrom = isset($_GET['created_from']) ? $_GET['created_from'] : null;
        $createdTo = isset($_GET['created_to']) ? $_GET['created_to'] : null;
        $res = $obj->search($keyword, $catFilter, null, null, $sort, $page, $perPage, $supplierFilter, false, $createdFrom, $createdTo);
        $data = $res['data'];
        $typeObj = $this->model("ProductTypeModel");
        $productTypes = $typeObj->getAllTypes();
        $nccObj = $this->model('NhaCungCapModel');
        $providers = $nccObj->getAll();
        // Inventory data
        $invModel = $this->model('InventoryModel');
        $lowStock = isset($_GET['low']) && $_GET['low'] == '1';
        $stockTable = $invModel->getStockTable($catFilter, $lowStock, 10);
        $histPage = isset($_GET['hist_page']) ? max(1, (int)$_GET['hist_page']) : 1;
        $histPer = isset($_GET['hist_per']) ? max(1, (int)$_GET['hist_per']) : 15;
        $histProduct = isset($_GET['hist_product']) ? $_GET['hist_product'] : null;
        $histType = isset($_GET['hist_type']) ? $_GET['hist_type'] : null;
        $histFrom = isset($_GET['hist_from']) ? $_GET['hist_from'] : null;
        $histTo = isset($_GET['hist_to']) ? $_GET['hist_to'] : null;
        $history = $invModel->getHistoryFiltered([
            'product_id' => null,
            'product_name' => $histProduct,
            'change_type' => $histType,
            'date_from' => $histFrom,
            'date_to' => $histTo,
            'page' => $histPage,
            'per_page' => $histPer,
        ]);
        $this->view("admin", [
            "page" => "ProductView",
            "productData" => $data,
            "productTypes" => $productTypes,
            "providers" => $providers,
            "stockTable" => $stockTable,
            "stockHistory" => $history,
            "filters" => [
                'keyword' => $keyword,
                'cat' => $catFilter,
                'supplier' => $supplierFilter,
                'sort' => $sort,
                'page' => $page,
                'per_page' => $perPage,
                'total' => $res['total'],
                'created_from' => $createdFrom,
                'created_to' => $createdTo
            ]
        ]);
    }

    /**
     * Thêm sản phẩm mới từ form POST
     * @return void
     */
    public function insert()
    {
        $this->requireAdminRole([1,2]);
        if ($_POST)
        {
            $hinhAnhPath = '';
            if (isset($_FILES['hinhAnhFile']) && $_FILES['hinhAnhFile']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'public/img/products/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = uniqid() . '_' . basename($_FILES['hinhAnhFile']['name']);
                $targetFile = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['hinhAnhFile']['tmp_name'], $targetFile)) {
                    $hinhAnhPath = 'img/products/' . $fileName;
                }
            }
            $obj = $this->model("ProductModel");
            $createdAt = date('Y-m-d');
            $obj->insert(
                $_POST["idLoaiSP"],
                $_POST["id"],
                $_POST["tenSP"],
                $hinhAnhPath,
                $_POST["soLuong"],
                $_POST["giaNhap"],
                $_POST["giaXuat"],
                $_POST["khuyenMai"],
                $_POST["moTaSP"],
                $createdAt,
                isset($_POST['idNCC']) && $_POST['idNCC'] !== '' ? $_POST['idNCC'] : null
            );
            // sync inventory
            $invModel = $this->model('InventoryModel');
            $invModel->setStock($_POST["id"], $_POST["soLuong"], 'init product');
        }
        header("Location: ?url=Product/show");
        exit();
    }

    /**
     * Cập nhật sản phẩm từ form POST
     * @return void
     */
    public function update()
    {
        $this->requireAdminRole([1,2]);
        if ($_POST)
        {
            $hinhAnhPath = $_POST["hinhAnh"];
            if (isset($_FILES['hinhAnhFile']) && $_FILES['hinhAnhFile']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'public/img/products/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = uniqid() . '_' . basename($_FILES['hinhAnhFile']['name']);
                $targetFile = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['hinhAnhFile']['tmp_name'], $targetFile)) {
                    $hinhAnhPath = 'img/products/' . $fileName;
                }
            }
            $obj = $this->model("ProductModel");
            $oldProduct = $obj->find('sp', $_POST["id"]);
            $obj->update(
                $_POST["id"],
                $_POST["idLoaiSP"],
                $_POST["tenSP"],
                $hinhAnhPath,
                $_POST["soLuong"],
                $_POST["giaNhap"],
                $_POST["giaXuat"],
                $_POST["khuyenMai"],
                $_POST["moTaSP"],
                isset($_POST['idNCC']) && $_POST['idNCC'] !== '' ? $_POST['idNCC'] : null
            );
            $invModel = $this->model('InventoryModel');
            $invModel->setStock($_POST["id"], $_POST["soLuong"], 'update product');

            // Gửi email cho người dùng đã lưu sản phẩm vào wishlist khi có khuyến mại mới
            $newKm = isset($_POST["khuyenMai"]) ? (int)$_POST["khuyenMai"] : 0;
            $oldKm = isset($oldProduct['khuyenMai']) ? (int)$oldProduct['khuyenMai'] : 0;
            if ($newKm > 0 && $newKm !== $oldKm) {
                $wishlistModel = $this->model('WishlistModel');
                $watchers = $wishlistModel->getUsersWatchingProduct($_POST["id"]);
                if (!empty($watchers)) {
                    $giaGoc = isset($_POST["giaXuat"]) ? (float)$_POST["giaXuat"] : 0;
                    $giaSau = $giaGoc * (100 - $newKm) / 100;
                    $productName = $_POST["tenSP"];
                    $productUrl = APP_URL . '/Home/detail/' . urlencode($_POST["id"]);
                    foreach ($watchers as $u) {
                        if (empty($u['email'])) continue;
                        $username = htmlspecialchars($u['username'] ?? '', ENT_QUOTES, 'UTF-8');
                        $subject = 'Sản phẩm yêu thích đang giảm ' . $newKm . '%';
                        $body = '<p>Chào ' . $username . ',</p>'
                            . '<p>Sản phẩm <strong>' . htmlspecialchars($productName, ENT_QUOTES, 'UTF-8') . '</strong> trong danh sách yêu thích của bạn đang có khuyến mại.</p>'
                            . '<p>Giá ưu đãi: <strong>' . number_format($giaSau, 0, ',', '.') . 'đ</strong> (Giá gốc: ' . number_format($giaGoc, 0, ',', '.') . 'đ)</p>'
                            . '<p>Xem chi tiết tại: <a href="' . $productUrl . '">' . $productUrl . '</a></p>';
                        MailService::send($u['email'], $subject, $body);
                    }
                }
            }
        }
        header("Location: ?url=Product/show");
        exit();
    }

    /**
     * Xóa sản phẩm theo id
     * @param string $id
     * @return void
     */
    public function delete($id)
    {
        $this->requireAdminRole([1,2]);
        if ($id !== null)
        {
            $obj = $this->model("ProductModel");
            $obj->deleteWithRelations($id);
        }
        header("Location: ?url=Product/show");
        exit();
    }
}
