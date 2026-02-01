<?php
require_once __DIR__ . "/../models/BaseModel.php";

class PostModel extends BaseModel
{
    private function generatePostId($length = 20)
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $id;
    }

    private function isPostIdExists($id)
    {
        $sql = "SELECT COUNT(*) FROM post WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    private function generateUniquePostId($length = 20)
    {
        do {
            $id = $this->generatePostId($length);
        } while ($this->isPostIdExists($id));
        return $id;
    }

    public function insert($tieuDe, $noiDung, $hinhAnh, $isPublished = 0, $ngayDang = null)
    {
        $id = $this->generateUniquePostId();
        $ngayDang = $ngayDang ?: date('Y-m-d H:i:s');

        try {
            $sql = "INSERT INTO post (id, tieuDe, noiDung, hinhAnh, ngayDang, isPublished) VALUES (:id, :tieuDe, :noiDung, :hinhAnh, :ngayDang, :isPublished)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $id, PDO::PARAM_STR);
            $stmt->bindParam(':tieuDe', $tieuDe, PDO::PARAM_STR);
            $stmt->bindParam(':noiDung', $noiDung, PDO::PARAM_STR);
            $stmt->bindParam(':hinhAnh', $hinhAnh, PDO::PARAM_STR);
            $stmt->bindParam(':ngayDang', $ngayDang, PDO::PARAM_STR);
            $stmt->bindParam(':isPublished', $isPublished, PDO::PARAM_INT);

            return $stmt->execute() ? $id : false;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update($id, $tieuDe, $noiDung, $hinhAnh, $isPublished = 0, $ngayDang = null)
    {
        $sqlCheck = "SELECT COUNT(*) FROM post WHERE id = ?";
        try {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() <= 0) {
                return false;
            }
        } catch (PDOException $e) {
            return false;
        }

        try {
            $sql = "UPDATE post SET tieuDe = ?, noiDung = ?, hinhAnh = ?, ngayDang = ?, isPublished = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tieuDe, $noiDung, $hinhAnh, $ngayDang ?: date('Y-m-d H:i:s'), $isPublished, $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function getPublished()
    {
        $res = $this->searchPublished();
        return $res['data'];
    }

    /**
     * Get newest published posts with limit.
     * @param int $limit
     * @return array
     */
    public function getRecentPublished($limit = 5)
    {
        $limit = max(1, (int)$limit);
        $sql = "SELECT * FROM post WHERE isPublished = 1 ORDER BY ngayDang DESC LIMIT {$limit}";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Search posts by title/date with pagination (admin).
     * @return array [data,total]
     */
    public function searchPosts($keyword = '', $sort = 'date_desc', $page = 1, $perPage = 15, $from = null, $to = null)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $whereParts = [];
        $params = [];
        if (!empty($keyword)) {
            $whereParts[] = 'tieuDe LIKE :kw';
            $params[':kw'] = '%' . $keyword . '%';
        }
        if (!empty($from)) {
            $whereParts[] = "DATE(ngayDang) >= :from";
            $params[':from'] = $from;
        }
        if (!empty($to)) {
            $whereParts[] = "DATE(ngayDang) <= :to";
            $params[':to'] = $to;
        }

        $where = '';
        if (!empty($whereParts)) {
            $where = ' WHERE ' . implode(' AND ', $whereParts);
        }

        $order = "ORDER BY ngayDang DESC";
        if ($sort === 'date_asc') $order = "ORDER BY ngayDang ASC";
        if ($sort === 'name_asc') $order = "ORDER BY tieuDe ASC";
        if ($sort === 'name_desc') $order = "ORDER BY tieuDe DESC";

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM post{$where}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM post{$where} {$order} LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            return ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
        } catch (PDOException $e) {
            return ['data' => [], 'total' => 0];
        }
    }

    /**
     * Search published posts (front) with filters.
     * @return array [data,total]
     */
    public function searchPublished($keyword = '', $from = null, $to = null, $sort = 'date_desc', $page = 1, $perPage = 10)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $whereParts = ["isPublished = 1"];
        $params = [];
        if (!empty($keyword)) {
            $whereParts[] = "tieuDe LIKE :kw";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if (!empty($from)) {
            $whereParts[] = "DATE(ngayDang) >= :from";
            $params[':from'] = $from;
        }
        if (!empty($to)) {
            $whereParts[] = "DATE(ngayDang) <= :to";
            $params[':to'] = $to;
        }
        $where = ' WHERE ' . implode(' AND ', $whereParts);

        $order = "ORDER BY ngayDang DESC";
        if ($sort === 'date_asc') $order = "ORDER BY ngayDang ASC";
        if ($sort === 'name_asc') $order = "ORDER BY tieuDe ASC";
        if ($sort === 'name_desc') $order = "ORDER BY tieuDe DESC";

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM post{$where}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM post{$where} {$order} LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            return ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
        } catch (PDOException $e) {
            return ['data' => [], 'total' => 0];
        }
    }
}
