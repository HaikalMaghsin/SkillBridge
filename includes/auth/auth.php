<?php
/*
|==========================================================================
| FITUR        : Autentikasi, Sinkronisasi Sesi Multi-Role, & Guard Otorisasi
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Core/Auth
| FILE         : includes/auth/auth.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : includes/auth/middleware.php, includes/auth/password_reset.php,
|                public/index.php, public/login.php, public/register.php,
|                public/logout.php, serta halaman & API terproteksi
| MEMANGGIL    : includes/auth/session.php, includes/auth/csrf.php,
|                includes/config/app.php, includes/config/database.php
| TABEL DB     : users (SELECT), company_recruiters (SELECT), companies (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Deteksi mode demo khusus host lokal (demo_mode)
|   2. Pemetaan role DB <-> aplikasi & normalisasi boolean PostgreSQL
|   3. Sinkronisasi sesi pengguna dengan baris users terbaru (sync_session_user)
|   4. Akses state sesi pengguna aktif (current_user, is_logged_in, get_user_role)
|   5. Helper format inisial & label role (make_initials, role_label)
|   6. Guard otorisasi akses halaman (check_auth)
|   7. Injeksi sesi pengguna demo (login_demo_user)
|   8. Proses autentikasi login email & kata sandi (attempt_login)
|   9. Pengalihan ke dashboard sesuai role (redirect_to_dashboard)
|  10. Terminasi sesi & penghapusan cookie sesi (logout)
|  11. Pengambilan profil perusahaan untuk recruiter HR (current_user_company)
|==========================================================================
*/

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// ------------------------------------------------------------------------
// [TAHAP 1] Deteksi Mode Demo Lokal
// Input   : Env APP_DEMO, $_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME']
// Proses  : Mengaktifkan mode demo hanya jika APP_DEMO=1 DAN host adalah
//           localhost/127.0.0.1 agar tidak pernah aktif di produksi
// Output  : bool (true jika mode demo diizinkan)
// ------------------------------------------------------------------------
function demo_mode() {
    if (getenv('APP_DEMO') !== '1') {
        return false;
    }

    // Hanya boleh aktif di localhost/127.0.0.1
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
    $is_local = in_array($host, ['localhost', '127.0.0.1', 'localhost:8000', '127.0.0.1:8000'], true)
                || strpos($host, 'localhost:') === 0
                || strpos($host, '127.0.0.1:') === 0;

    return $is_local;
}

// ------------------------------------------------------------------------
// [TAHAP 2] Pemetaan Role DB <-> Aplikasi & Normalisasi Boolean PostgreSQL
// Input   : string $role / mixed $value dari kolom boolean PostgreSQL
// Proses  : Memetakan enum DB 'user' <-> role aplikasi 'mahasiswa' serta
//           menormalisasi representasi boolean PG ('t'/'f', 1/0, true/false)
// Output  : string role terpetakan atau bool PHP
// ------------------------------------------------------------------------
function db_role_to_app_role($role) {
    return $role === 'user' ? 'mahasiswa' : (string) $role;
}

function app_role_to_db_role($role) {
    return $role === 'mahasiswa' ? 'user' : (string) $role;
}

/** Normalisasi boolean PostgreSQL ('t'/'f', 1/0, true/false) ke bool PHP. */
function db_is_true($value) {
    if (is_bool($value)) {
        return $value;
    }
    return in_array($value, [1, '1', 't', 'true', 'TRUE', 'y', 'yes'], true);
}

// ------------------------------------------------------------------------
// [TAHAP 3] Sinkronisasi Sesi Pengguna dengan Database
// Input   : $_SESSION['user']['id']
// Proses  : Memuat ulang profil, role, avatar, dan status is_active dari
//           tabel users (serta relasi company_recruiters/companies untuk HR);
//           langsung menghapus sesi jika akun dihapus atau dinonaktifkan
// Output  : bool (true jika sesi valid & tersinkron, false jika tidak login/nonaktif)
// ------------------------------------------------------------------------
function sync_session_user() {
    static $synced = false;

    if (empty($_SESSION['user']['id'])) {
        return false;
    }
    if ($synced) {
        return true;
    }
    $synced = true;

    if (demo_mode()) {
        return true;
    }

    $pdo = get_db_connection();
    if (!$pdo) {
        error_log('Session sync skipped: database unavailable');
        return true;
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, role, is_active, avatar_url FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => (int) $_SESSION['user']['id']]);
        $row = $stmt->fetch();
    } catch (Exception $e) {
        error_log('Session sync error: ' . $e->getMessage());
        return true;
    }

    if (!$row || !db_is_true($row['is_active'])) {
        unset($_SESSION['user']);
        return false;
    }

    $role = db_role_to_app_role($row['role']);
    $company_name = null;
    $company_id = null;
    if ($role === 'hr') {
        try {
            $cStmt = $pdo->prepare('
                SELECT c.id, c.name
                FROM company_recruiters cr
                JOIN companies c ON c.id = cr.company_id
                WHERE cr.user_id = :user_id
                LIMIT 1
            ');
            $cStmt->execute([':user_id' => $row['id']]);
            $comp = $cStmt->fetch(PDO::FETCH_ASSOC);
            if ($comp) {
                $company_name = $comp['name'];
                $company_id = (int) $comp['id'];
            }
        } catch (Exception $e) {
            // Silently ignore if table unavailable
        }
    }

    $_SESSION['user'] = [
        'id'           => (int) $row['id'],
        'name'         => $row['name'],
        'email'        => $row['email'],
        'role'         => $role,
        'role_label'   => $company_name ? ('Company Admin · ' . $company_name) : role_label($role),
        'company_name' => $company_name,
        'company_id'   => $company_id,
        'initials'     => make_initials($row['name']),
        'avatar_url'   => $row['avatar_url'] ?? null,
    ];

    return true;
}

// ------------------------------------------------------------------------
// [TAHAP 4] Akses State Sesi Pengguna Aktif
// Input   : State $_SESSION['user']
// Proses  : Menyediakan getter pengguna aktif (memicu sync_session_user),
//           status login, dan role aplikasi saat ini
// Output  : array|null user, bool status login, atau string|null role
// ------------------------------------------------------------------------
function current_user() {
    sync_session_user();
    return $_SESSION['user'] ?? null;
}

function is_logged_in() {
    return sync_session_user();
}

function get_user_role() {
    return $_SESSION['user']['role'] ?? null;
}

// ------------------------------------------------------------------------
// [TAHAP 5] Helper Format Inisial & Label Tampilan Role
// Input   : string $name / string $role
// Proses  : Membentuk 2 huruf inisial avatar (UTF-8 safe) dan memetakan
//           kode role aplikasi ke label tampilan antarmuka
// Output  : string inisial 2 karakter / string label role
// ------------------------------------------------------------------------
function make_initials($name) {
    $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) {
        return 'SB';
    }
    $first = mb_strtoupper(mb_substr($parts[0], 0, 1));
    $second = isset($parts[1])
        ? mb_strtoupper(mb_substr($parts[1], 0, 1))
        : mb_strtoupper(mb_substr($parts[0], 1, 1));
    return $first . $second;
}

function role_label($role) {
    switch ($role) {
        case 'admin': return 'Administrator';
        case 'hr':    return 'Recruiter';
        default:      return 'Student';
    }
}

// ------------------------------------------------------------------------
// [TAHAP 6] Guard Otorisasi Akses Halaman
// Input   : ?string $required_role, bool $redirect_on_fail (legacy)
// Proses  : Mengirim header Cache-Control: no-store, memeriksa status login
//           (atau auto-login demo saat APP_DEMO=1), redirect ke login.php jika
//           belum login, atau ke dashboard role sendiri jika role tidak cocok
// Output  : bool true jika lolos otorisasi (atau HTTP redirect + exit)
// ------------------------------------------------------------------------
function check_auth($required_role = null, $redirect_on_fail = true) {
    header('Cache-Control: no-store');

    if (demo_mode()) {
        if (!is_logged_in() && $required_role) {
            login_demo_user($required_role);
        } elseif ($required_role && get_user_role() !== $required_role) {
            login_demo_user($required_role);
        }
        return true;
    }

    if (!is_logged_in()) {
        header('Location: ' . base_url('login.php'));
        exit;
    }

    if ($required_role && get_user_role() !== $required_role) {
        redirect_to_dashboard(get_user_role());
    }

    return true;
}

// ------------------------------------------------------------------------
// [TAHAP 7] Injeksi Sesi Pengguna Demo (Khusus Localhost + APP_DEMO=1)
// Input   : string $role ('mahasiswa'|'hr'|'admin')
// Proses  : Mengisi $_SESSION['user'] dengan profil dummy sesuai role bila
//           demo_mode() aktif
// Output  : array|null data user demo yang diset ke sesi
// ------------------------------------------------------------------------
function login_demo_user($role = 'mahasiswa') {
    if (!demo_mode()) {
        return null;
    }
    $demo_users = [
        'mahasiswa' => [
            'id' => 1, 'name' => 'Jhon Doe', 'email' => 'jhondoe@gmail.com',
            'role' => 'mahasiswa', 'role_label' => 'Student', 'initials' => 'JD',
        ],
        'hr' => [
            'id' => 2, 'name' => 'Aditya Pratama', 'email' => 'aditya@techindonesia.com',
            'role' => 'hr', 'role_label' => 'Company Admin · PT Tech Indonesia',
            'company_name' => 'PT Tech Indonesia', 'initials' => 'AP',
        ],
        'admin' => [
            'id' => 3, 'name' => 'Aditya Pratama', 'email' => 'admin@skillbridge.id',
            'role' => 'admin', 'role_label' => 'Admin Utama · Platform Owner', 'initials' => 'AP',
        ],
    ];
    $_SESSION['user'] = $demo_users[$role] ?? $demo_users['mahasiswa'];
    return $_SESSION['user'];
}

// ------------------------------------------------------------------------
// [TAHAP 8] Proses Autentikasi Login Email & Kata Sandi
// Input   : string $email, string $password
// Proses  : Mencari user di tabel users, menjalankan password_verify()
//           termasuk terhadap dummy hash (anti timing-attack), cek is_active,
//           meregenerasi session ID, memuat relasi perusahaan (HR), lalu
//           menyimpan profil ke $_SESSION['user']; fallback akun demo jika DB mati
// Output  : array ['success' => bool, 'role' => string] atau ['success' => false, 'error' => 'invalid'|'unavailable']
// ------------------------------------------------------------------------
function attempt_login($email, $password) {
    $email = strtolower(trim((string) $email));
    $password = (string) $password;
    $pdo = get_db_connection();

    if ($pdo) {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, name, email, password_hash, role, is_active, avatar_url FROM users WHERE email = :email LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            // Selalu jalankan password_verify agar waktu respons tidak membedakan email ada/tidak.
            static $dummy_hash = null;
            $dummy_hash = $dummy_hash ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
            $valid = password_verify($password, $user['password_hash'] ?? $dummy_hash);

            if ($user && $valid && db_is_true($user['is_active'])) {
                session_regenerate_id(true);
                $role = db_role_to_app_role($user['role']);

                $company_name = null;
                $company_id = null;
                if ($role === 'hr') {
                    try {
                        $cStmt = $pdo->prepare('
                            SELECT c.id, c.name
                            FROM company_recruiters cr
                            JOIN companies c ON c.id = cr.company_id
                            WHERE cr.user_id = :user_id
                            LIMIT 1
                        ');
                        $cStmt->execute([':user_id' => $user['id']]);
                        $comp = $cStmt->fetch(PDO::FETCH_ASSOC);
                        if ($comp) {
                            $company_name = $comp['name'];
                            $company_id = (int) $comp['id'];
                        }
                    } catch (Exception $e) {
                        // Silently ignore
                    }
                }

                $_SESSION['user'] = [
                    'id'           => (int) $user['id'],
                    'name'         => $user['name'],
                    'email'        => $user['email'],
                    'role'         => $role,
                    'role_label'   => $company_name ? ('Company Admin · ' . $company_name) : role_label($role),
                    'company_name' => $company_name,
                    'company_id'   => $company_id,
                    'initials'     => make_initials($user['name']),
                    'avatar_url'   => $user['avatar_url'] ?? null,
                ];
                return ['success' => true, 'role' => $role];
            }
            return ['success' => false, 'error' => 'invalid'];
        } catch (Exception $e) {
            error_log('DB login error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'unavailable'];
        }
    }

    // Tanpa database: hanya akun demo yang eksplisit, dan hanya saat APP_DEMO=1.
    if (demo_mode()) {
        $demo_creds = [
            'admin@skillbridge.id'      => 'admin',
            'hr@techindonesia.com'      => 'hr',
            'jhondoe@gmail.com'         => 'mahasiswa',
            'mahasiswa@skillbridge.id'  => 'mahasiswa',
        ];
        if (isset($demo_creds[$email]) && $password === 'password123') {
            session_regenerate_id(true);
            login_demo_user($demo_creds[$email]);
            return ['success' => true, 'role' => $demo_creds[$email]];
        }
        return ['success' => false, 'error' => 'invalid'];
    }

    return ['success' => false, 'error' => 'unavailable'];
}

// ------------------------------------------------------------------------
// [TAHAP 9] Pengalihan ke Dashboard Sesuai Role
// Input   : string $role, string $path_prefix (legacy)
// Proses  : Menentukan target rute dashboard (admin, hr, atau mahasiswa)
//           lalu mengirim header Location dan menghentikan eksekusi
// Output  : HTTP Redirect + exit
// ------------------------------------------------------------------------
function redirect_to_dashboard($role, $path_prefix = '') {
    switch ($role) {
        case 'admin':
            $target = 'admin/index.php';
            break;
        case 'hr':
            $target = 'hr/index.php';
            break;
        default:
            $target = 'mahasiswa/dashboard.php';
    }
    header('Location: ' . base_url($target));
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 10] Terminasi Sesi & Penghapusan Cookie Sesi
// Input   : Sesi PHP aktif
// Proses  : Mengosongkan $_SESSION, mengkedaluwarsakan cookie sesi di browser,
//           lalu memanggil session_destroy()
// Output  : Sesi pengguna terhapus sepenuhnya
// ------------------------------------------------------------------------
function logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// ------------------------------------------------------------------------
// [TAHAP 11] Pengambilan Profil Perusahaan untuk Recruiter HR
// Input   : Sesi pengguna aktif (current_user)
// Proses  : Mengambil detail perusahaan dari join company_recruiters &
//           companies (dengan fallback bila kolom logo_url belum tersedia)
// Output  : array|null data perusahaan HR
// ------------------------------------------------------------------------
function current_user_company() {
    $user = current_user();
    if (!$user || ($user['role'] ?? '') !== 'hr') {
        return null;
    }
    $pdo = get_db_connection();
    if ($pdo) {
        try {
            $stmt = $pdo->prepare('
                SELECT c.id, c.name, c.industry, c.website, c.description, c.logo_url, cr.role_title
                FROM company_recruiters cr
                JOIN companies c ON c.id = cr.company_id
                WHERE cr.user_id = :user_id
                LIMIT 1
            ');
            $stmt->execute([':user_id' => $user['id']]);
            $comp = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($comp) {
                return $comp;
            }
        } catch (Exception $e) {
            // Fallback jika logo_url belum ada di DB
            try {
                $stmt = $pdo->prepare('
                    SELECT c.id, c.name, c.industry, c.website, c.description, cr.role_title
                    FROM company_recruiters cr
                    JOIN companies c ON c.id = cr.company_id
                    WHERE cr.user_id = :user_id
                    LIMIT 1
                ');
                $stmt->execute([':user_id' => $user['id']]);
                $comp = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($comp) {
                    $comp['logo_url'] = null;
                    return $comp;
                }
            } catch (Exception $e2) {
                error_log('current_user_company error: ' . $e2->getMessage());
            }
        }
    }
    if (!empty($user['company_name'])) {
        return [
            'id' => $user['company_id'] ?? null,
            'name' => $user['company_name'],
            'industry' => 'Technology',
            'website' => null,
            'description' => null,
            'logo_url' => null,
            'role_title' => 'Recruiter'
        ];
    }
    return null;
}
