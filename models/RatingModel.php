<?php
require_once __DIR__ . "/../models/BaseModel.php";

class RatingModel extends BaseModel
{
    // Insert a rating and optional images
    public function insertRating($data, $images = [])
    {
        // data: product_id, user_id (optional), rating, title, comment, ip_address
        if (empty($data['product_id']) || empty($data['rating'])) {
            return false;
        }
        $rating = (int)$data['rating'];
        if ($rating < 1 || $rating > 5) return false;

        // ensure product exists
        $productId = $data['product_id'];
        $sqlCheck = "SELECT COUNT(*) FROM sp WHERE id = ?";
        try {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$productId]);
            if ($stmt->fetchColumn() == 0) return false;
        } catch (PDOException $e) {
            return false;
        }

        // generate id
        $id = 'r' . time() . rand(1000, 9999);

        $sql = "INSERT INTO ratings (id, product_id, user_id, rating, title, comment, is_visible, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        try {
            $stmt = $this->db->prepare($sql);
            $userId = isset($data['user_id']) ? $data['user_id'] : null;
            $title = isset($data['title']) ? $data['title'] : null;
            $comment = isset($data['comment']) ? $data['comment'] : null;
            $isVisible = isset($data['is_visible']) ? (int)$data['is_visible'] : 1;
            $ip = isset($data['ip_address']) ? $data['ip_address'] : null;
            $stmt->execute([$id, $productId, $userId, $rating, $title, $comment, $isVisible, $ip]);

            // insert images
            foreach ($images as $img) {
                if (empty($img)) continue;
                $this->addImage($id, $img, basename($img));
            }

            return $id;
        } catch (PDOException $e) {
            return false;
        }
    }

    // Add image row for rating
    public function addImage($ratingId, $filePath, $fileName = null)
    {
        $sql = "INSERT INTO rating_images (rating_id, file_path, file_name) VALUES (?, ?, ?)";
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$ratingId, $filePath, $fileName]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // List ratings by product with pagination
    public function listByProduct($productId, $page = 1, $perPage = 10, $onlyVisible = true)
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $productId = (string) $productId;

        try {
            // Count total matching rows
            $countSql = "SELECT COUNT(*) FROM ratings WHERE product_id = :productId" . ($onlyVisible ? " AND is_visible = 1" : "");
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute([':productId' => $productId]);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM ratings WHERE product_id = :productId" . ($onlyVisible ? " AND is_visible = 1" : "") . " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            // bind as integers for limit/offset
            $stmt->bindValue(':productId', $productId, PDO::PARAM_STR);
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // fetch images for ratings
            foreach ($rows as &$r) {
                $r['images'] = $this->getImages($r['id']);
            }

            return ['data' => $rows, 'total' => $total];
        } catch (PDOException $e) {
            return ['data' => [], 'total' => 0];
        }
    }

    // Get images for a rating
    public function getImages($ratingId)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM rating_images WHERE rating_id = ? ORDER BY id ASC");
            $stmt->execute([$ratingId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // Get average rating and distribution
    public function getAverage($productId)
    {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS cnt, AVG(rating) AS avg FROM ratings WHERE product_id = ? AND is_visible = 1");
            $stmt->execute([$productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = isset($row['cnt']) ? (int)$row['cnt'] : 0;
            $avg = isset($row['avg']) ? (float)$row['avg'] : 0.0;

            $distStmt = $this->db->prepare("SELECT rating, COUNT(*) AS cnt FROM ratings WHERE product_id = ? AND is_visible = 1 GROUP BY rating");
            $distStmt->execute([$productId]);
            $distRows = $distStmt->fetchAll(PDO::FETCH_ASSOC);
            $distribution = [1=>0,2=>0,3=>0,4=>0,5=>0];
            foreach ($distRows as $d) {
                $distribution[(int)$d['rating']] = (int)$d['cnt'];
            }

            return ['average' => $avg, 'count' => $count, 'distribution' => $distribution];
        } catch (PDOException $e) {
            return ['average' => 0, 'count' => 0, 'distribution' => [1=>0,2=>0,3=>0,4=>0,5=>0]];
        }
    }

    public function findById($id)
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM ratings WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return null;
            $row['images'] = $this->getImages($id);
            return $row;
        } catch (PDOException $e) {
            return null;
        }
    }

    public function hideRating($id, $flag)
    {
        try {
            $stmt = $this->db->prepare("UPDATE ratings SET is_visible = ? WHERE id = ?");
            $stmt->execute([(int)$flag, $id]);
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function deleteRating($id)
    {
        // Delete images rows and files
        $images = $this->getImages($id);
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("DELETE FROM rating_images WHERE rating_id = ?");
            $stmt->execute([$id]);
            $stmt2 = $this->db->prepare("DELETE FROM ratings WHERE id = ?");
            $stmt2->execute([$id]);
            $this->db->commit();

            // delete files
            foreach ($images as $img) {
                $path = __DIR__ . '/../' . $img['file_path'];
                if (file_exists($path)) @unlink($path);
            }

            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
            return false;
        }
    }

    // List all ratings (admin) with filters and pagination
    public function listAll($page = 1, $perPage = 50, $keyword = '', $productId = null, $visible = '', $sort = 'date_desc')
    {
        $page = max(1, (int)$page);
        $perPage = max(1, (int)$perPage);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($keyword)) {
            $where[] = "(comment LIKE :kw OR title LIKE :kw OR user_id LIKE :kw OR product_id LIKE :kw)";
            $params[':kw'] = '%' . $keyword . '%';
        }
        if (!empty($productId)) {
            $where[] = "product_id = :pid";
            $params[':pid'] = $productId;
        }
        if ($visible !== '' && $visible !== null) {
            $where[] = "is_visible = :vis";
            $params[':vis'] = (int)$visible;
        }
        $whereSql = empty($where) ? '' : (' WHERE ' . implode(' AND ', $where));

        $order = "ORDER BY created_at DESC";
        if ($sort === 'date_asc') $order = "ORDER BY created_at ASC";
        if ($sort === 'rating_desc') $order = "ORDER BY rating DESC";
        if ($sort === 'rating_asc') $order = "ORDER BY rating ASC";

        try {
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM ratings{$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM ratings{$whereSql} {$order} LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$r) {
                $r['images'] = $this->getImages($r['id']);
            }
            return ['data' => $rows, 'total' => $total];
        } catch (PDOException $e) {
            return ['data' => [], 'total' => 0];
        }
    }
}
