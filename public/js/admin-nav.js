// @frontend-doc
// @cari: role=admin | modul=Inti · Nav Admin | file=admin-nav.js | topik=accordion sidebar, elemen details, grup aktif, data-nav, kelas active, domcontentloaded, fallback active, buka grup
// =============================================================================
// admin-nav.js — Accordion sidebar admin pakai <details> native; auto-buka grup halaman aktif.
// =============================================================================
// Deskripsi : Mengaktifkan perilaku accordion sidebar admin memakai elemen <details>
//             native. Saat DOM siap, grup nav yang memuat halaman aktif otomatis
//             dibuka; tanpa data-nav pada <body> fallback ke kelas .active.
// Role      : admin
// Dipanggil  : include layout sidebar admin, via <script src="/js/admin-nav.js">
// Bergantung : CSS admin (kelas .admin-nav-group, .admin-nav-item, .admin-sidebar) | -
// Catatan   : Butuh data-nav pada <body> dan pada tiap <a> untuk deteksi halaman aktif.
// =============================================================================

// ==== Handler: Buka Grup Nav yang Aktif (setelah DOMContentLoaded) ====
// Tujuan : buka <details> .admin-nav-group yang berisi tautan halaman aktif.
// Param  : - (event DOMContentLoaded). Return : -
document.addEventListener("DOMContentLoaded", () => {
  const page = document.body.dataset.nav; // "dashboard" | "users" | ... | undefined

  // ==== Iterasi tiap Grup Nav ====
  // Tujuan : set group.open = true bila salah satu item di dalamnya aktif.
  // Param  : group = elemen <details> .admin-nav-group. Return : -
  document.querySelectorAll(".admin-nav-group").forEach(group => {
    const links = group.querySelectorAll(".admin-nav-item");
    // Tujuan : cek tiap tautan; buka grup bila cocok halaman aktif.
    // Param  : a = elemen <a> .admin-nav-item. Return : -
    links.forEach(a => {
      // Mode tanpa data-nav: pakai kelas .active sebagai penanda halaman aktif.
      if (!page && a.classList.contains("active")) group.open = true;
      // Mode data-nav: cocokkan data-nav tautan dengan data-nav <body>.
      if (page && a.dataset.nav === page) group.open = true;
    });
  });
 
  // ==== Chip-bar Mobile ====
  // Mobile chip-bar: pastikan semua <a> terlihat (tekan sekali).
  const mobileNav = document.querySelector(".admin-sidebar");
  // Tidak perlu interaksi tambahan; <details> native sudah dapat dipindah di scroll.
});
