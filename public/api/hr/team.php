<?php
/*
|==========================================================================
| FITUR        : API Manajemen Anggota Tim Recruiter Perusahaan (CRUD)
| ROLE         : HR
| LAYER        : Backend API
| FILE         : public/api/hr/team.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/js/api.js (getRecruiterTeam, addRecruiterTeamMember,
|                updateRecruiterTeamMember, deleteRecruiterTeamMember) ->
|                recruiter.js, recruiter-team.js
| MEMANGGIL    : includes/auth/auth.php, includes/auth/csrf.php,
|                includes/config/database.php
| TABEL DB     : company_recruiters (SELECT, INSERT, UPDATE, DELETE),
|                users (SELECT, INSERT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap, guard otorisasi HR, koneksi PDO, & resolusi company_id
|   2. Handler GET — ambil seluruh anggota tim perusahaan (dengan flag is_self)
|   3. Verifikasi CSRF mutasi & Handler POST — tambah / kaitkan anggota tim HR
|   4. Handler PUT — perbarui jabatan (role_title) atau status keaktifan anggota
|   5. Handler DELETE — keluarkan anggota dari tim (larang hapus diri sendiri)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap, Guard Otorisasi HR, Koneksi PDO, & Resolusi company_id
// Input   : Sesi aktif (role === 'hr')
// Proses  : Menolak non-login (401) & non-HR (403), membuka PDO (503), lalu
//           mengambil company_id dari company_recruiters (404 jika kosong)
// Output  : Variabel $company_id, $method, dan $pdo siap dipakai
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../../includes/auth/auth.php';
require_once __DIR__ . '/../../../includes/auth/csrf.php';
require_once __DIR__ . '/../../../includes/config/database.php';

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

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = get_db_connection();

    if (!$pdo) {
        http_response_code(503);
        echo json_encode(['error' => 'Database unavailable']);
        exit;
    }

    $stmt = $pdo->prepare('
        SELECT company_id
        FROM company_recruiters
        WHERE user_id = :user_id
        LIMIT 1
    ');
    $stmt->execute([':user_id' => $user['id']]);
    $recruiter = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$recruiter) {
        http_response_code(404);
        echo json_encode(['error' => 'Company not found']);
        exit;
    }

    $company_id = (int)$recruiter['company_id'];

    // ------------------------------------------------------------------------
    // [TAHAP 2] Handler GET — Daftar Anggota Tim Recruiter Perusahaan
    // Input   : $company_id & $user['id']
    // Proses  : Join company_recruiters dengan users urut created_at ASC dan
    //           menandai is_self untuk akun HR yang sedang login
    // Output  : JSON array anggota tim recruiter
    // ------------------------------------------------------------------------
    if ($method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT
                cr.id,
                cr.role_title,
                cr.status,
                cr.created_at,
                u.id as user_id,
                u.name,
                u.email
            FROM company_recruiters cr
            JOIN users u ON u.id = cr.user_id
            WHERE cr.company_id = :company_id
            ORDER BY cr.created_at ASC
        ');
        $stmt->execute([':company_id' => $company_id]);
        $team = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $formatted = array_map(function($t) use ($user) {
            return [
                'id' => (int)$t['id'],
                'user_id' => (int)$t['user_id'],
                'name' => $t['name'],
                'email' => $t['email'],
                'role' => $t['role_title'],
                'status' => $t['status'],
                'joined' => $t['created_at'],
                'is_self' => ((int)$t['user_id'] === (int)$user['id'])
            ];
        }, $team);

        echo json_encode($formatted, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 3] Verifikasi CSRF Mutasi & Handler POST — Tambah Anggota Tim HR
    // Input   : JSON { name, email, role_title?, password? } + header X-CSRF-Token
    // Proses  : Verifikasi CSRF; jika email sudah ada (role='hr'), aktifkan/kaitkan
    //           ke company_recruiters; jika belum ada, buat user HR baru (default
    //           password SkillBridge123! bila kosong) lalu tautkan ke perusahaan
    // Output  : JSON { "success": true, "message": string }
    // ------------------------------------------------------------------------
    if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
        if (!csrf_verify()) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid CSRF token']);
            exit;
        }
    }

    // POST: Tambah anggota tim (buat user baru atau kaitkan user HR yang ada)
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $name = trim($input['name'] ?? '');
        $email = trim($input['email'] ?? '');
        $role_title = trim($input['role_title'] ?? 'Recruiter');
        $password = trim($input['password'] ?? '');

        if (!$name || !$email) {
            http_response_code(400);
            echo json_encode(['error' => 'Nama lengkap dan email perusahaan wajib diisi']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Format email tidak valid']);
            exit;
        }

        // Cek apakah user sudah terdaftar di tabel users
        $stmt = $pdo->prepare('SELECT id, role, is_active FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingUser) {
            if ($existingUser['role'] !== 'hr') {
                http_response_code(400);
                echo json_encode(['error' => 'Email ini terdaftar sebagai role ' . $existingUser['role'] . '. Hanya akun HR yang dapat ditambahkan ke tim rekrutmen.']);
                exit;
            }

            $target_user_id = (int)$existingUser['id'];

            // Cek apakah sudah tergabung di perusahaan ini
            $stmtCheck = $pdo->prepare('SELECT id, status FROM company_recruiters WHERE company_id = :comp_id AND user_id = :uid LIMIT 1');
            $stmtCheck->execute([':comp_id' => $company_id, ':uid' => $target_user_id]);
            $existingMember = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($existingMember) {
                // Aktifkan kembali jika status sebelumnya inactive/pending
                $stmtUp = $pdo->prepare('UPDATE company_recruiters SET status = :status, role_title = :role, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
                $stmtUp->execute([':status' => 'active', ':role' => $role_title, ':id' => $existingMember['id']]);

                echo json_encode(['success' => true, 'message' => 'Status anggota tim diperbarui menjadi aktif']);
                exit;
            }
        } else {
            // Buat akun HR baru
            if (empty($password)) {
                $password = 'SkillBridge123!';
            } elseif (strlen($password) < 8) {
                http_response_code(400);
                echo json_encode(['error' => 'Password minimal 8 karakter']);
                exit;
            }

            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmtCreate = $pdo->prepare('
                INSERT INTO users (name, email, password_hash, role, is_active)
                VALUES (:name, :email, :password_hash, :role, :is_active)
                RETURNING id
            ');
            $stmtCreate->execute([
                ':name' => $name,
                ':email' => $email,
                ':password_hash' => $password_hash,
                ':role' => 'hr',
                ':is_active' => true
            ]);
            $createdUser = $stmtCreate->fetch(PDO::FETCH_ASSOC);
            $target_user_id = (int)$createdUser['id'];
        }

        // Masukkan ke company_recruiters
        $stmtLink = $pdo->prepare('
            INSERT INTO company_recruiters (company_id, user_id, role_title, status)
            VALUES (:company_id, :user_id, :role_title, :status)
        ');
        $stmtLink->execute([
            ':company_id' => $company_id,
            ':user_id' => $target_user_id,
            ':role_title' => $role_title,
            ':status' => 'active'
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Anggota tim recruiter berhasil ditambahkan'
        ]);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 4] Handler PUT — Perbarui Jabatan & Status Anggota Tim
    // Input   : JSON { id, status?, role_title? } + CSRF
    // Proses  : Validasi kepemilikan company_id & nilai status ('active'|'inactive'|'pending'),
    //           lalu UPDATE baris company_recruiters secara dinamis
    // Output  : JSON { "success": true, "message": string }
    // ------------------------------------------------------------------------
    if ($method === 'PUT') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $member_id = isset($input['id']) ? (int)$input['id'] : null;

        if (!$member_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID anggota tim wajib disertakan']);
            exit;
        }

        // Cek anggota
        $stmtCheck = $pdo->prepare('SELECT id, user_id FROM company_recruiters WHERE id = :id AND company_id = :comp_id');
        $stmtCheck->execute([':id' => $member_id, ':comp_id' => $company_id]);
        $targetMember = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$targetMember) {
            http_response_code(404);
            echo json_encode(['error' => 'Anggota tim tidak ditemukan']);
            exit;
        }

        $updates = [];
        $params = [':id' => $member_id, ':company_id' => $company_id];

        if (isset($input['status'])) {
            $status = trim($input['status']);
            if (!in_array($status, ['active', 'inactive', 'pending'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Status tidak valid']);
                exit;
            }
            $updates[] = 'status = :status';
            $params[':status'] = $status;
        }

        if (isset($input['role_title']) && !empty(trim($input['role_title']))) {
            $updates[] = 'role_title = :role_title';
            $params[':role_title'] = trim($input['role_title']);
        }

        if (empty($updates)) {
            http_response_code(400);
            echo json_encode(['error' => 'Tidak ada perubahan yang dikirim']);
            exit;
        }

        $updates[] = 'updated_at = CURRENT_TIMESTAMP';
        $sql = 'UPDATE company_recruiters SET ' . implode(', ', $updates) . ' WHERE id = :id AND company_id = :company_id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        echo json_encode([
            'success' => true,
            'message' => 'Peran dan status anggota tim berhasil diperbarui'
        ]);
        exit;
    }

    // ------------------------------------------------------------------------
    // [TAHAP 5] Handler DELETE — Keluarkan Anggota Tim (Anti Self-Delete)
    // Input   : JSON { id } + CSRF
    // Proses  : Memastikan anggota milik perusahaan dan bukan akun sendiri,
    //           lalu DELETE dari company_recruiters
    // Output  : JSON { "success": true, "message": "Anggota tim berhasil dihapus" }
    // ------------------------------------------------------------------------
    if ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $member_id = isset($input['id']) ? (int)$input['id'] : null;

        if (!$member_id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID anggota wajib disertakan']);
            exit;
        }

        // Cek anggota & larang hapus diri sendiri
        $stmtCheck = $pdo->prepare('SELECT user_id FROM company_recruiters WHERE id = :id AND company_id = :comp_id');
        $stmtCheck->execute([':id' => $member_id, ':comp_id' => $company_id]);
        $member = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            http_response_code(404);
            echo json_encode(['error' => 'Anggota tim tidak ditemukan']);
            exit;
        }

        if ((int)$member['user_id'] === (int)$user['id']) {
            http_response_code(400);
            echo json_encode(['error' => 'Anda tidak dapat menghapus akun Anda sendiri']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM company_recruiters WHERE id = :id AND company_id = :company_id');
        $stmt->execute([':id' => $member_id, ':company_id' => $company_id]);

        echo json_encode([
            'success' => true,
            'message' => 'Anggota tim berhasil dihapus'
        ]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('API hr/team.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
