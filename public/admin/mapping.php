<?php
/*
|==========================================================================
| FITUR        : Redirect Legacy Pemetaan Karier-Skill ke Manajemen Karier
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/mapping.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Akses langsung URL lama /public/admin/mapping.php
| MEMANGGIL    : includes/auth/auth.php (check_auth),
|                includes/config/app.php (base_url)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Verifikasi sesi admin lalu alihkan (HTTP 302) ke admin/careers.php
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Verifikasi Sesi Admin & Redirect HTTP 302 ke admin/careers.php
// Input   : Request HTTP ke /admin/mapping.php
// Proses  : Memvalidasi role 'admin' via check_auth('admin') lalu mengirim header Location 302 ke admin/careers.php
// Output  : Redirect HTTP 302 dan terminasi eksekusi script
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';
require_once __DIR__ . '/../../includes/config/app.php';
check_auth('admin');

header('Location: ' . base_url('admin/careers.php'), true, 302);
exit;
