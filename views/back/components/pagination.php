<?php
/**
 * Render admin pagination controls with jump box and page label.
 *
 * @param int    $currentPage
 * @param int    $totalItems
 * @param int    $perPage
 * @param string $baseUrl     Absolute url without query string
 * @param array  $params      Extra query params to persist (will override page)
 * @return string             HTML markup
 */
if (!function_exists('renderAdminPagination')) {
    function renderAdminPagination($currentPage, $totalItems, $perPage, $baseUrl, array $params = [], $pageParam = 'page')
    {
        $totalPages = max(1, (int)ceil($totalItems / max(1, $perPage)));
        $currentPage = max(1, min((int)$currentPage, $totalPages));
        if ($totalPages <= 1) {
            return '';
        }

        // remove empty params so query string is clean
        $cleanParams = [];
        $anchor = '';
        foreach ($params as $k => $v) {
            if ($k === 'anchor') {
                $anchor = is_string($v) && $v !== '' ? '#' . ltrim($v, '#') : '';
                continue;
            }
            if ($v === null || $v === '') continue;
            $cleanParams[$k] = $v;
        }

        $buildUrl = function($page) use ($baseUrl, $cleanParams, $pageParam, $anchor) {
            $query = $cleanParams;
            $query[$pageParam] = $page;
            $qs = http_build_query($query);
            return rtrim($baseUrl, '?') . ($qs ? '?' . $qs : '') . $anchor;
        };

        $html = '<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-2">';
        $html .= '<nav><ul class="pagination mb-0">';

        if ($totalPages > 5) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl(1)) . '">&laquo;</a></li>';
        }

        $start = max(1, $currentPage - 2);
        $end   = min($totalPages, $currentPage + 2);

        for ($p = $start; $p < $currentPage; $p++) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($p)) . '">' . $p . '</a></li>';
        }

        $html .= '<li class="page-item active"><span class="page-link">' . $currentPage . '</span></li>';

        for ($p = $currentPage + 1; $p <= $end; $p++) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($p)) . '">' . $p . '</a></li>';
        }

        if ($totalPages > 5) {
            $html .= '<li class="page-item"><a class="page-link" href="' . htmlspecialchars($buildUrl($totalPages)) . '">&raquo;</a></li>';
        }

        $html .= '</ul></nav>';

        // Jump form
        $html .= '<form class="d-flex align-items-center gap-2" method="get" action="' . htmlspecialchars($baseUrl) . '">';
        foreach ($cleanParams as $k => $v) {
            if ($k === $pageParam) continue;
            $html .= '<input type="hidden" name="' . htmlspecialchars($k) . '" value="' . htmlspecialchars($v) . '">';
        }
        $html .= '<div class="input-group input-group-sm" style="width: 170px;">';
        $html .= '<span class="input-group-text">Trang</span>';
        $html .= '<input type="number" min="1" max="' . $totalPages . '" name="' . htmlspecialchars($pageParam) . '" value="' . $currentPage . '" class="form-control">';
        $html .= '<button class="btn btn-outline-secondary" type="submit">Go</button>';
        $html .= '</div>';
        $html .= '<span class="text-muted small">Trang ' . $currentPage . ' / ' . $totalPages . '</span>';
        $html .= '</form>';

        $html .= '</div>';
        return $html;
    }
}
