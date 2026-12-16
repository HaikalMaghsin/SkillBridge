<?php
// @frontend-doc
// @cari: role=hr | modul=Log Aktivitas | file=activity.php | topik=log aktivitas, recruiter, rec-act-body, filter jenis, peninjauan kandidat, interview, target role, baca saja, check_auth
// =============================================================================
// public/hr/activity.php — Halaman log aktivitas tim recruiter
// =============================================================================
// Deskripsi : Menampilkan riwayat tindakan recruiter (peninjauan kandidat, interview,
//             perubahan target role) dalam mode baca saja untuk HR. Daftar aktivitas
//             dirender oleh public/js/pages/recruiter-activity.js dari endpoint API.
// Role      : hr
// Dipanggil  : akses langsung sebagai entry page area HR
// Bergantung : includes/auth/auth.php, includes/layouts/{head,hr_sidebar,hr_header,hr_footer}.php,
//              CSS kelas rec-* (public/css/), public/js/pages/recruiter-activity.js
// Catatan   : Kontainer #rec-act-body sengaja kosong dan diisi JS; filter jenis
//             aktivitas memakai nilai candidate_status_update, candidate_interview,
//             vacancy_created. Endpoint data ada di public/api/**.
// =============================================================================

// ==== Bootstrap & Otorisasi ====
require_once __DIR__ . '/../../includes/auth/auth.php';

// Proteksi halaman: wajib login sebagai role 'hr'
check_auth('hr');

// ==== Konfigurasi Layout ====
// Konfigurasi layout & script log aktivitas (recruiter-activity.js)
$page_title = 'Log Aktivitas Recruiter · SkillBridge';
$role = 'hr';
$path_prefix = '../';
$rec_page = 'activity';
$body_class = 'rec-body';
$body_attrs = 'data-rec-page="activity"';
$page_script = 'recruiter-activity.js';

// ==== Layout Partial: Head & Sidebar ====
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/hr_sidebar.php';
?>

    <!-- ===== MAIN ===== -->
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

<!-- ==== Layout Partial: Footer ==== -->
<?php require_once __DIR__ . '/../../includes/layouts/hr_footer.php'; ?>