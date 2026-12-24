<?php
/*
|==========================================================================
| FITUR        : API Ekstraksi Skill CV (POST) & Konfirmasi Simpan CV (PUT)
| ROLE         : Mahasiswa
| LAYER        : Backend API
| FILE         : public/api/cv.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (extractCVSkills, confirmCVSkills) ->
|                public/js/pages/cv.js & public/js/pages/cv_review.js
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php, includes/config/r2.php
| TABEL DB     : skills (SELECT), evidence (INSERT),
|                user_skills (INSERT/UPDATE UPSERT), evidence_skills (INSERT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard otorisasi mahasiswa, & koneksi PDO PostgreSQL
|   2. Handler POST — upload PDF base64 ke R2, pencocokan skill+sinonim, simpan ke $_SESSION
|   3. Handler PUT — simpan CV ke evidence, tautkan skill (status candidate), & bersihkan sesi
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi Mahasiswa, & Koneksi Database
// Input   : Sesi aktif (is_logged_in, current_user)
// Proses  : Memastikan user login sebagai mahasiswa (401/403) dan koneksi PDO
//           tersedia (503)
// Output  : Variabel $user_id, $method, dan $pdo siap dipakai
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';
require_once __DIR__ . '/../../includes/auth/csrf.php';
require_once __DIR__ . '/../../includes/config/database.php';
require_once __DIR__ . '/../../includes/config/r2.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = current_user();
if ($user['role'] !== 'mahasiswa') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden - Student access only']);
    exit;
}

$user_id = $user['id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 2] Handler POST — Upload CV ke R2 & Ekstraksi Skill ke Sesi Review
    // Input   : JSON { title, url, content, file_base64?, file_name? } + CSRF token
    // Proses  : Verifikasi CSRF, upload file biner ke R2 bila ada, cocokkan
    //           konten CV terhadap katalog skills + kamus sinonim, lalu simpan
    //           hasil ke $_SESSION['cv_detected_skills'] & $_SESSION['cv_upload_data']
    // Output  : JSON { "success": true, "detected": [...], "count": int }
    // ------------------------------------------------------------------------
    if ($method === 'POST') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $title = trim($input['title'] ?? '');
        $url = trim($input['url'] ?? '');
        $content = trim($input['content'] ?? '');
        $file_base64 = $input['file_base64'] ?? '';
        $file_name = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $input['file_name'] ?? 'cv.pdf');

        // Jika ada berkas biner dikirim, upload langsung ke Cloudflare R2
        if (!empty($file_base64)) {
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION) ?: 'pdf');
            if (preg_match('#^data:([^;]+);base64,(.+)$#s', $file_base64, $matches)) {
                $mime = $matches[1];
                $binary = base64_decode($matches[2]);
            } else {
                $mime = 'application/pdf';
                $binary = base64_decode($file_base64);
            }

            if ($binary !== false) {
                $objectKey = "cv/user_{$user_id}_" . time() . "_{$file_name}";
                $uploadRes = r2_upload_bytes($objectKey, $binary, $mime);
                if (!empty($uploadRes['url'])) {
                    $url = $uploadRes['url'];
                }
            }
        }

        if (!$title || !$content) {
            http_response_code(400);
            echo json_encode(['error' => 'Title and content are required']);
            exit;
        }

        // Ambil semua skills dari database
        $stmt = $pdo->query('SELECT id, name, category FROM skills ORDER BY name');
        $all_skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Simple keyword & synonym matching
        $content_lower = mb_strtolower($content);
        $detected = [];

        $synonyms = [
            'JavaScript' => ['\bjs\b', '\bjavascript\b', '\bes6\b', '\becmascript\b'],
            'TypeScript' => ['\bts\b', '\btypescript\b'],
            'Node.js' => ['\bnode(\.?js)?\b', '\bnodejs\b'],
            'Express.js' => ['\bexpress(\.?js)?\b', '\bexpressjs\b'],
            'SQL' => ['\bsql\b', '\bmysql\b', '\bmariadb\b', '\bpostgres(ql)?\b', '\bsqlite\b'],
            'PostgreSQL' => ['\bpostgres(ql)?\b', '\bpsql\b'],
            'REST APIs' => ['\brest(ful)?(\s*apis?)?\b', '\bweb apis?\b', '\brest api\b'],
            'HTML' => ['\bhtml5?\b'],
            'CSS' => ['\bcss3?\b', '\bsass\b', '\bscss\b', '\btailwind(css)?\b', '\bbootstrap\b'],
            'Git' => ['\bgit\b', '\bgithub\b', '\bgitlab\b'],
            'Figma' => ['\bfigma\b'],
            'PHP' => ['\bphp\b', '\blaravel\b', '\bsymfony\b', '\bcodeigniter\b'],
            'Python' => ['\bpython\b', '\bdjango\b', '\bflask\b', '\bfastapi\b'],
            'React' => ['\breact(\.?js)?\b', '\breactjs\b'],
            'Docker' => ['\bdocker\b'],
            'UI/UX Design' => ['\bui/ux\b', '\bui\b', '\bux\b', '\buser experience\b', '\buser interface\b'],
        ];

        foreach ($all_skills as $skill) {
            $matched = false;
            $skill_name_lower = mb_strtolower($skill['name']);

            // 1. Direct substring
            if (mb_strpos($content_lower, $skill_name_lower) !== false) {
                $matched = true;
            } elseif (isset($synonyms[$skill['name']])) {
                foreach ($synonyms[$skill['name']] as $pat) {
                    if (preg_match('#' . $pat . '#i', $content)) {
                        $matched = true;
                        break;
                    }
                }
            }

            if ($matched) {
                $detected[] = [
                    'id' => (int)$skill['id'],
                    'name' => $skill['name'],
                    'category' => $skill['category']
                ];
            }
        }

        // Store di session untuk cv_review.php
        $_SESSION['cv_detected_skills'] = $detected;
        $_SESSION['cv_upload_data'] = [
            'title' => $title,
            'url' => $url,
            'content' => $content
        ];

        echo json_encode([
            'success' => true,
            'detected' => $detected,
            'count' => count($detected)
        ]);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Handler PUT — Simpan CV sebagai Evidence & Tautkan Skill Terpilih
    // Input   : JSON { title, url, content, skill_ids[], file_base64? } + CSRF token
    // Proses  : Verifikasi CSRF & input wajib, INSERT CV ke tabel evidence,
    //           UPSERT tiap skill ke user_skills (source='cv', status='candidate'),
    //           INSERT relasi evidence_skills, lalu hapus cache sesi CV
    // Output  : JSON { "success": true, "evidence_id": int, "skills_added": int, "message": ... }
    // ------------------------------------------------------------------------
    if ($method === 'PUT') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $title = trim($input['title'] ?? '');
        $url = trim($input['url'] ?? '');
        $content = trim($input['content'] ?? '');
        $file_base64 = $input['file_base64'] ?? '';
        $file_name = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $input['file_name'] ?? 'cv.pdf');

        // Jika ada berkas biner dikirim, upload langsung ke Cloudflare R2
        if (!empty($file_base64)) {
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION) ?: 'pdf');
            if (preg_match('#^data:([^;]+);base64,(.+)$#s', $file_base64, $matches)) {
                $mime = $matches[1];
                $binary = base64_decode($matches[2]);
            } else {
                $mime = 'application/pdf';
                $binary = base64_decode($file_base64);
            }

            if ($binary !== false) {
                $objectKey = "cv/user_{$user_id}_" . time() . "_{$file_name}";
                $uploadRes = r2_upload_bytes($objectKey, $binary, $mime);
                if (!empty($uploadRes['url'])) {
                    $url = $uploadRes['url'];
                }
            }
        }
        $skill_ids = $input['skill_ids'] ?? [];

        if (!$title || !$content) {
            http_response_code(400);
            echo json_encode(['error' => 'Title and content are required']);
            exit;
        }

        if (empty($skill_ids) || !is_array($skill_ids)) {
            http_response_code(400);
            echo json_encode(['error' => 'At least one skill must be selected']);
            exit;
        }

        // 1. Save CV as evidence
        $stmt = $pdo->prepare('
            INSERT INTO evidence (user_id, source_type, title, file_url, metadata)
            VALUES (:user_id, :source_type, :title, :file_url, :metadata)
            RETURNING id
        ');
        $stmt->execute([
            ':user_id' => $user_id,
            ':source_type' => 'cv',
            ':title' => $title,
            ':file_url' => $url ?: ($_SESSION['cv_upload_data']['url'] ?? ''),
            ':metadata' => json_encode([
                'description' => 'CV uploaded and processed for skill extraction',
                'content_summary' => mb_substr($content, 0, 500)
            ])
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $evidence_id = (int)$result['id'];

        // 2. Add skills to user_skills (status: candidate)
        $stmt_skill = $pdo->prepare('
            INSERT INTO user_skills (user_id, skill_id, source, status)
            VALUES (:user_id, :skill_id, :source, :status)
            ON CONFLICT (user_id, skill_id)
            DO UPDATE SET updated_at = CURRENT_TIMESTAMP
            RETURNING id
        ');

        $added_count = 0;
        foreach ($skill_ids as $skill_id) {
            $skill_id = (int)$skill_id;

            $stmt_skill->execute([
                ':user_id' => $user_id,
                ':skill_id' => $skill_id,
                ':source' => 'cv',
                ':status' => 'candidate'
            ]);

            // Link evidence to skill
            $stmt_link = $pdo->prepare('
                INSERT INTO evidence_skills (evidence_id, skill_id)
                VALUES (:evidence_id, :skill_id)
                ON CONFLICT DO NOTHING
            ');
            $stmt_link->execute([
                ':evidence_id' => $evidence_id,
                ':skill_id' => $skill_id
            ]);

            $added_count++;
        }

        // Clear session data
        unset($_SESSION['cv_detected_skills']);
        unset($_SESSION['cv_upload_data']);

        echo json_encode([
            'success' => true,
            'evidence_id' => $evidence_id,
            'skills_added' => $added_count,
            'message' => "CV saved and {$added_count} skills added to your profile"
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('API cv.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
