<?php
/*
|==========================================================================
| FITUR        : Middleware Pelindung Rute & Otorisasi Berbasis Role
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Core/Auth
| FILE         : includes/auth/middleware.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman role (public/mahasiswa/*.php, hr, admin)
|                serta endpoint API terproteksi (public/api/*.php)
| MEMANGGIL    : includes/config/app.php, includes/auth/session.php,
|                includes/auth/auth.php
| TABEL DB     : Tidak langsung ke DB (delegasi sinkronisasi ke auth.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Middleware wajib login untuk semua role (require_login)
|   2. Middleware wajib login dengan validasi role spesifik (require_role)
|==========================================================================
*/

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/auth.php';

// ------------------------------------------------------------------------
// [TAHAP 1] Middleware Wajib Login Semua Role
// Input   : Sesi pengguna aktif
// Proses  : Memanggil check_auth(null) untuk memastikan pengguna sudah login
// Output  : array data pengguna aktif dari current_user() (atau redirect)
// ------------------------------------------------------------------------
function require_login() {
    check_auth(null);
    return current_user();
}

// ------------------------------------------------------------------------
// [TAHAP 2] Middleware Wajib Login & Validasi Role Spesifik
// Input   : string $role ('mahasiswa'|'hr'|'admin')
// Proses  : Memanggil check_auth($role); jika role tidak cocok pengguna
//           diarahkan otomatis ke dashboard miliknya sendiri
// Output  : array data pengguna aktif dari current_user() (atau redirect)
// ------------------------------------------------------------------------
function require_role($role) {
    check_auth($role);
    return current_user();
}
