<?php
require_once __DIR__ . "/../app/DB.php";

class BaseModel extends DB
{
    /**
     * Lấy tất cả bản ghi trong bảng
     * @param string $table
     * @return array
     */
    public function getAll($table)
    {
        $sql = "SELECT * FROM {$table}";
        try
        {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        catch (PDOException $e)
        {
            echo "Tải bảng {$table} không thành công: " . $e->getMessage();
            return [];
        }
    }

    /**
     * Xóa bản ghi theo ID
     * @param string $table
     * @param string $id
     * @return void|bool
     */
    public function delete($table, $id)
    {
        var_dump($id);
        $sqlCheck = "SELECT COUNT(*) FROM {$table} WHERE id = ?";
        try
        {
            $stmt = $this->db->prepare($sqlCheck);
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() == 0)
            {
                echo "Mã không tồn tại";
                return false;
            }
        }
        catch (PDOException $e)
        {
            $message = "Lỗi khi kiểm tra: " . $e->getMessage();
            echo "<script>alert('$message');</script>";
        }

        $sql = "DELETE FROM {$table} WHERE id = ?";
        try
        {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $message = "Xóa thành công: " . $id;
            echo "<script>alert('$message');</script>";
        }
        catch (PDOException $e)
        {
            $message = "Xóa không thành công: " . $e->getMessage();
            echo "<script>alert('$message');</script>";
        }
    }

    /**
     * Tìm bản ghi theo ID, trả về mảng dữ liệu
     * @param string $table
     * @param string $id
     * @return array|null
     */
    public function find($table, $id)
    {
        $sql = "SELECT * FROM {$table} WHERE id = ?";
        try
        {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        catch (PDOException $e)
        {
            echo "Không tìm thấy dữ liệu: " . $e->getMessage();
            return null;
        }
    }

    /**
     * Lấy ID nếu bản ghi tồn tại, ngược lại trả về null
     * @param string $table
     * @param string $id
     * @return string|null
     */
    public function getID($table, $id)
    {
        $sql = "SELECT id FROM {$table} WHERE id = ?";
        try
        {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row['id'] : null;
        }
        catch (PDOException $e)
        {
            echo "Không lấy được ID: " . $e->getMessage();
            return null;
        }
    }
}
