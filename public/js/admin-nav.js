/*
|==========================================================================
| FITUR        : Navigasi Accordion Sidebar Admin
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/admin-nav.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : includes/layouts/admin_footer.php (seluruh halaman admin)
| MEMANGGIL    : DOM native (.admin-nav-group, .admin-nav-item, .admin-sidebar)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Auto-buka grup accordion <details> yang memuat halaman aktif saat DOMContentLoaded
|   2. Referensi elemen sidebar untuk mode chip-bar mobile
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Auto-Buka Grup Accordion Sidebar yang Aktif
// Input   : Event DOMContentLoaded, document.body.dataset.nav, kelas .active pada tautan
// Proses  : Mengiterasi tiap <details class="admin-nav-group"> dan membuka grup yang memuat item aktif
// Output  : Properti group.open = true pada grup navigasi halaman aktif
// ------------------------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
  const page = document.body.dataset.nav; // "dashboard" | "users" | ... | undefined

  // Iterasi tiap grup nav: set group.open = true bila salah satu item di dalamnya aktif.
  document.querySelectorAll(".admin-nav-group").forEach(group => {
    const links = group.querySelectorAll(".admin-nav-item");
    // Cek tiap tautan; buka grup bila cocok halaman aktif.
    links.forEach(a => {
      // Mode tanpa data-nav: pakai kelas .active sebagai penanda halaman aktif.
      if (!page && a.classList.contains("active")) group.open = true;
      // Mode data-nav: cocokkan data-nav tautan dengan data-nav <body>.
      if (page && a.dataset.nav === page) group.open = true;
    });
  });
 
  // ------------------------------------------------------------------------
  // [TAHAP 2] Referensi Sidebar untuk Mode Chip-Bar Mobile
  // Input   : Elemen .admin-sidebar
  // Proses  : Mengambil referensi DOM sidebar (interaksi scroll native pada <details>)
  // Output  : Variabel mobileNav (tanpa listener tambahan)
  // ------------------------------------------------------------------------
  // Mobile chip-bar: pastikan semua <a> terlihat (tekan sekali).
  const mobileNav = document.querySelector(".admin-sidebar");
  // Tidak perlu interaksi tambahan; <details> native sudah dapat dipindah di scroll.
});
