<?php
// public/api/gap.php
// GET: Ambil skill gap mahasiswa (skills you have vs what to explore)
// Support mode: standar career OR spesifik vacancy
require_once __DIR__ . '/../../includes/auth/auth.php';
require_once __DIR__ . '/../../includes/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Wajib login
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = current_user();
$user_id = $user['id'];

// Hanya mahasiswa yang boleh akses endpoint ini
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

    // Pilih sumber benchmark: lowongan spesifik (?vacancy_id=) atau target karier di profil mahasiswa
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

    // Ambil skill requirements untuk career ini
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

    // Transform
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
