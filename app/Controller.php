<?php
require_once __DIR__ . "/../app/config.php";

class Controller
{
    /**
     * Load model và trả về instance
     * @param string $model
     * @return object
     */
    public function model($model)
    {
        require_once "./models/{$model}.php";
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
        require_once "./views/{$view}.php";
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
}
