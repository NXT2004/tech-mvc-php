<?php

class Controller
{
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
        $normalizedView = trim((string)$view, "/\\");
        if ($normalizedView === '' || strpos($normalizedView, '..') !== false) {
            throw new InvalidArgumentException('Invalid view requested.');
        }

        $viewFile = __DIR__ . '/../views/' . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $normalizedView) . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException(sprintf('View "%s" was not found.', $normalizedView));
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
}
