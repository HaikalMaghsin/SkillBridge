<?php
// @frontend-doc
// @cari: role=admin | modul=Manajemen Administrator | file=admins.php | topik=cari nama atau email, filter status, tabel administrator, admin-search, admin-status-filter, admins-table-body, aktif, non-aktif, admin-toolbar
// =============================================================================
// admins.php — Halaman Manajemen Akun Administrator
// =============================================================================
// Deskripsi : Halaman admin untuk mengelola akun Admin Job dan Admin SkillBridge.
//             Menampilkan tabel administrator dengan pencarian nama/email dan
//             filter status (aktif/non-aktif). Baris tabel diisi dinamis via JS.
// Role      : admin
// Dipanggil  : akses langsung /public/admin/admins.php (routing halaman admin)
// Bergantung : includes/auth/auth.php, includes/layouts/head.php,
//              admin_sidebar.php, admin_header.php, admin_footer.php,
//              public/js/pages/admin-admins.js
// Catatan   : $body_attrs "data-admin-page=admins" memicu inisialisasi JS halaman.
//             Data tabel dimuat dari endpoint API (lihat admin-admins.js).
// =============================================================================

// ==== Bootstrap: Autentikasi & Proteksi Halaman ====
require_once __DIR__ . '/../../includes/auth/auth.php';

// Proteksi halaman: wajib login sebagai admin
check_auth('admin');

// ==== Konfigurasi Layout & Script Halaman ====
// Konfigurasi layout & script halaman daftar admin
$page_title = 'Manajemen Administrator · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'admins';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="admins"';
$page_script = 'admin-admins.js';

// ==== Include Layout (head + sidebar) ====
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ===== MAIN ===== -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">
      <!-- ==== Judul Halaman ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Administrator</p>
          <h1 class="admin-page-title">Manajemen Administrator</h1>
          <p class="admin-page-desc">Kelola akun Admin Job dan Admin SkillBridge. Supervisor dan tim mereka dapat
            mengelola lowongan dan data masing-masing.</p>
        </div>
      </div>

      <!-- ==== Toolbar: Pencarian & Filter Status ==== -->
      <div class="admin-toolbar">
        <div class="admin-search"><input type="text" id="admin-search" placeholder="Cari nama atau email..." /></div>
        <select id="admin-status-filter" class="admin-select">
          <option value="all">Semua status</option>
          <option value="active">Aktif</option>
          <option value="inactive">Non-aktif</option>
        </select>
      </div>

      <!-- ==== Tabel Administrator ==== -->
      <div class="admin-card">
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Administrator</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th>Diperbarui</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <!-- Body diisi dinamis oleh admin-admins.js -->
            <tbody id="admins-table-body">
            </tbody>
          </table>
        </div>
      </div>
    </main>

<?php require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>