<?php
// @frontend-doc
// @cari: role=hr | modul=Layout · Footer HR | file=hr_footer.php | topik=footer konsol hr, rec-workspace, penutup body, loader script, page_script, ui.js, api.js, asset
// =============================================================================
// hr_footer.php — Penutup layout konsol HR (footer + loader script)
// =============================================================================
// Deskripsi : Menutup wrapper .rec-workspace, menampilkan footer konsol HR, dan
//             memuat script inti UI (ui.js, api.js) plus script halaman spesifik.
//             Dipakai di semua halaman konsol HR.
// Role      : hr
// Dipanggil  : di-include oleh halaman konsol HR (mis. public/hr/**)
// Bergantung : includes/config/app.php (asset()), public/js/ui.js, public/js/api.js
// Catatan   : $page_script di-set halaman sebelum include; nilainya nama file
//             relatif terhadap public/js/pages/. Menutup </body> dan </html>.
// =============================================================================
require_once __DIR__ . '/../config/app.php';

// ==== Variabel Halaman ====
// Nama file JS halaman spesifik (opsional, di-set oleh masing-masing halaman HR)
$page_script = $page_script ?? '';
?>
      <!-- ==== Footer ==== -->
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
