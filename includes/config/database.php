<?php
/*
|==========================================================================
| FITUR        : Loader Environment & Koneksi Singleton PostgreSQL (PDO)
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Config/Storage
| FILE         : includes/config/database.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : includes/auth/auth.php, includes/auth/password_reset.php,
|                includes/mail/mailer.php, seluruh API (public/api/*.php),
|                serta halaman server-rendered (public/p.php, register.php)
| MEMANGGIL    : File .env di root repo (opsional) & ekstensi PDO pgsql
| TABEL DB     : Tidak langsung ke DB (penyedia objek koneksi PDO)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Pembacaan & pemuatan variabel dari file .env ke environment PHP
|   2. Definisi konstanta koneksi PostgreSQL (DB_HOST s.d. DB_SSLMODE)
|   3. Factory koneksi PDO PostgreSQL pola singleton (get_db_connection)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi & Parsing File .env
// Input   : File .env di root proyek (jika ada)
// Proses  : Membaca pasangan KEY=VALUE, mengabaikan komentar (#), lalu
//           mendaftarkannya ke putenv(), $_ENV, dan $_SERVER
// Output  : Environment variable PHP terisi untuk konfigurasi DB & fitur lain
// ------------------------------------------------------------------------
(function () {
    $file = __DIR__ . '/../../.env';
    if (!file_exists($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '') {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
})();

// ------------------------------------------------------------------------
// [TAHAP 2] Definisi Konstanta Konfigurasi Database
// Input   : Environment variable DB_HOST, DB_PORT, DB_NAME, DB_USER,
//           DB_PASS, DB_SSLMODE
// Proses  : Membaca nilai env atau memakai nilai fallback lokal PostgreSQL
// Output  : Konstanta global DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS,
//           dan DB_SSLMODE
// ------------------------------------------------------------------------
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'postgres');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_SSLMODE', getenv('DB_SSLMODE') ?: 'prefer');

// ------------------------------------------------------------------------
// [TAHAP 3] Factory Koneksi Singleton PostgreSQL (PDO)
// Input   : Konstanta DB_* dan env DB_EMULATE_PREPARES
// Proses  : Mengembalikan instance PDO yang sudah ada, atau membuat koneksi
//           baru dengan mode exception, FETCH_ASSOC, timeout 5 detik, dan
//           dukungan pooler transaction mode; menandai $failed jika gagal
// Output  : Instance PDO atau null jika koneksi database gagal
// ------------------------------------------------------------------------
function get_db_connection() {
    static $pdo = null;
    static $failed = false;
    if ($pdo !== null) {
        return $pdo;
    }
    if ($failed) {
        return null;
    }

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        DB_HOST, DB_PORT, DB_NAME, DB_SSLMODE
    );
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
            // Pooler transaction mode (port 6543) tidak mendukung prepared statement server-side.
            PDO::ATTR_EMULATE_PREPARES   => getenv('DB_EMULATE_PREPARES') === '1',
        ]);
        return $pdo;
    } catch (PDOException $e) {
        $failed = true;
        error_log('Database connection error: ' . $e->getMessage());
        return null;
    }
}
