<?php
/*
|==========================================================================
| FITUR        : API Statistik KPI Real-Time Dashboard Admin
| ROLE         : Admin
| LAYER        : Backend API
| FILE         : public/api/admin/stats.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/pages/admin.js (GET /api/admin/stats.php)
| MEMANGGIL    : includes/auth/auth.php, includes/config/database.php
| TABEL DB     : users (SELECT), skills (SELECT), careers (SELECT),
|                career_skill_requirements (SELECT), evidence (SELECT),
|                job_vacancies (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, validasi autentikasi, otorisasi role admin, & HTTP method GET
|   2. Koneksi PostgreSQL & agregasi 9 metrik real-time platform
|   3. Kirim respons JSON statistik dashboard & penanganan error
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Role Admin, & Validasi Method GET
// Input   : Sesi user login dan HTTP request method
// Proses  : Memuat auth & database, set header JSON, lalu memastikan user login ber-role 'admin' dan method GET
// Output  : Lanjut ke query DB atau keluar dengan HTTP 401/403/405 JSON
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../../includes/auth/auth.php';
require_once __DIR__ . '/../../../includes/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Validasi autentikasi, otorisasi role admin, dan HTTP method
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = current_user();
if ($user['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden - Admin access only']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 2] Koneksi PostgreSQL & Agregasi 9 Metrik Platform
// Input   : Koneksi PDO dari get_db_connection()
// Proses  : Menghitung jumlah akun aktif per role, data master (skills, careers, mappings), evidence, lowongan aktif, dan registrasi 7 hari terakhir
// Output  : 9 variabel integer metrik KPI platform
// ------------------------------------------------------------------------
try {
    // Inisialisasi koneksi PostgreSQL
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    // Statistik pengguna hanya menghitung akun aktif (is_active = TRUE).
    // Total mahasiswa (role 'user' di DB = 'mahasiswa' di aplikasi)
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND is_active = TRUE");
    $totalStudents = (int)$stmt->fetchColumn();

    // Total akun HR aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'hr' AND is_active = TRUE");
    $totalHR = (int)$stmt->fetchColumn();

    // Total akun administrator aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = TRUE");
    $totalAdmins = (int)$stmt->fetchColumn();

    // Total data master (skill, karier, dan relasi mapping)
    $stmt = $pdo->query("SELECT COUNT(*) FROM skills");
    $totalSkills = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM careers");
    $totalCareers = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM career_skill_requirements");
    $totalMappings = (int)$stmt->fetchColumn();

    // Total bukti kompetensi mahasiswa & lowongan perusahaan yang sedang aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM evidence");
    $totalEvidence = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM job_vacancies WHERE status = 'active'");
    $activeVacancies = (int)$stmt->fetchColumn();

    // Jumlah pendaftar baru dalam 7 hari terakhir
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM users
        WHERE is_active = TRUE
          AND created_at >= CURRENT_TIMESTAMP - INTERVAL '7 days'
    ");
    $recentRegistrations = (int)$stmt->fetchColumn();

    // ------------------------------------------------------------------------
    // [TAHAP 3] Output JSON Respons Statistik & Penanganan Error
    // Input   : 9 metrik integer hasil agregasi DB
    // Proses  : Mengemas metrik ke JSON response atau menangkap exception ke HTTP 500
    // Output  : JSON statistik dashboard admin
    // ------------------------------------------------------------------------
    echo json_encode([
        'total_students' => $totalStudents,
        'total_hr' => $totalHR,
        'total_admins' => $totalAdmins,
        'total_skills' => $totalSkills,
        'total_careers' => $totalCareers,
        'total_mappings' => $totalMappings,
        'total_evidence' => $totalEvidence,
        'active_vacancies' => $activeVacancies,
        'recent_registrations' => $recentRegistrations
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log('API admin/stats.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
