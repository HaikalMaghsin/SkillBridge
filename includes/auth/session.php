<?php
/*
|==========================================================================
| FITUR        : Manajemen Session PHP Native & Hardening Cookie Sesi
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Core/Auth
| FILE         : includes/auth/session.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : includes/auth/csrf.php, includes/auth/auth.php,
|                includes/auth/middleware.php, serta halaman & API yang
|                mengakses $_SESSION
| MEMANGGIL    : Tidak memanggil file lain (murni fungsi sesi native PHP)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Inisialisasi sesi aman & konfigurasi hardening cookie (session_start)
|   2. Helper pembacaan nilai sesi (session_get)
|   3. Helper penyimpanan nilai sesi (session_set)
|   4. Helper penghapusan kunci sesi (session_remove)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi Sesi Aman & Hardening Cookie
// Input   : $_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']
// Proses  : Mengaktifkan strict mode & cookie-only, mendeteksi HTTPS (termasuk
//           di balik reverse proxy), mengatur cookie httponly + SameSite=Lax,
//           lalu memulai sesi bila belum aktif
// Output  : Sesi PHP aktif siap baca/tulis pada superglobal $_SESSION
// ------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    // Di balik reverse proxy (Render, dsb.) HTTPS diteruskan lewat X-Forwarded-Proto.
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ------------------------------------------------------------------------
// [TAHAP 2] Helper Pembacaan Nilai Sesi
// Input   : string $key, mixed $default
// Proses  : Mengambil nilai $_SESSION[$key] atau fallback ke $default
// Output  : mixed nilai sesi
// ------------------------------------------------------------------------
function session_get($key, $default = null) {
    return $_SESSION[$key] ?? $default;
}

// ------------------------------------------------------------------------
// [TAHAP 3] Helper Penyimpanan Nilai Sesi
// Input   : string $key, mixed $value
// Proses  : Menyimpan pasangan kunci-nilai ke superglobal $_SESSION
// Output  : State $_SESSION[$key] diperbarui
// ------------------------------------------------------------------------
function session_set($key, $value) {
    $_SESSION[$key] = $value;
}

// ------------------------------------------------------------------------
// [TAHAP 4] Helper Penghapusan Kunci Sesi
// Input   : string $key
// Proses  : Menghapus entri $_SESSION[$key] menggunakan unset()
// Output  : Kunci terkait dihapus dari state $_SESSION
// ------------------------------------------------------------------------
function session_remove($key) {
    unset($_SESSION[$key]);
}
