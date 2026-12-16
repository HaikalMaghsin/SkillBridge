<?php
// @frontend-doc
// @cari: role=semua | modul=Layout · Script Loader | file=scripts.php | topik=js global, page_js, asset, ui.js, api.js, admin-nav.js, script halaman, penutup body, variabel role
// =============================================================================
// scripts.php — Loader script global + script spesifik per halaman
// =============================================================================
// Deskripsi : Memuat JS global (ui.js, api.js), admin-nav.js khusus admin, dan
//             script halaman spesifik via variabel $page_js. Ditutup dengan tag
//             penutup body/html.
// Role      : semua
// Dipanggil  : Di-include layout halaman (include layout/footer), umumnya setelah markup konten
// Bergantung : includes/config/app.php (helper asset()), public/js/ui.js, public/js/api.js,
//              public/js/admin-nav.js, public/js/pages/*.js
// Catatan   : $role dan $page_js diambil dari variabel yang di-set halaman pemanggil
//             (fallback: $role='public', $page_js=$page_script).
// =============================================================================

require_once __DIR__ . '/../config/app.php';

// ==== Resolusi Variabel ====
// $role menentukan script yang dimuat; default 'public' bila tidak di-set halaman.
$role = $role ?? 'public';
// $page_js = nama file script halaman di public/js/pages/; fallback ke $page_script.
$page_js = $page_js ?? ($page_script ?? '');

// ==== Pemuatan Script ====
?>
    <script src="<?= asset('js/ui.js') ?>"></script>
    <?php if ($role === 'admin'): ?>
      <script src="<?= asset('js/admin-nav.js') ?>"></script>
    <?php endif; ?>
    <script src="<?= asset('js/api.js') ?>"></script>
    <?php if (!empty($page_js)): ?>
      <script src="<?= asset('js/pages/' . $page_js) ?>"></script>
    <?php endif; ?>
  </body>
</html>
