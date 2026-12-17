<?php
/*
|==========================================================================
| FITUR        : API CRUD Master Data (Skills, Careers, & Career-Skill Mapping)
| ROLE         : Admin
| LAYER        : Backend API
| FILE         : public/api/admin/master.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (dipanggil oleh admin-skills.js,
|                admin-careers.js, admin-mapping.js)
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php
| TABEL DB     : skills (SELECT/INSERT/UPDATE/DELETE),
|                careers (SELECT/INSERT/UPDATE/DELETE),
|                career_skill_requirements (SELECT/INSERT/DELETE),
|                user_skills (SELECT), evidence_skills (SELECT),
|                student_profiles (SELECT), job_vacancies (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard role admin, validasi method (POST/PUT/DELETE), & CSRF
|   2. Koneksi PostgreSQL, parse payload JSON, & validasi tipe entity
|   3. Handler CRUD entity 'skill' (POST/PUT/DELETE dengan usage guard)
|   4. Handler CRUD entity 'career' (POST/PUT/DELETE transaksional + sync skill)
|   5. Handler entity 'mapping' (POST/DELETE relasi karier-skill) & error handling
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Role Admin, Validasi Method, & Verifikasi CSRF
// Input   : Sesi user login, HTTP method, dan header X-CSRF-Token
// Proses  : Memastikan user login ber-role 'admin', method POST/PUT/DELETE, dan token CSRF valid
// Output  : Lanjut ke koneksi DB atau keluar dengan HTTP 401/403/405 JSON
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../../includes/auth/auth.php';
require_once __DIR__ . '/../../../includes/auth/csrf.php';
require_once __DIR__ . '/../../../includes/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Wajib login sebagai admin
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

$method = $_SERVER['REQUEST_METHOD'];

if (!in_array($method, ['POST', 'PUT', 'DELETE'])) {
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
// [TAHAP 2] Koneksi PostgreSQL, Parse Payload JSON, & Validasi Entity
// Input   : Body JSON request berisi field 'entity' ('skill' | 'career' | 'mapping')
// Proses  : Membuka koneksi PDO dan memvalidasi nilai entity yang diizinkan
// Output  : $pdo, $input, dan $entity tervalidasi atau HTTP 400/503 JSON
// ------------------------------------------------------------------------
try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $entity = $input['entity'] ?? null; // 'skill', 'career', 'mapping'

    if (!$entity || !in_array($entity, ['skill', 'career', 'mapping'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid entity type']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Handler CRUD Entity 'skill' (POST / PUT / DELETE)
    // Input   : $input (id, name, category, description)
    // Proses  : Tambah skill baru (cek duplikat), perbarui skill, atau hapus skill (tolak HTTP 409 jika masih dipakai di user_skills/evidence_skills/career_skill_requirements)
    // Output  : JSON status operasi CRUD skill
    // ------------------------------------------------------------------------
    if ($entity === 'skill') {
        // Tambah skill baru ke katalog master
        if ($method === 'POST') {
            $name = trim($input['name'] ?? '');
            $category = trim($input['category'] ?? '');
            $description = trim($input['description'] ?? '');

            if (!$name) {
                http_response_code(400);
                echo json_encode(['error' => 'name is required']);
                exit;
            }

            // Cek duplikat nama
            $stmt = $pdo->prepare('SELECT id FROM skills WHERE name = :name');
            $stmt->execute([':name' => $name]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['error' => 'Skill name already exists']);
                exit;
            }

            $stmt = $pdo->prepare('
                INSERT INTO skills (name, category, description)
                VALUES (:name, :category, :description)
                RETURNING id
            ');
            $stmt->execute([
                ':name' => $name,
                ':category' => $category,
                ':description' => $description
            ]);

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'id' => (int)$result['id'],
                'message' => 'Skill created'
            ]);
            exit;
        }

        // Perbarui nama, kategori, atau deskripsi skill
        if ($method === 'PUT') {
            $id = isset($input['id']) ? (int)$input['id'] : null;
            $name = trim($input['name'] ?? '');
            $category = trim($input['category'] ?? '');
            $description = trim($input['description'] ?? '');

            if (!$id || !$name) {
                http_response_code(400);
                echo json_encode(['error' => 'id and name are required']);
                exit;
            }

            $stmt = $pdo->prepare('
                UPDATE skills
                SET name = :name, category = :category, description = :description
                WHERE id = :id
            ');
            $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':category' => $category,
                ':description' => $description
            ]);

            echo json_encode(['success' => true, 'message' => 'Skill updated']);
            exit;
        }

        // Hapus skill (hanya jika belum dipakai oleh user, evidence, atau target karier)
        if ($method === 'DELETE') {
            $id = isset($input['id']) ? (int)$input['id'] : null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'id is required']);
                exit;
            }

            // Jangan hapus skill yang masih dipakai; CASCADE tidak diubah.
            $stmt = $pdo->prepare('
                SELECT
                    (SELECT COUNT(*) FROM user_skills WHERE skill_id = :id) AS user_skills,
                    (SELECT COUNT(*) FROM evidence_skills WHERE skill_id = :id) AS evidence_skills,
                    (SELECT COUNT(*) FROM career_skill_requirements WHERE skill_id = :id) AS mappings
            ');
            $stmt->execute([':id' => $id]);
            $usage = $stmt->fetch(PDO::FETCH_ASSOC);

            if ((int)$usage['user_skills'] > 0
                || (int)$usage['evidence_skills'] > 0
                || (int)$usage['mappings'] > 0) {
                http_response_code(409);
                echo json_encode([
                    'error' => 'Skill is still in use',
                    'usage' => [
                        'user_skills' => (int)$usage['user_skills'],
                        'evidence_skills' => (int)$usage['evidence_skills'],
                        'career_requirements' => (int)$usage['mappings'],
                    ]
                ]);
                exit;
            }

            $stmt = $pdo->prepare('DELETE FROM skills WHERE id = :id');
            $stmt->execute([':id' => $id]);

            echo json_encode(['success' => true, 'message' => 'Skill deleted']);
            exit;
        }
    }

    // ------------------------------------------------------------------------
    // [TAHAP 4] Handler CRUD Entity 'career' (POST / PUT / DELETE Transaksional)
    // Input   : $input (id, name, description, skill_ids[])
    // Proses  : Tambah/ubah karier beserta sinkronisasi career_skill_requirements dalam transaksi PDO, atau hapus karier (tolak HTTP 409 jika dipakai mahasiswa/lowongan)
    // Output  : JSON status operasi CRUD karier
    // ------------------------------------------------------------------------
    if ($entity === 'career') {
        // Buat karier baru sekaligus mapping skill wajibnya dalam 1 transaksi
        if ($method === 'POST') {
            $name = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');
            $skill_ids = isset($input['skill_ids']) && is_array($input['skill_ids']) ? $input['skill_ids'] : [];

            if (!$name) {
                http_response_code(400);
                echo json_encode(['error' => 'name is required']);
                exit;
            }

            // Cek duplikat nama
            $stmt = $pdo->prepare('SELECT id FROM careers WHERE LOWER(name) = LOWER(:name)');
            $stmt->execute([':name' => $name]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['error' => 'Career name already exists']);
                exit;
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO careers (name, description)
                    VALUES (:name, :description)
                    RETURNING id
                ');
                $stmt->execute([
                    ':name' => $name,
                    ':description' => $description
                ]);

                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $career_id = (int)$result['id'];

                if (!empty($skill_ids)) {
                    $stmtMap = $pdo->prepare('
                        INSERT INTO career_skill_requirements (career_id, skill_id, is_mandatory)
                        VALUES (:cid, :sid, TRUE)
                        ON CONFLICT (career_id, skill_id) DO NOTHING
                    ');
                    foreach ($skill_ids as $sid) {
                        $sid = (int)$sid;
                        if ($sid > 0) {
                            $stmtMap->execute([':cid' => $career_id, ':sid' => $sid]);
                        }
                    }
                }

                $pdo->commit();

                echo json_encode([
                    'success' => true,
                    'id' => $career_id,
                    'message' => 'Career created with skills synced'
                ]);
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        // Perbarui data karier dan replace daftar skill mapping jika skill_ids dikirim
        if ($method === 'PUT') {
            $id = isset($input['id']) ? (int)$input['id'] : null;
            $name = trim($input['name'] ?? '');
            $description = trim($input['description'] ?? '');
            $skill_ids = isset($input['skill_ids']) && is_array($input['skill_ids']) ? $input['skill_ids'] : null;

            if (!$id || !$name) {
                http_response_code(400);
                echo json_encode(['error' => 'id and name are required']);
                exit;
            }

            // Cek duplikat nama dengan karier lain
            $stmt = $pdo->prepare('SELECT id FROM careers WHERE LOWER(name) = LOWER(:name) AND id != :id');
            $stmt->execute([':name' => $name, ':id' => $id]);
            if ($stmt->fetch()) {
                http_response_code(409);
                echo json_encode(['error' => 'Another career with this name already exists']);
                exit;
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('
                    UPDATE careers
                    SET name = :name, description = :description
                    WHERE id = :id
                ');
                $stmt->execute([
                    ':id' => $id,
                    ':name' => $name,
                    ':description' => $description
                ]);

                // Sync career_skill_requirements jika skill_ids dikirim
                if ($skill_ids !== null) {
                    $delStmt = $pdo->prepare('DELETE FROM career_skill_requirements WHERE career_id = :id');
                    $delStmt->execute([':id' => $id]);

                    if (!empty($skill_ids)) {
                        $stmtMap = $pdo->prepare('
                            INSERT INTO career_skill_requirements (career_id, skill_id, is_mandatory)
                            VALUES (:cid, :sid, TRUE)
                            ON CONFLICT (career_id, skill_id) DO NOTHING
                        ');
                        foreach ($skill_ids as $sid) {
                            $sid = (int)$sid;
                            if ($sid > 0) {
                                $stmtMap->execute([':cid' => $id, ':sid' => $sid]);
                            }
                        }
                    }
                }

                $pdo->commit();

                echo json_encode(['success' => true, 'message' => 'Career and skill requirements updated']);
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        // Hapus karier jika belum dipilih mahasiswa maupun lowongan perusahaan
        if ($method === 'DELETE') {
            $id = isset($input['id']) ? (int)$input['id'] : null;

            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'id is required']);
                exit;
            }

            // Cek apakah karier masih dipakai oleh siswa atau lowongan
            $stmt = $pdo->prepare('
                SELECT
                    (SELECT COUNT(*) FROM student_profiles WHERE target_career_id = :id) AS student_profiles,
                    (SELECT COUNT(*) FROM job_vacancies WHERE career_id = :id) AS vacancies
            ');
            $stmt->execute([':id' => $id]);
            $usage = $stmt->fetch(PDO::FETCH_ASSOC);

            if ((int)$usage['student_profiles'] > 0 || (int)$usage['vacancies'] > 0) {
                http_response_code(409);
                echo json_encode([
                    'error' => 'Career is still in use by students or vacancies',
                    'usage' => [
                        'student_profiles' => (int)$usage['student_profiles'],
                        'job_vacancies' => (int)$usage['vacancies'],
                    ]
                ]);
                exit;
            }

            $pdo->beginTransaction();
            try {
                // Hapus mapping skill requirement
                $delReq = $pdo->prepare('DELETE FROM career_skill_requirements WHERE career_id = :id');
                $delReq->execute([':id' => $id]);

                $stmt = $pdo->prepare('DELETE FROM careers WHERE id = :id');
                $stmt->execute([':id' => $id]);

                $pdo->commit();

                echo json_encode(['success' => true, 'message' => 'Career deleted']);
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }

    // ------------------------------------------------------------------------
    // [TAHAP 5] Handler Entity 'mapping' (POST / DELETE) & Penanganan Error
    // Input   : $input (career_id, skill_id, is_mandatory)
    // Proses  : Menambah relasi career_skill_requirements (ON CONFLICT DO NOTHING), menghapus relasi, menolak PUT, atau menangkap exception ke HTTP 500
    // Output  : JSON status operasi mapping atau pesan error
    // ------------------------------------------------------------------------
    if ($entity === 'mapping') {
        // Tambahkan pasangan career_id dan skill_id (abaikan jika sudah ada)
        if ($method === 'POST') {
            $career_id = isset($input['career_id']) ? (int)$input['career_id'] : null;
            $skill_id = isset($input['skill_id']) ? (int)$input['skill_id'] : null;
            $is_mandatory = isset($input['is_mandatory']) ? (bool)$input['is_mandatory'] : true;

            if (!$career_id || !$skill_id) {
                http_response_code(400);
                echo json_encode(['error' => 'career_id and skill_id are required']);
                exit;
            }

            $stmt = $pdo->prepare('
                INSERT INTO career_skill_requirements (career_id, skill_id, is_mandatory)
                VALUES (:career_id, :skill_id, :is_mandatory)
                ON CONFLICT (career_id, skill_id) DO NOTHING
                RETURNING id
            ');
            $stmt->execute([
                ':career_id' => $career_id,
                ':skill_id' => $skill_id,
                ':is_mandatory' => $is_mandatory
            ]);

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'id' => $result ? (int)$result['id'] : null,
                'message' => 'Mapping created'
            ]);
            exit;
        }

        // Hapus satu relasi karier-skill
        if ($method === 'DELETE') {
            $career_id = isset($input['career_id']) ? (int)$input['career_id'] : null;
            $skill_id = isset($input['skill_id']) ? (int)$input['skill_id'] : null;

            if (!$career_id || !$skill_id) {
                http_response_code(400);
                echo json_encode(['error' => 'career_id and skill_id are required']);
                exit;
            }

            $stmt = $pdo->prepare('
                DELETE FROM career_skill_requirements
                WHERE career_id = :career_id AND skill_id = :skill_id
            ');
            $stmt->execute([
                ':career_id' => $career_id,
                ':skill_id' => $skill_id
            ]);

            echo json_encode(['success' => true, 'message' => 'Mapping deleted']);
            exit;
        }

        // PUT tidak diperlukan untuk mapping (hanya create/delete)
        if ($method === 'PUT') {
            http_response_code(400);
            echo json_encode(['error' => 'Mapping does not support update']);
            exit;
        }
    }

} catch (Exception $e) {
    error_log('API admin/master.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
