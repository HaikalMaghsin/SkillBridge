<?php
/*
|==========================================================================
| FITUR        : Konfigurasi URL Aplikasi, Aset, Sanitasi Output, & UUID v4
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Config/Storage
| FILE         : includes/config/app.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman publik (public/*.php), halaman role
|                (public/mahasiswa/*.php, hr, admin), layout, modul auth,
|                modul mail, r2.php, serta endpoint API (public/api/*.php)
| MEMANGGIL    : Tidak memanggil file lain (murni fungsi native PHP)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Deteksi & definisi konstanta BASE_URL dari SCRIPT_NAME
|   2. Pembentukan URL relatif aplikasi (base_url)
|   3. Pembentukan URL aset statis dengan cache-busting filemtime (asset)
|   4. Pembentukan URL absolut lengkap protokol & host (app_url)
|   5. Sanitasi output HTML anti-XSS (e)
|   6. Pembuatan UUID v4 kanonik RFC 4122 (generate_uuid_v4)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Deteksi & Definisi Konstanta BASE_URL
// Input   : $_SERVER['SCRIPT_NAME']
// Proses  : Menormalisasi direktori skrip dan memangkas segmen subfolder
//           role/API (mahasiswa, hr, admin, api, tools) hingga root public
// Output  : Konstanta global BASE_URL
// ------------------------------------------------------------------------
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

// ------------------------------------------------------------------------
// [TAHAP 2] Pembentuk URL Relatif Aplikasi
// Input   : string $path (path tujuan relatif dari root public)
// Proses  : Menggabungkan konstanta BASE_URL dengan $path tanpa duplikasi slash
// Output  : string URL relatif yang siap dipakai di href/action/redirect
// ------------------------------------------------------------------------
function base_url($path = '') {
    $path = ltrim($path, '/');
    $base = BASE_URL;
    if ($base === '' || $base === '/' || $base === '.') {
        return '/' . $path;
    }
    return rtrim($base, '/') . '/' . $path;
}

// ------------------------------------------------------------------------
// [TAHAP 3] Pembentuk URL Aset dengan Cache-Busting
// Input   : string $path (path file aset relatif di dalam folder public/)
// Proses  : Mengecek keberadaan file fisik di public/ dan menambahkan query
//           ?v=<filemtime> atau &v=<filemtime> jika file ditemukan
// Output  : string URL aset dengan parameter versi cache-busting
// ------------------------------------------------------------------------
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

// ------------------------------------------------------------------------
// [TAHAP 4] Pembentuk URL Absolut Aplikasi
// Input   : string $path, $_SERVER['HTTPS'], HTTP_X_FORWARDED_PROTO, HTTP_HOST
// Proses  : Mendeteksi skema http/https (termasuk di balik reverse proxy)
//           dan menggabungkannya dengan host serta base_url($path)
// Output  : string URL absolut lengkap (mis. untuk tautan email reset)
// ------------------------------------------------------------------------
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

// ------------------------------------------------------------------------
// [TAHAP 5] Helper Sanitasi Output HTML Anti-XSS
// Input   : mixed $value
// Proses  : Mengonversi karakter khusus HTML dengan ENT_QUOTES dan UTF-8
// Output  : string aman untuk dicetak di dalam markup HTML
// ------------------------------------------------------------------------
function e($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ------------------------------------------------------------------------
// [TAHAP 6] Generator UUID v4 Kanonik (RFC 4122)
// Input   : Tidak ada (menggunakan random_bytes(16))
// Proses  : Mengatur bit versi 4 dan varian RFC 4122 lalu memformat ke
//           string UUID standar tanpa bergantung ekstensi pgcrypto PostgreSQL
// Output  : string UUID v4 (36 karakter)
// ------------------------------------------------------------------------
function generate_uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40); // Version 4
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80); // Variant RFC 4122
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
