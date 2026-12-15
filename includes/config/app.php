<?php
// includes/config/app.php
// Konfigurasi URL, Base Path, dan Helper Sanitasi Output

if (!defined('BASE_URL')) {
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $script_dir = str_replace('\\', '/', dirname($script_name));
    if ($script_dir === '.' || $script_dir === '/' || $script_dir === '') {
        $clean_base = '';
    } else {
        $clean_base = rtrim($script_dir, '/');
        do {
            $stripped = preg_replace('#/(mahasiswa|hr|admin|api|tools)$#', '', $clean_base);
            if ($stripped === $clean_base) {
                break;
            }
            $clean_base = rtrim($stripped, '/');
        } while (true);
    }
    define('BASE_URL', $clean_base);
}

function base_url($path = '') {
    $path = ltrim($path, '/');
    $base = BASE_URL;
    if ($base === '' || $base === '/' || $base === '.') {
        return '/' . $path;
    }
    return rtrim($base, '/') . '/' . $path;
}

function asset($path = '') {
    $url = base_url($path);
    $cleanPath = ltrim(preg_replace('/\?.*$/', '', (string)$path), '/');
    $realPath = __DIR__ . '/../../public/' . $cleanPath;
    if (file_exists($realPath)) {
        $mtime = filemtime($realPath);
        $sep = (strpos($url, '?') !== false) ? '&' : '?';
        return $url . $sep . 'v=' . $mtime;
    }
    return $url;
}

function app_url($path = '') {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $base = base_url($path);
    if ($base === '' || $base[0] !== '/') {
        $base = '/' . $base;
    }
    return rtrim($proto . '://' . $host, '/') . $base;
}

function e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate a canonical RFC 4122 UUID v4 string using random_bytes(16).
 * Compatible with PostgreSQL UUID columns without requiring pgcrypto or PostgreSQL 13+.
 */
function generate_uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); // Version 4
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); // Variant RFC 4122
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
