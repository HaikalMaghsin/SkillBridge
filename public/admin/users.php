<?php
/*
|==========================================================================
| FITUR        : Halaman Manajemen Pengguna Mahasiswa (Admin)
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/users.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/users.php (sidebar admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php,
|                public/js/pages/admin-users.js
| TABEL DB     : Tidak langsung ke DB (via /api/admin/users.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace manajemen pengguna (toolbar filter/tambah & tabel 7 kolom)
|   4. Render footer konsol admin & muat script admin-users.js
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

// Konfigurasi layout & script halaman manajemen pengguna
$page_title = 'Manajemen Pengguna · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'users';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="users"';
$page_script = 'admin-users.js';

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
         [TAHAP 3] Render Workspace Manajemen Pengguna (Toolbar & Tabel)
         Input   : Elemen #user-search, #user-status-filter, #btn-add-user, #users-table-body
         Proses  : Merender admin_header.php, heading halaman, toolbar pencarian/filter/tambah, dan kerangka tabel 7 kolom
         Output  : Kerangka halaman manajemen pengguna siap diisi admin-users.js
         ------------------------------------------------------------------------ -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <!-- ==== Area Konten Halaman ==== -->
      <main class="admin-page-content">
      <!-- ==== Judul Halaman ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Pengguna</p>
          <h1 class="admin-page-title">Manajemen Pengguna</h1>
          <p class="admin-page-desc">Kelola akun mahasiswa dan fresh graduate di platform SkillBridge. Gunakan pencarian
            dan filter untuk menemukan pengguna tertentu.</p>
        </div>
      </div>

      <!-- ==== Toolbar: Pencarian, Filter Status, Tambah Pengguna ==== -->
      <div class="admin-toolbar">
        <div class="admin-search">
          <input type="text" id="user-search" placeholder="Cari nama atau email..." />
        </div>
        <select id="user-status-filter" class="admin-select">
          <option value="all">Semua status</option>
          <option value="active">Aktif</option>
          <option value="inactive">Non-aktif</option>
        </select>
        <button type="button" class="btn btn-accent btn-44" id="btn-add-user">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round">
            <path d="M3.333 8h9.334M8 3.333v9.334" />
          </svg>
          Tambah Pengguna
        </button>
      </div>

      <!-- ==== Tabel Daftar Pengguna ==== -->
      <div class="admin-card">
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Pengguna</th>
                <th>Target Karier</th>
                <th>Skill</th>
                <th>Evidence</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <!-- tbody diisi oleh admin-users.js -->
            <tbody id="users-table-body">
              <!-- filled by admin-users.js -->
            </tbody>
          </table>
        </div>
      </div>
    </main>

<?php
// ------------------------------------------------------------------------
// [TAHAP 4] Render Footer Konsol Admin & Script Halaman
// Input   : $page_script = 'admin-users.js'
// Proses  : Meng-include partial admin_footer.php untuk menutup workspace dan memuat JS
// Output  : Penutup dokumen HTML admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>