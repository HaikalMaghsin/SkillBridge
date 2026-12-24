<?php
/*
|==========================================================================
| FITUR        : Halaman My Skills Mahasiswa (Profil Keterampilan & Triangulasi)
| ROLE         : Mahasiswa
| LAYER        : Page Shell
| FILE         : public/mahasiswa/skills.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /mahasiswa/skills.php & menu My Skills
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/mahasiswa_header.php, mahasiswa_footer.php,
|                public/js/ui.js, public/js/api.js, public/js/pages/skills.js
| TABEL DB     : Tidak langsung ke DB (data diisi asinkron via skills.js)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth, guard role mahasiswa (check_auth), & metadata layout
|   2. Render layout head & navbar mahasiswa
|   3. Render shell konten 2 kolom (Target, Skills Summary, Evidence, Skill Gap)
|   4. Render footer mahasiswa & pemuatan bundle skrip (ui, api, skills.js)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Role Mahasiswa, & Metadata Halaman
// Input   : Sesi aktif melalui check_auth('mahasiswa')
// Proses  : Memproteksi halaman khusus mahasiswa dan menyiapkan variabel layout
// Output  : Variabel $page_title, $role, $path_prefix, $nav_active, $body_attrs
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

check_auth('mahasiswa');

$page_title = 'My Skills · SkillBridge';
$role = 'mahasiswa';
$path_prefix = '../';
$nav_active = 'skills';
$body_attrs = 'data-nav="skills"';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Navbar Mahasiswa
// Input   : Variabel metadata dari Tahap 1
// Proses  : Meng-include head.php dan mahasiswa_header.php
// Output  : Struktur HTML awal + top navigation bar mahasiswa
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/mahasiswa_header.php';
?>


    <!-- [TAHAP 3] Render Shell Konten My Skills (Header + Grid 2 Kolom Kartu) -->
    <main class="container">
      <div class="page-head">
        <div class="page-head-left" style="max-width: 760px">
          <p class="eyebrow">Your profile</p>
          <h1>My Skills</h1>
          <p style="margin-top: 8px; font-size: 15px; line-height: 1.45; color: var(--text-muted)">
            A simple, reassuring view of your target career, strongest skills, and the evidence you already have.
          </p>
        </div>
        <button class="btn btn-accent btn-44" type="button" id="btn-add-skill">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
            <path d="M3.333 8h9.334M8 3.333v9.334"/>
          </svg>
          Add skill
        </button>
      </div>

      <!-- ==== Grid Utama: 2 Kolom (kiri konten utama, kanan ringkasan) ==== -->
      <div class="skills-layout-grid" style="display: grid; grid-template-columns: 1fr 360px; gap: 24px">
        <!-- ==== Kolom Kiri: konten utama ==== -->
        <div style="display: grid; gap: 20px; align-content: start">
          <!-- ==== Kartu: Target Career ==== -->
          <article class="card-lg" style="display: grid; gap: 18px">
            <div style="display: flex; justify-content: space-between; align-items: flex-start">
              <h3>Target career</h3>
              <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--primary); display: grid; place-items: center">
                <svg width="17" height="17" viewBox="0 0 17 17" fill="none" stroke="white" stroke-width="1">
                  <path d="M8.5 8.5h.007M11.334 4.25V2.833a1.417 1.417 0 0 0-1.417-1.417H7.083a1.417 1.417 0 0 0-1.417 1.417V4.25M15.584 9.208a11.333 11.333 0 0 1-14.168 0M2.833 4.25h11.334c.782 0 1.416.634 1.416 1.416v7.084c0 .782-.634 1.416-1.416 1.416H2.833a1.417 1.417 0 0 1-1.417-1.416V5.666c0-.782.634-1.416 1.417-1.416z"/>
                </svg>
              </div>
            </div>
            <div id="card-target"></div>
          </article>

          <!-- ==== Kartu: Skills Summary ==== -->
          <article class="card-lg" style="display: grid; gap: 18px">
            <div style="display: flex; justify-content: space-between; align-items: flex-start">
              <div>
                <h3>Skills summary</h3>
                <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px">
                  Focus on the skills you can explain clearly and connect to real work examples.
                </p>
              </div>
              <span class="badge" id="badge-strong" style="font-size: 12px; padding: 5px 10px">0 strong</span>
            </div>
            <div>
              <h2 style="font-size: 24px; margin-bottom: 12px">Your strongest skills</h2>
              <div id="skills-list"></div>
            </div>
          </article>
        </div>

        <!-- ==== Kolom Kanan: ringkasan bukti & gap ==== -->
        <div style="display: grid; gap: 20px; align-content: start">
          <!-- ==== Kartu: Evidence Summary ==== -->
          <article class="card-lg" style="display: grid; gap: 18px">
            <div style="display: flex; justify-content: space-between; align-items: flex-start">
              <h3>Evidence summary</h3>
              <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--tint-pink); display: grid; place-items: center">
                <svg width="17" height="17" viewBox="0 0 17 17" fill="none" stroke="currentColor" stroke-width="1">
                  <path d="M6.375 9.208l1.417 1.417 2.833-2.834M14.167 14.166a1.417 1.417 0 0 0 1.417-1.416V5.666a1.417 1.417 0 0 0-1.417-1.416H8.571a1.416 1.416 0 0 0-1.68-.375L6.8 2.762a1.417 1.417 0 0 0-1.183-.637H2.833a1.417 1.417 0 0 0-1.417 1.417v9.208c0 .782.635 1.416 1.417 1.416h11.334z"/>
                </svg>
              </div>
            </div>
            <div id="card-evidence"></div>
          </article>

          <!-- ==== Kartu: Simple Skill Gap ==== -->
          <article class="card-lg" style="display: grid; gap: 18px">
            <div style="display: flex; justify-content: space-between; align-items: flex-start">
              <h3>Simple skill gap</h3>
              <div style="width: 36px; height: 36px; border-radius: 10px; background: var(--tint-pink); display: grid; place-items: center">
                <svg width="17" height="17" viewBox="0 0 17 17" fill="none" stroke="currentColor" stroke-width="1">
                  <circle cx="8.5" cy="8.5" r="7.084"/>
                  <path d="M8.5 4.25v4.25l2.833 1.417"/>
                </svg>
              </div>
            </div>
            <div id="card-gap"></div>
          </article>
        </div>
      </div>
    </main>

    

    <!-- [TAHAP 4] Render Footer Mahasiswa & Pemuatan Bundle Skrip Halaman -->
<?php require_once __DIR__ . '/../../includes/layouts/mahasiswa_footer.php'; ?>

    <!-- UI helper -->
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <!-- API client: endpoint skills mahasiswa -->
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <!-- Logika halaman: render kartu target/skills/evidence/gap -->
    <script src="<?= e(asset('js/pages/skills.js')) ?>"></script>
  </body>
</html>