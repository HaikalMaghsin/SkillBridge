<?php
/*
|==========================================================================
| FITUR        : Proxy Same-Origin Objek Media Cloudflare R2
| ROLE         : Shared: Mahasiswa/HR/Admin (Public Endpoint)
| LAYER        : Public Endpoint
| FILE         : public/media.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : r2_display_url() (includes/config/r2.php), tag <img> & <a>
|                untuk avatar, evidence, CV, dan logo perusahaan
| MEMANGGIL    : includes/config/r2.php (r2_get_object)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap r2.php, parsing parameter ?key, & validasi anti path-traversal
|   2. Validasi whitelist prefix direktori objek (avatars/, evidence/, cv/, company_logos/)
|   3. Evaluasi cache browser berbasis ETag / If-None-Match (HTTP 304)
|   4. Pengambilan isi biner objek dari Cloudflare R2 (r2_get_object)
|   5. Resolusi MIME Content-Type, pengiriman header keamanan/cache, & streaming body
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap & Validasi Keamanan Parameter ?key
// Input   : $_GET['key']
// Proses  : Memuat r2.php, menghapus leading slash, lalu menolak key kosong,
//           karakter traversal '..', atau karakter di luar [A-Za-z0-9._-/]
// Output  : String $key aman (atau HTTP 400 + exit)
// ------------------------------------------------------------------------
require_once __DIR__ . '/../includes/config/r2.php';

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
$key = ltrim($key, '/');

if ($key === '' || strpos($key, '..') !== false || !preg_match('#^[A-Za-z0-9._\-/]+$#', $key)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid media key';
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 2] Validasi Whitelist Prefix Direktori R2
// Input   : $key
// Proses  : Memastikan $key berawalan salah satu prefix yang diizinkan
//           (avatars/, evidence/, cv/, company_logos/)
// Output  : Lolos validasi (atau HTTP 404 + exit)
// ------------------------------------------------------------------------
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

// ------------------------------------------------------------------------
// [TAHAP 3] Evaluasi Cache Browser via ETag / If-None-Match
// Input   : $key & $_SERVER['HTTP_IF_NONE_MATCH']
// Proses  : Menghitung ETag md5($key); jika cocok langsung membalas HTTP 304
// Output  : HTTP 304 Not Modified (jika cache cocok) atau lanjut ambil ke R2
// ------------------------------------------------------------------------
$etag = '"' . md5($key) . '"';
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 4] Pengambilan Objek Biner dari Cloudflare R2
// Input   : $key
// Proses  : Memanggil r2_get_object($key); bila gagal mencatat error_log dan
//           mengembalikan HTTP 404
// Output  : Array $result berisi body biner objek
// ------------------------------------------------------------------------
$result = r2_get_object($key);
if (empty($result['ok'])) {
    error_log('media.php fetch failed for ' . $key . ': ' . ($result['error'] ?? 'unknown'));
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Media not found';
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 5] Resolusi MIME Content-Type & Streaming Respons Biner
// Input   : $result['body'], ekstensi file $key, $etag
// Proses  : Memetakan ekstensi ke Content-Type (webp/png/jpg/gif/pdf), lalu
//           mengirim header Content-Length, Cache-Control 24 jam, ETag,
//           X-Content-Type-Options: nosniff, dan isi biner berkas
// Output  : Stream biner berkas media ke browser
// ------------------------------------------------------------------------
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
