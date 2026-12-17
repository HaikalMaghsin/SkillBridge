<?php
/*
|==========================================================================
| FITUR        : Halaman Manajemen Target Karier & Skill Mapping (Admin)
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/careers.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/careers.php (sidebar admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php,
|                public/js/pages/admin-careers.js
| TABEL DB     : Tidak langsung ke DB (via /api/target.php, /api/skills.php, /api/admin/master.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace manajemen target karier (heading, toolbar pencarian, tabel)
|   4. Render footer konsol admin & muat script admin-careers.js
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

// Variabel yang dibaca oleh layout (head/sidebar/header/footer) dan script
$page_title = 'Manajemen Target Karier · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'careers';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="careers"';
$page_script = 'admin-careers.js';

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
         [TAHAP 3] Render Workspace Manajemen Target Karier (Heading, Search, Tabel)
         Input   : Elemen interaktif #btn-add-career, #admin-search, #careers-table-body
         Proses  : Merender admin_header.php, tombol tambah karier, toolbar pencarian, dan tabel karier
         Output  : Kerangka halaman manajemen target karier siap diisi admin-careers.js
         ------------------------------------------------------------------------ -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">
      <!-- ==== Judul Halaman & Tombol Tambah ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Data master</p>
          <h1 class="admin-page-title">Manajemen Target Karier</h1>
          <p class="admin-page-desc">Kelola daftar target karier dan keterampilan yang dipersyaratkan.</p>
        </div>
        <!-- Tombol pemicu form/modal tambah karier (ditangani admin-careers.js) -->
        <button class="btn btn-accent" type="button" id="btn-add-career">+ Tambah Karier</button>
      </div>

      <!-- ==== Kartu Tabel Karier ==== -->
      <div class="admin-card">
        <!-- ==== Toolbar Pencarian ==== -->
        <div class="admin-toolbar">
          <!-- Input live-search: filter karier/keterampilan, id dibaca admin-careers.js -->
          <div class="admin-search" style="flex:1;min-width:200px">
            <input type="search" id="admin-search" placeholder="Cari karier atau keterampilan..."
              style="width:100%;height:40px;padding:0 12px;border:1px solid var(--border);border-radius:10px;background:var(--admin-surface);font-size:14px" />
          </div>
        </div>
        <!-- ==== Tabel Data Karier ==== -->
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Karier</th>
                <th>Keterampilan Diperlukan</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <!-- Baris data di-render oleh admin-careers.js -->
            <tbody id="careers-table-body"></tbody>
          </table>
        </div>
      </div>
    </main>

<?php
// ------------------------------------------------------------------------
// [TAHAP 4] Render Footer Konsol Admin & Script Halaman
// Input   : $page_script = 'admin-careers.js'
// Proses  : Meng-include partial admin_footer.php untuk menutup workspace dan memuat JS
// Output  : Penutup dokumen HTML admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>