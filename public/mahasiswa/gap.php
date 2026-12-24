<?php
/*
|==========================================================================
| FITUR        : Halaman Analisis Skill Gap Mahasiswa
| ROLE         : Mahasiswa
| LAYER        : Page Shell
| FILE         : public/mahasiswa/gap.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /mahasiswa/gap.php (?vacancy_id= opsional)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/mahasiswa_header.php, mahasiswa_footer.php,
|                public/js/ui.js, public/js/api.js, public/js/pages/gap.js
| TABEL DB     : Tidak langsung ke DB (data diisi asinkron via gap.js)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth, guard role mahasiswa (check_auth), & metadata layout
|   2. Render layout head & navbar mahasiswa
|   3. Render shell konten 2 kolom (target/stat/have di kiri, explore/next-step di kanan)
|   4. Render footer mahasiswa & pemuatan bundle skrip (ui, api, gap.js)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Role Mahasiswa, & Metadata Halaman
// Input   : Sesi aktif melalui check_auth('mahasiswa')
// Proses  : Memproteksi rute khusus mahasiswa dan menetapkan variabel layout
// Output  : Variabel $page_title, $role, $path_prefix, $nav_active, $body_attrs
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

check_auth('mahasiswa');

$page_title = 'Skill Gap · SkillBridge';
$role = 'mahasiswa';
$path_prefix = '../';
$nav_active = 'gap';
$body_attrs = 'data-nav="gap"';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Navbar Mahasiswa
// Input   : Variabel metadata dari Tahap 1
// Proses  : Meng-include head.php dan mahasiswa_header.php
// Output  : Struktur HTML awal + top navigation bar mahasiswa
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/mahasiswa_header.php';
?>


    <!-- [TAHAP 3] Render Shell Konten Skill Gap (Grid 2 Kolom & Slot Render JS) -->
    <main class="container">
      <!-- ==== Judul Halaman ==== -->
      <div class="page-head">
        <div class="page-head-left">
          <p class="eyebrow">Target comparison</p>
          <h1>Skill Gap</h1>
          <p style="opacity: 0.85">You already have a strong foundation. Here is the simple next step to help your portfolio feel complete.</p>
        </div>
      </div>

      <!-- Two columns: left (target + have) + right (explore) -->
      <!-- ==== Grid Dua Kolom: Kiri (Target + Dimiliki) + Kanan (Eksplorasi) ==== -->
      <div class="gap-layout-grid" style="display: grid; grid-template-columns: 1fr 400px; gap: 24px; align-items: start">
        <!-- Left column -->
        <!-- ==== Kolom Kiri ==== -->
        <div style="display: grid; gap: 24px">
          <!-- Target Career Tile -->
          <!-- ==== Kartu Target Karier (info target + 3 stat tile) ==== -->
          <div class="card-lg" style="display: grid; gap: 20px">
            <div style="display: grid; gap: 8px">
              <p class="eyebrow">Target career</p>
              <div id="target-info"></div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px" id="stat-tiles"></div>
          </div>

          <!-- Skills You Already Have -->
          <!-- ==== Kartu Skills You Already Have ==== -->
          <article class="card-lg" style="display: grid; gap: 18px">
            <div class="section-heading">
              <svg width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="10" stroke-linecap="round"/>
                <path d="M6 11l3 3 7-7" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <h3>Skills You Already Have</h3>
            </div>
            <p style="font-size: 14px; color: var(--text-muted); opacity: 0.85">These are the skills already recorded in My Skills and matched to this target.</p>
            <div id="have-list"></div>
          </article>
        </div>

        <!-- Right column: What to Explore Next -->
        <!-- ==== Kolom Kanan: What to Explore Next ==== -->
        <article class="card-lg" style="display: grid; gap: 18px; align-content: start">
          <div class="section-heading">
            <svg width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="11" cy="11" r="10" stroke-linecap="round" stroke-dasharray="3 3"/>
            </svg>
            <h3>What to Explore Next</h3>
          </div>
          <p style="font-size: 14px; color: var(--text-muted); opacity: 0.85">Focus on one skill at a time. Once you add Express.js and attach evidence, your portfolio will feel much stronger.</p>
          <div id="explore-list"></div>
          <div class="inset-box" id="next-step-box"></div>
        </article>
      </div>
    </main>


    <!-- [TAHAP 4] Render Footer Mahasiswa & Pemuatan Bundle Skrip Halaman -->
<?php require_once __DIR__ . '/../../includes/layouts/mahasiswa_footer.php'; ?>

    <!-- ==== Script: UI helper, API client, logika halaman gap ==== -->
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/pages/gap.js')) ?>"></script>
  </body>
</html>