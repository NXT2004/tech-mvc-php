<?php
require_once __DIR__ . '/../app/Controller.php';
require_once __DIR__ . '/../app/config.php';
class NhaCungCap extends Controller
{
    private function ensureAdmin()
    {
        $this->requireAdminRole([1,2]);
    }

    public function show()
    {
        $this->ensureAdmin();
        $model = $this->model('NhaCungCapModel');
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $status = isset($_GET['status']) ? $_GET['status'] : 'all';
        $status = in_array($status, ['all','active','inactive'], true) ? $status : 'all';
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'created_desc';
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;
        $hasContract = isset($_GET['contract']) ? $_GET['contract'] : '';

        $result = $model->searchSuppliers($keyword, $status, $page, $perPage, $sort, $hasContract);
        $this->view('admin', [
            'page' => 'NhaCungCapView',
            'nccData' => $result['data'],
            'filters' => [
                'keyword' => $keyword,
                'status' => $status,
                'sort' => $sort,
                'page' => $page,
                'per_page' => $perPage,
                'total' => $result['total'],
                'contract' => $hasContract
            ]
        ]);
    }

    public function insert()
    {
        $this->ensureAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = trim($_POST['id']);
            $tenNCC = trim($_POST['tenNCC']);
            $email = trim($_POST['email'] ?? '') ?: null;
            $dienThoai = trim($_POST['dienThoai'] ?? '') ?: null;
            $diaChi = trim($_POST['diaChi'] ?? '') ?: null;
            $website = trim($_POST['website'] ?? '') ?: null;
            $moTa = trim($_POST['moTa'] ?? '') ?: null;
            $trangThai = in_array($_POST['trangThai'] ?? 'active', ['active','inactive']) ? $_POST['trangThai'] : 'active';

            $model = $this->model('NhaCungCapModel');
            $model->insert($id, $tenNCC, $email, $dienThoai, $diaChi, $website, $moTa, $trangThai);
        }
        header('Location: ' . APP_URL . '/NhaCungCap/show');
        exit;
    }

    public function update()
    {
        $this->ensureAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = trim($_POST['id']);
            $tenNCC = trim($_POST['tenNCC']);
            $email = trim($_POST['email'] ?? '') ?: null;
            $dienThoai = trim($_POST['dienThoai'] ?? '') ?: null;
            $diaChi = trim($_POST['diaChi'] ?? '') ?: null;
            $website = trim($_POST['website'] ?? '') ?: null;
            $moTa = trim($_POST['moTa'] ?? '') ?: null;
            $trangThai = in_array($_POST['trangThai'] ?? 'active', ['active','inactive']) ? $_POST['trangThai'] : 'active';
            $hopDong = isset($_POST['hopDong_old']) ? $_POST['hopDong_old'] : null;
            // upload hợp đồng nếu có
            if (isset($_FILES['hopDongFile']) && $_FILES['hopDongFile']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'public/contracts/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = uniqid('contract_') . '_' . basename($_FILES['hopDongFile']['name']);
                $targetFile = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['hopDongFile']['tmp_name'], $targetFile)) {
                    $hopDong = 'contracts/' . $fileName;
                }
            }

            $model = $this->model('NhaCungCapModel');
            $model->update($id, $tenNCC, $email, $dienThoai, $diaChi, $website, $moTa, $trangThai, $hopDong);
        }
        header('Location: ' . APP_URL . '/NhaCungCap/show');
        exit;
    }

    public function delete($id = null)
    {
        $this->ensureAdmin();
        if (!$id && isset($_GET['id'])) $id = $_GET['id'];
        if ($id) {
            // Xóa toàn bộ sản phẩm thuộc NCC này trước để tránh vướng tồn kho/inventory
            $productModel = $this->model('ProductModel');
            $products = $productModel->getBySupplier($id);
            if (!empty($products)) {
                foreach ($products as $p) {
                    if (!empty($p['id'])) {
                        $productModel->deleteWithRelations($p['id']);
                    }
                }
            }
            $model = $this->model('NhaCungCapModel');
            $model->delete('nhacungcap', $id);
        }
        header('Location: ' . APP_URL . '/NhaCungCap/show');
        exit;
    }
}
