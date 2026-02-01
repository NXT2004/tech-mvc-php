<?php
require_once __DIR__ . "/../models/BaseModel.php";

class HomeModuleModel extends BaseModel
{
    private $table = 'home_modules';

    public function __construct()
    {
        parent::__construct();
        $this->ensureTable();
    }

    /**
     * Ensure the home_modules table exists so admin/front pages do not break.
     * Uses the schema from migrations/db.sql and adds a safe collation.
     */
    private function ensureTable()
    {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    module_key VARCHAR(50) NOT NULL,
                    title VARCHAR(100) NULL,
                    config_json LONGTEXT COLLATE utf8mb4_bin NULL CHECK (json_valid(`config_json`)),
                    position INT DEFAULT 0 NULL,
                    is_active TINYINT(1) DEFAULT 1 NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP NULL,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT unique_module_key UNIQUE (module_key)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        try {
            $this->db->exec($sql);
        } catch (PDOException $e) {
            // silent fail to avoid breaking render
        }
    }

    /**
     * Get all modules (optionally only active ones) ordered by position.
     * @param bool $onlyActive
     * @return array
     */
    public function getModules($onlyActive = false)
    {
        $sql = "SELECT * FROM {$this->table}";
        if ($onlyActive) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY position ASC, id ASC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $normalized = [];
            foreach ($rows as $row) {
                $normalized[] = $this->normalizeRow($row);
            }
            if (empty($normalized)) {
                if ($onlyActive) {
                    $this->seedDefaultModules();
                    return $this->getModules($onlyActive);
                }
                $normalized = $this->seedDefaultModules();
            }
            return $normalized;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Save and reorder modules in one go. Missing module_keys will be created.
     * Modules not present in the payload will be removed.
     * @param array $modules
     * @return bool
     */
    public function saveModules(array $modules)
    {
        $cleaned = [];
        foreach ($modules as $module) {
            $cleaned[] = $this->sanitizeIncomingModule($module);
        }

        try {
            $this->db->beginTransaction();

            // delete modules not in payload
            $keys = array_column($cleaned, 'module_key');
            if (empty($keys)) {
                $this->db->exec("DELETE FROM {$this->table}");
            } else {
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $deleteSql = "DELETE FROM {$this->table} WHERE module_key NOT IN ({$placeholders})";
                $deleteStmt = $this->db->prepare($deleteSql);
                foreach ($keys as $idx => $key) {
                    $deleteStmt->bindValue($idx + 1, $key, PDO::PARAM_STR);
                }
                $deleteStmt->execute();
            }

            // upsert modules with new order
            $upsertSql = "INSERT INTO {$this->table} (module_key, title, config_json, position, is_active)
                          VALUES (:module_key, :title, :config_json, :position, :is_active)
                          ON DUPLICATE KEY UPDATE
                              title = VALUES(title),
                              config_json = VALUES(config_json),
                              position = VALUES(position),
                              is_active = VALUES(is_active)";
            $upsert = $this->db->prepare($upsertSql);

            $position = 1;
            foreach ($cleaned as $module) {
                $module['position'] = $position++;
                $upsert->bindValue(':module_key', $module['module_key'], PDO::PARAM_STR);
                $upsert->bindValue(':title', $module['title'], PDO::PARAM_STR);
                $upsert->bindValue(':config_json', json_encode($module['config']));
                $upsert->bindValue(':position', (int)$module['position'], PDO::PARAM_INT);
                $upsert->bindValue(':is_active', (int)$module['is_active'], PDO::PARAM_INT);
                $upsert->execute();
            }

            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            $this->db->rollBack();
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
        $ids = $this->limitIds($ids, 10);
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

    /**
     * Fetch posts by ids preserving order (published only).
     * @param array $ids
     * @return array
     */
    public function getPostsByIds(array $ids)
    {
        $ids = $this->limitIds($ids, 10);
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $orderField = implode(',', array_fill(0, count($ids), '?'));

        $sql = "SELECT * FROM post
                WHERE isPublished = 1 AND id IN ({$placeholders})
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

    /**
     * Normalize a database row to a structured array with defaults.
     * @param array $row
     * @return array
     */
    private function normalizeRow(array $row)
    {
        $config = $this->decodeConfig($row['config_json'] ?? '{}');
        $type = isset($config['type']) ? $config['type'] : 'image';
        $config = $this->sanitizeConfig($type, $config, $row['title'] ?? '');
        $title = $config['title'];

        return [
            'id' => isset($row['id']) ? (int)$row['id'] : null,
            'module_key' => $row['module_key'] ?? $this->generateKey(),
            'type' => $type,
            'title' => $title,
            'config' => $config,
            'position' => isset($row['position']) ? (int)$row['position'] : 0,
            'is_active' => isset($row['is_active']) ? (int)$row['is_active'] : 1,
        ];
    }

    /**
     * Build default modules when table is empty.
     * @return array
     */
    private function seedDefaultModules()
    {
        $defaults = [
            [
                'type' => 'image',
                'title' => '',
                'config' => [
                    'type' => 'image',
                    'title' => '',
                    'text' => '',
                    'image_path' => 'img/default.png',
                    'mode' => 'fill'
                ],
                'is_active' => 1
            ],
            [
                'type' => 'product_list',
                'title' => 'Danh sách sản phẩm',
                'config' => [
                    'type' => 'product_list',
                    'title' => 'Danh sách sản phẩm',
                    'product_ids' => [],
                    'mode' => 'grid'
                ],
                'is_active' => 1
            ],
            [
                'type' => 'post_list',
                'title' => 'Danh sách bài viết',
                'config' => [
                    'type' => 'post_list',
                    'title' => 'Danh sách bài viết',
                    'post_ids' => [],
                    'mode' => 'latest'
                ],
                'is_active' => 1
            ]
        ];

        $withKeys = [];
        $position = 1;
        foreach ($defaults as $module) {
            $module['module_key'] = $this->generateKey();
            $module['position'] = $position++;
            $withKeys[] = $module;
        }
        $this->saveModules($withKeys);
        return $this->getModules(true);
    }

    private function decodeConfig($json)
    {
        if (empty($json)) return [];
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function sanitizeIncomingModule(array $module)
    {
        $type = isset($module['type']) ? $module['type'] : ($module['config']['type'] ?? 'image');
        $config = isset($module['config']) && is_array($module['config']) ? $module['config'] : [];
        $config = $this->sanitizeConfig($type, $config, $module['title'] ?? '');
        $key = isset($module['module_key']) && $module['module_key'] !== '' ? substr($module['module_key'], 0, 50) : $this->generateKey();

        return [
            'module_key' => $key,
            'title' => $config['title'],
            'config' => $config,
            'position' => isset($module['position']) ? (int)$module['position'] : 0,
            'is_active' => isset($module['is_active']) ? (int)$module['is_active'] : 1,
            'type' => $config['type']
        ];
    }

    private function sanitizeConfig($type, array $config, $fallbackTitle = '')
    {
        $type = in_array($type, ['image', 'product_list', 'post_list'], true) ? $type : 'image';
        $config['type'] = $type;
        $title = isset($config['title']) ? trim($config['title']) : trim($fallbackTitle);

        if ($type === 'image') {
            $title = $title ?? '';
            $config = [
                'type' => 'image',
                'title' => $title,
                'text' => isset($config['text']) ? trim($config['text']) : '',
                'image_path' => $this->sanitizePath($config['image_path'] ?? 'img/default.png'),
                'mode' => $this->sanitizeOption($config['mode'] ?? 'fill', ['fill', 'sketch', 'contain'])
            ];
        } elseif ($type === 'product_list') {
            $title = $title !== '' ? $title : 'Danh sách sản phẩm';
            $config = [
                'type' => 'product_list',
                'title' => $title,
                'product_ids' => $this->limitIds($config['product_ids'] ?? [], 10),
                'mode' => $this->sanitizeOption($config['mode'] ?? 'grid', ['grid', 'carousel', 'spotlight'])
            ];
        } elseif ($type === 'post_list') {
            $title = $title !== '' ? $title : 'Danh sách bài viết';
            $config = [
                'type' => 'post_list',
                'title' => $title,
                'post_ids' => $this->limitIds($config['post_ids'] ?? [], 10),
                'mode' => $this->sanitizeOption($config['mode'] ?? 'selected', ['selected', 'latest'])
            ];
        }

        return $config;
    }

    private function sanitizePath($path)
    {
        $path = trim((string)$path);
        $path = str_replace(['..', '\\'], ['', '/'], $path);
        if ($path === '') return 'img/default.png';
        $path = ltrim($path, '/');
        if (strpos($path, 'public/') === 0) {
            $path = substr($path, 7);
        }
        return $path;
    }

    private function sanitizeOption($value, array $allowed)
    {
        return in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    private function limitIds($ids, $max = 10)
    {
        $ids = is_array($ids) ? $ids : [];
        $ids = array_filter(array_map('trim', $ids));
        $ids = array_unique($ids);
        return array_slice(array_values($ids), 0, $max);
    }

    private function generateKey()
    {
        try {
            return 'mod_' . substr(bin2hex(random_bytes(10)), 0, 20);
        } catch (Exception $e) {
            return 'mod_' . uniqid();
        }
    }
}
