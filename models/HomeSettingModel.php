<?php
require_once __DIR__ . "/../models/BaseModel.php";

class HomeSettingModel extends BaseModel
{
    private $table = 'home_settings';

    public function __construct()
    {
        parent::__construct();
        $this->ensureTable();
    }

    /**
     * Create table if missing so admin/front pages do not break.
     */
    private function ensureTable()
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
                    id INT NOT NULL PRIMARY KEY,
                    banner_path VARCHAR(255) NULL,
                    logo_path VARCHAR(255) NULL,
                    featured_products TEXT NULL,
                    featured_layout VARCHAR(50) DEFAULT 'grid',
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        try {
            $this->db->exec($sql);
        } catch (PDOException $e) {
            // swallow errors to keep page rendering
        }
    }

    /**
     * Get homepage settings (with defaults).
     * @return array
     */
    public function getSettings()
    {
        $default = [
            'id' => 1,
            'banner_path' => '',
            'logo_path' => '',
            'featured_products' => [],
            'featured_layout' => 'grid'
        ];

        try {
            $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = 1 LIMIT 1");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                $this->seedDefault();
                return $default;
            }
            $row['featured_products'] = $this->decodeFeatured($row['featured_products'] ?? '');
            return $row;
        } catch (PDOException $e) {
            return $default;
        }
    }

    /**
     * Save homepage settings.
     * @param string $bannerPath
     * @param string $logoPath
     * @param array $featuredIds
     * @param string $layout
     * @return bool
     */
    public function saveSettings($bannerPath, $logoPath, array $featuredIds, $layout = 'grid')
    {
        $featured = $this->sanitizeFeatured($featuredIds);
        $layout = $this->sanitizeLayout($layout);
        $encoded = json_encode($featured);

        try {
            $sql = "INSERT INTO {$this->table} (id, banner_path, logo_path, featured_products, featured_layout)
                    VALUES (1, :banner, :logo, :featured, :layout)
                    ON DUPLICATE KEY UPDATE
                        banner_path = VALUES(banner_path),
                        logo_path = VALUES(logo_path),
                        featured_products = VALUES(featured_products),
                        featured_layout = VALUES(featured_layout)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':banner', $bannerPath, PDO::PARAM_STR);
            $stmt->bindValue(':logo', $logoPath, PDO::PARAM_STR);
            $stmt->bindValue(':featured', $encoded, PDO::PARAM_STR);
            $stmt->bindValue(':layout', $layout, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Fetch products by ids preserving order.
     * @param array $ids
     * @return array
     */
    public function getProductsByIds(array $ids)
    {
        $ids = $this->sanitizeFeatured($ids);
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $orderField = implode(',', array_fill(0, count($ids), '?'));

        $sql = "SELECT sp.*, (giaXuat * (100 - COALESCE(khuyenMai,0)) / 100) AS effective_price
                FROM sp
                WHERE id IN ({$placeholders})
                ORDER BY FIELD(id, {$orderField})";
        try {
            $stmt = $this->db->prepare($sql);
            $params = array_merge($ids, $ids);
            foreach ($params as $idx => $val) {
                $stmt->bindValue($idx + 1, $val, PDO::PARAM_STR);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    private function sanitizeFeatured(array $featuredIds)
    {
        $featuredIds = array_filter(array_map('trim', $featuredIds));
        $featuredIds = array_unique($featuredIds);
        return array_slice(array_values($featuredIds), 0, 10);
    }

    private function sanitizeLayout($layout)
    {
        $allowed = ['grid', 'carousel', 'spotlight'];
        return in_array($layout, $allowed, true) ? $layout : 'grid';
    }

    private function decodeFeatured($json)
    {
        if (empty($json)) return [];
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $this->sanitizeFeatured($decoded) : [];
    }

    private function seedDefault()
    {
        try {
            $stmt = $this->db->prepare("INSERT IGNORE INTO {$this->table} (id, banner_path, logo_path, featured_products, featured_layout) VALUES (1, '', '', '[]', 'grid')");
            $stmt->execute();
        } catch (PDOException $e) {
            // ignore
        }
    }
}
