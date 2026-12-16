<?php
// @frontend-doc
// @cari: role=admin | modul=Layout · Footer Admin | file=admin_footer.php | topik=admin-workspace, ui.js, admin-nav.js, api.js, page_script, asset, hak cipta
// =============================================================================
// admin_footer.php — Footer & script loader konsol admin
// =============================================================================
// Deskripsi : Penutup layout halaman admin. Menutup wrapper workspace, menampilkan
//             footer hak cipta, lalu memuat script inti UI/nav/API dan script
//             spesifik halaman. Dipakai di akhir setiap halaman konsol admin.
// Role      : admin
// Dipanggil  : di-include layout admin_footer.php pada akhir halaman admin
// Bergantung : includes/config/app.php (helper asset()), public/js/ui.js,
//              public/js/admin-nav.js, public/js/api.js
// Catatan   : $page_script opsional; bila di-set memuat public/js/pages/<nama>.
// =============================================================================
require_once __DIR__ . '/../config/app.php';

// ==== Variabel Halaman ====
// Nama file JS halaman spesifik (opsional, di-set oleh masing-masing halaman admin)
$page_script = $page_script ?? '';
?>
      <!-- ==== Footer ==== -->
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
