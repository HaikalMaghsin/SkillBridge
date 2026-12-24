<?php
/*
|==========================================================================
| FITUR        : API Detail Profil Publik Kandidat Read-Only (HR)
| ROLE         : HR
| LAYER        : Backend API
| FILE         : public/api/hr/candidate.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (getRecruiterCandidate) ->
|                public/js/pages/recruiter-candidate.js
| MEMANGGIL    : includes/auth/auth.php, includes/config/database.php,
|                includes/config/r2.php
| TABEL DB     : users (SELECT), student_profiles (SELECT), careers (SELECT),
|                user_skills (SELECT), skills (SELECT), evidence (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard otorisasi HR, validasi HTTP GET & parameter ?id
|   2. Query profil publik kandidat (is_public=TRUE & role='user')
|   3. Query daftar skill confirmed & evidence kandidat, lalu output JSON read-only
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi HR, & Validasi Parameter ?id
// Input   : Sesi aktif (role === 'hr') & $_GET['id']
// Proses  : Menolak non-login (401), non-HR (403), non-GET (405), dan id <= 0 (400)
// Output  : Variabel $candidate_id tervalidasi
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../../includes/auth/auth.php';
require_once __DIR__ . '/../../../includes/config/database.php';
require_once __DIR__ . '/../../../includes/config/r2.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = current_user();
if ($user['role'] !== 'hr') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden - HR access only']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$candidate_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($candidate_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'id is required']);
    exit;
}

// ------------------------------------------------------------------------
// [TAHAP 2] Koneksi PDO & Query Profil Publik Kandidat (is_public = TRUE)
// Input   : $candidate_id
// Proses  : Membuka PDO (503) lalu mengambil profil mahasiswa yang berstatus
//           publik saja (404 jika tidak ditemukan atau privat)
// Output  : Array $candidate
// ------------------------------------------------------------------------
try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT
            u.id,
            u.name,
            u.email,
            u.avatar_url,
            COALESCE(c.name, 'Belum Ditentukan') AS target_role
        FROM users u
        JOIN student_profiles sp ON sp.user_id = u.id AND sp.is_public = TRUE
        LEFT JOIN careers c ON c.id = sp.target_career_id
        WHERE u.id = :id AND u.role = 'user'
        LIMIT 1
    ");
    $stmt->execute([':id' => $candidate_id]);
    $candidate = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$candidate) {
        http_response_code(404);
        echo json_encode(['error' => 'Candidate not found']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Query Skill Confirmed, Evidence, & Output JSON Read-Only
    // Input   : $candidate_id & $candidate
    // Proses  : Mengambil skill berstatus confirmed dan daftar evidence kandidat,
    //           mengonversi avatar via r2_display_url(), lalu mencetak JSON
    // Output  : JSON { "candidate": {...}, "skills": [...], "evidence": [...] }
    // ------------------------------------------------------------------------
    $stmt = $pdo->prepare("
        SELECT s.name
        FROM user_skills us
        JOIN skills s ON s.id = us.skill_id
        WHERE us.user_id = :id AND us.status = 'confirmed'
        ORDER BY s.name
    ");
    $stmt->execute([':id' => $candidate_id]);
    $skills = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Evidence: hanya field yang aman untuk ditampilkan.
    $stmt = $pdo->prepare("
        SELECT id, title, source_type, file_url, created_at
        FROM evidence
        WHERE user_id = :id
        ORDER BY created_at DESC, id DESC
    ");
    $stmt->execute([':id' => $candidate_id]);
    $evidence = array_map(static function ($row) {
        return [
            'id'         => (int) $row['id'],
            'title'      => $row['title'],
            'type'       => $row['source_type'],
            'url'        => $row['file_url'],
            'created_at' => $row['created_at'],
        ];
    }, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // Kembalikan profil publik, daftar skill confirmed, dan evidence kandidat (read-only)
    echo json_encode([
        'candidate' => [
            'id'          => (int) $candidate['id'],
            'name'        => $candidate['name'],
            'email'       => $candidate['email'],
            'avatar_url'  => r2_display_url($candidate['avatar_url'] ?? null),
            'target_role' => $candidate['target_role'],
        ],
        'skills'   => $skills,
        'evidence' => $evidence,
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log('API hr/candidate.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
