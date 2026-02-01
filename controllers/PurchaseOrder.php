<?php
require_once "app/Controller.php";

class PurchaseOrder extends Controller
{
    private function ensureAdmin()
    {
        $this->requireAdminRole([1,2]);
    }

    private function redirectToCreate($message = null)
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($message) $_SESSION['po_error'] = $message;
        header('Location: ' . APP_URL . '/PurchaseOrder/createPage');
        exit;
    }

    // Logging helper for purchase order actions
    private function logPurchaseOrder($level, $message, $data = null)
    {
        try {
            $logFile = __DIR__ . '/../logs/purchase_order_create.log';
            $dir = dirname($logFile);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $entry = '[' . date('c') . '] ' . strtoupper($level) . ' - ' . $message;
            if ($data !== null) {
                $entry .= ' | ' . rtrim(json_encode($data, JSON_UNESCAPED_UNICODE));
            }
            $entry .= PHP_EOL;
            @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // swallow logging errors to avoid breaking flow
        }
    }

    public function createPage()
    {
        $this->ensureAdmin();
        $nccModel = $this->model('NhaCungCapModel');
        $suppliers = $nccModel->getAll();

        $productModel = $this->model('ProductModel');
        $productsBySupplier = [];
        foreach ($suppliers as $s) {
            if (!empty($s['id'])) {
                $productsBySupplier[$s['id']] = $productModel->getBySupplier($s['id']);
            }
        }

        $typeModel = $this->model('ProductTypeModel');
        $types = $typeModel->getAllTypes();

        $this->view('admin', [
            'page' => 'PurchaseOrderCreateView',
            'suppliers' => $suppliers,
            'productsBySupplier' => $productsBySupplier,
            'productTypes' => $types
        ]);
    }

    public function create()
    {
        $this->ensureAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirectToCreate();
        }

        $this->logPurchaseOrder('info', 'create() called', ['method' => $_SERVER['REQUEST_METHOD'], 'post_keys' => array_keys($_POST)]);

        $expected = isset($_POST['expected_date']) ? $_POST['expected_date'] : null;
        $note = isset($_POST['note']) ? $_POST['note'] : null;

        $supplierId = isset($_POST['supplier_id']) ? trim($_POST['supplier_id']) : '';

        $newSupplier = isset($_POST['new_supplier']) ? $_POST['new_supplier'] : [];
        if (!empty($newSupplier['id']) && !empty($newSupplier['tenNCC'])) {
            $this->logPurchaseOrder('info', 'Detected new_supplier payload', ['new_supplier' => $newSupplier]);
             $supplierId = $newSupplier['id'];
             $nccModel = $this->model('NhaCungCapModel');
             $inserted = $nccModel->insert(
                 $newSupplier['id'],
                 $newSupplier['tenNCC'],
                 $newSupplier['email'] ?? null,
                 $newSupplier['dienThoai'] ?? null,
                 $newSupplier['diaChi'] ?? null,
                 $newSupplier['website'] ?? null,
                 $newSupplier['moTa'] ?? null
             );
            if (!$inserted) {
                $this->logPurchaseOrder('error', 'Failed to insert new supplier', ['supplier_id' => $newSupplier['id']]);
                $this->redirectToCreate('Không thể thêm nhà cung cấp mới.');
            } else {
                $this->logPurchaseOrder('info', 'Inserted new supplier', ['supplier_id' => $newSupplier['id']]);
            }
         }

         if (empty($supplierId)) {
            $this->logPurchaseOrder('warning', 'No supplier selected');
             $this->redirectToCreate('Vui lòng chọn nhà cung cấp.');
         }

         $productIds = isset($_POST['product_id']) ? $_POST['product_id'] : [];
         $quantities = isset($_POST['quantity']) ? $_POST['quantity'] : [];
         $costPrices = isset($_POST['cost_price']) ? $_POST['cost_price'] : [];

         $newProductPayload = isset($_POST['new_products']) ? $_POST['new_products'] : [];
         $newProducts = [];
         if (!empty($newProductPayload['id'])) {
             foreach ($newProductPayload['id'] as $idx => $pid) {
                 $pid = trim($pid);
                 if ($pid === '') continue;
                 $newProducts[$pid] = [
                     'idLoaiSP' => $newProductPayload['idLoaiSP'][$idx] ?? null,
                     'tenSP' => $newProductPayload['tenSP'][$idx] ?? '',
                     'giaXuat' => isset($newProductPayload['giaXuat'][$idx]) ? (float)$newProductPayload['giaXuat'][$idx] : 0,
                     'khuyenMai' => isset($newProductPayload['khuyenMai'][$idx]) ? (int)$newProductPayload['khuyenMai'][$idx] : 0,
                     'moTaSP' => $newProductPayload['moTaSP'][$idx] ?? ''
                 ];
             }
            $this->logPurchaseOrder('info', 'Parsed new_products payload', ['new_products_count' => count($newProducts)]);
         }

         $items = [];
         $productModel = $this->model('ProductModel');
         foreach ($productIds as $idx => $pid) {
             $pid = trim($pid);
             $qty = isset($quantities[$idx]) ? (int)$quantities[$idx] : 0;
             $cost = isset($costPrices[$idx]) ? (float)$costPrices[$idx] : 0;
             if (empty($pid) || $qty <= 0) continue;

            $this->logPurchaseOrder('info', 'Processing item', ['pid' => $pid, 'qty' => $qty, 'cost' => $cost]);
             if (isset($newProducts[$pid])) {
                 $np = $newProducts[$pid];
                 if (empty($np['idLoaiSP']) || empty($np['tenSP'])) {
                    $this->logPurchaseOrder('error', 'Missing information for new product', ['pid' => $pid, 'np' => $np]);
                    $this->redirectToCreate('Thiếu thông tin sản phẩm mới cho ' . $pid);
                 }
                 ob_start();
                 $created = $productModel->insert(
                     $np['idLoaiSP'],
                     $pid,
                     $np['tenSP'],
                     '',
                     0,
                     $cost,
                     $np['giaXuat'],
                     $np['khuyenMai'],
                     $np['moTaSP'],
                     date('Y-m-d'),
                     $supplierId
                 );
                 ob_end_clean();
                if (!$created) {
                    $this->logPurchaseOrder('error', 'Failed to create new product', ['pid' => $pid]);
                    $this->redirectToCreate('Không thể thêm sản phẩm ' . $pid);
                } else {
                    $this->logPurchaseOrder('info', 'Created new product', ['pid' => $pid]);
                }
             } else {
                 $existing = $productModel->find('sp', $pid);
                 if (!$existing) {
                    $this->logPurchaseOrder('error', 'Product not found', ['pid' => $pid]);
                    $this->redirectToCreate('Sản phẩm ' . $pid . ' không tồn tại.');
                 }
                 if (($existing['idNCC'] ?? '') !== $supplierId) {
                    $this->logPurchaseOrder('error', 'Product supplier mismatch', ['pid' => $pid, 'existing_supplier' => $existing['idNCC'] ?? null, 'selected_supplier' => $supplierId]);
                    $this->redirectToCreate('Sản phẩm ' . $pid . ' không thuộc nhà cung cấp đã chọn.');
                 }
             }

             $items[] = [
                 'product_id' => $pid,
                 'quantity' => $qty,
                 'cost_price' => $cost
             ];
         }

         if (empty($items)) {
            $this->logPurchaseOrder('warning', 'No valid items provided for PO');
             $this->redirectToCreate('Vui lòng nhập ít nhất một sản phẩm hợp lệ.');
         }

         $poModel = $this->model('PurchaseOrderModel');
         $poModel->createOrder($supplierId, $expected, $note, $items);

        $this->logPurchaseOrder('info', 'Purchase order created', ['supplierId' => $supplierId, 'items_count' => count($items)]);

         header('Location: ' . APP_URL . '/Order/adminList#tab-po');
         exit;
     }

    public function detail($id = null)
    {
        $this->ensureAdmin();
        if (!$id) {
            header('Location: ' . APP_URL . '/Order/adminList');
            exit;
        }
        $poModel = $this->model('PurchaseOrderModel');
        $order = $poModel->getById($id);
        if (!$order) {
            header('Location: ' . APP_URL . '/Order/adminList');
            exit;
        }
        $this->view('admin', ['page' => 'PurchaseOrderDetailView', 'purchaseOrder' => $order]);
    }

    public function updateStatus()
    {
        $this->ensureAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/Order/adminList');
            exit;
        }
        $id = isset($_POST['po_id']) ? $_POST['po_id'] : null;
        $status = isset($_POST['status']) ? $_POST['status'] : null;
        if (!$id || !$status) {
            header('Location: ' . APP_URL . '/Order/adminList');
            exit;
        }
        $poModel = $this->model('PurchaseOrderModel');
        $poModel->updateStatus($id, $status);
        header('Location: ' . APP_URL . '/Order/adminList');
        exit;
    }

    public function addSupplierAjax()
    {
        // Ensure admin and POST
        $this->ensureAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Content-Type: application/json');
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            exit;
        }

        $this->logPurchaseOrder('info', 'addSupplierAjax called', ['post_keys' => array_keys($_POST)]);

        $id = isset($_POST['id']) ? trim($_POST['id']) : '';
        $tenNCC = isset($_POST['tenNCC']) ? trim($_POST['tenNCC']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : null;
        $dienThoai = isset($_POST['dienThoai']) ? trim($_POST['dienThoai']) : null;
        $diaChi = isset($_POST['diaChi']) ? trim($_POST['diaChi']) : null;
        $website = isset($_POST['website']) ? trim($_POST['website']) : null;
        $moTa = isset($_POST['moTa']) ? trim($_POST['moTa']) : null;

        header('Content-Type: application/json');

        if ($id === '' || $tenNCC === '') {
            $this->logPurchaseOrder('warning', 'addSupplierAjax missing required fields', ['id' => $id, 'tenNCC' => $tenNCC]);
            echo json_encode(['success' => false, 'message' => 'Thiếu thông tin bắt buộc.']);
            exit;
        }

        $nccModel = $this->model('NhaCungCapModel');
        $existing = $nccModel->getById($id);
        if ($existing) {
            $this->logPurchaseOrder('info', 'addSupplierAjax existing supplier', ['id' => $id]);
            // already exists - return success but indicate existing
            echo json_encode(['success' => true, 'existing' => true, 'supplier' => $existing]);
            exit;
        }

        $inserted = $nccModel->insert($id, $tenNCC, $email, $dienThoai, $diaChi, $website, $moTa);
        if (!$inserted) {
            $this->logPurchaseOrder('error', 'addSupplierAjax failed to insert', ['id' => $id]);
            echo json_encode(['success' => false, 'message' => 'Không thể thêm nhà cung cấp mới.']);
            exit;
        }

        $supplier = $nccModel->getById($id);
        $this->logPurchaseOrder('info', 'addSupplierAjax inserted supplier', ['supplier' => $supplier]);
        echo json_encode(['success' => true, 'supplier' => $supplier]);
        exit;
    }
}
