<?php
require_once "app/Controller.php";

class User extends Controller
{
    /**
     * Danh sách người dùng (admin)
     */
    public function adminList()
    {
        $this->requireAdminRole([1]);
        // user tab filters
        $uKeyword = isset($_GET['u_q']) ? trim($_GET['u_q']) : '';
        $uStatus = isset($_GET['u_status']) ? $_GET['u_status'] : 'all';
        $uStatus = in_array($uStatus, ['all', 'active', 'disabled'], true) ? $uStatus : 'all';
        $uSort = isset($_GET['u_sort']) ? $_GET['u_sort'] : 'date_desc';
        $uPage = isset($_GET['u_page']) ? max(1, (int)$_GET['u_page']) : 1;
        $uPerPage = isset($_GET['u_per_page']) ? max(1, (int)$_GET['u_per_page']) : 15;

        // admin tab filters
        $aKeyword = isset($_GET['a_q']) ? trim($_GET['a_q']) : '';
        $aStatus = isset($_GET['a_status']) ? $_GET['a_status'] : 'all';
        $aStatus = in_array($aStatus, ['all', 'active', 'disabled'], true) ? $aStatus : 'all';
        $aSort = isset($_GET['a_sort']) ? $_GET['a_sort'] : 'date_desc';
        $aPage = isset($_GET['a_page']) ? max(1, (int)$_GET['a_page']) : 1;
        $aPerPage = isset($_GET['a_per_page']) ? max(1, (int)$_GET['a_per_page']) : 15;
        $aRole = isset($_GET['a_role']) && $_GET['a_role'] !== '' ? (int)$_GET['a_role'] : null;

        $userModel = $this->model('UserModel');
        $usersResult = $userModel->searchUsersPaginated($uKeyword, $uStatus, $uSort, $uPage, $uPerPage, 0, null);
        $adminsResult = $userModel->searchUsersPaginated($aKeyword, $aStatus, $aSort, $aPage, $aPerPage, $aRole, 0);

        $this->view('admin', [
            'page' => 'UserView',
            'users' => $usersResult['data'],
            'admins' => $adminsResult['data'],
            'filters' => [
                'u_keyword' => $uKeyword,
                'u_status' => $uStatus,
                'u_sort' => $uSort,
                'u_page' => $uPage,
                'u_per_page' => $uPerPage,
                'a_keyword' => $aKeyword,
                'a_status' => $aStatus,
                'a_sort' => $aSort,
                'a_page' => $aPage,
                'a_per_page' => $aPerPage,
                'a_role' => $aRole
            ],
            'totals' => [
                'users' => $usersResult['total'],
                'admins' => $adminsResult['total']
            ]
        ]);
    }

    /**
     * Xem chi tiết người dùng
     * @param int|null $id
     */
    public function detail($id = null)
    {
        $this->requireAdminRole([1]);
        if (!$id) {
            header('Location: ' . APP_URL . '/User/adminList');
            exit;
        }
        $userModel = $this->model('UserModel');
        $user = $userModel->getById($id);
        if (!$user) {
            header('Location: ' . APP_URL . '/User/adminList');
            exit;
        }
        // Thông tin thống kê đơn hàng cho user thường
        $orderStats = null;
        if (isset($user['role']) && (int)$user['role'] === 0) {
            $from = isset($_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime('-30 days'));
            $to = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');
            $orderModel = $this->model('OrderModel');
            $orderStats = $orderModel->getUserOrderStats($user['id'], $from, $to);
        } else {
            $from = null;
            $to = null;
        }
        $this->view('admin', [
            'page' => 'UserDetailView',
            'user' => $user,
            'order_stats' => $orderStats,
            'from' => $from,
            'to' => $to,
            'tab' => isset($_GET['tab']) ? $_GET['tab'] : null
        ]);
    }

    /**
     * Khoá hoặc mở khoá tài khoản
     * @param int|null $id
     */
    public function toggleDisable($id = null)
    {
        $this->requireAdminRole([1]);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            header('Location: ' . APP_URL . '/User/adminList');
            exit;
        }
        $disable = isset($_POST['disable']) ? (bool)$_POST['disable'] : false;
        $userModel = $this->model('UserModel');
        $userModel->setDisabled($id, $disable);
        $return = isset($_POST['return_to']) ? $_POST['return_to'] : (APP_URL . '/User/adminList');
        header('Location: ' . $return);
        exit;
    }

    /**
     * Cập nhật role người dùng
     * @param int|null $id
     */
    public function updateRole($id = null)
    {
        $currentAdmin = $this->requireAdminRole([1]);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$id) {
            header('Location: ' . APP_URL . '/User/adminList');
            exit;
        }
        $newRole = isset($_POST['role']) ? (int)$_POST['role'] : null;
        if ($newRole === null || $newRole < 0 || $newRole > 4) {
            header('Location: ' . APP_URL . '/User/adminList');
            exit;
        }
        if (isset($currentAdmin['id']) && (int)$currentAdmin['id'] === (int)$id && $newRole !== 1) {
            header('Location: ' . APP_URL . '/User/adminList');
            exit;
        }
        $userModel = $this->model('UserModel');
        $userModel->setRole($id, $newRole);
        $return = isset($_POST['return_to']) ? $_POST['return_to'] : (APP_URL . '/User/adminList');
        header('Location: ' . $return);
        exit;
    }
}
