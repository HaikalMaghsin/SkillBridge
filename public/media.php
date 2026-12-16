<?php
// @frontend-doc
// @cari: role=public | modul=Media: Proxy R2 | file=media.php | topik=proxy, cloudflare r2, avatar, evidence, cv, company logos, whitelist prefix, etag, cache browser, content-type
// =============================================================================
// media.php — Proxy same-origin objek Cloudflare R2 (avatars/evidence/cv)
// =============================================================================
// Deskripsi : Endpoint proxy yang mengalirkan objek dari bucket Cloudflare R2
//             lewat domain aplikasi, dipakai di semua halaman yang menampilkan
//             gambar/berkas (avatar, evidence, CV, logo perusahaan).
// Role      : public (endpoint terbuka, tanpa sesi/auth)
// Dipanggil  : diakses langsung via <img src="/media.php?key=..."> / <a href>
// Bergantung : includes/config/r2.php (fungsi r2_get_object)
// Catatan   : Menjaga tampilan aset walau domain r2.dev diblokir jaringan/ISP.
//             Whitelist prefix + cegah traversal sebagai pertahanan utama.
//             Mendukung ETag/If-None-Match (304) untuk cache di browser.
// =============================================================================
require_once __DIR__ . '/../includes/config/r2.php';

// ==== Parsing & Validasi Key ====
// Ambil parameter key dari query string, buang slash di depan.
$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
$key = ltrim($key, '/');

// Validasi ketat: hanya karakter aman, tanpa traversal, dan prefix yang diizinkan.
if ($key === '' || strpos($key, '..') !== false || !preg_match('#^[A-Za-z0-9._\-/]+$#', $key)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid media key';
    exit;
}

// ==== Whitelist Prefix yang Diizinkan ====
$allowedPrefixes = ['avatars/', 'evidence/', 'cv/', 'company_logos/'];
$allowed = false;
foreach ($allowedPrefixes as $prefix) {
    if (strpos($key, $prefix) === 0) {
        $allowed = true;
        break;
    }
}
if (!$allowed) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}

// ==== Cache Browser (ETag / 304) ====
// Cache di browser untuk mengurangi beban server.
$etag = '"' . md5($key) . '"';
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}

// ==== Ambil Objek dari R2 ====
$result = r2_get_object($key);
if (empty($result['ok'])) {
    error_log('media.php fetch failed for ' . $key . ': ' . ($result['error'] ?? 'unknown'));
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Media not found';
    exit;
}

// ==== Tentukan Content-Type & Kirim Respons ====
// Ambil isi body, petakan ekstensi ke MIME, lalu stream isi ke klien.
$body = (string) $result['body'];
$ext = strtolower(pathinfo($key, PATHINFO_EXTENSION));
$contentTypes = [
    'webp' => 'image/webp',
    'png'  => 'image/png',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'gif'  => 'image/gif',
    'pdf'  => 'application/pdf',
];
$contentType = $contentTypes[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $contentType);
header('Content-Length: ' . strlen($body));
header('Cache-Control: public, max-age=86400');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');

echo $body;
