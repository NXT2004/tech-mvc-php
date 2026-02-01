<?php
require_once __DIR__ . "/../models/BaseModel.php";

class InventoryModel extends BaseModel
{
    private function ensureProduct($productId)
    {
        // ensure inventory row exists; if not, seed from sp.soLuong
        $stmt = $this->db->prepare("SELECT stock FROM inventory WHERE product_id = :pid LIMIT 1");
        $stmt->bindValue(':pid', $productId);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return (int)$row['stock'];

        $pstmt = $this->db->prepare("SELECT soLuong FROM sp WHERE id = :pid LIMIT 1");
        $pstmt->bindValue(':pid', $productId);
        $pstmt->execute();
        $stock = (int)$pstmt->fetchColumn();

        $ins = $this->db->prepare("INSERT INTO inventory (product_id, stock, updated_at) VALUES (:pid, :stock, NOW())");
        $ins->bindValue(':pid', $productId);
        $ins->bindValue(':stock', $stock, PDO::PARAM_INT);
        $ins->execute();

        return $stock;
    }

    public function getStock($productId)
    {
        $stmt = $this->db->prepare("SELECT stock FROM inventory WHERE product_id = :pid LIMIT 1");
        $stmt->bindValue(':pid', $productId);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return (int)$row['stock'];
        return $this->ensureProduct($productId);
    }

    public function setStock($productId, $stock, $note = 'adjust')
    {
        $stock = max(0, (int)$stock);
        $this->ensureProduct($productId);
        $stmt = $this->db->prepare("UPDATE inventory SET stock = :stock, updated_at = NOW() WHERE product_id = :pid");
        $stmt->bindValue(':stock', $stock, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $productId);
        $stmt->execute();

        // keep sp table in sync
        $up = $this->db->prepare("UPDATE sp SET soLuong = :stock WHERE id = :pid");
        $up->bindValue(':stock', $stock, PDO::PARAM_INT);
        $up->bindValue(':pid', $productId);
        $up->execute();

        $this->log($productId, 'adjust', $stock, $note);
        return true;
    }

    public function adjustStock($productId, $delta, $changeType = 'adjust', $note = '')
    {
        $current = $this->ensureProduct($productId);
        $newStock = $current + (int)$delta;
        if ($newStock < 0) return false;

        $stmt = $this->db->prepare("UPDATE inventory SET stock = :stock, updated_at = NOW() WHERE product_id = :pid");
        $stmt->bindValue(':stock', $newStock, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $productId);
        $stmt->execute();

        // sync sp
        $up = $this->db->prepare("UPDATE sp SET soLuong = :stock WHERE id = :pid");
        $up->bindValue(':stock', $newStock, PDO::PARAM_INT);
        $up->bindValue(':pid', $productId);
        $up->execute();

        $this->log($productId, $changeType, abs((int)$delta), $note);
        return true;
    }

    private function log($productId, $type, $quantity, $note = '')
    {
        $stmt = $this->db->prepare("INSERT INTO inventory_logs (product_id, change_type, quantity, note, created_at) VALUES (:pid, :type, :qty, :note, NOW())");
        $stmt->bindValue(':pid', $productId);
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':qty', (int)$quantity, PDO::PARAM_INT);
        $stmt->bindValue(':note', $note);
        $stmt->execute();
    }

    public function getHistory($productId = null, $limit = 50)
    {
        return $this->getHistoryFiltered(['product_id' => $productId, 'per_page' => $limit, 'page' => 1])['data'];
    }

    /**
     * Lấy lịch sử tồn kho có phân trang + lọc (trừ note, quantity không lọc).
     * @param array $filters [product_id, change_type, date_from, date_to, page, per_page]
     * @return array [data,total]
     */
    public function getHistoryFiltered(array $filters)
    {
        $productId = $filters['product_id'] ?? null;
        $productName = $filters['product_name'] ?? null;
        $changeType = $filters['change_type'] ?? null;
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $page = max(1, (int)($filters['page'] ?? 1));
        $perPage = max(1, (int)($filters['per_page'] ?? 15));
        $offset = ($page - 1) * $perPage;

        $sql = "FROM inventory_logs il JOIN sp p ON il.product_id = p.id";
        $conds = [];
        $params = [];
        if (!empty($productId)) {
            $conds[] = "il.product_id = :pid";
            $params[':pid'] = $productId;
        }
        if (!empty($productName)) {
            $conds[] = "p.tenSP LIKE :pname";
            $params[':pname'] = '%' . $productName . '%';
        }
        if (!empty($changeType)) {
            $conds[] = "il.change_type = :ctype";
            $params[':ctype'] = $changeType;
        }
        if (!empty($dateFrom)) {
            $conds[] = "DATE(il.created_at) >= :dfrom";
            $params[':dfrom'] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $conds[] = "DATE(il.created_at) <= :dto";
            $params[':dto'] = $dateTo;
        }
        if ($conds) $sql .= " WHERE " . implode(' AND ', $conds);

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) " . $sql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $dataSql = "SELECT il.*, p.tenSP " . $sql . " ORDER BY il.created_at DESC LIMIT :limit OFFSET :offset";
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

    public function getStockTable($categoryId = null, $lowStockOnly = false, $threshold = 10)
    {
        $sql = "SELECT p.id, p.tenSP, p.idLoaiSP, p.soLuong, inv.stock, pt.tenLoaiSP
                FROM sp p
                LEFT JOIN inventory inv ON inv.product_id = p.id
                LEFT JOIN loaisp pt ON pt.id = p.idLoaiSP";
        $conds = [];
        $params = [];
        if ($categoryId) {
            $conds[] = "p.idLoaiSP = :cat";
            $params[':cat'] = $categoryId;
        }
        if ($lowStockOnly) {
            $conds[] = "(IFNULL(inv.stock, p.soLuong) <= :threshold)";
            $params[':threshold'] = (int)$threshold;
        }
        if ($conds) $sql .= " WHERE " . implode(' AND ', $conds);
        $sql .= " ORDER BY IFNULL(inv.stock, p.soLuong) DESC";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
