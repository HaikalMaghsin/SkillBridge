<?php
/*
|==========================================================================
| FITUR        : Layout Footer & Script Loader Konsol Admin
| ROLE         : Admin
| LAYER        : Layout
| FILE         : includes/layouts/admin_footer.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman panel admin (public/admin/*.php)
| MEMANGGIL    : includes/config/app.php (asset), public/js/ui.js,
|                public/js/admin-nav.js, public/js/api.js,
|                public/js/pages/{$page_script}
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap konfigurasi dan siapkan variabel $page_script opsional
|   2. Render footer hak cipta, penutup .admin-workspace, dan script loader inti + halaman
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Konfigurasi & Variabel Script Halaman
// Input   : Variabel opsional $page_script dari halaman pemanggil
// Proses  : Memuat config/app.php dan menetapkan fallback string kosong untuk $page_script
// Output  : Variabel $page_script siap dipakai oleh tag <script> kondisional
// ------------------------------------------------------------------------
require_once __DIR__ . '/../config/app.php';

// Nama file JS halaman spesifik (opsional, di-set oleh masing-masing halaman admin)
$page_script = $page_script ?? '';
?>
      <!-- ------------------------------------------------------------------------
           [TAHAP 2] Render Footer, Penutup Workspace, & Script Loader
           Input   : $page_script
           Proses  : Menutup wrapper .admin-workspace, merender footer, lalu memuat ui.js, admin-nav.js, api.js, dan script halaman
           Output  : Markup penutup HTML dokumen admin
           ------------------------------------------------------------------------ -->
      <footer style="padding: 24px 32px 32px; color: var(--text-muted); font-size: 13px; text-align: center;">
        <p>© 2026 SkillBridge · Master Data &amp; Platform Admin Console</p>
      </footer>
    </div><!-- /.admin-workspace -->

    <!-- ==== Script Loader ==== -->
    <!-- Script inti UI, navigasi sidebar, helper API, dan script spesifik halaman -->
    <script src="<?= asset('js/ui.js') ?>"></script>
    <script src="<?= asset('js/admin-nav.js') ?>"></script>
    <script src="<?= asset('js/api.js') ?>"></script>
    <!-- Script spesifik halaman admin, dimuat hanya bila $page_script di-set -->
    <?php if ($page_script): ?>
      <script src="<?= asset('js/pages/' . $page_script) ?>"></script>
    <?php endif; ?>
  </body>
</html>
