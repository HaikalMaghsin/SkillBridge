/*
|==========================================================================
| FITUR        : Interaksi Halaman Landing Publik (Pencarian & Smooth Scroll)
| ROLE         : Shared: Mahasiswa/HR/Admin (Publik)
| LAYER        : Frontend JS
| FILE         : public/js/landing.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/index.php
| MEMANGGIL    : window.APP_BASE_URL (diset oleh includes/layouts/head.php)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Normalisasi baseUrl dari window.APP_BASE_URL
|   2. Handler submit form pencarian hero menuju mahasiswa/skills.php#q=...
|   3. Handler smooth scroll anchor internal (menghormati prefers-reduced-motion)
|==========================================================================
*/

(function () {
  "use strict";

  // ------------------------------------------------------------------------
  // [TAHAP 1] Normalisasi Base URL Aplikasi
  // Input   : window.APP_BASE_URL
  // Proses  : Menghapus trailing slash agar penggabungan path redirect bersih
  // Output  : Konstanta string baseUrl
  // ------------------------------------------------------------------------
  const baseUrl = (typeof window !== "undefined" && window.APP_BASE_URL !== undefined)
    ? (window.APP_BASE_URL === "/" ? "" : window.APP_BASE_URL.replace(/\/+$/, ""))
    : "";

  // ------------------------------------------------------------------------
  // [TAHAP 2] Handler Submit Form Pencarian Hero (#hero-search)
  // Input   : Event submit pada form#hero-search & nilai input pencarian
  // Proses  : Mencegah reload default, mengambil kata kunci, lalu mengarahkan
  //           browser ke mahasiswa/skills.php dengan fragment #q=<encoded>
  // Output  : Navigasi halaman (window.location.href)
  // ------------------------------------------------------------------------
  const searchForm = document.getElementById("hero-search");
  if (searchForm) {
    searchForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const input = searchForm.querySelector('input[type="search"], input[name="q"]');
      const q = input ? input.value.trim() : "";
      window.location.href = `${baseUrl}/mahasiswa/skills.php` + (q ? "#q=" + encodeURIComponent(q) : "");
    });
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Handler Smooth Scroll Anchor Internal
  // Input   : Klik pada tautan a[href^="#"] dan media query reduced-motion
  // Proses  : Melewati jika prefers-reduced-motion aktif; selain itu menggulir
  //           halus ke elemen target berdasarkan selektor hash
  // Output  : Perubahan posisi scroll viewport secara halus
  // ------------------------------------------------------------------------
  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (!reduce) {
    // Pasang handler klik pada semua tautan anchor (#...) di halaman.
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
      // Handler klik: scroll ke elemen target bila ada, selain itu biarkan default.
      a.addEventListener("click", function (e) {
        const id = a.getAttribute("href");
        if (!id || id.length < 2) return;
        const target = document.querySelector(id);
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({ behavior: "smooth", block: "start" });
      });
    });
  }
})();
