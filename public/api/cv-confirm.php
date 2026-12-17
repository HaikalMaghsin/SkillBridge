<?php
/*
|==========================================================================
| FITUR        : API Konfirmasi / Penolakan Skill Kandidat Hasil Ekstraksi CV
| ROLE         : Mahasiswa
| LAYER        : Backend API
| FILE         : public/api/cv-confirm.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Pasangan jalur alternatif public/api/cv-extract.php
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php
| TABEL DB     : user_skills (UPDATE, DELETE)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard otorisasi mahasiswa, validasi HTTP POST & CSRF
|   2. Validasi koneksi PDO & parameter skill_id + action ('confirm'|'reject')
|   3. Eksekusi mutasi user_skills (UPDATE -> confirmed atau DELETE candidate)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi Mahasiswa, Validasi POST & CSRF
// Input   : Sesi aktif, HTTP POST, header X-CSRF-Token
// Proses  : Memastikan user login sebagai mahasiswa, method POST, dan CSRF valid
// Output  : Variabel $user tervalidasi (atau HTTP 401/403/405 + exit)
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

// ------------------------------------------------------------------------
// [TAHAP 2] Koneksi PDO & Validasi Payload skill_id + action
// Input   : JSON { skill_id, action ('confirm'|'reject') }
// Proses  : Membuka koneksi database (503 bila gagal) dan memvalidasi
//           skill_id serta nilai action yang diperbolehkan (400 bila invalid)
// Output  : Variabel $pdo, $skill_id, $action, dan $user_id siap dieksekusi
// ------------------------------------------------------------------------
try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    $skill_id = isset($input['skill_id']) ? (int)$input['skill_id'] : null;
    $action = trim($input['action'] ?? '');

    if (!$skill_id || !in_array($action, ['confirm', 'reject'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid skill_id or action']);
        exit;
    }

    $user_id = $user['id'];

    // ------------------------------------------------------------------------
    // [TAHAP 3] Eksekusi Konfirmasi (UPDATE) atau Penolakan (DELETE) Skill Kandidat
    // Input   : $user_id, $skill_id, $action
    // Proses  : Jika 'confirm', mengubah status 'candidate' -> 'confirmed' pada
    //           source='cv_extracted'; jika 'reject', menghapus baris kandidat
    // Output  : JSON { "success": true, "message": "Skill confirmed"|"Skill rejected" }
    // ------------------------------------------------------------------------
    if ($action === 'confirm') {
        // Konfirmasi skill hasil ekstraksi CV: ubah status 'candidate' -> 'confirmed'
        $stmt = $pdo->prepare('
            UPDATE user_skills
            SET status = :new_status, updated_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
              AND skill_id = :skill_id
              AND source = :source
              AND status = :old_status
        ');
        $stmt->execute([
            ':new_status' => 'confirmed',
            ':user_id' => $user_id,
            ':skill_id' => $skill_id,
            ':source' => 'cv_extracted',
            ':old_status' => 'candidate'
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Skill confirmed'
        ]);
    } else {
        // Tolak skill kandidat hasil ekstraksi CV dan hapus dari user_skills
        $stmt = $pdo->prepare('
            DELETE FROM user_skills
            WHERE user_id = :user_id
              AND skill_id = :skill_id
              AND source = :source
              AND status = :status
        ');
        $stmt->execute([
            ':user_id' => $user_id,
            ':skill_id' => $skill_id,
            ':source' => 'cv_extracted',
            ':status' => 'candidate'
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Skill rejected'
        ]);
    }

} catch (Exception $e) {
    error_log('API cv-confirm.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
