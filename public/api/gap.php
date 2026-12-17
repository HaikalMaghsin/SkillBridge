<?php
/*
|==========================================================================
| FITUR        : API Analisis Skill Gap Mahasiswa (Mode Karier & Lowongan)
| ROLE         : Mahasiswa
| LAYER        : Backend API
| FILE         : public/api/gap.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (getSkillGap), public/js/pages/gap.js,
|                dashboard.js, skills.js, evidence.js
| MEMANGGIL    : includes/auth/auth.php, includes/config/database.php
| TABEL DB     : job_vacancies (SELECT), companies (SELECT), careers (SELECT),
|                student_profiles (SELECT), v_skill_gap (VIEW SELECT),
|                skills (SELECT), evidence_skills (SELECT), evidence (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard otorisasi mahasiswa, parsing ?vacancy_id, & koneksi PDO
|   2. Resolusi benchmark karier (mode lowongan spesifik vs target karier profil)
|   3. Query skill yang dimiliki (has_skill=TRUE + agregasi bukti) & skill gap (FALSE)
|   4. Transformasi triangulasi Strong/Growing & output JSON analisis skill gap
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi Mahasiswa, & Koneksi Database
// Input   : Sesi aktif & $_GET['vacancy_id'] (opsional)
// Proses  : Memastikan user login sebagai mahasiswa (401/403), membaca
//           parameter vacancy_id, dan membuka koneksi PostgreSQL (503)
// Output  : Variabel $user_id, $vacancy_id, dan $pdo siap dipakai
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';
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

$vacancy_id = isset($_GET['vacancy_id']) ? (int)$_GET['vacancy_id'] : null;

try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 2] Resolusi Benchmark Karier (Mode Lowongan vs Standar Profil)
    // Input   : $vacancy_id atau $user_id pada student_profiles
    // Proses  : Jika ?vacancy_id diberikan, memuat info lowongan aktif + career;
    //           jika tidak, mengambil target_career_id dari student_profiles
    // Output  : Array $career dan $contextInfo (atau JSON kosong jika belum ada target)
    // ------------------------------------------------------------------------
    if ($vacancy_id) {
        // Mode: Spesifik perusahaan (dari vacancy)
        $stmt = $pdo->prepare('
            SELECT
                jv.id AS vacancy_id,
                jv.title AS vacancy_title,
                c.name AS company_name,
                c.industry,
                car.id AS career_id,
                car.name AS career_name,
                car.description AS career_description
            FROM job_vacancies jv
            JOIN companies c ON c.id = jv.company_id
            JOIN careers car ON car.id = jv.career_id
            WHERE jv.id = :vacancy_id AND jv.status = :status
        ');
        $stmt->execute([':vacancy_id' => $vacancy_id, ':status' => 'active']);
        $vacancyData = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$vacancyData) {
            http_response_code(404);
            echo json_encode(['error' => 'Vacancy not found']);
            exit;
        }

        $career = [
            'id' => (int)$vacancyData['career_id'],
            'name' => $vacancyData['career_name'],
            'description' => $vacancyData['career_description']
        ];

        $contextInfo = [
            'mode' => 'vacancy',
            'vacancy_id' => (int)$vacancyData['vacancy_id'],
            'vacancy_title' => $vacancyData['vacancy_title'],
            'company_name' => $vacancyData['company_name'],
            'industry' => $vacancyData['industry']
        ];

    } else {
        // Mode: Standar career dari student_profiles
        $stmt = $pdo->prepare('
            SELECT
                c.id,
                c.name,
                c.description
            FROM student_profiles sp
            JOIN careers c ON c.id = sp.target_career_id
            WHERE sp.user_id = :user_id
        ');
        $stmt->execute([':user_id' => $user_id]);
        $career = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$career) {
            echo json_encode([
                'career' => null,
                'have' => [],
                'explore' => [],
                'context' => ['mode' => 'standard']
            ]);
            exit;
        }

        $career = [
            'id' => (int)$career['id'],
            'name' => $career['name'],
            'description' => $career['description']
        ];

        $contextInfo = ['mode' => 'standard'];
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Query View v_skill_gap (Skill Dimiliki vs Skill Gap)
    // Input   : $user_id & $career['id']
    // Proses  : Mengambil baris has_skill=TRUE beserta agregasi evidence_count,
    //           distinct_source_count, dan practical_count; serta baris has_skill=FALSE
    // Output  : Array mentah $have dan $explore
    // ------------------------------------------------------------------------
    $career_id = $career['id'];

    // Ambil daftar skill yang sudah dimiliki (confirmed) beserta hitungan bukti dari view v_skill_gap
    $stmt = $pdo->prepare('
        SELECT
            vsg.skill_id AS id,
            vsg.skill_name AS name,
            s.category,
            COUNT(DISTINCT e.id) AS evidence_count,
            COUNT(DISTINCT e.source_type) AS distinct_source_count,
            COUNT(DISTINCT CASE WHEN e.source_type IN (\'project\', \'github\', \'portfolio\') THEN e.id ELSE NULL END) AS practical_count
        FROM v_skill_gap vsg
        JOIN skills s ON s.id = vsg.skill_id
        LEFT JOIN evidence_skills es ON es.skill_id = vsg.skill_id
        LEFT JOIN evidence e ON e.id = es.evidence_id AND e.user_id = vsg.user_id
        WHERE vsg.user_id = :user_id AND vsg.has_skill = TRUE
        GROUP BY vsg.skill_id, vsg.skill_name, s.category, s.name
        ORDER BY s.name
    ');
    $stmt->execute([':user_id' => $user_id]);
    $have = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ambil daftar skill yang belum dimiliki (gap) untuk dipelajari selanjutnya
    $stmt = $pdo->prepare('
        SELECT
            vsg.skill_id AS id,
            vsg.skill_name AS name,
            s.category
        FROM v_skill_gap vsg
        JOIN skills s ON s.id = vsg.skill_id
        WHERE vsg.user_id = :user_id AND vsg.has_skill = FALSE
        ORDER BY s.name
    ');
    $stmt->execute([':user_id' => $user_id]);
    $explore = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ------------------------------------------------------------------------
    // [TAHAP 4] Transformasi Triangulasi Strong/Growing & Output JSON
    // Input   : Array $have, $explore, $career, $contextInfo
    // Proses  : Menghitung label Strong/Growing untuk setiap skill dimiliki
    //           dan memformat struktur akhir JSON
    // Output  : JSON { "career": ..., "have": [...], "explore": [...], "context": ... }
    // ------------------------------------------------------------------------
    $have = array_map(function($row) {
        $count = (int)$row['evidence_count'];
        $distinctSources = (int)$row['distinct_source_count'];
        $practicalCount = (int)$row['practical_count'];
        $isStrong = ($count >= 2) && ($distinctSources >= 2 || $practicalCount >= 2);
        return [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'evidence_count' => $count,
            'label' => $isStrong ? 'Strong' : 'Growing'
        ];
    }, $have);

    $explore = array_map(function($row) {
        return [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'category' => $row['category']
        ];
    }, $explore);

    echo json_encode([
        'career' => $career,
        'have' => $have,
        'explore' => $explore,
        'context' => $contextInfo
    ], JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log('API gap.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
