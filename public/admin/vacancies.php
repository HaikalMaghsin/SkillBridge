<?php
/*
|==========================================================================
| FITUR        : Halaman Moderasi Lowongan Perusahaan (Admin)
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/vacancies.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/vacancies.php (sidebar admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php,
|                public/js/pages/admin-vacancies.js
| TABEL DB     : Tidak langsung ke DB (via /api/admin/vacancies.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace moderasi lowongan (toolbar filter & tabel 7 kolom)
|   4. Render footer konsol admin & muat script admin-vacancies.js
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

// Variabel layout: judul tab, role, prefix path relatif, penanda sidebar aktif,
// kelas/atribut body, dan nama file script halaman.
$page_title = 'Manajemen Lowongan · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'vacancies';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="vacancies"';
$page_script = 'admin-vacancies.js';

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
         [TAHAP 3] Render Workspace Moderasi Lowongan (Toolbar & Tabel)
         Input   : Elemen #vacancy-search, #vacancy-status-filter, #vacancies-table-body
         Proses  : Merender admin_header.php, heading halaman, toolbar pencarian/filter status, dan kerangka tabel 7 kolom
         Output  : Kerangka halaman moderasi lowongan siap diisi admin-vacancies.js
         ------------------------------------------------------------------------ -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <!-- ==== Judul Halaman ==== -->
      <main class="admin-page-content">
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Lowongan</p>
          <h1 class="admin-page-title">Manajemen Lowongan</h1>
          <p class="admin-page-desc">Pantau dan moderasi semua lowongan kerja yang diposting perusahaan mitra di platform SkillBridge.</p>
        </div>
      </div>

      <!-- ==== Toolbar: Pencarian & Filter Status ==== -->
      <!-- Input #vacancy-search dan select #vacancy-status-filter dibaca oleh admin-vacancies.js -->
      <div class="admin-toolbar">
        <div class="admin-search" style="flex:1;min-width:200px">
          <input type="search" id="vacancy-search" placeholder="Cari judul atau perusahaan..." />
        </div>
        <select id="vacancy-status-filter" class="admin-select">
          <option value="all">Semua status</option>
          <option value="active">Aktif</option>
          <option value="inactive">Non-aktif</option>
          <option value="closed">Ditutup</option>
        </select>
      </div>

      <!-- ==== Tabel Lowongan ==== -->
      <!-- Baris tabel diisi oleh admin-vacancies.js ke dalam tbody#vacancies-table-body -->
      <div class="admin-card">
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Posisi & Kategori</th>
                <th>Perusahaan</th>
                <th>Kuota</th>
                <th>Status</th>
                <th>Diposting oleh</th>
                <th>Dibuat</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <tbody id="vacancies-table-body"></tbody>
          </table>
        </div>
      </div>
    </main>

<?php
// ------------------------------------------------------------------------
// [TAHAP 4] Render Footer Konsol Admin & Script Halaman
// Input   : $page_script = 'admin-vacancies.js'
// Proses  : Meng-include partial admin_footer.php untuk menutup workspace dan memuat JS
// Output  : Penutup dokumen HTML admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>