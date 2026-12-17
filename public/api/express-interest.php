<?php
/*
|==========================================================================
| FITUR        : API Express Interest Mahasiswa ke Lowongan Perusahaan Mitra
| ROLE         : Mahasiswa
| LAYER        : Backend API
| FILE         : public/api/express-interest.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/pages/career.js (expressInterest)
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php, generate_uuid_v4() (app.php)
| TABEL DB     : job_vacancies (SELECT), student_profiles (UPDATE, INSERT),
|                candidate_pipelines (INSERT/UPDATE UPSERT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard otorisasi mahasiswa, validasi POST, CSRF, & vacancy_id
|   2. Validasi koneksi PDO & eksistensi lowongan aktif (job_vacancies)
|   3. Transaksi PDO: publikasi profil (+ public_token UUID) & UPSERT pipeline 'New'
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi Mahasiswa, CSRF, & Validasi Input
// Input   : Sesi aktif, HTTP POST, header X-CSRF-Token, JSON { vacancy_id }
// Proses  : Memastikan user login sebagai mahasiswa, method POST, CSRF valid,
//           dan vacancy_id tersedia
// Output  : Variabel $user dan $vacancy_id tervalidasi (atau HTTP 400/401/403/405)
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
if ($user['role'] !== 'mahasiswa') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!csrf_verify()) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$vacancy_id = isset($input['vacancy_id']) ? (int)$input['vacancy_id'] : null;

if (!$vacancy_id) {
    http_response_code(400);
    echo json_encode(['error' => 'vacancy_id required']);
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 2] Koneksi PDO & Validasi Eksistensi Lowongan Aktif
// Input   : $vacancy_id
// Proses  : Membuka koneksi DB dan memastikan lowongan berstatus 'active'
//           tersedia untuk memperoleh company_id & title
// Output  : Variabel $company_id & $vacancy (atau HTTP 404/503)
// ------------------------------------------------------------------------
try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    $user_id = $user['id'];

    $stmt = $pdo->prepare('
        SELECT company_id, title
        FROM job_vacancies
        WHERE id = :vacancy_id AND status = :status
    ');
    $stmt->execute([':vacancy_id' => $vacancy_id, ':status' => 'active']);
    $vacancy = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vacancy) {
        http_response_code(404);
        echo json_encode(['error' => 'Vacancy not found or inactive']);
        exit;
    }

    $company_id = (int)$vacancy['company_id'];

    // ------------------------------------------------------------------------
    // [TAHAP 3] Transaksi PDO: Publikasi Profil & UPSERT Candidate Pipeline
    // Input   : $user_id, $company_id, $vacancy_id, generate_uuid_v4()
    // Proses  : Mengaktifkan student_profiles.is_public = TRUE + memastikan
    //           public_token UUID terisi (UPDATE atau INSERT), lalu melakukan
    //           UPSERT ke candidate_pipelines dengan status awal 'New'
    // Output  : JSON { "success": true, "message": ..., "vacancy_title": ... }
    // ------------------------------------------------------------------------
    $pdo->beginTransaction();

    try {
        // 1. Pastikan portofolio mahasiswa menjadi publik dan punya public_token UUID agar bisa dibuka HR
        $new_public_token = generate_uuid_v4();

        $stmt = $pdo->prepare('
            UPDATE student_profiles
            SET is_public = TRUE,
                public_token = COALESCE(public_token, CAST(:public_token AS uuid)),
                updated_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
        ');
        $stmt->execute([
            ':public_token' => $new_public_token,
            ':user_id' => $user_id
        ]);

        // Jika belum ada student_profiles, buat
        if ($stmt->rowCount() === 0) {
            $stmt = $pdo->prepare('
                INSERT INTO student_profiles (user_id, is_public, public_token)
                VALUES (:user_id, TRUE, CAST(:public_token AS uuid))
            ');
            $stmt->execute([
                ':user_id' => $user_id,
                ':public_token' => $new_public_token
            ]);
        }

        // 2. Masukkan atau perbarui entri pelamar ke candidate_pipelines dengan status awal 'New'
        $stmt = $pdo->prepare('
            INSERT INTO candidate_pipelines (company_id, vacancy_id, user_id, status, notes)
            VALUES (:company_id, :vacancy_id, :user_id, :status, :notes)
            ON CONFLICT (company_id, user_id, vacancy_id)
            DO UPDATE SET
                status = EXCLUDED.status,
                updated_at = CURRENT_TIMESTAMP
        ');
        $stmt->execute([
            ':company_id' => $company_id,
            ':vacancy_id' => $vacancy_id,
            ':user_id' => $user_id,
            ':status' => 'New',
            ':notes' => 'Student expressed interest via Career Target page'
        ]);

        $pdo->commit();

        echo json_encode([
            'success' => true,
            'message' => 'Interest expressed successfully',
            'vacancy_title' => $vacancy['title']
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    error_log('API express-interest.php error: ' . $e->getMessage());
    error_log('Stack trace: ' . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal server error',
        'debug' => ($_ENV['APP_ENV'] ?? 'production') === 'development' ? $e->getMessage() : null
    ]);
}
