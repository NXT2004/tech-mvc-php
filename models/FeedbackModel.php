<?php
require_once __DIR__ . '/../models/BaseModel.php';

class FeedbackModel extends BaseModel
{
    private $seedCategories = [
        ['key_name' => 'home', 'title' => 'Trang chủ'],
        ['key_name' => 'product', 'title' => 'Chức năng sản phẩm'],
        ['key_name' => 'cart', 'title' => 'Giỏ hàng'],
        ['key_name' => 'checkout', 'title' => 'Thanh toán'],
        ['key_name' => 'order', 'title' => 'Quản lý đơn hàng'],
        ['key_name' => 'user_auth', 'title' => 'Đăng nhập & Đăng ký'],
        ['key_name' => 'post', 'title' => 'Bài viết'],
        ['key_name' => 'other', 'title' => 'Khác'],
    ];

    private $allowedStatuses = ['pending', 'reviewing', 'resolved', 'closed'];

    public function ensureSeedCategories()
    {
        try {
            $count = (int)$this->db->query("SELECT COUNT(*) FROM feedback_categories")->fetchColumn();
            if ($count === 0) {
                $stmt = $this->db->prepare("INSERT INTO feedback_categories (key_name, title) VALUES (:key_name, :title)");
                foreach ($this->seedCategories as $row) {
                    $stmt->execute([
                        ':key_name' => $row['key_name'],
                        ':title' => $row['title'],
                    ]);
                }
            }
        } catch (PDOException $e) {
            // ignore seeding errors in UI flow
        }
    }

    public function getActiveCategories()
    {
        try {
            $stmt = $this->db->query("SELECT * FROM feedback_categories WHERE is_active = 1 ORDER BY title ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function listCategories($keyword = '', $sort = 'title_asc')
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = "(title LIKE :kw OR key_name LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
        $order = $sort === 'title_desc' ? 'ORDER BY title DESC' : 'ORDER BY title ASC';

        try {
            $stmt = $this->db->prepare("SELECT * FROM feedback_categories {$whereSql} {$order}");
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function findCategory($id)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM feedback_categories WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function createCategory($keyName, $title, $isActive = 1)
    {
        if (!$keyName || !$title) return false;
        try {
            $stmt = $this->db->prepare("INSERT INTO feedback_categories (key_name, title, is_active) VALUES (?, ?, ?)");
            $stmt->execute([$keyName, $title, (int)$isActive]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function updateCategory($id, $keyName, $title, $isActive = 1)
    {
        if (!$id || !$keyName || !$title) return false;
        try {
            // ensure key unique
            $check = $this->db->prepare("SELECT COUNT(*) FROM feedback_categories WHERE key_name = ? AND id <> ?");
            $check->execute([$keyName, $id]);
            if ((int)$check->fetchColumn() > 0) {
                return false;
            }
            $stmt = $this->db->prepare("UPDATE feedback_categories SET key_name = ?, title = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$keyName, $title, (int)$isActive, $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function deleteCategory($id)
    {
        if (!$id) return false;
        try {
            $stmt = $this->db->prepare("DELETE FROM feedback_categories WHERE id = ?");
            $stmt->execute([$id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function insertFeedback($data)
    {
        $title = isset($data['title']) ? trim($data['title']) : '';
        $message = isset($data['message']) ? trim($data['message']) : '';
        if ($title === '' || $message === '') {
            return false;
        }
        $userId = isset($data['user_id']) ? $data['user_id'] : null;
        $categoryId = isset($data['category_id']) ? $data['category_id'] : null;
        $status = in_array($data['status'] ?? 'pending', $this->allowedStatuses, true) ? $data['status'] : 'pending';
        $ip = isset($data['ip_address']) ? $data['ip_address'] : null;

        // ensure category exists if provided
        if ($categoryId) {
            try {
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM feedback_categories WHERE id = ?");
                $stmt->execute([$categoryId]);
                if ((int)$stmt->fetchColumn() === 0) {
                    $categoryId = null;
                }
            } catch (PDOException $e) {
                $categoryId = null;
            }
        }

        try {
            $stmt = $this->db->prepare("INSERT INTO feedback (user_id, category_id, title, message, status, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $categoryId, $title, $message, $status, $ip]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function listFeedback($page = 1, $perPage = 15, array $filters = [])
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($filters['keyword'])) {
            $where[] = "f.title LIKE :kw";
            $params[':kw'] = '%' . $filters['keyword'] . '%';
        }
        if (!empty($filters['status'])) {
            $where[] = "f.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['from'])) {
            $where[] = "DATE(f.created_at) >= :from";
            $params[':from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $where[] = "DATE(f.created_at) <= :to";
            $params[':to'] = $filters['to'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = "f.category_id = :cat";
            $params[':cat'] = $filters['category_id'];
        }
        if (!empty($filters['user_type'])) {
            if ($filters['user_type'] === 'guest') {
                $where[] = "f.user_id IS NULL";
            } elseif ($filters['user_type'] === 'user') {
                $where[] = "f.user_id IS NOT NULL";
            }
        }

        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
        $order = 'ORDER BY f.created_at DESC';
        if (!empty($filters['sort']) && $filters['sort'] === 'date_asc') {
            $order = 'ORDER BY f.created_at ASC';
        }

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM feedback f{$whereSql}");
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT f.*, fc.title AS category_title, u.username AS user_name
                    FROM feedback f
                    LEFT JOIN feedback_categories fc ON f.category_id = fc.id
                    LEFT JOIN users u ON f.user_id = u.id
                    {$whereSql}
                    {$order}
                    LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return ['data' => $rows, 'total' => $total];
        } catch (PDOException $e) {
            return ['data' => [], 'total' => 0];
        }
    }

    public function updateFeedbackStatus($id, $status)
    {
        if (!$id || !in_array($status, $this->allowedStatuses, true)) return false;
        try {
            $stmt = $this->db->prepare("UPDATE feedback SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
