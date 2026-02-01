<?php
require_once __DIR__ . "/../models/BaseModel.php";
require_once __DIR__ . "/InventoryModel.php";

class PurchaseOrderModel extends BaseModel
{
    private function generateId($length = 20)
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $id;
    }

    private function isIdExists($id)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM purchase_order WHERE id = :id");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    private function generateUniqueId($length = 20)
    {
        do {
            $id = $this->generateId($length);
        } while ($this->isIdExists($id));
        return $id;
    }

    public function createOrder($supplierId, $expectedDate, $note, $items)
    {
        if (empty($items)) return false;
        $id = $this->generateUniqueId();
        $total = 0;
        foreach ($items as $it) {
            $qty = isset($it['quantity']) ? (int)$it['quantity'] : 0;
            $cost = isset($it['cost_price']) ? (float)$it['cost_price'] : 0;
            $total += $qty * $cost;
        }
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("INSERT INTO purchase_order (id, supplier_id, order_date, expected_date, total_amount, status, note, created_at, updated_at)
                                        VALUES (:id, :supplier, NOW(), :expected, :total, 'draft', :note, NOW(), NOW())");
            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':supplier', $supplierId);
            $stmt->bindValue(':expected', $expectedDate);
            $stmt->bindValue(':total', $total);
            $stmt->bindValue(':note', $note);
            $stmt->execute();

            $ins = $this->db->prepare("INSERT INTO purchase_order_items (purchase_order_id, product_id, quantity, cost_price, subtotal)
                                       VALUES (:poid, :pid, :qty, :cost, :subtotal)");
            foreach ($items as $it) {
                $qty = isset($it['quantity']) ? (int)$it['quantity'] : 0;
                $cost = isset($it['cost_price']) ? (float)$it['cost_price'] : 0;
                $subtotal = $qty * $cost;
                $ins->bindValue(':poid', $id);
                $ins->bindValue(':pid', $it['product_id']);
                $ins->bindValue(':qty', $qty, PDO::PARAM_INT);
                $ins->bindValue(':cost', $cost);
                $ins->bindValue(':subtotal', $subtotal);
                $ins->execute();
            }

            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function getAll($status = null)
    {
        return $this->search(null, $status)['data'];
    }

    /**
     * Tìm kiếm/ lọc PO có phân trang.
     * @return array [data,total]
     */
    public function search($keyword = null, $status = null, $from = null, $to = null, $page = 1, $perPage = 15)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $sql = "FROM purchase_order po JOIN nhacungcap ncc ON po.supplier_id = ncc.id";
        $conds = [];
        $params = [];
        if (!empty($keyword)) {
            $conds[] = "(po.id LIKE :kw OR ncc.tenNCC LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if (!empty($status)) {
            $conds[] = "po.status = :st";
            $params[':st'] = $status;
        }
        if (!empty($from)) {
            $conds[] = "DATE(po.created_at) >= :from";
            $params[':from'] = $from;
        }
        if (!empty($to)) {
            $conds[] = "DATE(po.created_at) <= :to";
            $params[':to'] = $to;
        }
        if ($conds) $sql .= " WHERE " . implode(' AND ', $conds);

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) " . $sql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $dataSql = "SELECT po.*, ncc.tenNCC " . $sql . " ORDER BY po.created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($dataSql);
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

    public function getById($id)
    {
        $stmt = $this->db->prepare("SELECT po.*, ncc.tenNCC FROM purchase_order po JOIN nhacungcap ncc ON po.supplier_id = ncc.id WHERE po.id = :id LIMIT 1");
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) return null;

        $itemsStmt = $this->db->prepare("SELECT poi.*, p.tenSP FROM purchase_order_items poi JOIN sp p ON poi.product_id = p.id WHERE poi.purchase_order_id = :id");
        $itemsStmt->bindValue(':id', $id);
        $itemsStmt->execute();
        $order['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        return $order;
    }

    public function updateStatus($id, $status)
    {
        $allowed = ['draft','ordered','received','cancelled'];
        if (!in_array($status, $allowed)) return false;

        // get current status to decide inventory action
        $currentStmt = $this->db->prepare("SELECT status FROM purchase_order WHERE id = :id LIMIT 1");
        $currentStmt->bindValue(':id', $id);
        $currentStmt->execute();
        $current = $currentStmt->fetchColumn();
        if (!$current) return false;

        $stmt = $this->db->prepare("UPDATE purchase_order SET status = :st, updated_at = NOW() WHERE id = :id");
        $stmt->bindValue(':st', $status);
        $stmt->bindValue(':id', $id);
        $ok = $stmt->execute();

        // when received and not previously received, import stock
        if ($ok && $status === 'received' && $current !== 'received') {
            $order = $this->getById($id);
            if ($order && !empty($order['items'])) {
                $invModel = new InventoryModel();
                foreach ($order['items'] as $it) {
                    $invModel->adjustStock($it['product_id'], (int)$it['quantity'], 'import', 'PO ' . $id);
                }
            }
        }

        return $ok;
    }
}
