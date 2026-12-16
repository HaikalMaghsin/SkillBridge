<?php
// @frontend-doc
// @cari: role=admin | modul=Mapping Karier-Skill | file=mapping.php | topik=redirect, legacy, pemetaan skill, target karier, careers, sesi admin, 302, bookmark
// =============================================================================
// mapping.php — redirect legacy halaman pemetaan skill ke admin/careers.php
// =============================================================================
// Deskripsi : Endpoint legacy tanpa UI. Pemetaan skill sudah menyatu ke manajemen
//             target karier, jadi request hanya dialihkan (HTTP 302) ke
//             admin/careers.php setelah sesi admin diverifikasi.
// Role      : admin
// Dipanggil  : akses langsung via URL /admin/mapping.php (link/bookmark lama)
// Bergantung : includes/auth/auth.php (check_auth), includes/config/app.php (base_url)
// Catatan   : Tidak ada query DB/API; eksekusi berhenti tepat setelah redirect.
// =============================================================================

// ==== Alur: verifikasi sesi admin lalu redirect permanen ke careers.php ====
require_once __DIR__ . '/../../includes/auth/auth.php';
require_once __DIR__ . '/../../includes/config/app.php';
check_auth('admin');

header('Location: ' . base_url('admin/careers.php'), true, 302);
exit;
