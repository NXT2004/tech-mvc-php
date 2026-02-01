<?php
require_once __DIR__ . "/../app/DB.php";

class UserModel extends DB
{
    /**
     * Tạo người dùng mới
     * @param string $username
     * @param string $email
     * @param string $passwordHash
     * @param string|null $verificationToken
     * @param string|null $createdAt
     * @param int $isVerified
     * @param int $role
     * @return bool
     */
    public function create($username, $email, $passwordHash, $verificationToken = null, $createdAt = null, $isVerified = 0, $role = 0)
    {
        $sql = "INSERT INTO users (username, email, password, verification_token, created_at, is_verified, role) 
                VALUES (:username, :email, :password, :token, :created_at, :is_verified, :role)";
        $stmt = $this->db->prepare($sql);
        $createdAt = $createdAt ?: date('Y-m-d');
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":password", $passwordHash);
        $stmt->bindParam(":token", $verificationToken);
        $stmt->bindParam(":created_at", $createdAt);
        $stmt->bindParam(":is_verified", $isVerified);
        $stmt->bindParam(":role", $role, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Lấy người dùng theo token xác thực (chưa xác thực)
     * @param string $token
     * @return array|false
     */
    public function verify($token)
    {
        $sql = "SELECT * FROM users WHERE verification_token = :token AND is_verified = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":token", $token);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Đặt trạng thái đã xác thực cho người dùng theo token
     * @param string $token
     * @return bool
     */
    public function setVerified($token)
    {
        $sql = "UPDATE users SET is_verified = 1, verification_token = NULL WHERE verification_token = :token";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":token", $token);
        return $stmt->execute();
    }

    /**
     * Kiểm tra email đã tồn tại
     * @param string $email
     * @return bool
     */
    public function emailExists($email)
    {
        $sql = "SELECT id FROM users WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Tìm người dùng theo email
     * @param string $email
     * @return array|false
     */
    public function findByEmail($email)
    {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm người dùng theo username
     * @param string $username
     * @return array|false
     */
    public function findByUsername($username)
    {
        $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Cập nhật mật khẩu người dùng theo email
     * @param string $email
     * @param string $newPasswordHash
     * @return bool
     */
    public function updatePassword($email, $newPasswordHash)
    {
        $sql = "UPDATE users SET password = :password WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":password", $newPasswordHash);
        $stmt->bindParam(":email", $email);
        return $stmt->execute();
    }

    /**
     * Tìm người dùng theo verification token (bất kỳ trạng thái is_verified)
     * @param string $token
     * @return array|false
     */
    public function findByToken($token)
    {
        $sql = "SELECT * FROM users WHERE verification_token = :token LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":token", $token);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Gán verification token cho người dùng theo email
     * @param string $email
     * @param string $token
     * @return bool
     */
    public function setVerificationTokenByEmail($email, $token)
    {
        $sql = "UPDATE users SET verification_token = :token WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":token", $token);
        $stmt->bindParam(":email", $email);
        return $stmt->execute();
    }

    /**
     * Xóa verification token theo email
     * @param string $email
     * @return bool
     */
    public function clearVerificationTokenByEmail($email)
    {
        $sql = "UPDATE users SET verification_token = NULL WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":email", $email);
        return $stmt->execute();
    }

    public function getById($id)
    {
        $sql = "SELECT * FROM users WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Danh sách người dùng với tìm kiếm và lọc trạng thái
     * @param string $keyword
     * @param string $status all|active|disabled
     * @return array
     */
    public function searchUsers($keyword = '', $status = 'all')
    {
        $where = [];
        $params = [];
        if (!empty($keyword)) {
            $where[] = "(username LIKE :kw OR email LIKE :kw OR CAST(role AS CHAR) LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if ($status === 'active') {
            $where[] = "(is_disabled = 0 OR is_disabled IS NULL)";
        } elseif ($status === 'disabled') {
            $where[] = "is_disabled = 1";
        }
        $sql = "SELECT * FROM users";
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY created_at DESC, id DESC";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Search users with pagination and sorting (admin).
     * @return array [data,total]
     */
    public function searchUsersPaginated($keyword = '', $status = 'all', $sort = 'date_desc', $page = 1, $perPage = 20, $roleEquals = null, $roleNot = null)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($keyword)) {
            $where[] = "(username LIKE :kw OR email LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if ($status === 'active') {
            $where[] = "(is_disabled = 0 OR is_disabled IS NULL)";
        } elseif ($status === 'disabled') {
            $where[] = "is_disabled = 1";
        }
        if ($roleEquals !== null) {
            $where[] = "role = :roleEq";
            $params[':roleEq'] = (int)$roleEquals;
        }
        if ($roleNot !== null) {
            $where[] = "role != :roleNot";
            $params[':roleNot'] = (int)$roleNot;
        }
        $whereSql = empty($where) ? '' : (' WHERE ' . implode(' AND ', $where));

        $order = "ORDER BY created_at DESC, id DESC";
        if ($sort === 'name_asc') $order = "ORDER BY username ASC";
        if ($sort === 'name_desc') $order = "ORDER BY username DESC";
        if ($sort === 'email_asc') $order = "ORDER BY email ASC";
        if ($sort === 'email_desc') $order = "ORDER BY email DESC";
        if ($sort === 'role_desc') $order = "ORDER BY role DESC";
        if ($sort === 'role_asc') $order = "ORDER BY role ASC";

        $countSql = "SELECT COUNT(*) FROM users{$whereSql}";
        $stmtCount = $this->db->prepare($countSql);
        foreach ($params as $k => $v) {
            $stmtCount->bindValue($k, $v);
        }
        $stmtCount->execute();
        $total = (int)$stmtCount->fetchColumn();

        $sql = "SELECT * FROM users{$whereSql} {$order} LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }

    public function setDisabled($id, $isDisabled = true)
    {
        $sql = "UPDATE users SET is_disabled = :disabled WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':disabled', $isDisabled ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Cập nhật role người dùng
     * @param int $id
     * @param int $role
     * @return bool
     */
    public function setRole($id, $role)
    {
        $role = max(0, min(4, (int)$role));
        $sql = "UPDATE users SET role = :role WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':role', $role, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
