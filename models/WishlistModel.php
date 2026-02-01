<?php
require_once __DIR__ . "/../models/BaseModel.php";

class WishlistModel extends BaseModel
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

    private function getWishlistRow($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM wishlist WHERE user_id = :uid LIMIT 1");
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function getOrCreateWishlistId($userId, $name = 'Yeu thich')
    {
        $row = $this->getWishlistRow($userId);
        if ($row) return $row['id'];
        try {
            $id = $this->generateId(20);
            $stmt = $this->db->prepare("INSERT INTO wishlist (id, user_id, name, created_at) VALUES (:id, :uid, :name, NOW())");
            $stmt->bindValue(':id', $id);
            $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':name', $name);
            if ($stmt->execute()) return $id;
            return null;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function addItem($userId, $productId, $note = null)
    {
        $wishlistId = $this->getOrCreateWishlistId($userId);
        if (!$wishlistId) return false;
        try {
            $check = $this->db->prepare("SELECT id FROM wishlist_items WHERE wishlist_id = :wid AND product_id = :pid LIMIT 1");
            $check->bindValue(':wid', $wishlistId);
            $check->bindValue(':pid', $productId);
            $check->execute();
            $exists = $check->fetch(PDO::FETCH_ASSOC);
            if ($exists) {
                if ($note !== null) {
                    $upd = $this->db->prepare("UPDATE wishlist_items SET note = :note WHERE id = :id");
                    $upd->bindValue(':note', $note);
                    $upd->bindValue(':id', $exists['id']);
                    $upd->execute();
                }
                return true;
            }
            $stmt = $this->db->prepare("INSERT INTO wishlist_items (wishlist_id, product_id, note, added_at) VALUES (:wid, :pid, :note, NOW())");
            $stmt->bindValue(':wid', $wishlistId);
            $stmt->bindValue(':pid', $productId);
            $stmt->bindValue(':note', $note);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function removeItem($userId, $productId)
    {
        $row = $this->getWishlistRow($userId);
        if (!$row) return false;
        try {
            $stmt = $this->db->prepare("DELETE FROM wishlist_items WHERE wishlist_id = :wid AND product_id = :pid");
            $stmt->bindValue(':wid', $row['id']);
            $stmt->bindValue(':pid', $productId);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function listItems($userId, array $filters = [])
    {
        $params = [':uid' => $userId];
        $where = ['w.user_id = :uid'];

        if (!empty($filters['q'])) {
            $where[] = 'p.tenSP LIKE :q';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['type'])) {
            $where[] = 'p.idLoaiSP = :type';
            $params[':type'] = $filters['type'];
        }
        if (!empty($filters['supplier'])) {
            $where[] = 'p.idNCC = :supplier';
            $params[':supplier'] = $filters['supplier'];
        }
        if (!empty($filters['has_discount'])) {
            $where[] = 'COALESCE(p.khuyenMai,0) > 0';
        }

        $order = 'wi.added_at DESC';
        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'name_asc':
                    $order = 'p.tenSP ASC';
                    break;
                case 'name_desc':
                    $order = 'p.tenSP DESC';
                    break;
                case 'price_asc':
                    $order = 'effective_price ASC';
                    break;
                case 'price_desc':
                    $order = 'effective_price DESC';
                    break;
                case 'discount_desc':
                    $order = 'p.khuyenMai DESC';
                    break;
                case 'discount_asc':
                    $order = 'p.khuyenMai ASC';
                    break;
                default:
                    $order = 'wi.added_at DESC';
            }
        }

        $sql = "SELECT wi.*, w.user_id, p.tenSP, p.idLoaiSP, p.idNCC, p.giaXuat, p.khuyenMai, p.hinhAnh,
                       (p.giaXuat * (100 - COALESCE(p.khuyenMai,0)) / 100) AS effective_price,
                       c.tenLoaiSP AS category_name,
                       n.tenNCC AS supplier_name
                FROM wishlist w
                JOIN wishlist_items wi ON w.id = wi.wishlist_id
                JOIN sp p ON wi.product_id = p.id
                LEFT JOIN loaisp c ON p.idLoaiSP = c.id
                LEFT JOIN nhacungcap n ON p.idNCC = n.id";
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY {$order}";

        try {
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getUsersWatchingProduct($productId)
    {
        try {
            $stmt = $this->db->prepare("SELECT u.id, u.username, u.email
                                        FROM wishlist_items wi
                                        JOIN wishlist w ON wi.wishlist_id = w.id
                                        JOIN users u ON w.user_id = u.id
                                        WHERE wi.product_id = :pid");
            $stmt->bindValue(':pid', $productId);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
}
