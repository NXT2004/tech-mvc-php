<?php
require_once "app/Controller.php";

class HomeSettings extends Controller
{
    // Chỉ cho phép Admin (1) và Quản lý nội dung (3)
    private $allowedRoles = [1, 3];

    public function show()
    {
        $this->requireAdminRole($this->allowedRoles);
        $moduleModel = $this->model("HomeModuleModel");
        $productModel = $this->model("ProductModel");
        $postModel = $this->model("PostModel");
        $infoModel = $this->model("InfoPageModel");

        $modules = $moduleModel->getModules();
        $products = $productModel->getAllProducts();
        $posts = $postModel->getPublished();
        $status = isset($_GET['status']) ? $_GET['status'] : null;
        $activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'home';
        $infoStatus = isset($_GET['info_status']) ? $_GET['info_status'] : null;

        $infoFiles = $infoModel->listPages();
        $activeInfoForFront = $infoModel->getActiveFileName();
        $activeInfoFile = isset($_GET['info_file']) ? $_GET['info_file'] : ($infoFiles[0]['name'] ?? null);
        $infoPage = $activeInfoFile ? $infoModel->readPage($activeInfoFile) : null;

        $this->view("admin", [
            "page" => "HomeSettingsView",
            "products" => $products,
            "posts" => $posts,
            "modules" => $modules,
            "status" => $status,
            "activeTab" => $activeTab,
            "infoStatus" => $infoStatus,
            "infoFiles" => $infoFiles,
            "infoPage" => $infoPage,
            "activeInfoFile" => $activeInfoFile,
            "activeInfoForFront" => $activeInfoForFront,
            "productLayouts" => [
                'grid' => 'Lưới',
                'carousel' => 'Trượt ngang',
                'spotlight' => 'Spotlight'
            ],
            "imageModes" => [
                'fill' => 'Fill',
                'sketch' => 'Sketch',
                'contain' => 'Contain'
            ],
            "postModes" => [
                'selected' => 'Mặc định (chỉ bài đã chọn)',
                'latest' => 'Bài viết mới'
            ]
        ]);
    }

    public function save()
    {
        $this->requireAdminRole($this->allowedRoles);
        $moduleModel = $this->model("HomeModuleModel");

        $payload = [];
        if (!empty($_POST['modules_payload'])) {
            $decoded = json_decode($_POST['modules_payload'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        // Handle uploads for image modules keyed by module_key
        if (!empty($_FILES['module_files']['name']) && is_array($_FILES['module_files']['name'])) {
            foreach ($payload as &$module) {
                $key = $module['module_key'] ?? null;
                if (!$key) continue;

                if (isset($_FILES['module_files']['error'][$key]) &&
                    $_FILES['module_files']['error'][$key] === UPLOAD_ERR_OK) {
                    $uploadedPath = $this->storeModuleImage('module_files', $key);
                    if ($uploadedPath) {
                        if (!isset($module['config']) || !is_array($module['config'])) {
                            $module['config'] = [];
                        }
                        $module['config']['image_path'] = $uploadedPath;
                    }
                }
            }
            unset($module);
        }

        $moduleModel->saveModules($payload);

        $tab = isset($_POST['active_tab']) ? $_POST['active_tab'] : 'home';
        header('Location: ' . APP_URL . '/HomeSettings/show?status=saved&tab=' . urlencode($tab));
        exit;
    }

    public function saveInfo()
    {
        $this->requireAdminRole($this->allowedRoles);
        $infoModel = $this->model("InfoPageModel");
        $content = isset($_POST['info_content']) ? $_POST['info_content'] : '';
        $currentFile = isset($_POST['info_current_file']) ? $_POST['info_current_file'] : null;
        $mode = isset($_POST['info_save_mode']) ? $_POST['info_save_mode'] : 'update';

        $result = $infoModel->savePage($content, $currentFile, $mode === 'new');
        $file = isset($result['name']) ? $result['name'] : '';
        header('Location: ' . APP_URL . '/HomeSettings/show?tab=info&info_file=' . urlencode($file) . '&info_status=saved');
        exit;
    }

    public function deleteInfo()
    {
        $this->requireAdminRole($this->allowedRoles);
        $infoModel = $this->model("InfoPageModel");
        $file = isset($_POST['info_file']) ? $_POST['info_file'] : null;
        $status = ($file && $infoModel->deletePage($file)) ? 'deleted' : 'error';

        header('Location: ' . APP_URL . '/HomeSettings/show?tab=info&info_status=' . $status);
        exit;
    }

    public function setInfoActive()
    {
        $this->requireAdminRole($this->allowedRoles);
        $infoModel = $this->model("InfoPageModel");
        $file = isset($_POST['info_file']) ? $_POST['info_file'] : null;
        $status = ($file && $infoModel->setActiveFileName($file)) ? 'activated' : 'error';
        header('Location: ' . APP_URL . '/HomeSettings/show?tab=info&info_status=' . $status . '&info_file=' . urlencode((string)$file));
        exit;
    }

    public function uploadInfoImage()
    {
        $this->requireAdminRole($this->allowedRoles);
        header('Content-Type: application/json');

        $infoModel = $this->model("InfoPageModel");
        $file = isset($_POST['info_file']) ? $_POST['info_file'] : null;
        if (!$file || empty($_FILES['info_image'])) {
            echo json_encode(['status' => 'error', 'message' => 'Thiếu file hoặc tên trang.']);
            return;
        }
        $path = $infoModel->saveImage($_FILES['info_image'], $file);
        if ($path) {
            echo json_encode(['status' => 'ok', 'url' => APP_URL . '/public/' . $path]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Không lưu được ảnh. Lưu trang trước khi tải ảnh.']);
        }
        exit;
    }

    private function storeModuleImage($field, $key)
    {
        if (!isset($_FILES[$field]['tmp_name'][$key])) return null;
        $tmp = $_FILES[$field]['tmp_name'][$key];
        if (!is_uploaded_file($tmp)) return null;

        $uploadDir = 'public/img/home/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $original = $_FILES[$field]['name'][$key] ?? 'module.jpg';
        $safeName = preg_replace('/[^a-zA-Z0-9_\.\-]/', '_', basename($original));
        $fileName = uniqid('module_', true) . '_' . $safeName;
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($tmp, $targetFile)) {
            return 'img/home/' . $fileName;
        }

        return null;
    }
}
