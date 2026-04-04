<?php
require_once "app/Controller.php";

class Rating extends Controller
{
    // list ratings for a product (render partial or JSON)
    public function listByProduct($productId = null)
    {
        if (!$productId && isset($_GET['product_id'])) $productId = $_GET['product_id'];
        if (!$productId) {
            echo json_encode(['data' => [], 'total' => 0]);
            return;
        }

        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 10;

        $model = new RatingModel();
        $res = $model->listByProduct($productId, $page, $perPage, true);

        // if requested as JSON
        if (isset($_GET['format']) && $_GET['format'] === 'json') {
            header('Content-Type: application/json');
            echo json_encode($res);
            return;
        }

        $this->renderFrontView('front/partials/RatingList', [
            'ratings' => $res['data'],
            'ratingTotal' => $res['total'],
            'ratingPage' => $page,
            'ratingPerPage' => $perPage,
            'ratingPageUrl' => APP_URL . '/Rating/listByProduct/' . rawurlencode($productId),
        ], [
            'seoTitle' => 'Đánh giá sản phẩm',
        ]);
    }

    // submit a rating (POST)
    public function submit()
    {
        $this->ensureSession();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL);
            exit;
        }

        // require login
        if (!isset($_SESSION['user'])) {
            $_SESSION['rating_error'] = 'Vui lòng đăng nhập để gửi đánh giá.';
            $productId = isset($_POST['product_id']) ? $_POST['product_id'] : '';
            header('Location: ' . APP_URL . '/Auth/login?return=' . urlencode(APP_URL . '/Home/detail/' . $productId . '#product-ratings'));
            exit;
        }

        // verify CSRF token
        $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
        if (!$this->verifyCsrfToken($token)) {
            $_SESSION['rating_error'] = 'Yêu cầu không hợp lệ.';
            $productId = isset($_POST['product_id']) ? $_POST['product_id'] : '';
            header('Location: ' . APP_URL . '/Home/detail/' . $productId . '#product-ratings');
            exit;
        }

        $productId = isset($_POST['product_id']) ? $_POST['product_id'] : null;
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $title = isset($_POST['title']) ? trim($_POST['title']) : null;
        $comment = isset($_POST['comment']) ? trim($_POST['comment']) : null;

        if (!$productId || $rating < 1 || $rating > 5) {
            // invalid input
            $_SESSION['rating_error'] = 'Vui lòng chọn số sao hợp lệ.';
            header('Location: ' . APP_URL . '/Home/detail/' . $productId . '#product-ratings');
            exit;
        }

        // handle uploads
        $savedFiles = [];
        if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
            $uploadDir = __DIR__ . '/../public/uploads/ratings/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $tmp = $_FILES['images']['tmp_name'][$i];
                $name = $_FILES['images']['name'][$i];
                $size = $_FILES['images']['size'][$i];

                // basic validation
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp);
                finfo_close($finfo);
                $allowed = ['image/jpeg', 'image/png', 'image/webp'];
                if (!in_array($mime, $allowed)) continue;
                if ($size > 2 * 1024 * 1024) continue; // 2MB limit

                $ext = pathinfo($name, PATHINFO_EXTENSION);
                $dstName = 'rating_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $dstPath = $uploadDir . $dstName;
                if (move_uploaded_file($tmp, $dstPath)) {
                    // store relative path from project root for retrieval
                    $relPath = 'public/uploads/ratings/' . $dstName;
                    $savedFiles[] = $relPath;
                }
            }
        }

        $model = new RatingModel();
        $userId = isset($_SESSION['user']) ? $_SESSION['user']['id'] : null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $id = $model->insertRating([
            'product_id' => $productId,
            'user_id' => $userId,
            'rating' => $rating,
            'title' => $title,
            'comment' => $comment,
            'ip_address' => $ip,
            'is_visible' => 0 // default to hidden until admin approval
        ], $savedFiles);

        if ($id === false) {
            $_SESSION['rating_error'] = 'Không thể lưu đánh giá, vui lòng thử lại.';
        } else {
            $_SESSION['rating_success'] = 'Cảm ơn bạn đã đánh giá! Đánh giá của bạn sẽ được quản trị viên duyệt.';
        }

        header('Location: ' . APP_URL . '/Home/detail/' . $productId . '#product-ratings');
        exit;
    }

    public function average($productId = null)
    {
        if (!$productId && isset($_GET['product_id'])) $productId = $_GET['product_id'];
        if (!$productId) {
            header('Content-Type: application/json');
            echo json_encode(['average' => 0, 'count' => 0]);
            return;
        }
        $model = new RatingModel();
        $res = $model->getAverage($productId);
        header('Content-Type: application/json');
        echo json_encode($res);
    }

    // Admin: list and manage
    public function adminList()
    {
        $this->requireAdminRole([1,3]);
        $model = new RatingModel();
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 15;
        $productId = isset($_GET['product_id']) ? $_GET['product_id'] : null;
        $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
        $visibleParam = isset($_GET['visible']) ? $_GET['visible'] : '';
        $visible = ($visibleParam === '' || $visibleParam === null) ? '' : (int)$visibleParam;
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_desc';

        $res = $model->listAll($page, $perPage, $keyword, $productId, $visible, $sort);

        // Render inside admin layout so navbar and permissions are applied by views/admin.php
        $this->view('admin', [
            'page' => 'RatingView',
            'ratings' => $res['data'],
            'total' => $res['total'],
            'page_num' => $page,
            'per_page' => $perPage,
            'filters' => [
                'product_id' => $productId,
                'keyword' => $keyword,
                'visible' => $visibleParam,
                'sort' => $sort
            ]
        ]);
    }

    public function hide()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/'); exit;
        }
        $this->requireAdminRole([1,3]);
        $ratingId = isset($_POST['rating_id']) ? $_POST['rating_id'] : null;
        $action = isset($_POST['action']) ? $_POST['action'] : 'hide';
        if (!$ratingId) { header('Location: ' . APP_URL . '/Rating/adminList'); exit; }
        $flag = ($action === 'show') ? 1 : 0;
        $model = new RatingModel();
        $model->hideRating($ratingId, $flag);
        header('Location: ' . APP_URL . '/Rating/adminList');
        exit;
    }

    public function delete()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . APP_URL . '/'); exit; }
        $this->requireAdminRole([1,3]);
        $ratingId = isset($_POST['rating_id']) ? $_POST['rating_id'] : null;
        if (!$ratingId) { header('Location: ' . APP_URL . '/Rating/adminList'); exit; }
        $model = new RatingModel();
        $model->deleteRating($ratingId);
        header('Location: ' . APP_URL . '/Rating/adminList');
        exit;
    }
}
