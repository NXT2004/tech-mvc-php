<?php

class DB
{
    private $host = "localhost";
    private $user = "root";
    private $pass = "";
    private $dbName = "website_fruits";
    protected $db;
    /**
     * Thiết lập kết nối DB khi khởi tạo
     */
    public function __construct()
    {
        $this->db = $this->connection();
    }

    /**
     * Tạo và trả về PDO connection
     * @return PDO|int PDO object khi thành công, -1 khi lỗi
     */
    public function connection()
    {
        $dns = "mysql:host=" . $this->host . ";dbname=" . $this->dbName.";charset=utf8mb4";
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        try {
            $pdo = new PDO($dns, $this->user, $this->pass, $options);
//            echo "Kết nối thành công\n";
            return $pdo;
        }
        catch (PDOException $e) {
            echo "Kết nối không thành công"."\n".$e->getMessage();
            return -1;
        }
    }
}