<?php
if (defined('APP_CONFIG_LOADED')) {
    return;
}

define('APP_CONFIG_LOADED', true);

// Determine APP_URL dynamically so assets work on both localhost and deployed domains
if (PHP_SAPI === 'cli' || (isset($_SERVER['HTTP_HOST']) && PHP_SAPI !== 'cli')) {
    // Determine protocol
    $isHttps = false;
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $isHttps = true;
    }
    if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
        $isHttps = true;
    }
    // Respect common proxy/provided headers
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        $isHttps = true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        $isHttps = true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTOCOL']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTOCOL']) === 'https') {
        $isHttps = true;
    }
    if (!empty($_SERVER['HTTP_X_URL_SCHEME']) && strtolower($_SERVER['HTTP_X_URL_SCHEME']) === 'https') {
        $isHttps = true;
    }
    if (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) === 'on') {
        $isHttps = true;
    }
    if (!empty($_SERVER['REQUEST_SCHEME']) && strtolower($_SERVER['REQUEST_SCHEME']) === 'https') {
        $isHttps = true;
    }
    // Cloudflare's header can be JSON like {"scheme":"https"}
    if (!empty($_SERVER['HTTP_CF_VISITOR'])) {
        $cf = $_SERVER['HTTP_CF_VISITOR'];
        if (strpos($cf, 'https') !== false) $isHttps = true;
        // attempt json parse
        $cfj = @json_decode($cf, true);
        if (is_array($cfj) && isset($cfj['scheme']) && strtolower($cfj['scheme']) === 'https') {
            $isHttps = true;
        }
    }

    $protocol = $isHttps ? 'https' : 'http';

    // Host (including port if present)
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';

    // Attempt to compute project folder relative to DOCUMENT_ROOT so APP_URL is stable
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $projectRoot = realpath(__DIR__ . '/..');
    $scriptDir = '';
    if ($docRoot && $projectRoot && strpos($projectRoot, $docRoot) === 0) {
        $scriptDir = substr($projectRoot, strlen($docRoot));
        $scriptDir = str_replace('\\', '/', $scriptDir);
        $scriptDir = rtrim($scriptDir, '/');
        if ($scriptDir === '') $scriptDir = '';
    } else {
        // Fallback: dirname of the executed script (legacy behavior)
        $scriptDir = rtrim(dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/'), '\/');
        if ($scriptDir === '/' || $scriptDir === '\\') $scriptDir = '';
    }

    define('APP_URL', $protocol . '://' . $host . $scriptDir);
    // scheme-less base for assets (avoids mixed-content if the site uses HTTPS but APP_URL may be http)
    $app_base = preg_replace('#^https?://#', '', ( $protocol . '://' . $host . $scriptDir ));
    define('APP_BASE', '//' . trim($app_base, '/'));
} else {
    // Fallback for non-web contexts
    define('APP_URL', 'http://localhost/wood-mvc-php');
    define('APP_BASE', '//localhost/wood-mvc-php');
}

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'xuantu6824@gmail.com');
define('SMTP_PASS', 'nvax jrhx lhlx whjq');
define('SMTP_SECURE', 'tls');
define('MAIL_FROM', 'info@mail.com');
define('MAIL_FROM_NAME', 'TechCome Shop');
