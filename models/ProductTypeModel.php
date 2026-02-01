<?php
require_once __DIR__ . "/../models/BaseModel.php";

class ProductTypeModel extends BaseModel
{
    /**
     * Thêm loại sản phẩm mới.
     */
    public function insert($maLoaiSP, $tenLoaiSP, $moTaLoaiSP)
    {
        $sqlCheck = "SELECT COUNT(*) FROM loaiSP WHERE id = ?";
        try {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$maLoaiSP]);
            if ($stmt->fetchColumn() > 0) {
                echo "Mã loại sản phẩm đã tồn tại";
                return false;
            }
        } catch (PDOException $e) {
            echo "Lỗi khi kiểm tra: " . $e->getMessage();
            return false;
        }

        try {
            $sql = "INSERT INTO loaiSP (id, tenLoaiSP, moTaLoaiSP) VALUES(?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$maLoaiSP, $tenLoaiSP, $moTaLoaiSP]);
            echo "Thêm thành công";
            return true;
        } catch (PDOException $e) {
            echo "Lưu không thành công: " . $e->getMessage();
            return false;
        }
    }

    /**
     * Cập nhật loại sản phẩm.
     */
    public function update($maLoaiSP, $tenLoaiSP, $moTaLoaiSP)
    {
        $sqlCheck = "SELECT COUNT(*) FROM loaiSP WHERE id = ?";
        try {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$maLoaiSP]);
            if ($stmt->fetchColumn() <= 0) {
                echo "Mã loại sản phẩm không tồn tại";
                return false;
            }
        } catch (PDOException $e) {
            echo "Lỗi khi kiểm tra: " . $e->getMessage();
            return false;
        }

        try {
            $sql = "UPDATE loaiSP 
                    SET tenLoaiSP = ?, moTaLoaiSP = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$tenLoaiSP, $moTaLoaiSP, $maLoaiSP]);
            echo "Cập nhật thành công";
            return true;
        } catch (PDOException $e) {
            echo "Cập nhật không thành công: " . $e->getMessage();
            return false;
        }
    }

    /**
     * Lấy danh sách loại (id, tên).
     */
    public function getAllTypes()
    {
        $sql = "SELECT id, tenLoaiSP FROM loaiSP";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo "Lỗi khi lấy loại sản phẩm: " . $e->getMessage();
            return [];
        }
    }

    /**
     * Tìm loại theo tên với phân trang.
     * @return array [data,total]
     */
    public function searchTypes($keyword = '', $page = 1, $perPage = 15)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $params = [];
        $whereSql = '';
        if (!empty($keyword)) {
            $whereSql = ' WHERE tenLoaiSP LIKE :kw OR id LIKE :kw';
            $params[':kw'] = '%' . $keyword . '%';
        }

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM loaiSP{$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM loaiSP{$whereSql} ORDER BY tenLoaiSP ASC LIMIT :limit OFFSET :offset";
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
