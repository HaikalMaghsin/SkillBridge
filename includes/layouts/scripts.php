<?php
/*
|==========================================================================
| FITUR        : Loader Skrip Global & Skrip Halaman Spesifik + Penutup HTML
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Layout
| FILE         : includes/layouts/scripts.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman role (public/mahasiswa/*.php, hr, admin)
| MEMANGGIL    : includes/config/app.php, public/js/ui.js, public/js/api.js,
|                public/js/admin-nav.js (khusus admin), public/js/pages/*.js
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap app.php & resolusi variabel $role dan $page_js
|   2. Render tag <script> global + skrip spesifik halaman & penutup </body></html>
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap & Resolusi Variabel Role / Skrip Halaman
// Input   : Variabel opsional $role, $page_js, $page_script
// Proses  : Memuat app.php lalu menetapkan fallback $role='public' dan
//           memetakan $page_js dari $page_script jika diperlukan
// Output  : Variabel $role dan $page_js siap dirender
// ------------------------------------------------------------------------
require_once __DIR__ . '/../config/app.php';

$role = $role ?? 'public';
$page_js = $page_js ?? ($page_script ?? '');

// ------------------------------------------------------------------------
// [TAHAP 2] Render Tag <script> & Penutup Dokumen HTML
// Input   : $role, $page_js, helper asset()
// Proses  : Memuat ui.js, admin-nav.js (bila admin), api.js, dan
//           js/pages/{$page_js} (jika diset), lalu menutup </body> dan </html>
// Output  : Tag pemuatan JS dan akhir dokumen HTML
// ------------------------------------------------------------------------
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
