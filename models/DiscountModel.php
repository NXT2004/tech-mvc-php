<?php
require_once __DIR__ . "/../models/BaseModel.php";

class DiscountModel extends BaseModel
{
    /**
     * Lấy danh sách mã giảm giá
     * @return array
     */
    public function getAllDiscounts()
    {
        $sql = "SELECT * FROM discount ORDER BY ngayBatDau DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tìm kiếm mã giảm giá với phân trang.
     * @return array [data,total]
     */
    public function searchDiscounts($keyword = '', $status = '', $sort = 'start_desc', $page = 1, $perPage = 10)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($keyword)) {
            $where[] = "(id LIKE :kw OR tenKM LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if (!empty($status) && in_array($status, ['active','expired','inactive'], true)) {
            if ($status === 'expired') {
                $where[] = "trangThai != 'active'";
            } else {
                $where[] = "trangThai = :st";
                $params[':st'] = $status;
            }
        }
        $whereSql = empty($where) ? '' : (' WHERE ' . implode(' AND ', $where));

        $order = "ORDER BY ngayBatDau DESC";
        if ($sort === 'start_asc') $order = "ORDER BY ngayBatDau ASC";
        if ($sort === 'value_desc') $order = "ORDER BY giaTri DESC";
        if ($sort === 'value_asc') $order = "ORDER BY giaTri ASC";
        if ($sort === 'name_asc') $order = "ORDER BY tenKM ASC";
        if ($sort === 'name_desc') $order = "ORDER BY tenKM DESC";

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM discount{$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM discount {$whereSql} {$order} LIMIT :limit OFFSET :offset";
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
     * Tìm mã giảm giá theo id (code)
     * @param string $id
     * @return array|null
     */
    public function findByCode($id)
    {
        $sql = "SELECT * FROM discount WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Tạo mã giảm giá
     */
    public function create($data)
    {
        $sql = "INSERT INTO discount (id, tenKM, loaiKM, giaTri, total_uses, used_count, per_user_limit, ngayBatDau, ngayketThuc, trangThai) VALUES (:id, :tenKM, :loaiKM, :giaTri, :total_uses, 0, :per_user_limit, :ngayBatDau, :ngayketThuc, :trangThai)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $data['id'],
            ':tenKM' => $data['tenKM'] ?? '',
            ':loaiKM' => $data['loaiKM'] ?? 'percent',
            ':giaTri' => $data['giaTri'] ?? 0,
            ':total_uses' => isset($data['total_uses']) ? $data['total_uses'] : -1,
            ':per_user_limit' => isset($data['per_user_limit']) ? $data['per_user_limit'] : 1,
            ':ngayBatDau' => $data['ngayBatDau'] ?? null,
            ':ngayketThuc' => $data['ngayketThuc'] ?? null,
            ':trangThai' => $data['trangThai'] ?? 'active'
        ]);
    }

    /**
     * Cập nhật giảm giá
     */
    public function update($id, $data)
    {
        $sql = "UPDATE discount SET tenKM = :tenKM, loaiKM = :loaiKM, giaTri = :giaTri, total_uses = :total_uses, per_user_limit = :per_user_limit, ngayBatDau = :ngayBatDau, ngayketThuc = :ngayketThuc, trangThai = :trangThai WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':tenKM' => $data['tenKM'] ?? '',
            ':loaiKM' => $data['loaiKM'] ?? 'percent',
            ':giaTri' => $data['giaTri'] ?? 0,
            ':total_uses' => isset($data['total_uses']) ? $data['total_uses'] : -1,
            ':per_user_limit' => isset($data['per_user_limit']) ? $data['per_user_limit'] : 1,
            ':ngayBatDau' => $data['ngayBatDau'] ?? null,
            ':ngayketThuc' => $data['ngayketThuc'] ?? null,
            ':trangThai' => $data['trangThai'] ?? 'active',
            ':id' => $id
        ]);
    }

    /**
     * Xóa mã giảm giá
     */
    public function deleteByCode($id)
    {
        $sql = "DELETE FROM discount WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Xác nhận hiệu lực mã giảm giá
     * Returns array: ['ok'=>bool,'message'=>string,'amount'=>float,'discount'=>row]
     */
    public function validateCode($code, $cartTotal)
    {
        $row = $this->findByCode($code);
        if (!$row) {
            return ['ok' => false, 'message' => 'Mã khuyến mại không tồn tại.'];
        }
        if ($row['trangThai'] !== 'active') {
            return ['ok' => false, 'message' => 'Mã khuyến mại không còn hoạt động.'];
        }
        $today = date('Y-m-d');
        if (!empty($row['ngayBatDau']) && $today < $row['ngayBatDau']) {
            return ['ok' => false, 'message' => 'Mã khuyến mại chưa đến hạn sử dụng.'];
        }
        if (!empty($row['ngayketThuc']) && $today > $row['ngayketThuc']) {
            return ['ok' => false, 'message' => 'Mã khuyến mại đã hết hạn.'];
        }

        $amount = 0.0;
        if ($row['loaiKM'] === 'percent') {
            $percent = (float)$row['giaTri'];
            if ($percent <= 0) return ['ok'=>false,'message'=>'Giá trị mã không hợp lệ.'];
            $amount = round($cartTotal * $percent / 100, 2);
        } else {
            $amount = (float)$row['giaTri'];
            if ($amount <= 0) return ['ok'=>false,'message'=>'Giá trị mã không hợp lệ.'];
            if ($amount > $cartTotal) $amount = $cartTotal; // don't go negative
        }

        return ['ok' => true, 'message' => 'OK', 'amount' => $amount, 'discount' => $row];
    }

    public function getLinkedProducts($discountId)
    {
        $stmt = $this->db->prepare("SELECT product_id FROM discount_products WHERE discount_id = :did");
        $stmt->bindParam(':did', $discountId);
        $stmt->execute();
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'product_id');
    }

    public function getLinkedCategories($discountId)
    {
        $stmt = $this->db->prepare("SELECT category_id FROM discount_categories WHERE discount_id = :did");
        $stmt->bindParam(':did', $discountId);
        $stmt->execute();
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'category_id');
    }

    public function getLinkedSuppliers($discountId)
    {
        $stmt = $this->db->prepare("SELECT supplier_id FROM discount_suppliers WHERE discount_id = :did");
        $stmt->bindParam(':did', $discountId);
        $stmt->execute();
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'supplier_id');
    }

    public function countUserUsage($discountId, $userId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM discount_usage WHERE discount_id = :did AND user_id = :uid");
        $stmt->bindParam(':did', $discountId);
        $stmt->bindParam(':uid', $userId);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function recordUsage($discountId, $userId)
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO discount_usage (discount_id, user_id, used_at) VALUES (:did, :uid, NOW())");
            $stmt->bindParam(':did', $discountId);
            $stmt->bindParam(':uid', $userId);
            $ok = $stmt->execute();
            if ($ok) {
                $this->incrementUsedCount($discountId);
            }
            return $ok;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function incrementUsedCount($discountId)
    {
        $stmt = $this->db->prepare("UPDATE discount SET used_count = used_count + 1 WHERE id = :did");
        $stmt->bindParam(':did', $discountId);
        return $stmt->execute();
    }

    /**
     * Extended validateCode: accepts items array and userId to check applicability and usage limits.
     * Items: array of ['product_id'=>..., 'quantity'=>..., 'price'=>..., 'category_id'=>..., 'supplier_id'=>...]
     */
    public function validateCodeExtended($code, $cartTotal, $items = [], $userId = null)
    {
        $row = $this->findByCode($code);
        if (!$row) {
            return ['ok' => false, 'message' => 'Mã khuyến mại không tồn tại.'];
        }
        if ($row['trangThai'] !== 'active') {
            return ['ok' => false, 'message' => 'Mã khuyến mại không còn hoạt động.'];
        }
        $today = date('Y-m-d');
        if (!empty($row['ngayBatDau']) && $today < $row['ngayBatDau']) {
            return ['ok' => false, 'message' => 'Mã khuyến mại chưa đến hạn sử dụng.'];
        }
        if (!empty($row['ngayketThuc']) && $today > $row['ngayketThuc']) {
            return ['ok' => false, 'message' => 'Mã khuyến mại đã hết hạn.'];
        }

        // total uses limit
        $totalUses = isset($row['total_uses']) ? (int)$row['total_uses'] : 0;
        $usedCount = isset($row['used_count']) ? (int)$row['used_count'] : 0;
        if ($totalUses !== -1 && $usedCount >= $totalUses) {
            return ['ok' => false, 'message' => 'Mã khuyến mại đã hết lượt sử dụng.'];
        }

        // per-user limit
        $perUserLimit = isset($row['per_user_limit']) ? (int)$row['per_user_limit'] : 1;
        if ($userId !== null && $perUserLimit !== -1) {
            $userUsed = $this->countUserUsage($row['id'], $userId);
            if ($userUsed >= $perUserLimit) {
                return ['ok' => false, 'message' => 'Bạn đã sử dụng mã này vượt quá giới hạn cho phép.'];
            }
        }

        // determine applicability
        $linkedProducts = $this->getLinkedProducts($row['id']);
        $linkedCategories = $this->getLinkedCategories($row['id']);
        $linkedSuppliers = $this->getLinkedSuppliers($row['id']);

        $hasLinks = !empty($linkedProducts) || !empty($linkedCategories) || !empty($linkedSuppliers);

        // compute eligible subtotal
        $eligibleSubtotal = 0.0;
        if (empty($items)) {
            // fallback: use cartTotal if no items passed
            $eligibleSubtotal = $cartTotal;
        } else {
            foreach ($items as $it) {
                $pid = $it['product_id'] ?? ($it['id'] ?? null);
                $qty = isset($it['quantity']) ? (int)$it['quantity'] : (isset($it['qty']) ? (int)$it['qty'] : 1);
                $price = isset($it['price']) ? (float)$it['price'] : 0.0;
                $cat = isset($it['category_id']) ? $it['category_id'] : (isset($it['idLoaiSP']) ? $it['idLoaiSP'] : null);
                $sup = isset($it['supplier_id']) ? $it['supplier_id'] : (isset($it['idNCC']) ? $it['idNCC'] : null);

                $applies = false;
                if (!$hasLinks) {
                    $applies = true; // global
                } else {
                    if (!empty($linkedProducts) && in_array($pid, $linkedProducts)) $applies = true;
                    if (!empty($linkedCategories) && in_array($cat, $linkedCategories)) $applies = true;
                    if (!empty($linkedSuppliers) && in_array($sup, $linkedSuppliers)) $applies = true;
                }

                if ($applies) {
                    $eligibleSubtotal += $price * $qty;
                }
            }
        }

        if ($eligibleSubtotal <= 0) {
            return ['ok' => false, 'message' => 'Mã này không áp dụng cho sản phẩm trong giỏ hàng của bạn.'];
        }

        $amount = 0.0;
        if ($row['loaiKM'] === 'percent') {
            $percent = (float)$row['giaTri'];
            if ($percent <= 0) return ['ok'=>false,'message'=>'Giá trị mã không hợp lệ.'];
            $amount = round($eligibleSubtotal * $percent / 100, 2);
        } else {
            $amount = (float)$row['giaTri'];
            if ($amount <= 0) return ['ok'=>false,'message'=>'Giá trị mã không hợp lệ.'];
            if ($amount > $eligibleSubtotal) $amount = $eligibleSubtotal;
        }

        return ['ok' => true, 'message' => 'OK', 'amount' => $amount, 'discount' => $row, 'eligible_subtotal' => $eligibleSubtotal];
    }


    public function setLinkedProducts($discountId, $productIds)
    {
        try {
            $this->db->beginTransaction();
            $del = $this->db->prepare("DELETE FROM discount_products WHERE discount_id = :did");
            $del->bindParam(':did', $discountId);
            $del->execute();
            if (!empty($productIds)) {
                $ins = $this->db->prepare("INSERT INTO discount_products (discount_id, product_id) VALUES (:did, :pid)");
                foreach ($productIds as $pid) {
                    $ins->bindParam(':did', $discountId);
                    $ins->bindParam(':pid', $pid);
                    $ins->execute();
                }
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function setLinkedCategories($discountId, $categoryIds)
    {
        try {
            $this->db->beginTransaction();
            $del = $this->db->prepare("DELETE FROM discount_categories WHERE discount_id = :did");
            $del->bindParam(':did', $discountId);
            $del->execute();
            if (!empty($categoryIds)) {
                $ins = $this->db->prepare("INSERT INTO discount_categories (discount_id, category_id) VALUES (:did, :cid)");
                foreach ($categoryIds as $cid) {
                    $ins->bindParam(':did', $discountId);
                    $ins->bindParam(':cid', $cid);
                    $ins->execute();
                }
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function setLinkedSuppliers($discountId, $supplierIds)
    {
        try {
            $this->db->beginTransaction();
            $del = $this->db->prepare("DELETE FROM discount_suppliers WHERE discount_id = :did");
            $del->bindParam(':did', $discountId);
            $del->execute();
            if (!empty($supplierIds)) {
                $ins = $this->db->prepare("INSERT INTO discount_suppliers (discount_id, supplier_id) VALUES (:did, :sid)");
                foreach ($supplierIds as $sid) {
                    $ins->bindParam(':did', $discountId);
                    $ins->bindParam(':sid', $sid);
                    $ins->execute();
                }
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }
}
