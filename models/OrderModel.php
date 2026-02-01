<?php
require_once __DIR__ . "/../models/BaseModel.php";

class OrderModel extends BaseModel
{
    /**
     * Sinh ID đơn hàng ngẫu nhiên
     * @param int $length
     * @return string
     */
    private function generateOrderId($length = 20)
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
     * Kiểm tra ID đơn hàng đã tồn tại
     * @param string $id
     * @return bool
     */
    private function isOrderIdExists($id)
    {
        $sql = "SELECT COUNT(*) FROM orders WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Sinh ID đơn hàng duy nhất (không trùng)
     * @param int $length
     * @return string
     */
    private function generateUniqueOrderId($length = 20)
    {
        do
        {
            $id = $this->generateOrderId($length);
        }
        while ($this->isOrderIdExists($id));
        return $id;
    }

    /**
     * Tạo đơn hàng cơ bản
     * @param string $userId
     * @param string $orderCode
     * @param float $totalAmount
     * @param string $transactionInfo
     * @return string|false trả về id mới hoặc false nếu thất bại
     */
    public function createOrder($userId, $orderCode, $totalAmount, $transactionInfo = 'pending')
    {
        $id = $this->generateUniqueOrderId();
        $sql = "INSERT INTO orders (id, idUser, maOrder, tongTien, nguoiNhan, email, dienThoai, diaChi, transaction_info, created_at)
                VALUES (:id, :idUser, :orderCode, :totalAmount, '', '', '', '', :transactionInfo, CURRENT_DATE)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_STR);
        $stmt->bindParam(":idUser", $userId, PDO::PARAM_STR);
        $stmt->bindParam(":orderCode", $orderCode, PDO::PARAM_STR);
        $stmt->bindParam(":totalAmount", $totalAmount, PDO::PARAM_STR);
        $stmt->bindParam(":transactionInfo", $transactionInfo, PDO::PARAM_STR);

        return $stmt->execute() ? $id : false;
    }

    /**
     * Lấy danh sách đơn hàng theo user
     * @param string $userId
     * @return array
     */
    public function getOrdersByUser($userId)
    {
        $sql = "SELECT * FROM orders WHERE idUser = :idUser ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":idUser", $userId, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tạo đơn hàng có thông tin nhận hàng
     * @param string $userId
     * @param string $userEmail
     * @param string $orderCode
     * @param float $totalAmount
     * @param string $receiver
     * @param string $phone
     * @param string $address
     * @param string $transactionInfo
     * @return string|false
     */
    public function createOrderWithShipping($userId, $userEmail, $orderCode, $totalAmount, $receiver, $phone, $address, $transactionInfo = 'pending')
    {
        $id = $this->generateUniqueOrderId();
        $sql = "INSERT INTO orders (id, idUser, maOrder, tongTien, nguoiNhan, email, dienThoai, diaChi, transaction_info, created_at)
                VALUES (:id, :idUser, :orderCode, :totalAmount, :receiver, :email, :phone, :address, :transactionInfo, CURRENT_DATE)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":id", $id, PDO::PARAM_STR);
        $stmt->bindParam(":idUser", $userId, PDO::PARAM_STR);
        $stmt->bindParam(":orderCode", $orderCode, PDO::PARAM_STR);
        $stmt->bindParam(":totalAmount", $totalAmount, PDO::PARAM_STR);
        $stmt->bindParam(":receiver", $receiver, PDO::PARAM_STR);
        $stmt->bindParam(":email", $userEmail, PDO::PARAM_STR);
        $stmt->bindParam(":phone", $phone, PDO::PARAM_STR);
        $stmt->bindParam(":address", $address, PDO::PARAM_STR);
        $stmt->bindParam(":transactionInfo", $transactionInfo, PDO::PARAM_STR);

        return $stmt->execute() ? $id : false;
    }

    /**
     * Lấy đơn hàng theo email
     * @param string $email
     * @return array
     */
    public function getOrdersByEmail($email)
    {
        $sql = "SELECT * FROM orders WHERE email = :email ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":email", $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm đơn hàng theo mã đơn hàng (maOrder)
     * @param string $orderCode
     * @return array|false
     */
    public function findByOrderCode($orderCode)
    {
        $sql = "SELECT * FROM orders WHERE maOrder = :maOrder LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":maOrder", $orderCode, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Cập nhật trường transaction_info cho một đơn hàng
     * @param string $orderId
     * @param string $transactionInfo
     * @return bool
     */
    public function updateTransactionInfo($orderId, $transactionInfo)
    {
        $sql = "UPDATE orders SET transaction_info = :transactionInfo WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(":transactionInfo", $transactionInfo, PDO::PARAM_STR);
        $stmt->bindParam(":id", $orderId, PDO::PARAM_STR);
        return $stmt->execute();
    }

    /**
     * Lấy tất cả đơn hàng với phân trang (dành cho admin)
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getAllOrders($page = 1, $perPage = 50, $keyword = '', $status = '', $sort = 'date_desc', $fromDate = null, $toDate = null)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($keyword)) {
            $where[] = "(id LIKE :kw OR maOrder LIKE :kw OR nguoiNhan LIKE :kw OR email LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        $allowedStatus = ['requesting','shipping','done','cancelled'];
        if (!empty($status) && in_array($status, $allowedStatus, true)) {
            $where[] = "info = :st";
            $params[':st'] = $status;
        }
        if (!empty($fromDate)) {
            $where[] = "DATE(created_at) >= :fromDate";
            $params[':fromDate'] = $fromDate;
        }
        if (!empty($toDate)) {
            $where[] = "DATE(created_at) <= :toDate";
            $params[':toDate'] = $toDate;
        }
        $whereSql = empty($where) ? '' : (' WHERE ' . implode(' AND ', $where));

        $orderSql = "ORDER BY created_at DESC";
        if ($sort === 'date_asc') $orderSql = "ORDER BY created_at ASC";
        if ($sort === 'total_desc') $orderSql = "ORDER BY tongTien DESC";
        if ($sort === 'total_asc') $orderSql = "ORDER BY tongTien ASC";
        if ($sort === 'name_asc') $orderSql = "ORDER BY nguoiNhan ASC";
        if ($sort === 'name_desc') $orderSql = "ORDER BY nguoiNhan DESC";

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM orders{$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM orders {$whereSql} {$orderSql} LIMIT :limit OFFSET :offset";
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

    /**
     * Thống kê đơn hàng của người dùng (không tính cancelled)
     * @return array ['total_spent','order_count','daily'=>[['day'=>..., 'orders'=>..., 'amount'=>...], ...]]
     */
    public function getUserOrderStats($userId, $from = null, $to = null)
    {
        $params = [':uid' => $userId];
        $where = ["idUser = :uid", "info != 'cancelled'"];
        if (!empty($from)) {
            $where[] = "DATE(created_at) >= :from";
            $params[':from'] = $from;
        }
        if (!empty($to)) {
            $where[] = "DATE(created_at) <= :to";
            $params[':to'] = $to;
        }
        $whereSql = " WHERE " . implode(' AND ', $where);

        try {
            $sumStmt = $this->db->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(tongTien),0) AS total FROM orders{$whereSql}");
            $sumStmt->execute($params);
            $sumRow = $sumStmt->fetch(PDO::FETCH_ASSOC) ?: ['cnt' => 0, 'total' => 0];

            $dailySql = "SELECT DATE(created_at) as day, COUNT(*) as orders, SUM(tongTien) as amount
                         FROM orders{$whereSql}
                         GROUP BY DATE(created_at)
                         ORDER BY day";
            $dailyStmt = $this->db->prepare($dailySql);
            $dailyStmt->execute($params);
            $daily = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'total_spent' => (float)$sumRow['total'],
                'order_count' => (int)$sumRow['cnt'],
                'daily' => $daily
            ];
        } catch (PDOException $e) {
            return ['total_spent' => 0, 'order_count' => 0, 'daily' => []];
        }
    }

    /**
     * Cập nhật trường info cho một đơn hàng
     * @param string $orderId
     * @param string $info
     * @return bool
     */
    public function updateInfo($orderId, $info)
    {
        $allowed = ['requesting','shipping','done','cancelled'];
        if (!in_array($info, $allowed)) return false;
        $sql = "UPDATE orders SET info = :info WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':info', $info, PDO::PARAM_STR);
        $stmt->bindParam(':id', $orderId, PDO::PARAM_STR);
        return $stmt->execute();
    }

    /**
     * Doanh thu theo ngày trong khoảng
     * @param string $from Y-m-d
     * @param string $to Y-m-d
     * @return array
     */
    public function getDailyRevenue($from, $to)
    {
        $sql = "SELECT DATE(created_at) as day, SUM(tongTien) as revenue
                FROM orders
                WHERE created_at BETWEEN :from AND :to AND info != 'cancelled'
                GROUP BY DATE(created_at)
                ORDER BY day";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':from', $from);
        $stmt->bindParam(':to', $to);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Thống kê doanh thu theo ngày/tháng/năm với khoảng thời gian
     * @param string $mode day|month|year
     * @param string $from Y-m-d
     * @param string $to Y-m-d
     * @return array
     */
    public function getAggregateRevenue($mode, $from, $to)
    {
        $mode = in_array($mode, ['day','month','year']) ? $mode : 'day';
        $groupExpr = "DATE(created_at)";
        if ($mode === 'month') $groupExpr = "DATE_FORMAT(created_at, '%Y-%m')";
        if ($mode === 'year') $groupExpr = "YEAR(created_at)";

        $sql = "SELECT {$groupExpr} as period, SUM(tongTien) as revenue
                FROM orders
                WHERE created_at BETWEEN :from AND :to AND info != 'cancelled'
                GROUP BY period
                ORDER BY period";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':from', $from);
        $stmt->bindParam(':to', $to);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
