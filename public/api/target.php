<?php
/*
|==========================================================================
| FITUR        : API Target Karier Aktif Mahasiswa (GET / POST)
| ROLE         : Mahasiswa
| LAYER        : Backend API
| FILE         : public/api/target.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (getTargetCareer, setTargetCareer/setTarget)
|                -> dipakai oleh dashboard.js, career.js, gap.js, profile.js
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php
| TABEL DB     : student_profiles (SELECT, INSERT/UPDATE UPSERT), careers (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, header JSON, guard autentikasi & role mahasiswa
|   2. Inisialisasi koneksi PDO PostgreSQL
|   3. Handler GET — membaca target_career_id dari student_profiles
|   4. Handler POST — verifikasi CSRF, validasi career_id, & UPSERT target karier
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Header JSON, & Guard Otorisasi Mahasiswa
// Input   : Sesi aktif (is_logged_in, current_user)
// Proses  : Mengatur Content-Type JSON, menolak request non-login (401) dan
//           role selain 'mahasiswa' (403)
// Output  : Variabel $user_id & $method tervalidasi (atau HTTP 401/403 + exit)
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';
require_once __DIR__ . '/../../includes/auth/csrf.php';
require_once __DIR__ . '/../../includes/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = current_user();
$user_id = $user['id'];

if ($user['role'] !== 'mahasiswa') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ------------------------------------------------------------------------
// [TAHAP 2] Inisialisasi Koneksi Database PostgreSQL
// Input   : get_db_connection()
// Proses  : Memastikan instance PDO tersedia (503 jika database mati)
// Output  : Instance PDO $pdo siap eksekusi query
// ------------------------------------------------------------------------
try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Handler GET — Ambil Target Karier Aktif Mahasiswa
    // Input   : $user_id dari sesi aktif
    // Proses  : Query SELECT target_career_id FROM student_profiles WHERE user_id
    // Output  : JSON { "target_career_id": int|null }
    // ------------------------------------------------------------------------
    if ($method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT target_career_id
            FROM student_profiles
            WHERE user_id = :user_id
        ');
        $stmt->execute([':user_id' => $user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $target_id = $row ? (int)$row['target_career_id'] : null;

        echo json_encode(['target_career_id' => $target_id]);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 4] Handler POST — Simpan / Perbarui Target Karier (UPSERT)
    // Input   : JSON body { career_id } + header X-CSRF-Token
    // Proses  : Verifikasi CSRF, validasi eksistensi career_id di tabel careers,
    //           lalu eksekusi INSERT ... ON CONFLICT (user_id) DO UPDATE ke
    //           student_profiles
    // Output  : JSON { "success": true, "target_career_id": int, "message": ... }
    // ------------------------------------------------------------------------
    if ($method === 'POST') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $career_id = isset($input['career_id']) ? (int)$input['career_id'] : null;

        if (!$career_id) {
            http_response_code(400);
            echo json_encode(['error' => 'career_id required']);
            exit;
        }

        // Validasi career_id exists
        $stmt = $pdo->prepare('SELECT id FROM careers WHERE id = :career_id');
        $stmt->execute([':career_id' => $career_id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Career not found']);
            exit;
        }

        // UPSERT target_career_id
        $stmt = $pdo->prepare('
            INSERT INTO student_profiles (user_id, target_career_id)
            VALUES (:user_id, :career_id)
            ON CONFLICT (user_id)
            DO UPDATE SET target_career_id = :career_id, updated_at = CURRENT_TIMESTAMP
        ');
        $stmt->execute([
            ':user_id' => $user_id,
            ':career_id' => $career_id
        ]);

        echo json_encode([
            'success' => true,
            'target_career_id' => $career_id,
            'message' => 'Target career updated'
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('API target.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
