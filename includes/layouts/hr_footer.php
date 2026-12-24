<?php
/*
|==========================================================================
| FITUR        : Penutup Layout Konsol HR (Footer & Loader Skrip Halaman)
| ROLE         : HR
| LAYER        : Layout
| FILE         : includes/layouts/hr_footer.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman konsol HR (public/hr/*.php)
| MEMANGGIL    : includes/config/app.php (asset), public/js/ui.js,
|                public/js/api.js, public/js/pages/{$page_script}
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap app.php & resolusi variabel $page_script
|   2. Render <footer>, tutup .rec-workspace, muat bundle JS, & tutup HTML
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap & Resolusi Nama Skrip Halaman HR
// Input   : Variabel opsional $page_script
// Proses  : Memuat app.php dan memberi default string kosong bila tidak diset
// Output  : Variabel $page_script siap dipakai tag <script>
// ------------------------------------------------------------------------
require_once __DIR__ . '/../config/app.php';

$page_script = $page_script ?? '';
?>
      <!-- [TAHAP 2] Render Footer Konsol HR, Tutup Workspace, & Muat Bundle Skrip -->
      <footer style="padding: 24px 32px 32px; color: var(--text-muted); font-size: 13px; text-align: center;">
        <p>© 2026 SkillBridge · Recruiter &amp; Industry Partnership Console</p>
      </footer>
    </div><!-- /.rec-workspace -->

    <!-- ==== Script Loading ==== -->
    <!-- Script inti UI, helper API, dan script spesifik halaman HR -->
    <script src="<?= asset('js/ui.js') ?>"></script>
    <script src="<?= asset('js/api.js') ?>"></script>
    <?php if ($page_script): ?>
      <script src="<?= asset('js/pages/' . $page_script) ?>"></script>
    <?php endif; ?>
  </body>
</html>
