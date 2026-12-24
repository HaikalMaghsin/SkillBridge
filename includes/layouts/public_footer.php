<?php
// @frontend-doc
// @cari: role=public | modul=Layout · Footer Publik | file=public_footer.php | topik=lp-footer, lp-footer-nav, lp-footer-brand, navbar-brand, lp-footer-groups, lp-footer-legal, base_url, tautan navigasi, copyright, learning resources
// =============================================================================
// public_footer.php — footer publik untuk landing page & halaman publik
// =============================================================================
// Deskripsi : Menutup halaman publik dengan footer berisi brand SkillBridge,
//             tautan navigasi platform, learning resources, dan baris legal.
//             Dipakai di landing page (index.php) serta halaman publik lain
//             yang memakai layout publik.
// Role      : public
// Dipanggil  : include layout publik (mis. index.php) setelah konten utama
// Bergantung : includes/config/app.php (fungsi e() & base_url()) | -
// Catatan   : Hanya markup statis; tiap URL dibangun via base_url() lalu
//             di-escape dengan e(). Tidak ada JS/PHP tambahan.
// =============================================================================
require_once __DIR__ . '/../config/app.php';
?>
<!-- ==== Footer Publik ==== -->
<footer class="lp-footer">
  <!-- ==== Baris Navigasi Footer ==== -->
  <div class="lp-footer-nav">
    <!-- ==== Brand & Deskripsi ==== -->
    <div class="lp-footer-brand">
      <div class="navbar-brand">
        <span class="navbar-logo" aria-hidden="true">S</span>
        <span class="navbar-brand-text">
          <span class="navbar-brand-name">SkillBridge</span>
          <span class="navbar-brand-subtitle">STUDENT PORTFOLIO</span>
        </span>
      </div>
      <p>
        Discover your strengths, build your skills, and connect your learning to a future that feels like
        you.
      </p>
    </div>

    <!-- ==== Grup Tautan Footer ==== -->
    <nav class="lp-footer-groups" aria-label="Footer">
      <!-- ==== Grup: Platform ==== -->
      <div class="lp-footer-group">
        <h3>Platform</h3>
        <a href="<?= e(base_url('index.php#main')) ?>">Home</a>
        <a href="<?= e(base_url('mahasiswa/skills.php')) ?>">Explore Skills</a>
        <a href="<?= e(base_url('index.php#learning-paths')) ?>">Learning Paths</a>
        <a href="<?= e(base_url('mahasiswa/career.php')) ?>">Career Opportunities</a>
      </div>

      <!-- ==== Grup: Learning resources ==== -->
      <div class="lp-footer-group">
        <h3>Learning resources</h3>
        <a href="<?= e(base_url('index.php#insights')) ?>">Resources</a>
        <a href="<?= e(base_url('mahasiswa/skills.php')) ?>">Skill development</a>
        <a href="<?= e(base_url('mahasiswa/evidence.php')) ?>">Portfolio guidance</a>
        <a href="<?= e(base_url('mahasiswa/career.php')) ?>">Career direction</a>
      </div>

      <!-- ==== Grup: SkillBridge ==== -->
      <div class="lp-footer-group">
        <h3>SkillBridge</h3>
        <a href="<?= e(base_url('index.php#how-title')) ?>">About</a>
        <a href="<?= e(base_url('index.php#main')) ?>">Contact</a>
      </div>
    </nav>
  </div>

  <!-- ==== Baris Legal (copyright & tagline) ==== -->
  <div class="lp-footer-legal">
    <span>© 2026 SkillBridge. All rights reserved.</span>
    <span>Keep growing. Keep moving forward.</span>
  </div>
</footer>
