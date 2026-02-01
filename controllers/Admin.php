<?php

class Admin extends Controller
{
    /**
     * Hi?n th? trang qu?n tr?
     * @return void
     */
    public function show()
    {
        $admin = $this->requireAdminRole([1,2,3,4]);
        $role = isset($admin['role']) ? (int)$admin['role'] : 0;
        if ($role === 3) {
            header('Location: ' . APP_URL . '/Post/show');
            exit;
        }
        // Default dashboard for other permitted roles
        $this->view("admin", ["page" => "StatsView"]);
    }
}
