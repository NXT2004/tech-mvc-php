<?php

class Controller
{
    /**
     * Render a front-facing page inside the shared site shell.
     * @param string $view
     * @param array $data
     * @param array $layoutOverrides
     * @return void
     */
    protected function renderFrontView($view, $data = [], array $layoutOverrides = [])
    {
        [$normalizedView, $contentFile] = $this->resolveViewFile($view);
        $layout = $this->buildFrontLayoutData($layoutOverrides);
        $pageData = is_array($data) ? $data : [];

        $this->view('home', [
            'layout' => $layout,
            'contentView' => $normalizedView,
            'contentFile' => $contentFile,
            'pageData' => $pageData,
        ]);
    }

    /**
     * Transitional model factory for remaining legacy call sites outside controllers.
     * @deprecated Remove once legacy views stop creating their own dependencies.
     * @param string $model
     * @return object
     */
    public function model($model)
    {
        if (!is_string($model) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $model) !== 1) {
            throw new InvalidArgumentException('Invalid model class name requested.');
        }

        if (!class_exists($model)) {
            throw new RuntimeException(sprintf('Model class "%s" was not found.', $model));
        }

        return new $model();
    }

    /**
     * Render view với dữ liệu
     * @param string $view
     * @param array $data
     * @return void
     */
    public function view($view, $data=array())
    {
        [$normalizedView, $viewFile] = $this->resolveViewFile($view);
        if ($normalizedView === 'admin' && is_array($data) && !isset($data['layout'])) {
            $data = $this->prepareAdminViewPayload($data);
        }

        require $viewFile;
    }

    // ...helper methods for session and CSRF...

    protected function ensureSession()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
    }

    public function generateCsrfToken()
    {
        $this->ensureSession();
        if (empty($_SESSION['csrf_token'])) {
            // random_bytes available in PHP 7+
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrfToken($token)
    {
        $this->ensureSession();
        if (empty($token)) return false;
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    protected function requireLogin($returnUrl = null)
    {
        $this->ensureSession();
        if (!isset($_SESSION['user'])) {
            $return = $returnUrl ? $returnUrl : '';
            $loc = APP_URL . '/Auth/login' . ($return ? '?return=' . urlencode($return) : '');
            header('Location: ' . $loc);
            exit;
        }
    }

    /**
     * Fetch current admin user info from session (if any).
     * @return array|null
     */
    protected function getAdminUser()
    {
        $this->ensureSession();
        return isset($_SESSION['admin_user']) ? $_SESSION['admin_user'] : null;
    }

    /**
     * Default admin landing URL based on role.
     * @param int|null $role
     * @return string
     */
    protected function adminFallbackUrl($role = null)
    {
        $role = ($role === null) ? (int)($this->getAdminUser()['role'] ?? 0) : (int)$role;
        if ($role === 3) {
            return APP_URL . '/Post/show';
        }
        if (in_array($role, [1, 2, 4], true)) {
            return APP_URL . '/Admin/show';
        }
        return APP_URL . '/BackAuth/login';
    }

    /**
     * Ensure an admin user is logged in and has one of the allowed roles.
     * Redirects to an appropriate fallback if not permitted.
     * @param array $allowedRoles
     * @return array admin user data
     */
    protected function requireAdminRole(array $allowedRoles = [1])
    {
        $this->ensureSession();
        $admin = $this->getAdminUser();
        $role = isset($admin['role']) ? (int)$admin['role'] : 0;

        if (!$admin || $role === 0) {
            header('Location: ' . APP_URL . '/BackAuth/login');
            exit;
        }

        if (!empty($allowedRoles) && !in_array($role, $allowedRoles, true)) {
            header('Location: ' . $this->adminFallbackUrl($role));
            exit;
        }

        return $admin;
    }

    /**
     * Normalize and validate a view path.
     * @param string $view
     * @return array{0:string,1:string}
     */
    private function resolveViewFile($view)
    {
        $normalizedView = trim((string)$view, "/\\");
        if ($normalizedView === '' || strpos($normalizedView, '..') !== false) {
            throw new InvalidArgumentException('Invalid view requested.');
        }

        $viewFile = __DIR__ . '/../views/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $normalizedView) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException(sprintf('View "%s" was not found.', $normalizedView));
        }

        return [$normalizedView, $viewFile];
    }

    /**
     * Build the shared data needed by the front shell.
     * @param array $overrides
     * @return array
     */
    private function buildFrontLayoutData(array $overrides = [])
    {
        $this->ensureSession();

        $cartCount = 0;
        if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $quantity) {
                $cartCount += (int)$quantity;
            }
        }

        $homeSettingModel = new HomeSettingModel();
        $settings = $homeSettingModel->getSettings();

        $typeModel = new ProductTypeModel();
        $navTypes = $typeModel->getAllTypes();
        usort($navTypes, static function ($a, $b) {
            return strcasecmp($a['tenLoaiSP'] ?? '', $b['tenLoaiSP'] ?? '');
        });

        $defaults = [
            'currentUrl' => APP_URL . ($_SERVER['REQUEST_URI'] ?? '/Home/show'),
            'seoTitle' => 'VFresh Fruits | Trái cây sạch, giao nhanh, giá tốt',
            'seoDesc' => 'Mua trái cây sạch, tươi mới mỗi ngày tại VFresh Fruits. Giao nhanh, giá tốt, nhiều khuyến mãi và công thức chế biến hấp dẫn.',
            'cartCount' => $cartCount,
            'user' => $_SESSION['user'] ?? null,
            'homeSettings' => $settings,
            'footerSettings' => $settings,
            'siteLogo' => !empty($settings['logo_path']) ? (APP_URL . '/public/' . $settings['logo_path']) : null,
            'navTypes' => $navTypes,
            'typeColumns' => array_chunk($navTypes, 10),
            'searchBaseUrl' => APP_URL . '/?url=Search/index',
            'showHero' => false,
        ];

        return array_merge($defaults, $overrides);
    }

    /**
     * Prepare the admin shell payload from legacy controller data.
     * @param array $data
     * @return array
     */
    private function prepareAdminViewPayload(array $data)
    {
        $page = isset($data['page']) ? (string)$data['page'] : '';
        $pageData = $data;
        unset($pageData['layout'], $pageData['pageFile'], $pageData['pageData']);

        $payload = [
            'layout' => $this->buildAdminLayoutData($page),
            'pageData' => $pageData,
            'pageFile' => null,
        ];

        if ($page !== '') {
            [, $payload['pageFile']] = $this->resolveViewFile('back/' . $page);
        }

        return array_merge($data, $payload);
    }

    /**
     * Build the shared data needed by the admin shell.
     * @param string $currentPage
     * @return array
     */
    private function buildAdminLayoutData($currentPage)
    {
        $admin = $this->requireAdminRole([1, 2, 3, 4]);
        $role = isset($admin['role']) ? (int)$admin['role'] : 0;
        $currentPage = (string)$currentPage;
        $fallbackUrl = $this->adminFallbackUrl($role);

        $allowedPages = [
            'StatsView' => [1, 2, 4],
            'ProductTypeView' => [1, 2],
            'ProductView' => [1, 2],
            'NhaCungCapView' => [1, 2],
            'OrderAdminView' => [1, 2],
            'OrderDetailView' => [1, 2],
            'PurchaseOrderCreateView' => [1, 2],
            'PurchaseOrderDetailView' => [1, 2],
            'DiscountView' => [1, 4],
            'DiscountForm' => [1, 4],
            'PostView' => [1, 3],
            'RatingView' => [1, 3],
            'FeedbackView' => [1, 3],
            'UserView' => [1],
            'UserDetailView' => [1],
            'HomeSettingsView' => [1, 2, 4],
        ];

        if ($currentPage !== '' && isset($allowedPages[$currentPage]) && !in_array($role, $allowedPages[$currentPage], true)) {
            header('Location: ' . $fallbackUrl);
            exit;
        }

        $canStats = in_array($role, [1, 2, 4], true);
        $canHomeSettings = in_array($role, [1, 2, 4], true);
        $canProductType = in_array($role, [1, 2], true);
        $canProduct = in_array($role, [1, 2], true);
        $canSupplier = in_array($role, [1, 2], true);
        $canOrder = in_array($role, [1, 2], true);
        $canDiscount = in_array($role, [1, 4], true);
        $canPost = in_array($role, [1, 3], true);
        $canFeedback = in_array($role, [1, 3], true);
        $canUser = ($role === 1);

        return [
            'admin' => $admin,
            'role' => $role,
            'currentPage' => $currentPage,
            'roleLabel' => [
                1 => 'Quản trị viên',
                2 => 'Quản lý vận hành',
                3 => 'Biên tập viên',
                4 => 'Marketing',
            ][$role] ?? 'Thành viên',
            'logicSteps' => [
                [
                    'label' => 'Tầng 1',
                    'title' => 'Tổng quan & Trang chủ',
                    'desc' => 'Theo dõi số liệu và chỉnh sửa giao diện trang.',
                    'items' => [
                        ['text' => 'Tổng quan', 'href' => APP_URL . '/Admin/show', 'pages' => ['StatsView'], 'hint' => 'Biểu đồ & KPI', 'can' => $canStats],
                        ['text' => 'Trang & Banner', 'href' => APP_URL . '/HomeSettings/show', 'pages' => ['HomeSettingsView'], 'hint' => 'Nội dung trang chủ', 'can' => $canHomeSettings],
                    ],
                ],
                [
                    'label' => 'Tầng 2',
                    'title' => 'Danh mục & Sản phẩm',
                    'desc' => 'Chuẩn hóa danh mục, sản phẩm và nhà cung cấp.',
                    'items' => [
                        ['text' => 'Loại sản phẩm', 'href' => APP_URL . '/ProductType/show', 'pages' => ['ProductTypeView'], 'hint' => 'Cấu trúc danh mục', 'can' => $canProductType],
                        ['text' => 'Sản phẩm', 'href' => APP_URL . '/Product/show', 'pages' => ['ProductView'], 'hint' => 'Kho sản phẩm', 'can' => $canProduct],
                        ['text' => 'Nhà cung cấp', 'href' => APP_URL . '/NhaCungCap/show', 'pages' => ['NhaCungCapView'], 'hint' => 'Nguồn hàng', 'can' => $canSupplier],
                    ],
                ],
                [
                    'label' => 'Tầng 3',
                    'title' => 'Đơn hàng & Nhập kho',
                    'desc' => 'Xử lý đơn bán và phiếu nhập kho.',
                    'items' => [
                        ['text' => 'Đơn hàng', 'href' => APP_URL . '/Order/adminList', 'pages' => ['OrderAdminView', 'OrderDetailView'], 'hint' => 'Trạng thái & giao hàng', 'can' => $canOrder],
                        ['text' => 'Phiếu nhập', 'href' => APP_URL . '/PurchaseOrder/createPage', 'pages' => ['PurchaseOrderCreateView', 'PurchaseOrderDetailView'], 'hint' => 'Nhập hàng & kiểm kho', 'can' => $canOrder],
                    ],
                ],
                [
                    'label' => 'Tầng 4',
                    'title' => 'Marketing & Nội dung',
                    'desc' => 'Ưu đãi, bài viết, phản hồi khách hàng.',
                    'items' => [
                        ['text' => 'Mã giảm giá', 'href' => APP_URL . '/Discount/show', 'pages' => ['DiscountView', 'DiscountForm'], 'hint' => 'Khuyến mãi', 'can' => $canDiscount],
                        ['text' => 'Bài viết', 'href' => APP_URL . '/Post/show', 'pages' => ['PostView'], 'hint' => 'Tin tức & blog', 'can' => $canPost],
                        ['text' => 'Phản hồi & Đánh giá', 'href' => APP_URL . '/Feedback/admin', 'pages' => ['FeedbackView', 'RatingView'], 'hint' => 'CSKH', 'can' => $canFeedback],
                    ],
                ],
                [
                    'label' => 'Tầng 5',
                    'title' => 'Khách hàng & Quyền',
                    'desc' => 'Quản lý người dùng và phân quyền.',
                    'items' => [
                        ['text' => 'Người dùng', 'href' => APP_URL . '/User/adminList', 'pages' => ['UserView', 'UserDetailView'], 'hint' => 'Thông tin & quyền', 'can' => $canUser],
                    ],
                ],
            ],
            'fallbackUrl' => $fallbackUrl,
        ];
    }
}
