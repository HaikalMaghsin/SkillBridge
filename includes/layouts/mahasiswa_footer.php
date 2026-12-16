<?php
// @frontend-doc
// @cari: role=mahasiswa | modul=Layout · Footer Mahasiswa | file=mahasiswa_footer.php | topik=app-footer, copyright, platform, penutup halaman, token warna, inline style, text muted, border light
// =============================================================================
// mahasiswa_footer.php — Penutup halaman (footer) area mahasiswa
// =============================================================================
// Deskripsi : Mengeluarkan markup <footer> berisi copyright dan nama platform.
//             Dipakai sebagai penutup layout semua halaman role mahasiswa.
// Role      : mahasiswa
// Dipanggil  : include layout mahasiswa (halaman mahasiswa_*), biasanya di akhir body
// Bergantung : includes/config/app.php (konstanta app/base URL)
// Catatan   : Hanya markup + satu require; tanpa query DB maupun endpoint API.
//             Styling utama inline, mengambil token warna CSS global (--text-muted,
//             --border-light). Dipakai tepat setelah mahasiswa_header.php.
// =============================================================================
require_once __DIR__ . '/../config/app.php';
?>


<!-- ==== Footer Halaman Mahasiswa ==== -->
<footer class="app-footer" style="max-width: 1040px; margin: 48px auto 24px; padding: 24px 16px; text-align: center; color: var(--text-muted); font-size: 13px; border-top: 1px solid var(--border-light, #eaecf0);">
  <p>© 2026 SkillBridge · Student Competency &amp; Career Mapping Platform</p>
</footer>
