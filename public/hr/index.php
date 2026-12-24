<?php
/*
|==========================================================================
| FITUR        : Dashboard Utama Panel Perusahaan & Recruiter (HR)
| ROLE         : HR
| LAYER        : Page Shell
| FILE         : public/hr/index.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /hr/index.php & redirect login role HR
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                hr_sidebar.php, hr_header.php, hr_footer.php,
|                public/js/pages/recruiter.js
| TABEL DB     : Tidak langsung ke DB (profil perusahaan via current_user_company();
|                metrik/tim/role/aktivitas dimuat JS via recruiter.js)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth, guard role HR (check_auth), & metadata layout konsol HR
|   2. Render head, sidebar, & header konsol HR
|   3. Resolusi profil perusahaan aktif & render shell dashboard (strip, stats,
|      tim, target role, aktivitas terbaru)
|   4. Render footer konsol HR & pemuatan skrip recruiter.js
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Role HR, & Metadata Halaman
// Input   : Sesi aktif melalui check_auth('hr') & current_user()
// Proses  : Memproteksi halaman khusus HR dan menetapkan variabel layout &
//           $page_script = 'recruiter.js'
// Output  : Variabel konfigurasi siap dipakai layout HR
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

check_auth('hr');

$user = current_user() ?? [];
$page_title = 'Panel Perusahaan & Recruiter · SkillBridge';
$role = 'hr';
$path_prefix = '../';
$rec_page = 'profile';
$body_class = 'rec-body';
$body_attrs = 'data-rec-page="profile"';
$page_script = 'recruiter.js';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Sidebar Konsol HR
// Input   : Variabel metadata dari Tahap 1
// Proses  : Meng-include head.php dan hr_sidebar.php
// Output  : Struktur HTML awal + navigasi samping HR
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/hr_sidebar.php';
?>

    <!-- [TAHAP 3] Area Kerja Utama: Header, Strip Perusahaan, Stats, Tim, Role, & Aktivitas -->
    <div class="rec-workspace">
      <?php // Header atas panel (profil user, notifikasi, aksi cepat) ?>
      <?php require_once __DIR__ . '/../../includes/layouts/hr_header.php'; ?>

      <main class="rec-page-content">

        <!-- ==== Judul Halaman & Konteks ==== -->
        <div>
          <div class="rec-page-context">
            <p class="rec-breadcrumb">A &ndash; PERUSAHAAN / PROFIL &amp; TIM</p>
            <?php // Tanggal hari ini; teks diisi ulang oleh JS klien ?>
            <div class="rec-date">
              <svg width="15" height="15" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="14" height="12.5" rx="1.5"/><path d="M3 8.5h14M7 3v3M13 3v3"/></svg>
              <span id="rec-today">18 Oktober 2026</span>
            </div>
          </div>
          <h1 class="rec-page-title">Panel Perusahaan &amp; Recruiter</h1>
          <p class="rec-page-desc">
            Lihat profil perusahaan, anggota tim recruiter, target role, dan peninjauan kandidat SkillBridge
            dari satu ruang kerja. Akses HR bersifat baca saja.
          </p>
        </div>

        <?php
        // ==== Resolusi Data Perusahaan Aktif ====
        // Ambil perusahaan terhubung; fallback ke data user lalu placeholder
        $currComp = function_exists('current_user_company') ? current_user_company() : null;
        // Nama perusahaan: dari relasi, lalu kolom user, lalu label default
        $compName = $currComp['name'] ?? ($user['company_name'] ?? 'Profil Perusahaan Aktif');
        // Subjudul: "nama · industri" atau mitra resmi / status memuat
        $compSub = $currComp ? ($currComp['name'] . ' · ' . ($currComp['industry'] ?: 'Mitra Resmi SkillBridge')) : ($user['company_name'] ? ($user['company_name'] . ' · Mitra Resmi SkillBridge') : 'Memuat data perusahaan...');
        // URL logo ter-normalisasi; kosong bila tidak ada
        $compLogo = !empty($currComp['logo_url']) ? r2_display_url($currComp['logo_url']) : '';
        ?>
        <!-- ==== Profil Perusahaan Aktif (strip) ==== -->
        <!-- ===== PROFIL PERUSAHAAN ===== -->
        <section class="rec-company-strip" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
          <div style="display: flex; align-items: center; gap: 16px;">
            <div class="rec-company-emblem" style="overflow: hidden; width: 56px; height: 56px; display: flex; align-items: center; justify-content: center; background: #f8fafc; border: 1px solid var(--border-light, #cbd5e1); border-radius: 12px;">
              <?php // Emblem logo: tampilkan gambar bila ada, jika tidak ikon gedung default ?>
              <?php if ($compLogo): ?>
                <img id="company-strip-logo" src="<?= e($compLogo) ?>" alt="<?= e($compName) ?>" style="width: 100%; height: 100%; object-fit: contain; padding: 4px;" />
              <?php else: ?>
                <svg id="company-strip-default-icon" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5.5A1.5 1.5 0 015.5 4h7A1.5 1.5 0 0114 5.5V21"/><path d="M14 10h4.5A1.5 1.5 0 0120 11.5V21"/><path d="M2.5 21h19"/><path d="M7 8h4M7 12h4M7 16h4M16.5 14h1M16.5 17.5h1"/></svg>
                <img id="company-strip-logo" src="" alt="<?= e($compName) ?>" style="width: 100%; height: 100%; object-fit: contain; padding: 4px; display: none;" />
              <?php endif; ?>
            </div>
            <div class="rec-company-summary">
              <div class="rec-company-title-row" style="display: flex; align-items: center; gap: 10px;">
                <?php // Nama + badge status verifikasi; id jadi target update JS ?>
                <span class="rec-company-title" id="company-title"><?= e($compName) ?></span>
                <span class="rec-badge-verified" id="company-badge"><?= $currComp ? 'Terverifikasi' : 'Belum terhubung' ?></span>
              </div>
              <p class="rec-company-sub" id="company-sub"><?= e($compSub) ?></p>
            </div>
          </div>

          <div>
            <?php // Tautan ke halaman edit profil perusahaan ?>
            <a href="settings.php" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; font-size: 13px; text-decoration: none;">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
              Edit Profil Perusahaan
            </a>
          </div>
        </section>

        <!-- ==== Metrik Ringkas (stats) ==== -->
        <!-- Metrics -->
        <section class="rec-stats-grid" id="rec-stats-grid" aria-label="Metrik perusahaan">
          <!-- diisi js/pages/recruiter.js -->
        </section>

        <!-- ==== Tim Recruiter & Target Role ==== -->
        <div class="rec-dual-grid">

          <!-- --- Kartu: Anggota Tim Recruiter --- -->
          <section class="rec-card">
            <div class="rec-card-head">
              <div>
                <h2 class="rec-card-title">Anggota Tim Recruiter</h2>
                <p class="rec-card-sub" id="team-summary">—</p>
              </div>
              <a href="team.php" class="rec-pager-link">Lihat Tim &rarr;</a>
            </div>
            <div class="rec-table">
              <div class="rec-table-head">
                <span class="rec-col-name">Nama &amp; Email</span>
                <span class="rec-col-role">Peran</span>
                <span class="rec-col-status">Status Akses</span>
                <span class="rec-col-actions">Aksi</span>
              </div>
              <div class="rec-table-body" id="rec-team-body">
                <!-- diisi js/pages/recruiter.js -->
              </div>
            </div>
          </section>

          <!-- --- Kartu: Target Role & Skill Mapping --- -->
          <section class="rec-card">
            <div class="rec-card-head">
              <div>
                <h2 class="rec-card-title">Target Role &amp; Skill Mapping Perusahaan</h2>
                <p class="rec-card-sub" id="roles-summary">—</p>
              </div>
              <a href="roles.php" class="rec-pager-link">Lihat Role &rarr;</a>
            </div>
            <div class="rec-role-head">
              <span class="rec-col-name">Target Role</span>
              <span class="rec-col-skill">Kebutuhan Skill</span>
              <span class="rec-col-match">Kandidat</span>
            </div>
            <div class="rec-role-body" id="rec-roles-body">
              <!-- diisi js/pages/recruiter.js -->
            </div>
            <p class="rec-card-footer" id="roles-footer">—</p>
          </section>

        </div>

        <!-- ==== Aktivitas Recruiter Terbaru ==== -->
        <!-- Aktivitas recruiter -->
        <section class="rec-card">
          <div class="rec-card-head">
            <h2 class="rec-card-title">Aktivitas Recruiter Terbaru</h2>
            <a href="activity.php" class="rec-pager-link">Lihat semua &rarr;</a>
          </div>
          <div class="rec-activity-body" id="rec-activity-body">
            <!-- diisi js/pages/recruiter.js -->
          </div>
        </section>

        <!-- ==== Info Ruang Kerja ==== -->
        <!-- Ruang Kerja Info -->
        <section class="rec-info-strip rec-info-strip--indigo" style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px 18px; display: flex; align-items: center; gap: 14px;">
          <?php // Ikon info statis (dekoratif) ?>
          <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="#2563eb" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="7.5"/><path d="M10 6.5v4.5M10 13.5h.01"/></svg>
          <div class="rec-info-strip-text">
            <span class="rec-info-strip-title" style="font-weight: 700; color: #1e40af; display: block; font-size: 13px;">Pusat Manajemen Rekrutmen Mitra</span>
            <span class="rec-info-strip-sub" style="color: #3b82f6; font-size: 13px;">Kelola profil resmi perusahaan, unggah logo, undang anggota tim rekruter, dan buka target lowongan langsung dari panel kerja ini.</span>
          </div>
        </section>

      </main>

<?php // [TAHAP 4] Render Footer Konsol HR & Pemuatan Skrip recruiter.js ?>
<?php require_once __DIR__ . '/../../includes/layouts/hr_footer.php'; ?>