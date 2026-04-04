<?php
require_once "app/Controller.php";

class Feedback extends Controller
{
    /**
     * Front: Hiển thị form gửi phản hồi (không cần đăng nhập)
     */
    public function show()
    {
        $this->ensureSession();
        $model = new FeedbackModel();
        $categories = $model->getActiveCategories();
        $token = $this->generateCsrfToken();
        $success = $_SESSION['feedback_success'] ?? null;
        $error = $_SESSION['feedback_error'] ?? null;
        unset($_SESSION['feedback_success'], $_SESSION['feedback_error']);

        $this->renderFrontView('front/FeedbackView', [
            'categories' => $categories,
            'csrfToken' => $token,
            'success' => $success,
            'error' => $error,
            'currentUser' => $_SESSION['user'] ?? null,
        ], [
            'seoTitle' => 'Liên hệ',
        ]);
    }

    /**
     * Front: Lưu phản hồi
     */
    public function submit()
    {
        $this->ensureSession();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/Feedback/show');
            exit;
        }
        $token = $_POST['csrf_token'] ?? null;
        if (!$this->verifyCsrfToken($token)) {
            $_SESSION['feedback_error'] = 'Yêu cầu không hợp lệ, vui lòng thử lại.';
            header('Location: ' . APP_URL . '/Feedback/show');
            exit;
        }

        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $message = isset($_POST['message']) ? trim($_POST['message']) : '';
        $categoryId = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;

        if ($title === '' || $message === '') {
            $_SESSION['feedback_error'] = 'Vui lòng nhập tiêu đề và nội dung phản hồi.';
            header('Location: ' . APP_URL . '/Feedback/show');
            exit;
        }

        $model = new FeedbackModel();
        $userId = isset($_SESSION['user']['id']) ? $_SESSION['user']['id'] : null;
        $ok = $model->insertFeedback([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'title' => $title,
            'message' => $message,
            'status' => 'pending',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);

        if ($ok) {
            $_SESSION['feedback_success'] = 'Cảm ơn bạn đã gửi phản hồi! Chúng tôi sẽ xem xét sớm nhất.';
        } else {
            $_SESSION['feedback_error'] = 'Không thể lưu phản hồi, vui lòng thử lại.';
        }

        header('Location: ' . APP_URL . '/Feedback/show');
        exit;
    }

    /**
     * Admin: Trang quản lý phản hồi & đánh giá
     */
    public function admin()
    {
        $this->requireAdminRole([1,3]);
        $model = new FeedbackModel();
        $model->ensureSeedCategories();
        $ratingModel = new RatingModel();

        $activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'feedback';
        $feedbackTab = isset($_GET['fb_tab']) ? $_GET['fb_tab'] : 'list';

        // feedback filters
        $fKeyword = isset($_GET['f_q']) ? trim($_GET['f_q']) : '';
        $fStatus = isset($_GET['f_status']) ? $_GET['f_status'] : '';
        $fFrom = isset($_GET['f_from']) ? $_GET['f_from'] : '';
        $fTo = isset($_GET['f_to']) ? $_GET['f_to'] : '';
        $fUserType = isset($_GET['f_user']) ? $_GET['f_user'] : '';
        $fSort = isset($_GET['f_sort']) ? $_GET['f_sort'] : 'date_desc';
        $fPage = isset($_GET['f_page']) ? max(1, (int)$_GET['f_page']) : 1;
        $fPerPage = isset($_GET['f_per_page']) ? max(1, (int)$_GET['f_per_page']) : 15;
        $fCategory = isset($_GET['f_category']) ? $_GET['f_category'] : '';

        $feedbackList = $model->listFeedback($fPage, $fPerPage, [
            'keyword' => $fKeyword,
            'status' => $fStatus,
            'from' => $fFrom,
            'to' => $fTo,
            'user_type' => $fUserType,
            'sort' => $fSort,
            'category_id' => $fCategory !== '' ? $fCategory : null,
        ]);

        // categories
        $catKeyword = isset($_GET['cat_q']) ? trim($_GET['cat_q']) : '';
        $catSort = isset($_GET['cat_sort']) ? $_GET['cat_sort'] : 'title_asc';
        $categories = $model->listCategories($catKeyword, $catSort);
        $activeCategories = $model->getActiveCategories();

        // ratings
        $rKeyword = isset($_GET['r_q']) ? trim($_GET['r_q']) : '';
        $rProduct = isset($_GET['r_product']) ? $_GET['r_product'] : null;
        $rVisibleParam = isset($_GET['r_visible']) ? $_GET['r_visible'] : '';
        $rSort = isset($_GET['r_sort']) ? $_GET['r_sort'] : 'date_desc';
        $rPage = isset($_GET['r_page']) ? max(1, (int)$_GET['r_page']) : 1;
        $rPerPage = isset($_GET['r_per_page']) ? max(1, (int)$_GET['r_per_page']) : 15;
        $ratingsRes = $ratingModel->listAll($rPage, $rPerPage, $rKeyword, $rProduct, $rVisibleParam, $rSort);
        $adminMsg = $_SESSION['feedback_admin_msg'] ?? null;
        unset($_SESSION['feedback_admin_msg']);

        $this->view('admin', [
            'page' => 'FeedbackView',
            'admin_msg' => $adminMsg,
            'active_tab' => $activeTab,
            'feedback_tab' => $feedbackTab,
            'feedback' => $feedbackList['data'],
            'feedback_total' => $feedbackList['total'],
            'feedback_page' => $fPage,
            'feedback_per_page' => $fPerPage,
            'feedback_filters' => [
                'keyword' => $fKeyword,
                'status' => $fStatus,
                'from' => $fFrom,
                'to' => $fTo,
                'user_type' => $fUserType,
                'sort' => $fSort,
                'category_id' => $fCategory,
            ],
            'categories' => $categories,
            'active_categories' => $activeCategories,
            'cat_filters' => [
                'keyword' => $catKeyword,
                'sort' => $catSort,
            ],
            'ratings' => $ratingsRes['data'],
            'rating_total' => $ratingsRes['total'],
            'rating_page' => $rPage,
            'rating_per_page' => $rPerPage,
            'rating_filters' => [
                'keyword' => $rKeyword,
                'product_id' => $rProduct,
                'visible' => $rVisibleParam,
                'sort' => $rSort,
            ],
        ]);
    }

    /**
     * Admin: thêm/sửa danh mục
     */
    public function saveCategory()
    {
        $this->requireAdminRole([1,3]);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/Feedback/admin?tab=feedback&fb_tab=categories');
            exit;
        }
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
        $keyName = isset($_POST['key_name']) ? trim($_POST['key_name']) : '';
        $title = isset($_POST['title']) ? trim($_POST['title']) : '';
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $model = new FeedbackModel();
        $ok = $id
            ? $model->updateCategory($id, $keyName, $title, $isActive)
            : $model->createCategory($keyName, $title, $isActive);
        $_SESSION['feedback_admin_msg'] = $ok ? 'Lưu danh mục thành công.' : 'Không thể lưu danh mục (trùng key hoặc thiếu dữ liệu).';
        header('Location: ' . APP_URL . '/Feedback/admin?tab=feedback&fb_tab=categories');
        exit;
    }

    /**
     * Admin: xóa danh mục
     */
    public function deleteCategory()
    {
        $this->requireAdminRole([1,3]);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/Feedback/admin?tab=feedback&fb_tab=categories');
            exit;
        }
        $id = isset($_POST['id']) ? (int)$_POST['id'] : null;
        $model = new FeedbackModel();
        $ok = $id ? $model->deleteCategory($id) : false;
        $_SESSION['feedback_admin_msg'] = $ok ? 'Đã xóa danh mục.' : 'Không thể xóa danh mục.';
        header('Location: ' . APP_URL . '/Feedback/admin?tab=feedback&fb_tab=categories');
        exit;
    }

    /**
     * Admin: cập nhật trạng thái phản hồi
     */
    public function updateStatus()
    {
        $this->requireAdminRole([1,3]);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . APP_URL . '/Feedback/admin?tab=feedback&fb_tab=list');
            exit;
        }
        $id = isset($_POST['feedback_id']) ? (int)$_POST['feedback_id'] : null;
        $status = isset($_POST['status']) ? $_POST['status'] : 'pending';
        $model = new FeedbackModel();
        $ok = $model->updateFeedbackStatus($id, $status);
        $_SESSION['feedback_admin_msg'] = $ok ? 'Đã cập nhật trạng thái.' : 'Không thể cập nhật trạng thái.';
        header('Location: ' . APP_URL . '/Feedback/admin?tab=feedback&fb_tab=list');
        exit;
    }
}
