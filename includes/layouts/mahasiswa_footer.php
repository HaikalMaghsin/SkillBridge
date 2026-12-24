<?php
/*
|==========================================================================
| FITUR        : Footer Layout Area Mahasiswa
| ROLE         : Mahasiswa
| LAYER        : Layout
| FILE         : includes/layouts/mahasiswa_footer.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman mahasiswa (public/mahasiswa/*.php)
| MEMANGGIL    : includes/config/app.php
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap app.php & render elemen <footer> penutup area mahasiswa
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Konfigurasi & Render Footer Halaman Mahasiswa
// Input   : Tidak ada
// Proses  : Memuat app.php lalu mencetak markup <footer class="app-footer">
// Output  : Elemen footer copyright SkillBridge tercetak di bagian bawah halaman
// ------------------------------------------------------------------------
require_once __DIR__ . '/../config/app.php';
?>


<footer class="app-footer" style="max-width: 1040px; margin: 48px auto 24px; padding: 24px 16px; text-align: center; color: var(--text-muted); font-size: 13px; border-top: 1px solid var(--border-light, #eaecf0);">
  <p>© 2026 SkillBridge · Student Competency &amp; Career Mapping Platform</p>
</footer>
