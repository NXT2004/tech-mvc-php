<?php
require_once __DIR__ . '/../app/Controller.php';
require_once __DIR__ . '/../app/config.php';

class Discount extends Controller
{
    public function show()
    {
        $this->requireAdminRole([1,4]);

        $model = new DiscountModel();
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'start_desc';
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;
        $list = $model->searchDiscounts($keyword, $status, $sort, $page, $perPage);
        $this->view('admin', [
            'page' => 'DiscountView',
            'discounts' => $list['data'],
            'total' => $list['total'],
            'page_num' => $page,
            'per_page' => $perPage,
            'filters' => [
                'keyword' => $keyword,
                'status' => $status,
                'sort' => $sort
            ]
        ]);
    }

    public function create()
    {
        $this->requireAdminRole([1,4]);

        $model = new DiscountModel();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'id' => trim($_POST['id']),
                'tenKM' => trim($_POST['tenKM']),
                'loaiKM' => $_POST['loaiKM'],
                'giaTri' => $_POST['giaTri'],
                'total_uses' => isset($_POST['total_uses']) ? max(-1, (int)$_POST['total_uses']) : -1,
                'per_user_limit' => isset($_POST['per_user_limit']) ? max(-1, (int)$_POST['per_user_limit']) : 1,
                'ngayBatDau' => $_POST['ngayBatDau'] ?: null,
                'ngayketThuc' => $_POST['ngayketThuc'] ?: null,
                'trangThai' => $_POST['trangThai'] ?: 'active'
            ];
            $ok = $model->create($data);

            // Save linked items if provided
            $products = isset($_POST['products']) ? $_POST['products'] : [];
            $categories = isset($_POST['categories']) ? $_POST['categories'] : [];
            $suppliers = isset($_POST['suppliers']) ? $_POST['suppliers'] : [];
            if ($ok) {
                $dm = new DiscountModel();
                $dm->setLinkedProducts($data['id'], $products);
                $dm->setLinkedCategories($data['id'], $categories);
                $dm->setLinkedSuppliers($data['id'], $suppliers);
            }
            header('Location: ' . APP_URL . '/Discount/show');
            exit;
        }

        // show create form
        $this->view('admin', array_merge(
            ['page' => 'DiscountForm'],
            $this->buildDiscountFormViewData('create', null)
        ));
    }

    public function edit($id = null)
    {
        $this->requireAdminRole([1,4]);

        $model = new DiscountModel();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'tenKM' => trim($_POST['tenKM']),
                'loaiKM' => $_POST['loaiKM'],
                'giaTri' => $_POST['giaTri'],
                'total_uses' => isset($_POST['total_uses']) ? max(-1, (int)$_POST['total_uses']) : -1,
                'per_user_limit' => isset($_POST['per_user_limit']) ? max(-1, (int)$_POST['per_user_limit']) : 1,
                'ngayBatDau' => $_POST['ngayBatDau'] ?: null,
                'ngayketThuc' => $_POST['ngayketThuc'] ?: null,
                'trangThai' => $_POST['trangThai'] ?: 'active'
            ];
            $ok = $model->update($id, $data);

            // Save linked items
            $products = isset($_POST['products']) ? $_POST['products'] : [];
            $categories = isset($_POST['categories']) ? $_POST['categories'] : [];
            $suppliers = isset($_POST['suppliers']) ? $_POST['suppliers'] : [];
            if ($ok) {
                $dm = new DiscountModel();
                $dm->setLinkedProducts($id, $products);
                $dm->setLinkedCategories($id, $categories);
                $dm->setLinkedSuppliers($id, $suppliers);
            }
            header('Location: ' . APP_URL . '/Discount/show');
            exit;
        }

        $row = $model->findByCode($id);
        $this->view('admin', array_merge(
            ['page' => 'DiscountForm'],
            $this->buildDiscountFormViewData('edit', $row)
        ));
    }

    public function delete($id)
    {
        $this->requireAdminRole([1,4]);

        $model = new DiscountModel();
        $model->deleteByCode($id);
        header('Location: ' . APP_URL . '/Discount/show');
        exit;
    }

    // AJAX validate discount
    public function validateAjax()
    {
        // Expect POST: code, total
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
            exit;
        }
        $code = isset($_POST['code']) ? trim($_POST['code']) : '';
        $total = isset($_POST['total']) ? (float)$_POST['total'] : 0.0;

        // Build items list from session cart if available
        if (session_status() === PHP_SESSION_NONE) session_start();
        $items = [];
        $productModel = new ProductModel();
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $pid => $qty) {
                $p = $productModel->find('sp', $pid);
                if (!$p) continue;
                $giaGoc = $p['giaXuat'];
                $km = isset($p['khuyenMai']) ? (int)$p['khuyenMai'] : 0;
                $price = $giaGoc;
                if ($km > 0) $price = $giaGoc * (100 - $km) / 100.0;
                $items[] = ['product_id' => $p['id'], 'quantity' => $qty, 'price' => $price, 'category_id' => $p['idLoaiSP'] ?? null, 'supplier_id' => $p['idNCC'] ?? null];
            }
        }

        $userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;

        $model = new DiscountModel();
        $res = $model->validateCodeExtended($code, $total, $items, $userId);

        header('Content-Type: application/json');
        if ($res['ok']) {
            // save pending discount in session
            $_SESSION['discount_pending'] = ['code' => $code, 'amount' => $res['amount'], 'discount' => $res['discount']];
            echo json_encode(['ok' => true, 'amount' => $res['amount'], 'message' => 'Áp dụng mã thành công.']);
            exit;
        } else {
            unset($_SESSION['discount_pending']);
            echo json_encode(['ok' => false, 'message' => $res['message']]);
            exit;
        }
    }

    /**
     * Build the data needed by the discount form without loading models in the view.
     * @param string $mode
     * @param array|null $discount
     * @return array
     */
    private function buildDiscountFormViewData($mode, $discount)
    {
        $productModel = new ProductModel();
        $typeModel = new ProductTypeModel();
        $supplierModel = new NhaCungCapModel();

        $linkedProducts = [];
        $linkedCategories = [];
        $linkedSuppliers = [];

        if ($mode === 'edit' && $discount) {
            $discountModel = new DiscountModel();
            $linkedProducts = $discountModel->getLinkedProducts($discount['id']);
            $linkedCategories = $discountModel->getLinkedCategories($discount['id']);
            $linkedSuppliers = $discountModel->getLinkedSuppliers($discount['id']);
        }

        return [
            'mode' => $mode,
            'discount' => $discount,
            'products' => method_exists($productModel, 'getAllProducts') ? $productModel->getAllProducts() : [],
            'types' => method_exists($typeModel, 'getAllTypes') ? $typeModel->getAllTypes() : [],
            'suppliers' => method_exists($supplierModel, 'getAll') ? $supplierModel->getAll() : [],
            'linkedProducts' => $linkedProducts,
            'linkedCategories' => $linkedCategories,
            'linkedSuppliers' => $linkedSuppliers,
        ];
    }
}
