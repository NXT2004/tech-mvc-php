<?php
require_once "app/Controller.php";

class BackAuth extends Controller
{
    /**
     * Đăng nhập tài khoản quản trị.
     * @return void
     */
    public function login()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';

            $userModel = $this->model('UserModel');
            $user = $userModel->findByUsername($username);

            if (!$user || !password_verify($password, $user['password']) || !isset($user['role']) || (int)$user['role'] === 0) {
                $error = 'Tài khoản không hợp lệ hoặc không có quyền truy cập!';
                $this->view('back/auth/LoginView', ['error' => $error, 'username' => $username]);
                return;
            }
            if (!empty($user['is_disabled'])) {
                $error = 'Tài khoản của bạn đã bị khóa!';
                $this->view('back/auth/LoginView', ['error' => $error, 'username' => $username]);
                return;
            }

            // Thành công
            $_SESSION['admin_user'] = ['id' => $user['id'], 'username' => $user['username'], 'role' => $user['role']];
            header('Location: ' . APP_URL . '/Admin/show');
            exit;
        }

        $this->view('back/auth/LoginView', []);
    }

    /**
     * Đăng xuất tài khoản quản trị.
     * @return void
     */
    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        unset($_SESSION['admin_user']);
        header('Location: ' . APP_URL . '/BackAuth/login');
        exit;
    }
}