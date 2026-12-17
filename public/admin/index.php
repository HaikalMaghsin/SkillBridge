<?php
/*
|==========================================================================
| FITUR        : Dashboard Utama Konsol Admin
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/index.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/index.php (setelah login admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php, public/js/pages/admin.js
| TABEL DB     : Tidak langsung ke DB (statistik via /api/admin/stats.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace dashboard (header, strip status, grid KPI, 2 panel aktivitas)
|   4. Render footer konsol admin & muat script admin.js
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Autentikasi Admin & Konfigurasi Metadata Halaman
// Input   : Sesi user aktif
// Proses  : Memvalidasi role 'admin' via check_auth('admin') dan menyiapkan metadata layout & $page_script
// Output  : Variabel $user, $page_title, $admin_page, $page_script siap dipakai layout
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

// Pastikan hanya user login ber-role 'admin' yang bisa mengakses halaman ini
check_auth('admin');

// Siapkan metadata halaman dan script JS khusus dashboard
$user = current_user();
$page_title = 'Admin Dashboard · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'dashboard';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="dashboard"';
$page_script = 'admin.js';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Sidebar Navigasi Admin
// Input   : Metadata halaman ($page_title, $role, $admin_page, $body_class)
// Proses  : Meng-include partial head.php dan admin_sidebar.php
// Output  : Output awal dokumen HTML dan sidebar admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ------------------------------------------------------------------------
         [TAHAP 3] Render Workspace Dashboard Admin (Header, Grid KPI, 2 Panel Aktivitas)
         Input   : $user['name'] untuk sapaan; kontainer dinamis #admin-stats-grid, #system-activity-body, #admin-activity-body
         Proses  : Merender admin_header.php, strip status sistem, kontainer kartu statistik, dan 2 panel tabel aktivitas
         Output  : Markup konten utama dashboard admin
         ------------------------------------------------------------------------ -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">

        <!-- ==== Judul halaman ==== -->
        <!-- Page heading -->
        <div class="admin-page-heading">
          <div>
            <p class="admin-eyebrow">Ringkasan platform</p>
            <h1 class="admin-page-title">Selamat datang kembali, <?= e($user['name']) ?>.</h1>
            <p class="admin-page-desc">Pantau data master, aktivitas pengguna, dan konfigurasi SkillBridge dari satu tempat.</p>
          </div>
        </div>

        <!-- ==== Strip sambutan & status sistem ==== -->
        <!-- Welcome strip -->
        <div class="admin-welcome-strip">
          <div class="admin-welcome-icon">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2L3 5.5v5c0 4 3 7.5 7 8.5 4-1 7-4.5 7-8.5v-5L10 2z"/><path d="M7 10l2.5 2.5L14 8"/></svg>
          </div>
          <div class="admin-welcome-text">
            <strong>Sistem berjalan normal</strong>
            <span>Tidak ada peringatan keamanan atau error kritis hari ini.</span>
          </div>
          <span class="admin-badge-pill">Aktif</span>
        </div>

        <!-- ==== Statistik platform (5 kartu, diisi admin.js) ==== -->
        <!-- Platform statistics — 5 cards -->
        <div class="admin-stats-grid" id="admin-stats-grid">
          <!-- filled by admin.js -->
        </div>

        <!-- ==== Ringkasan aktivitas (2 panel) ==== -->
        <!-- Activity overview — 2 panels -->
        <div class="admin-activity-grid">

          <!-- ==== Panel: aktivitas sistem ==== -->
          <!-- System activity -->
          <div class="admin-card">
            <div class="admin-card-head">
              <div>
                <p class="admin-card-title">Aktivitas sistem</p>
                <p class="admin-card-sub">Pencatatan data terbaru · 18 Oktober 2026</p>
              </div>
              <span class="admin-badge-pill">Hari ini</span>
            </div>
            <div class="admin-table table-responsive">
              <div class="admin-table-head">
                <span class="col-time">Waktu</span>
                <span class="col-activity">Aktivitas</span>
                <span class="col-cat">Kategori</span>
              </div>
              <div class="admin-table-body" id="system-activity-body">
                <!-- filled by admin.js -->
              </div>
            </div>
          </div>

          <!-- ==== Panel: aktivitas administrasi ==== -->
          <!-- Administrative activity -->
          <div class="admin-card">
            <div class="admin-card-head">
              <div>
                <p class="admin-card-title">Aktivitas administrasi</p>
                <p class="admin-card-sub">Perubahan akses dan akun terakhir</p>
              </div>
            </div>
            <div class="admin-table table-responsive">
              <div class="admin-table-head admin-table-head--admin">
                <span class="col-admin">Administrator / aktivitas</span>
                <span class="col-time-sm">Waktu</span>
              </div>
              <div class="admin-table-body" id="admin-activity-body">
                <!-- filled by admin.js -->
              </div>
            </div>
          </div>

        </div>
      </main>

<?php
// ------------------------------------------------------------------------
// [TAHAP 4] Render Footer Konsol Admin & Script Halaman
// Input   : $page_script = 'admin.js'
// Proses  : Meng-include partial admin_footer.php untuk menutup workspace dan memuat JS
// Output  : Penutup dokumen HTML admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>