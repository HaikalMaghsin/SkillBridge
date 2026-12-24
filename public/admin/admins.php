<?php
/*
|==========================================================================
| FITUR        : Halaman Manajemen Akun Administrator
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/admins.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/admins.php (sidebar admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php,
|                public/js/pages/admin-admins.js
| TABEL DB     : Tidak langsung ke DB (via /api/admin/users.php?role=admin)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace manajemen administrator (toolbar filter & tabel 5 kolom)
|   4. Render footer konsol admin & muat script admin-admins.js
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Autentikasi Admin & Konfigurasi Metadata Halaman
// Input   : Sesi user aktif
// Proses  : Memvalidasi role 'admin' via check_auth('admin') dan menyiapkan metadata layout & $page_script
// Output  : Variabel layout siap dipakai partial head/sidebar/footer
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

// Proteksi halaman: wajib login sebagai admin
check_auth('admin');

// Konfigurasi layout & script halaman daftar admin
$page_title = 'Manajemen Administrator · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'admins';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="admins"';
$page_script = 'admin-admins.js';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Sidebar Navigasi Admin
// Input   : Metadata halaman ($page_title, $admin_page, $body_class)
// Proses  : Meng-include partial head.php dan admin_sidebar.php
// Output  : Output awal dokumen HTML dan sidebar admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ------------------------------------------------------------------------
         [TAHAP 3] Render Workspace Manajemen Administrator (Toolbar & Tabel)
         Input   : Elemen #admin-search, #admin-status-filter, #admins-table-body
         Proses  : Merender admin_header.php, heading halaman, toolbar pencarian/filter status, dan kerangka tabel 5 kolom
         Output  : Kerangka halaman manajemen administrator siap diisi admin-admins.js
         ------------------------------------------------------------------------ -->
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

<?php
// ------------------------------------------------------------------------
// [TAHAP 4] Render Footer Konsol Admin & Script Halaman
// Input   : $page_script = 'admin-admins.js'
// Proses  : Meng-include partial admin_footer.php untuk menutup workspace dan memuat JS
// Output  : Penutup dokumen HTML admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>