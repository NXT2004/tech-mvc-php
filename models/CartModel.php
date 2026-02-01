<?php
require_once __DIR__ . "/../models/BaseModel.php";

class CartModel extends BaseModel
{
    // generate random id similar to other models
    private function generateId($length = 20)
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $id;
    }

    private function getCartRowByUser($userId)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM cart WHERE user_id = :user_id LIMIT 1");
            $stmt->bindParam(':user_id', $userId);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    private function createCartForUser($userId)
    {
        try {
            $id = $this->generateId(20);
            $stmt = $this->db->prepare("INSERT INTO cart (id, user_id, created_at, updated_at) VALUES (:id, :user_id, NOW(), NOW())");
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':user_id', $userId);
            if ($stmt->execute()) return $id;
            return null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Get cart items for a user as [productId => qty]
     */
    public function getCartItemsByUser($userId)
    {
        try {
            $cart = $this->getCartRowByUser($userId);
            if (!$cart) return [];
            $cartId = $cart['id'];
            $stmt = $this->db->prepare("SELECT product_id, quantity, price FROM cart_items WHERE cart_id = :cart_id");
            $stmt->bindParam(':cart_id', $cartId);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $res = [];
            foreach ($rows as $r) {
                $res[$r['product_id']] = (int)$r['quantity'];
            }
            return $res;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Save cart items for user by replacing existing items
     * $items is array productId => qty
     */
    public function saveCartItems($userId, $items)
    {
        try {
            $this->db->beginTransaction();
            $cart = $this->getCartRowByUser($userId);
            if (!$cart) {
                $cartId = $this->createCartForUser($userId);
            } else {
                $cartId = $cart['id'];
            }

            // remove existing items
            $del = $this->db->prepare("DELETE FROM cart_items WHERE cart_id = :cart_id");
            $del->bindParam(':cart_id', $cartId);
            $del->execute();

            if (!empty($items)) {
                $ins = $this->db->prepare("INSERT INTO cart_items (id, cart_id, product_id, quantity, price, created_at) VALUES (:id, :cart_id, :product_id, :quantity, :price, NOW())");
                foreach ($items as $pid => $qty) {
                    // determine price from product table (effective price if khuyenMai exists)
                    $pstmt = $this->db->prepare("SELECT giaXuat, COALESCE(khuyenMai,0) as khuyenMai FROM sp WHERE id = :pid LIMIT 1");
                    $pstmt->bindValue(':pid', $pid);
                    $pstmt->execute();
                    $prow = $pstmt->fetch(PDO::FETCH_ASSOC);
                    $price = 0;
                    if ($prow) {
                        $giaGoc = (float)$prow['giaXuat'];
                        $km = (int)$prow['khuyenMai'];
                        if ($km > 0) $price = $giaGoc * (100 - $km) / 100.0;
                        else $price = $giaGoc;
                    }

                    $id = $this->generateId(20);
                    $ins->bindValue(':id', $id);
                    $ins->bindValue(':cart_id', $cartId);
                    $ins->bindValue(':product_id', $pid);
                    $ins->bindValue(':quantity', $qty, PDO::PARAM_INT);
                    $ins->bindValue(':price', $price);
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

    public function clearCart($userId)
    {
        try {
            $cart = $this->getCartRowByUser($userId);
            if (!$cart) return true;
            $cartId = $cart['id'];
            $stmt = $this->db->prepare("DELETE FROM cart_items WHERE cart_id = :cart_id");
            $stmt->bindParam(':cart_id', $cartId);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    public function addItem($userId, $productId, $qty = 1)
    {
        // Maintain backward compatibility: add by increasing existing quantity
        $qty = (int)$qty;
        if ($qty < 1) $qty = 1;
        $existing = $this->getCartItemsByUser($userId);
        $currentQty = isset($existing[$productId]) ? (int)$existing[$productId] : 0;
        return $this->setItemQuantity($userId, $productId, $currentQty + $qty);
    }

    /**
     * Set exact quantity for a cart item (0 will remove)
     */
    public function setItemQuantity($userId, $productId, $qty)
    {
        try {
            $qty = (int)$qty;
            if ($qty < 0) $qty = 0;

            $cart = $this->getCartRowByUser($userId);
            if (!$cart) {
                $cartId = $this->createCartForUser($userId);
            } else {
                $cartId = $cart['id'];
            }

            $stmt = $this->db->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id LIMIT 1");
            $stmt->bindValue(':cart_id', $cartId);
            $stmt->bindValue(':product_id', $productId);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            // determine price from product table
            $pstmt = $this->db->prepare("SELECT giaXuat, COALESCE(khuyenMai,0) as khuyenMai, soLuong FROM sp WHERE id = :pid LIMIT 1");
            $pstmt->bindValue(':pid', $productId);
            $pstmt->execute();
            $prow = $pstmt->fetch(PDO::FETCH_ASSOC);
            $price = 0;
            $stock = null;
            if ($prow) {
                $giaGoc = (float)$prow['giaXuat'];
                $km = (int)$prow['khuyenMai'];
                if ($km > 0) $price = $giaGoc * (100 - $km) / 100.0;
                else $price = $giaGoc;
                $stock = isset($prow['soLuong']) ? (int)$prow['soLuong'] : null;
                if ($stock !== null && $stock >= 0 && $qty > $stock) {
                    $qty = $stock;
                }
            }

            if ($qty <= 0) {
                if ($row) {
                    $del = $this->db->prepare("DELETE FROM cart_items WHERE id = :id");
                    $del->bindValue(':id', $row['id']);
                    return $del->execute();
                }
                return true;
            }

            if ($row) {
                $u = $this->db->prepare("UPDATE cart_items SET quantity = :qty, price = :price WHERE id = :id");
                $u->bindValue(':qty', $qty, PDO::PARAM_INT);
                $u->bindValue(':price', $price);
                $u->bindValue(':id', $row['id']);
                return $u->execute();
            } else {
                $id = $this->generateId(20);
                $i = $this->db->prepare("INSERT INTO cart_items (id, cart_id, product_id, quantity, price, created_at) VALUES (:id, :cart_id, :product_id, :quantity, :price, NOW())");
                $i->bindValue(':id', $id);
                $i->bindValue(':cart_id', $cartId);
                $i->bindValue(':product_id', $productId);
                $i->bindValue(':quantity', $qty, PDO::PARAM_INT);
                $i->bindValue(':price', $price);
                return $i->execute();
            }
        } catch (PDOException $e) {
            return false;
        }
    }

    public function removeItem($userId, $productId)
    {
        try {
            $cart = $this->getCartRowByUser($userId);
            if (!$cart) return false;
            $cartId = $cart['id'];
            $stmt = $this->db->prepare("DELETE FROM cart_items WHERE cart_id = :cart_id AND product_id = :product_id");
            $stmt->bindParam(':cart_id', $cartId);
            $stmt->bindParam(':product_id', $productId);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
}
