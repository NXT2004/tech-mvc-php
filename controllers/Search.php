<?php
require_once "app/Controller.php";

class Search extends Controller
{
    public function index()
    {
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        $type = isset($_GET['type']) && $_GET['type'] !== '' ? $_GET['type'] : null;
        $supplier = isset($_GET['supplier']) && $_GET['supplier'] !== '' ? $_GET['supplier'] : null;
        $inStock = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
        $priceFrom = isset($_GET['price_from']) && $_GET['price_from'] !== '' ? (float)$_GET['price_from'] : null;
        $priceTo = isset($_GET['price_to']) && $_GET['price_to'] !== '' ? (float)$_GET['price_to'] : null;
        $sort = isset($_GET['sort']) ? $_GET['sort'] : null;
        $hideFilters = isset($_GET['hide_filters']) && $_GET['hide_filters'] == '1';

        // pagination
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 24;

        $productModel = new ProductModel();
        $productTypeModel = new ProductTypeModel();
        $supplierModel = new NhaCungCapModel();

        // Server-side validation: if both priceFrom and priceTo provided, require priceFrom < priceTo
        if ($priceFrom !== null && $priceTo !== null) {
            if (!($priceFrom < $priceTo)) {
                // AJAX request -> return JSON error
                if (isset($_GET['ajax']) && $_GET['ajax']) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'price_range', 'message' => 'Giá "Từ" phải nhỏ hơn Giá "Đến".']);
                    return;
                }
                // Non-AJAX -> redirect back to search page with error flag
                $redirectUrl = APP_URL . '/?url=Search/index';
                $qs = [];
                if ($q !== '') $qs['q'] = $q;
                $qs['error'] = 'price_range';
                $redirectUrl .= '&' . http_build_query($qs);
                header('Location: ' . $redirectUrl);
                exit();
            }
        }

        $searchResult = $productModel->search($q, $type, $priceFrom, $priceTo, $sort, $page, $perPage, $supplier, $inStock);

        // Defensive handling: ensure $searchResult is an array and provide defaults for missing keys
        if (is_array($searchResult)) {
            $data = isset($searchResult['data']) && is_array($searchResult['data']) ? $searchResult['data'] : [];
            $total = isset($searchResult['total']) && is_numeric($searchResult['total']) ? (int)$searchResult['total'] : 0;
        } else {
            $data = [];
            $total = 0;
        }

        $products = [];
        foreach ($data as $product) {
            $giaGoc = $product['giaXuat'];
            $khuyenMai = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
            $gia = $giaGoc;
            if ($khuyenMai > 0) $gia = $giaGoc * (100 - $khuyenMai) / 100;
            $products[] = [
                'id' => $product['id'],
                'image' => !empty($product['hinhAnh']) ? 'public/' . $product['hinhAnh'] : 'public/img/products/default.png',
                'name' => $product['tenSP'],
                'price' => $gia,
                'priceBeforeSale' => $giaGoc,
                'sale' => $khuyenMai,
                'qty' => isset($product['soLuong']) ? (int)$product['soLuong'] : 0
            ];
        }

        $types = $productTypeModel->getAllTypes();
        $suppliers = $supplierModel->getAll();

        // build pagination meta
        $totalPages = $perPage > 0 ? (int)ceil($total / $perPage) : 1;

        $responseData = [
            'products' => $products,
            'q' => $q,
            'types' => $types,
            'suppliers' => $suppliers,
            'filter' => [
                'type' => $type,
                'supplier' => $supplier,
                'in_stock' => $inStock,
                'price_from' => $priceFrom,
                'price_to' => $priceTo,
                'sort' => $sort
            ],
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => $totalPages],
            'hideFilters' => $hideFilters
        ];

        if (isset($_GET['ajax']) && $_GET['ajax']) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($responseData);
            return;
        }

        $this->renderFrontView('front/SearchResults', $responseData, [
            'seoTitle' => $q !== '' ? ('Tìm kiếm: ' . $q) : 'Tìm kiếm sản phẩm',
        ]);
    }
}
