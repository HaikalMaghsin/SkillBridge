<?php
/*
|==========================================================================
| FITUR        : Halaman Manajemen Master Keterampilan (Admin)
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/skills.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/skills.php (sidebar admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php,
|                public/js/pages/admin-skills.js
| TABEL DB     : Tidak langsung ke DB (via /api/skills.php & /api/admin/master.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace manajemen keterampilan (toolbar filter & tabel master)
|   4. Render footer konsol admin & muat script admin-skills.js
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Autentikasi Admin & Konfigurasi Metadata Halaman
// Input   : Sesi user aktif
// Proses  : Memvalidasi role 'admin' via check_auth('admin') dan menyiapkan metadata layout & $page_script
// Output  : Variabel layout siap dipakai partial head/sidebar/footer
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

// Wajib sesi aktif sebagai admin; redirect bila tidak berhak.
check_auth('admin');

// Variabel layout yang dibaca includes/layouts/* (judul, role, prefix path, script halaman).
$page_title = 'Manajemen Keterampilan · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'skills';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="skills"';
$page_script = 'admin-skills.js';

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
         [TAHAP 3] Render Workspace Manajemen Keterampilan (Toolbar & Tabel)
         Input   : Elemen interaktif #admin-search, #admin-cat-filter, #btn-add-skill, #skills-table-body
         Proses  : Merender admin_header.php, heading halaman, toolbar pencarian/filter/tambah, dan tabel katalog skill
         Output  : Kerangka halaman manajemen keterampilan siap diisi admin-skills.js
         ------------------------------------------------------------------------ -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">
      <!-- ==== Heading Halaman ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Data master</p>
          <h1 class="admin-page-title">Manajemen Keterampilan</h1>
          <p class="admin-page-desc">Katalog keterampilan master yang dipakai seluruh platform SkillBridge.</p>
        </div>
      </div>

      <!-- ==== Toolbar: Cari, Filter Kategori, Tambah ==== -->
      <div class="admin-toolbar">
        <!-- Input pencarian keterampilan (dibaca #admin-search di admin-skills.js) -->
        <div class="admin-search"><input type="text" id="admin-search" placeholder="Cari keterampilan..." /></div>
        <!-- Filter kategori; opsi diisi dinamis oleh JS -->
        <select id="admin-cat-filter" class="admin-select">
          <option value="all">Semua kategori</option>
        </select>
        <!-- Tombol buka form tambah keterampilan -->
        <button type="button" class="btn btn-accent btn-44" id="btn-add-skill">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round">
            <path d="M3.333 8h9.334M8 3.333v9.334" />
          </svg>
          Tambah Keterampilan
        </button>
      </div>

      <!-- ==== Tabel Keterampilan ==== -->
      <div class="admin-card">
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Keterampilan</th>
                <th>Kategori</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <!-- Body tabel diisi baris keterampilan oleh admin-skills.js -->
            <tbody id="skills-table-body"></tbody>
          </table>
        </div>
      </div>
    </main>

<?php
// ------------------------------------------------------------------------
// [TAHAP 4] Render Footer Konsol Admin & Script Halaman
// Input   : $page_script = 'admin-skills.js'
// Proses  : Meng-include partial admin_footer.php untuk menutup workspace dan memuat JS
// Output  : Penutup dokumen HTML admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>