<?php

/**
 * Quản lý file markdown thông tin trang web trong public/info.
 */
class InfoPageModel
{
    private $baseDir = 'public/info';
    private $imgDir = 'public/info/img';
    private $activeFilePath = 'public/info/active.json';

    public function __construct()
    {
        $this->ensureDirs();
    }

    /**
     * Liệt kê danh sách file markdown kèm metadata.
     * @return array
     */
    public function listPages()
    {
        $this->ensureDirs();
        $files = glob($this->baseDir . '/*.md') ?: [];
        $pages = [];
        foreach ($files as $filePath) {
            $fileName = basename($filePath);
            $meta = $this->parseNameMeta($fileName);
            $pages[] = array_merge($meta, [
                'name' => $fileName,
                'base' => pathinfo($fileName, PATHINFO_FILENAME),
                'size' => filesize($filePath) ?: 0
            ]);
        }
        usort($pages, function ($a, $b) {
            return strcmp($b['updated_raw'] ?? '', $a['updated_raw'] ?? '');
        });
        return $pages;
    }

    /**
     * Đọc nội dung file markdown theo tên.
     * @param string $fileName
     * @return array|null
     */
    public function readPage($fileName)
    {
        $safe = $this->sanitizeFileName($fileName);
        if (!$safe) return null;
        $path = $this->baseDir . '/' . $safe;
        if (!is_file($path)) return null;
        $meta = $this->parseNameMeta($safe);
        return array_merge($meta, [
            'name' => $safe,
            'base' => pathinfo($safe, PATHINFO_FILENAME),
            'content' => file_get_contents($path),
            'size' => filesize($path) ?: 0
        ]);
    }

    /**
     * Lưu file markdown. Khi cập nhật sẽ đổi tên chứa created__updated.
     * @param string $content
     * @param string|null $currentFile
     * @param bool $saveAsNew
     * @return array metadata gồm name, content, created_raw, updated_raw
     */
    public function savePage($content, $currentFile = null, $saveAsNew = false)
    {
        $this->ensureDirs();
        $now = date('Ymd_His');
        $created = $now;
        $oldBase = null;

        if ($currentFile && !$saveAsNew) {
            $safe = $this->sanitizeFileName($currentFile);
            if ($safe) {
                $meta = $this->parseNameMeta($safe);
                $created = $meta['created_raw'] ?? $now;
                $oldBase = pathinfo($safe, PATHINFO_FILENAME);
            }
        } elseif ($currentFile && $saveAsNew) {
            $safe = $this->sanitizeFileName($currentFile);
            if ($safe) {
                $oldBase = pathinfo($safe, PATHINFO_FILENAME);
            }
        }

        $newName = $created . '__' . $now . '.md';
        $newBase = pathinfo($newName, PATHINFO_FILENAME);
        $contentToWrite = (string)$content;

        if ($oldBase && $newBase !== $oldBase) {
            // Đổi prefix ảnh trong nội dung để khớp tên file mới
            $contentToWrite = str_replace($oldBase . '-', $newBase . '-', $contentToWrite);
            $this->moveImages($oldBase, $newBase, $saveAsNew);
        }

        $targetPath = $this->baseDir . '/' . $newName;
        file_put_contents($targetPath, $contentToWrite);

        if (!$saveAsNew && $currentFile) {
            $oldPath = $this->baseDir . '/' . $this->sanitizeFileName($currentFile);
            if ($oldPath !== $targetPath && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return [
            'name' => $newName,
            'base' => $newBase,
            'content' => $contentToWrite,
            'created_raw' => $created,
            'updated_raw' => $now,
            'created_at' => $this->formatTimestamp($created),
            'updated_at' => $this->formatTimestamp($now)
        ];
    }

    /**
     * Xóa file và ảnh liên quan.
     * @param string $fileName
     * @return bool
     */
    public function deletePage($fileName)
    {
        $safe = $this->sanitizeFileName($fileName);
        if (!$safe) return false;
        $path = $this->baseDir . '/' . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
        $base = pathinfo($safe, PATHINFO_FILENAME);
        $this->deleteImagesByBase($base);
        // Nếu đang là file active thì chuyển active sang file đầu tiên (nếu có)
        $active = $this->getActiveFileName();
        if ($active === $safe) {
            $pages = $this->listPages();
            $newActive = $pages[0]['name'] ?? null;
            $this->setActiveFileName($newActive);
        }
        return true;
    }

    /**
     * Lưu ảnh gắn với file markdown, tên: <fileBase>-<stt>.<ext>
     * @param array $upload
     * @param string $pageName
     * @return string|null relative path (info/img/...)
     */
    public function saveImage(array $upload, $pageName)
    {
        $safe = $this->sanitizeFileName($pageName);
        if (!$safe) return null;
        $pagePath = $this->baseDir . '/' . $safe;
        if (!is_file($pagePath)) return null;
        if (!isset($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
            return null;
        }

        $base = pathinfo($safe, PATHINFO_FILENAME);
        $index = $this->nextImageIndex($base);
        $ext = strtolower(pathinfo($upload['name'] ?? '', PATHINFO_EXTENSION));
        if ($ext === '') {
            $ext = 'png';
        }
        $fileName = $base . '-' . $index . '.' . $ext;
        $target = $this->imgDir . '/' . $fileName;

        if (move_uploaded_file($upload['tmp_name'], $target)) {
            return 'info/img/' . $fileName;
        }
        return null;
    }

    /**
     * Lấy tên file đang được chọn hiển thị front-end.
     * @return string|null
     */
    public function getActiveFileName()
    {
        $this->ensureDirs();
        if (!is_file($this->activeFilePath)) return null;
        $json = file_get_contents($this->activeFilePath);
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || empty($decoded['name'])) return null;
        $safe = $this->sanitizeFileName($decoded['name']);
        if (!$safe) return null;
        return $safe;
    }

    /**
     * Đặt file hiển thị front-end.
     * @param string|null $fileName
     * @return bool
     */
    public function setActiveFileName($fileName)
    {
        $this->ensureDirs();
        if ($fileName === null) {
            if (is_file($this->activeFilePath)) {
                @unlink($this->activeFilePath);
            }
            return true;
        }
        $safe = $this->sanitizeFileName($fileName);
        if (!$safe) return false;
        $path = $this->baseDir . '/' . $safe;
        if (!is_file($path)) return false;
        return (bool)file_put_contents($this->activeFilePath, json_encode(['name' => $safe]));
    }

    private function ensureDirs()
    {
        if (!is_dir($this->baseDir)) {
            mkdir($this->baseDir, 0777, true);
        }
        if (!is_dir($this->imgDir)) {
            mkdir($this->imgDir, 0777, true);
        }
        if (!is_file($this->activeFilePath)) {
            // không tạo mặc định để tránh trỏ sai file; sẽ được đặt khi chọn
        }
    }

    private function sanitizeFileName($name)
    {
        $base = basename($name);
        if (!preg_match('/^[A-Za-z0-9_\\-\\.]+$/', $base)) {
            return null;
        }
        return $base;
    }

    private function parseNameMeta($fileName)
    {
        $created = $updated = null;
        $name = pathinfo($fileName, PATHINFO_FILENAME);
        $parts = explode('__', $name);
        if (!empty($parts[0])) {
            $created = $parts[0];
        }
        if (!empty($parts[1])) {
            $updated = $parts[1];
        }
        if (!$updated) {
            $updated = $created;
        }
        return [
            'created_raw' => $created,
            'updated_raw' => $updated,
            'created_at' => $this->formatTimestamp($created),
            'updated_at' => $this->formatTimestamp($updated)
        ];
    }

    private function formatTimestamp($raw)
    {
        if (!$raw) return '';
        $dt = DateTime::createFromFormat('Ymd_His', $raw);
        if ($dt instanceof DateTime) {
            return $dt->format('d/m/Y H:i:s');
        }
        return $raw;
    }

    private function moveImages($oldBase, $newBase, $copyInstead)
    {
        $this->ensureDirs();
        $pattern = $this->imgDir . '/' . $oldBase . '-*';
        foreach (glob($pattern) as $path) {
            if (!is_file($path)) continue;
            $suffix = substr(basename($path), strlen($oldBase . '-'));
            $target = $this->imgDir . '/' . $newBase . '-' . $suffix;
            if ($copyInstead) {
                @copy($path, $target);
            } else {
                @rename($path, $target);
            }
        }
    }

    private function deleteImagesByBase($base)
    {
        $pattern = $this->imgDir . '/' . $base . '-*';
        foreach (glob($pattern) as $img) {
            if (is_file($img)) {
                @unlink($img);
            }
        }
    }

    private function nextImageIndex($base)
    {
        $max = 0;
        $pattern = $this->imgDir . '/' . $base . '-*';
        foreach (glob($pattern) as $path) {
            $name = basename($path);
            if (preg_match('/^' . preg_quote($base, '/') . '\\-(\\d+)\\.[A-Za-z0-9]+$/', $name, $m)) {
                $num = (int)$m[1];
                if ($num > $max) $max = $num;
            }
        }
        return $max + 1;
    }
}
