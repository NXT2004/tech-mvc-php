<?php
require_once __DIR__ . "/../models/BaseModel.php";

class OrderDetailModel extends BaseModel
{
    /**
     * Sinh ID chi tiết đơn hàng ngẫu nhiên
     * @param int $length
     * @return string
     */
    private function generateDetailId($length = 20)
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $id = '';
        for ($i = 0; $i < $length; $i++)
        {
            $id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $id;
    }

    /**
     * Kiểm tra ID chi tiết đã tồn tại
     * @param string $id
     * @return bool
     */
    private function isDetailIdExists($id)
    {
        $sql = "SELECT COUNT(*) FROM order_detail WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Sinh ID chi tiết duy nhất
     * @param int $length
     * @return string
     */
    private function generateUniqueDetailId($length = 20)
    {
        do {
            $id = $this->generateDetailId($length);
        } while ($this->isDetailIdExists($id));
        return $id;
    }

    /**
     * Thêm chi tiết đơn hàng
     * @param string $idOrder
     * @param string $idSP
     * @param string $loaiSP
     * @param string $tenSP
     * @param string $hinhAnh
     * @param int $soLuong
     * @param float $gia
     * @param float $khuyenMai
     * @param float $tongTien
     * @return string|false
     */
    public function addOrderDetail($idOrder, $idSP, $loaiSP, $tenSP, $hinhAnh, $soLuong, $gia, $khuyenMai, $tongTien)
    {
        $id = $this->generateUniqueDetailId();
        $sql = "INSERT INTO order_detail (id, idOrder, idSP, loaiSP, tenSP, hinhAnh, soLuong, gia, khuyenMai, tongTien)
                VALUES (:id, :idOrder, :idSP, :loaiSP, :tenSP, :hinhAnh, :soLuong, :gia, :khuyenMai, :tongTien)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":idOrder", $idOrder);
        $stmt->bindParam(":idSP", $idSP);
        $stmt->bindParam(":loaiSP", $loaiSP);
        $stmt->bindParam(":tenSP", $tenSP);
        $stmt->bindParam(":hinhAnh", $hinhAnh);
        $stmt->bindParam(":soLuong", $soLuong);
        $stmt->bindParam(":gia", $gia);
        $stmt->bindParam(":khuyenMai", $khuyenMai);
        $stmt->bindParam(":tongTien", $tongTien);
        return $stmt->execute() ? $id : false;
    }

    /**
     * Lấy danh sách chi tiết đơn hàng theo id đơn
     * @param string $orderID
     * @return array
     */
    public function getOrderDetails($orderID)
    {
        $sql = "SELECT * FROM order_detail WHERE idOrder = :idOrder ORDER BY id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":idOrder", $orderID);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy top sản phẩm theo số lượng bán trong khoảng thời gian
     * @param string $from Y-m-d
     * @param string $to Y-m-d
     * @param int $limit
     * @param bool $ascending true: bán chậm, false: bán chạy
     * @param int $minQty tối thiểu để tính
     * @return array
     */
    public function getProductSales($from, $to, $limit = 10, $ascending = false, $minQty = 0)
    {
        $order = $ascending ? 'qty ASC' : 'qty DESC';
        $sql = "SELECT od.idSP, od.tenSP, SUM(od.soLuong) as qty, SUM(od.tongTien) as amount
                FROM order_detail od
                JOIN orders o ON od.idOrder = o.id
                WHERE o.created_at BETWEEN :from AND :to AND o.info != 'cancelled'
                GROUP BY od.idSP, od.tenSP
                HAVING qty >= :minQty
                ORDER BY {$order}
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':from', $from);
        $stmt->bindValue(':to', $to);
        $stmt->bindValue(':minQty', (int)$minQty, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
