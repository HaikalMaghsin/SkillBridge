<?php
/*
|==========================================================================
| FITUR        : API Manajemen Skill Mahasiswa & Triangulasi Bukti Kompetensi
| ROLE         : Mahasiswa
| LAYER        : Backend API
| FILE         : public/api/my-skills.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (getMySkills, addMySkill, removeMySkill)
|                -> dipakai oleh dashboard.js, career.js, skills.js, evidence.js, gap.js
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php
| TABEL DB     : user_skills (SELECT, INSERT, DELETE), skills (SELECT),
|                evidence_skills (SELECT), evidence (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, header JSON, guard otorisasi mahasiswa, & koneksi PDO
|   2. Handler GET — ambil skill confirmed + bukti terkait + triangulasi Strong/Growing
|   3. Handler POST — verifikasi CSRF, validasi katalog & duplikat, INSERT user_skills
|   4. Handler DELETE — verifikasi CSRF & hapus skill dari user_skills
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi Mahasiswa, & Koneksi Database
// Input   : Sesi aktif (is_logged_in, current_user)
// Proses  : Memastikan user login sebagai mahasiswa (401/403) dan koneksi PDO
//           tersedia (503)
// Output  : Variabel $user_id, $method, dan $pdo siap dipakai handler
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

try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 2] Handler GET — Daftar Skill Confirmed & Triangulasi Kompetensi
    // Input   : $user_id dari sesi aktif
    // Proses  : Menghitung evidence_count, distinct_source_count, dan
    //           practical_count per skill, memuat linked_evidence, lalu
    //           menetapkan label 'Strong' bila count >= 2 dan (distinct >= 2 atau practical >= 2)
    // Output  : JSON array skill mahasiswa beserta linked_evidence & label
    // ------------------------------------------------------------------------
    if ($method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT
                us.id,
                us.skill_id,
                s.name AS skill_name,
                s.category,
                us.source,
                us.status,
                COUNT(DISTINCT e.id) AS evidence_count,
                COUNT(DISTINCT e.source_type) AS distinct_source_count,
                COUNT(DISTINCT CASE WHEN e.source_type IN (\'project\', \'github\', \'portfolio\') THEN e.id ELSE NULL END) AS practical_count,
                us.created_at
            FROM user_skills us
            JOIN skills s ON s.id = us.skill_id
            LEFT JOIN evidence_skills es ON es.skill_id = us.skill_id
            LEFT JOIN evidence e ON e.id = es.evidence_id AND e.user_id = us.user_id
            WHERE us.user_id = :user_id AND us.status = :status
            GROUP BY us.id, us.skill_id, s.name, s.category, us.source, us.status, us.created_at
            ORDER BY us.created_at DESC
        ');
        $stmt->execute([':user_id' => $user_id, ':status' => 'confirmed']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all linked evidence for each skill for this user
        $stmtEv = $pdo->prepare('
            SELECT
                es.skill_id,
                e.id,
                e.title,
                e.source_type,
                e.file_url,
                e.metadata
            FROM evidence_skills es
            JOIN evidence e ON e.id = es.evidence_id
            WHERE e.user_id = :user_id
            ORDER BY e.created_at DESC
        ');
        $stmtEv->execute([':user_id' => $user_id]);
        $evRows = $stmtEv->fetchAll(PDO::FETCH_ASSOC);

        $evidenceBySkill = [];
        foreach ($evRows as $ev) {
            $meta = is_string($ev['metadata']) ? json_decode($ev['metadata'], true) : ($ev['metadata'] ?: []);
            $evidenceBySkill[(int)$ev['skill_id']][] = [
                'id'          => (int)$ev['id'],
                'title'       => $ev['title'],
                'source_type' => $ev['source_type'],
                'file_url'    => $ev['file_url'],
                'level'       => $meta['level'] ?? 'intermediate',
                'description' => $meta['description'] ?? '',
            ];
        }

        $skills = array_map(function($row) use ($evidenceBySkill) {
            $count = (int)$row['evidence_count'];
            $distinctSources = (int)$row['distinct_source_count'];
            $practicalCount = (int)$row['practical_count'];

            // Triangulasi Bukti Kompetensi:
            // Strong HANYA jika evidence_count >= 2 DAN (distinct_source_count >= 2 ATAU practical_count >= 2)
            $isStrong = ($count >= 2) && ($distinctSources >= 2 || $practicalCount >= 2);
            $label = $isStrong ? 'Strong' : 'Growing';

            $sid = (int)$row['skill_id'];
            return [
                'id'                    => (int)$row['id'],
                'skill_id'              => $sid,
                'name'                  => $row['skill_name'],
                'category'              => $row['category'],
                'source'                => $row['source'],
                'status'                => $row['status'],
                'evidence_count'        => $count,
                'distinct_source_count' => $distinctSources,
                'practical_count'       => $practicalCount,
                'label'                 => $label,
                'linked_evidence'       => $evidenceBySkill[$sid] ?? [],
                'created_at'            => $row['created_at']
            ];
        }, $rows);

        echo json_encode($skills, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Handler POST — Tambah Skill Katalog ke Profil Mahasiswa
    // Input   : JSON { skill_id } + header X-CSRF-Token
    // Proses  : Verifikasi CSRF, cek eksistensi skill di katalog (404), cek
    //           duplikasi di user_skills (409), lalu INSERT dengan source='manual'
    //           dan status='confirmed'
    // Output  : JSON { "success": true, "id": int|null, "message": "Skill added" }
    // ------------------------------------------------------------------------
    if ($method === 'POST') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $skill_id = isset($input['skill_id']) ? (int)$input['skill_id'] : null;

        if (!$skill_id) {
            http_response_code(400);
            echo json_encode(['error' => 'skill_id required']);
            exit;
        }

        // Cek apakah skill_id valid
        $stmt = $pdo->prepare('SELECT id FROM skills WHERE id = :skill_id');
        $stmt->execute([':skill_id' => $skill_id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Skill not found in catalog']);
            exit;
        }

        // Cek apakah sudah dimiliki
        $stmt = $pdo->prepare('
            SELECT id FROM user_skills
            WHERE user_id = :user_id AND skill_id = :skill_id
        ');
        $stmt->execute([':user_id' => $user_id, ':skill_id' => $skill_id]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'Skill already added']);
            exit;
        }

        // Tambah ke user_skills
        $stmt = $pdo->prepare('
            INSERT INTO user_skills (user_id, skill_id, source, status)
            VALUES (:user_id, :skill_id, :source, :status)
            RETURNING id
        ');
        $stmt->execute([
            ':user_id' => $user_id,
            ':skill_id' => $skill_id,
            ':source' => 'manual',
            ':status' => 'confirmed'
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'id' => $result ? (int)$result['id'] : null,
            'message' => 'Skill added'
        ]);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 4] Handler DELETE — Hapus Skill dari Profil Mahasiswa
    // Input   : JSON { skill_id } + header X-CSRF-Token
    // Proses  : Verifikasi CSRF, validasi skill_id, lalu DELETE dari user_skills
    //           khusus milik $user_id
    // Output  : JSON { "success": true, "message": "Skill removed" }
    // ------------------------------------------------------------------------
    if ($method === 'DELETE') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $skill_id = isset($input['skill_id']) ? (int)$input['skill_id'] : null;

        if (!$skill_id) {
            http_response_code(400);
            echo json_encode(['error' => 'skill_id required']);
            exit;
        }

        $stmt = $pdo->prepare('
            DELETE FROM user_skills
            WHERE user_id = :user_id AND skill_id = :skill_id
        ');
        $stmt->execute([':user_id' => $user_id, ':skill_id' => $skill_id]);

        echo json_encode(['success' => true, 'message' => 'Skill removed']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('API my-skills.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
