<?php
/*
|==========================================================================
| FITUR        : API Moderasi Lowongan Kerja Perusahaan (Admin)
| ROLE         : Admin
| LAYER        : Backend API
| FILE         : public/api/admin/vacancies.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/pages/admin-vacancies.js
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php
| TABEL DB     : job_vacancies (SELECT/UPDATE/DELETE), companies (SELECT),
|                careers (SELECT), users (SELECT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard autentikasi & role admin, serta koneksi PostgreSQL
|   2. Handler GET — ambil seluruh lowongan lintas perusahaan untuk moderasi
|   3. Handler PUT — moderasi status lowongan (active/inactive/closed) + CSRF
|   4. Handler DELETE — hapus permanen lowongan + CSRF & penanganan error
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Role Admin, & Koneksi PostgreSQL
// Input   : Sesi user login dan HTTP request method
// Proses  : Memuat auth/csrf/database, memastikan role 'admin', dan membuka koneksi PDO
// Output  : $pdo dan $method siap dipakai atau HTTP 401/403/503 JSON
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../../includes/auth/auth.php';
require_once __DIR__ . '/../../../includes/auth/csrf.php';
require_once __DIR__ . '/../../../includes/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Validasi autentikasi dan hak akses khusus admin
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

try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 2] Handler GET — Daftar Seluruh Lowongan Lintas Perusahaan
    // Input   : Koneksi PDO
    // Proses  : JOIN job_vacancies dengan companies, careers, dan users lalu format payload moderasi
    // Output  : JSON array lowongan diurutkan terbaru
    // ------------------------------------------------------------------------
    if ($method === 'GET') {
        $stmt = $pdo->query('
            SELECT
                jv.id,
                jv.title,
                jv.positions,
                jv.status,
                jv.description,
                jv.requirements,
                jv.created_at,
                jv.updated_at,
                c.name AS company_name,
                car.name AS career_name,
                u.name AS created_by_name
            FROM job_vacancies jv
            JOIN companies c ON c.id = jv.company_id
            LEFT JOIN careers car ON car.id = jv.career_id
            LEFT JOIN users u ON u.id = jv.created_by
            ORDER BY jv.created_at DESC
        ');
        $vacancies = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format ulang field agar seragam untuk tabel moderasi di frontend
        $formatted = array_map(function($v) {
            return [
                'id' => (int)$v['id'],
                'title' => $v['title'],
                'company' => $v['company_name'],
                'category' => $v['career_name'] ?? 'General',
                'positions' => (int)$v['positions'],
                'status' => $v['status'],
                'description' => $v['description'],
                'requirements' => $v['requirements'],
                'posted_by' => $v['created_by_name'],
                'created_at' => $v['created_at'],
                'updated_at' => $v['updated_at']
            ];
        }, $vacancies);

        echo json_encode($formatted, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Handler PUT — Moderasi Status Lowongan (active/inactive/closed)
    // Input   : Header CSRF & payload JSON (id, status)
    // Proses  : Validasi CSRF, ID, whitelist status, lalu UPDATE job_vacancies.status
    // Output  : JSON { success, message } atau HTTP 400/403
    // ------------------------------------------------------------------------
    if ($method === 'PUT') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $vacancy_id = isset($input['id']) ? (int)$input['id'] : null;
        $status = trim($input['status'] ?? '');

        if (!$vacancy_id || !$status) {
            http_response_code(400);
            echo json_encode(['error' => 'id and status are required']);
            exit;
        }

        // Validasi nilai status yang diizinkan
        $valid_statuses = ['active', 'inactive', 'closed'];
        if (!in_array($status, $valid_statuses)) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid status']);
            exit;
        }

        // Simpan perubahan status ke tabel job_vacancies
        $stmt = $pdo->prepare('
            UPDATE job_vacancies
            SET status = :status, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ');
        $stmt->execute([
            ':status' => $status,
            ':id' => $vacancy_id
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Vacancy status updated'
        ]);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 4] Handler DELETE — Hapus Permanen Lowongan & Penanganan Error
    // Input   : Header CSRF & payload JSON (id)
    // Proses  : Validasi CSRF & ID, DELETE FROM job_vacancies, fallback HTTP 405, dan catch exception ke HTTP 500
    // Output  : JSON { success, message } atau pesan error
    // ------------------------------------------------------------------------
    if ($method === 'DELETE') {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $vacancy_id = isset($input['id']) ? (int)$input['id'] : null;

        if (!$vacancy_id) {
            http_response_code(400);
            echo json_encode(['error' => 'id is required']);
            exit;
        }

        // Hapus lowongan dari database
        $stmt = $pdo->prepare('DELETE FROM job_vacancies WHERE id = :id');
        $stmt->execute([':id' => $vacancy_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Vacancy deleted'
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('API admin/vacancies.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
