<?php
/*
|==========================================================================
| FITUR        : Halaman Log Aktivitas Tim Recruiter (HR)
| ROLE         : HR
| LAYER        : Page Shell
| FILE         : public/hr/activity.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /hr/activity.php & menu Aktivitas sidebar HR
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/{head,hr_sidebar,
|                hr_header,hr_footer}.php, public/js/pages/recruiter-activity.js
| TABEL DB     : Tidak langsung ke DB (data diisi asinkron via recruiter-activity.js)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth, guard role HR (check_auth), & metadata layout
|   2. Render head, sidebar, & header konsol HR
|   3. Render toolbar pencarian/filter jenis aksi & kontainer feed aktivitas
|   4. Render footer konsol HR & pemuatan skrip recruiter-activity.js
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Role HR, & Metadata Halaman
// Input   : Sesi aktif melalui check_auth('hr')
// Proses  : Memproteksi halaman khusus HR dan menetapkan variabel layout &
//           $page_script = 'recruiter-activity.js'
// Output  : Variabel konfigurasi siap dipakai layout HR
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

check_auth('hr');

$page_title = 'Log Aktivitas Recruiter · SkillBridge';
$role = 'hr';
$path_prefix = '../';
$rec_page = 'activity';
$body_class = 'rec-body';
$body_attrs = 'data-rec-page="activity"';
$page_script = 'recruiter-activity.js';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Sidebar Konsol HR
// Input   : Variabel metadata dari Tahap 1
// Proses  : Meng-include head.php dan hr_sidebar.php
// Output  : Struktur HTML awal + navigasi samping HR
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/hr_sidebar.php';
?>

    <!-- [TAHAP 3] Area Kerja Utama: Header, Toolbar Filter, & Kontainer Feed Aktivitas -->
    <div class="rec-workspace">
      <!-- ==== Header Workspace (topbar HR) ==== -->
      <?php require_once __DIR__ . '/../../includes/layouts/hr_header.php'; ?>

      <main class="rec-page-content">
        <div>
          <!-- ==== Konteks Halaman: Breadcrumb & Tanggal Hari Ini ==== -->
          <div class="rec-page-context">
            <p class="rec-breadcrumb">A &ndash; RECRUITER / LOG AKTIVITAS</p>
            <div class="rec-date">
              <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="14" height="12.5" rx="1.5"/><path d="M3 8.5h14M7 3v3M13 3v3"/></svg>
              <span id="rec-today">18 Oktober 2026</span>
            </div>
          </div>
          <!-- ==== Judul & Deskripsi Halaman ==== -->
          <h1 class="rec-page-title">Log Aktivitas Recruiter</h1>
          <p class="rec-page-desc">Riwayat tindakan tim recruiter: peninjauan kandidat dan perubahan target role. Akses HR bersifat baca saja.</p>
        </div>

        <!-- ==== Kartu Daftar Aktivitas ==== -->
        <section class="rec-card">
          <div class="rec-card-head">
            <h2 class="rec-card-title">Aktivitas Terbaru</h2>
            <span class="rec-card-sub" id="rec-act-count">—</span>
          </div>
          <!-- ==== Toolbar: Pencarian & Filter Jenis Aktivitas ==== -->
          <div class="rec-toolbar">
            <label class="rec-search">
              <svg width="17" height="17" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="6"/><path d="M14 14l3.5 3.5"/></svg>
              <input type="search" id="rec-act-search" placeholder="Cari aktivitas atau nama recruiter…" aria-label="Cari aktivitas" />
            </label>
            <select class="rec-select" id="rec-act-type" aria-label="Filter jenis aktivitas">
              <option value="">Semua Jenis</option>
              <option value="candidate_status_update">Kandidat</option>
              <option value="candidate_interview">Interview</option>
              <option value="vacancy_created">Target Role</option>
            </select>
          </div>
          <!-- ==== Kontainer Daftar Aktivitas (dirender JS) ==== -->
          <div class="rec-activity-body" id="rec-act-body">
            <!-- diisi js/pages/recruiter-activity.js -->
          </div>
        </section>
      </main>

<!-- [TAHAP 4] Render Footer Konsol HR & Pemuatan Skrip recruiter-activity.js -->
<?php require_once __DIR__ . '/../../includes/layouts/hr_footer.php'; ?>