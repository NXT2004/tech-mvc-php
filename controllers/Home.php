<?php
require_once "app/Controller.php";

class Home extends Controller
{
    /**
     * Trang chu: render cac module theo thu tu trong home_modules.
     * @return void
     */
    public function show()
    {
        $productModel = $this->model("ProductModel");
        $settingModel = $this->model("HomeSettingModel");
        $postModel = $this->model("PostModel");
        $moduleModel = $this->model("HomeModuleModel");

        $settings = $settingModel->getSettings();
        $modules = $moduleModel->getModules(true);

        // Show hero banner only on homepage
        $showHero = true;

        $modulesForView = [];
        foreach ($modules as $module) {
            $type = isset($module['type']) ? $module['type'] : ($module['config']['type'] ?? 'image');
            $config = isset($module['config']) && is_array($module['config']) ? $module['config'] : [];
            $normalized = [
                'module_key' => $module['module_key'] ?? null,
                'type' => $type,
                'title' => $config['title'] ?? ($module['title'] ?? ''),
                'config' => $config
            ];

            if ($type === 'product_list') {
                $productsRaw = [];
                if (!empty($config['product_ids'])) {
                    $productsRaw = $moduleModel->getProductsByIds($config['product_ids']);
                } else {
                    $search = $productModel->search('', null, null, null, 'date_desc', 1, 10);
                    $productsRaw = isset($search['data']) ? $search['data'] : [];
                }
                $normalized['products'] = $this->mapProductsForView($productsRaw);
            } elseif ($type === 'post_list') {
                if (($config['mode'] ?? 'selected') === 'latest') {
                    $normalized['posts'] = $postModel->getRecentPublished(10);
                } else {
                    $normalized['posts'] = !empty($config['post_ids']) ? $moduleModel->getPostsByIds($config['post_ids']) : [];
                }
            } else {
                $imgPath = !empty($config['image_path']) ? $config['image_path'] : 'img/default.png';
                $normalized['config']['image_path'] = $imgPath;
                $normalized['image_url'] = APP_URL . '/public/' . $imgPath;
            }

            $modulesForView[] = $normalized;
        }

        require_once './views/home.php';
        $this->view("front/HomeView", [
            "modules" => $modulesForView,
            "viewMoreProductsUrl" => APP_URL . '/?url=Search/index&hide_filters=1',
            "settings" => $settings
        ]);
    }

    /**
     * Hien thi chi tiet san pham.
     * @param string $id
     * @return void
     */
    public function detail($id)
    {
        $model = $this->model("ProductModel");
        $product = $model->find('sp', $id);
        $provider = null;
        if ($product && !empty($product['idNCC'])) {
            $nccModel = $this->model('NhaCungCapModel');
            $provider = $nccModel->getById($product['idNCC']);
        }
        if ($product) {
            require_once './views/home.php';
            $this->view("front/ProductDetailView", ["product" => $product, 'provider' => $provider]);
        } else {
            echo "<div class='container py-4'><div class='alert alert-danger'>Không tìm thấy sản phẩm!</div></div>";
        }
    }

    private function mapProductsForView(array $productsRaw)
    {
        $products = [];
        foreach ($productsRaw as $product) {
            $giaGoc = $product['giaXuat'];
            $khuyenMai = isset($product['khuyenMai']) ? (int)$product['khuyenMai'] : 0;
            $gia = $khuyenMai > 0 ? $giaGoc * (100 - $khuyenMai) / 100 : $giaGoc;
            $products[] = [
                'id' => $product['id'],
                'image' => !empty($product['hinhAnh']) ? 'public/' . $product['hinhAnh'] : 'public/img/products/default.png',
                'name' => $product['tenSP'],
                'price' => $gia,
                'priceBeforeSale' => $giaGoc,
                'sale' => $khuyenMai
            ];
        }
        return $products;
    }
}
