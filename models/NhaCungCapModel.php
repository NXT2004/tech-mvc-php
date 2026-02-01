<?php
require_once __DIR__ . "/../models/BaseModel.php";
class NhaCungCapModel extends BaseModel
{
    // Keep specific helpers but match BaseModel method signatures where required
    public function getAll($table = 'nhacungcap')
    {
        return parent::getAll($table);
    }

    public function getById($id)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM nhacungcap WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function insert($id, $tenNCC, $email = null, $dienThoai = null, $diaChi = null, $website = null, $moTa = null, $trangThai = 'active')
    {
        try {
            $sql = "INSERT INTO nhacungcap (id, tenNCC, email, dienThoai, diaChi, website, moTa, trangThai, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$id, $tenNCC, $email, $dienThoai, $diaChi, $website, $moTa, $trangThai]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function update($id, $tenNCC, $email = null, $dienThoai = null, $diaChi = null, $website = null, $moTa = null, $trangThai = 'active', $hopDong = null)
    {
        try {
            $sql = "UPDATE nhacungcap SET tenNCC = ?, email = ?, dienThoai = ?, diaChi = ?, website = ?, moTa = ?, trangThai = ?, hopDong = ? WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([$tenNCC, $email, $dienThoai, $diaChi, $website, $moTa, $trangThai, $hopDong, $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    public function delete($table, $id)
    {
        return parent::delete($table, $id);
    }

    /**
     * Tìm kiếm + lọc nhà cung cấp với phân trang.
     * @return array [data,total]
     */
    public function searchSuppliers($keyword = '', $status = 'all', $page = 1, $perPage = 10, $sort = 'created_desc', $hasContract = '')
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($keyword)) {
            $where[] = "(id LIKE :kw OR tenNCC LIKE :kw OR email LIKE :kw OR dienThoai LIKE :kw OR diaChi LIKE :kw OR website LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if ($status === 'active') {
            $where[] = "trangThai = 'active'";
        } elseif ($status === 'inactive') {
            $where[] = "trangThai = 'inactive'";
        }

        if ($hasContract === 'yes') {
            $where[] = "(hopDong IS NOT NULL AND hopDong != '')";
        } elseif ($hasContract === 'no') {
            $where[] = "(hopDong IS NULL OR hopDong = '')";
        }

        $whereSql = '';
        if (!empty($where)) {
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        $order = "ORDER BY created_at DESC";
        if ($sort === 'name_asc') $order = "ORDER BY tenNCC ASC";
        if ($sort === 'name_desc') $order = "ORDER BY tenNCC DESC";
        if ($sort === 'created_asc') $order = "ORDER BY created_at ASC";

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM nhacungcap{$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM nhacungcap {$whereSql} {$order} LIMIT :limit OFFSET :offset";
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
