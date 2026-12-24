<?php
/*
|==========================================================================
| FITUR        : Generator & Validator Token Anti-CSRF
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Core/Auth
| FILE         : includes/auth/csrf.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : includes/auth/auth.php, includes/layouts/head.php,
|                public/login.php, public/register.php,
|                public/forgot-password.php, public/reset-password.php,
|                serta endpoint API mutasi (public/api/*.php)
| MEMANGGIL    : includes/auth/session.php
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Pembangkitan & pengambilan token CSRF di sesi (csrf_token)
|   2. Alias kompatibilitas pengambilan token CSRF (get_csrf_token)
|   3. Validasi token CSRF constant-time (validate_csrf_token)
|   4. Ekstraksi token CSRF dari payload form/header (csrf_request_token)
|   5. Verifikasi token CSRF request secara menyeluruh (csrf_verify)
|==========================================================================
*/

require_once __DIR__ . '/session.php';

// ------------------------------------------------------------------------
// [TAHAP 1] Pembangkitan & Pengambilan Token CSRF Sesi
// Input   : $_SESSION['csrf_token']
// Proses  : Membuat token acak kriptografis 64 hex char (32 byte) bila belum
//           ada di sesi, lalu menyimpannya pada $_SESSION['csrf_token']
// Output  : string token CSRF aktif untuk sesi saat ini
// ------------------------------------------------------------------------
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// ------------------------------------------------------------------------
// [TAHAP 2] Alias Kompatibilitas Pengambilan Token CSRF
// Input   : Tidak ada
// Proses  : Meneruskan pemanggilan ke csrf_token() agar kode lama tetap jalan
// Output  : string token CSRF aktif
// ------------------------------------------------------------------------
function get_csrf_token() {
    return csrf_token();
}

// ------------------------------------------------------------------------
// [TAHAP 3] Validasi Token CSRF Constant-Time
// Input   : mixed $token (token yang dikirim klien)
// Proses  : Memastikan token sesi & input non-kosong bertipe string, lalu
//           membandingkan secara constant-time via hash_equals() anti-timing attack
// Output  : bool (true jika cocok, false jika tidak valid)
// ------------------------------------------------------------------------
function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token) || !is_string($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// ------------------------------------------------------------------------
// [TAHAP 4] Ekstraksi Token CSRF dari Request
// Input   : $_POST['csrf_token'] atau header HTTP_X_CSRF_TOKEN
// Proses  : Mengambil token dari field form POST terlebih dahulu, lalu
//           fallback ke header X-CSRF-Token untuk request fetch()/AJAX
// Output  : string token dari request (atau string kosong jika tidak ada)
// ------------------------------------------------------------------------
function csrf_request_token() {
    return $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
}

// ------------------------------------------------------------------------
// [TAHAP 5] Verifikasi CSRF Request Lengkap
// Input   : Request aktif ($_POST / header HTTP) & sesi aktif
// Proses  : Mengekstrak token lewat csrf_request_token() lalu memvalidasinya
//           dengan validate_csrf_token()
// Output  : bool (true jika request membawa token CSRF yang sah)
// ------------------------------------------------------------------------
function csrf_verify() {
    return validate_csrf_token(csrf_request_token());
}
