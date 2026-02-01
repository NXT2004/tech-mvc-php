<?php
require_once __DIR__ . "/../models/BaseModel.php";
class ProductModel extends BaseModel
{
    /**
     * Thêm sản phẩm mới, trả về bool để xác thực nếu cần
     * @param $idLoaiSP
     * @param $id
     * @param $tenSP
     * @param $hinhAnh
     * @param $soLuong
     * @param $giaNhap
     * @param $giaXuat
     * @param $khuyenMai
     * @param $moTaSP
     * @param $ngayTao
     * @return bool
     */
    public function insert($idLoaiSP, $id, $tenSP, $hinhAnh, $soLuong, $giaNhap, $giaXuat, $khuyenMai, $moTaSP, $ngayTao, $idNCC = null)
    {
        $sqlCheck = "SELECT COUNT(*) FROM sp WHERE id = ?";
        try
        {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0)
            {
                echo "Mã sản phẩm đã tồn tại";
                return false;
            }
        }
        catch (PDOException $e)
        {
            echo "Lỗi khi kiểm tra: " . $e->getMessage();
            return false;
        }

        try
        {
            $sql = "INSERT INTO sp (idLoaiSP, id, tenSP, hinhAnh, soLuong, giaNhap, giaXuat, khuyenMai, moTaSP, ngayTao, idNCC) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$idLoaiSP, $id, $tenSP, $hinhAnh, $soLuong, $giaNhap, $giaXuat, $khuyenMai, $moTaSP, $ngayTao, $idNCC]);
            echo "Thêm thành công";
            return true;
        }
        catch (PDOException $e)
        {
            echo "Lưu không thành công: " . $e->getMessage();
            return false;
        }
    }

    /**
     * Cập nhật sản phẩm đã có
     * @param $id
     * @param $idLoaiSP
     * @param $tenSP
     * @param $hinhAnh
     * @param $soLuong
     * @param $giaNhap
     * @param $giaXuat
     * @param $khuyenMai
     * @param $moTaSP
     * @return bool
     */
    public function update($id, $idLoaiSP, $tenSP, $hinhAnh, $soLuong, $giaNhap, $giaXuat, $khuyenMai, $moTaSP, $idNCC = null)
    {
        $sqlCheck = "SELECT COUNT(*) FROM sp WHERE id = ?";
        try
        {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() <= 0)
            {
                echo "Mã sản phẩm không tồn tại";
                return false;
            }
        }
        catch (PDOException $e)
        {
            echo "Lỗi khi kiểm tra: " . $e->getMessage();
            return false;
        }

        try
        {
            $sql = "UPDATE sp 
                    SET idLoaiSP = ?, tenSP = ?, hinhAnh = ?, soLuong = ?, giaNhap = ?, giaXuat = ?, khuyenMai = ?, moTaSP = ?, idNCC = ?
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$idLoaiSP, $tenSP, $hinhAnh, $soLuong, $giaNhap, $giaXuat, $khuyenMai, $moTaSP, $idNCC, $id]);
            echo "Cập nhật thành công";
            return true;
        }
        catch (PDOException $e)
        {
            echo "Cập nhật không thành công: " . $e->getMessage();
            return false;
        }
    }

    /**
     * Tìm kiếm sản phẩm theo tên với loại tùy chọn, khoảng giá và tùy chọn sắp xếp
     * @param $q
     * @param null $type
     * @param null $priceFrom
     * @param null $priceTo
     * @param null $sort
     * @return array
     */
    public function search($q, $type = null, $priceFrom = null, $priceTo = null, $sort = null, $page = 1, $perPage = 24, $supplier = null, $inStock = false, $createdFrom = null, $createdTo = null)
    {
        $params = [];
        $where = [];
        // compute effective price after discount
        $baseSelect = "SELECT sp.*, (giaXuat * (100 - COALESCE(khuyenMai,0)) / 100) AS effective_price FROM sp";

        if (!empty($q)) {
            $where[] = "(tenSP LIKE :q OR id LIKE :q)";
            $params['q'] = '%' . $q . '%';
        }
        if (!empty($type)) {
            $where[] = "idLoaiSP = :type";
            $params['type'] = $type;
        }
        if (!empty($supplier)) {
            $where[] = "idNCC = :supplier";
            $params['supplier'] = $supplier;
        }
        if ($priceFrom !== null && $priceFrom !== '') {
            $where[] = "(giaXuat * (100 - COALESCE(khuyenMai,0)) / 100) >= :priceFrom";
            $params['priceFrom'] = $priceFrom;
        }
        if ($priceTo !== null && $priceTo !== '') {
            $where[] = "(giaXuat * (100 - COALESCE(khuyenMai,0)) / 100) <= :priceTo";
            $params['priceTo'] = $priceTo;
        }
        if ($inStock) {
            $where[] = "soLuong > 0";
        }
        if (!empty($createdFrom)) {
            $where[] = "DATE(ngayTao) >= :createdFrom";
            $params['createdFrom'] = $createdFrom;
        }
        if (!empty($createdTo)) {
            $where[] = "DATE(ngayTao) <= :createdTo";
            $params['createdTo'] = $createdTo;
        }

        $whereSql = '';
        if (!empty($where)) {
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }

        // Count total matching rows
        $countSql = "SELECT COUNT(*) FROM sp" . $whereSql;
        try {
            $countStmt = $this->db->prepare($countSql);
            // execute expects keys without leading ':'
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();
        } catch (PDOException $e) {
            // On error, return empty
            return ['data' => [], 'total' => 0];
        }

        // Sắp xếp
        $order = [];
        if ($sort === 'name_asc') $order[] = 'tenSP ASC';
        if ($sort === 'name_desc') $order[] = 'tenSP DESC';
        if ($sort === 'price_asc') $order[] = 'effective_price ASC';
        if ($sort === 'price_desc') $order[] = 'effective_price DESC';
        if ($sort === 'qty_asc') $order[] = 'soLuong ASC';
        if ($sort === 'qty_desc') $order[] = 'soLuong DESC';
        if ($sort === 'discount_desc') $order[] = 'khuyenMai DESC';
        if ($sort === 'discount_asc') $order[] = 'khuyenMai ASC';
        if ($sort === 'date_desc') $order[] = 'ngayTao DESC';
        if ($sort === 'date_asc') $order[] = 'ngayTao ASC';

        $orderSql = '';
        if (!empty($order)) {
            $orderSql = ' ORDER BY ' . implode(', ', $order);
        }

        // Pagination
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $sql = $baseSelect . $whereSql . $orderSql . " LIMIT :limit OFFSET :offset";

        try {
            // Bind params and add limit/offset as integers
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $paramName = ':' . $k; // ensure leading colon when binding
                if (is_int($v) || (is_string($v) && ctype_digit($v))) $stmt->bindValue($paramName, (int)$v, PDO::PARAM_INT);
                else $stmt->bindValue($paramName, $v, PDO::PARAM_STR);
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

    /**
     * Lấy danh sách sản phẩm theo nhà cung cấp
     * @param string $supplierId
     * @return array
     */
    public function getBySupplier($supplierId)
    {
        if (empty($supplierId)) return [];
        try {
            $stmt = $this->db->prepare("SELECT id, tenSP, idLoaiSP, giaNhap, giaXuat, khuyenMai FROM sp WHERE idNCC = :id ORDER BY tenSP");
            $stmt->bindValue(':id', $supplierId);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Lấy danh sách sản phẩm cơ bản (id, tenSP)
     * @return array
     */
    public function getAllProducts()
    {
        try {
            $stmt = $this->db->prepare("SELECT id, tenSP FROM sp ORDER BY tenSP");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Giảm tồn kho sản phẩm, đảm bảo không âm
     * @param string $productId
     * @param int $quantity
     * @return bool
     */
    public function decreaseStock($productId, $quantity)
    {
        $quantity = (int)$quantity;
        if ($quantity <= 0) return true;
        try {
            $stmt = $this->db->prepare("UPDATE sp SET soLuong = soLuong - :qty WHERE id = :id AND soLuong >= :qty");
            $stmt->bindValue(':qty', $quantity, PDO::PARAM_INT);
            $stmt->bindValue(':id', $productId);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Xóa sản phẩm và các phụ thuộc (inventory, inventory_logs, discount_products)
     * để tránh vi phạm ràng buộc FK.
     * @param string $productId
     * @return bool
     */
    public function deleteWithRelations($productId)
    {
        if (empty($productId)) return false;
        try {
            $this->db->beginTransaction();
            // Các bảng không đặt ON DELETE CASCADE
            $stmt = $this->db->prepare("DELETE FROM inventory_logs WHERE product_id = :id");
            $stmt->execute([':id' => $productId]);

            $stmt = $this->db->prepare("DELETE FROM inventory WHERE product_id = :id");
            $stmt->execute([':id' => $productId]);

            // Dọn dẹp discount_products (phòng trường hợp chưa cascade)
            $stmt = $this->db->prepare("DELETE FROM discount_products WHERE product_id = :id");
            $stmt->execute([':id' => $productId]);

            $stmt = $this->db->prepare("DELETE FROM sp WHERE id = :id");
            $stmt->execute([':id' => $productId]);

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    /**
     * Lấy danh sách ID sản phẩm theo loại để hỗ trợ xóa dây chuyền.
     * @param string $typeId
     * @return array
     */
    public function getIdsByType($typeId)
    {
        if (empty($typeId)) return [];
        try {
            $stmt = $this->db->prepare("SELECT id FROM sp WHERE idLoaiSP = :type");
            $stmt->bindValue(':type', $typeId);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            return [];
        }
    }
}
