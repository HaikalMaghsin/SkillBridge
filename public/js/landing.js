// @frontend-doc
// @cari: role=public | modul=Landing Page | file=landing.js | topik=form pencarian hero, pengalihan ke skills, smooth scroll anchor, prefers-reduced-motion, normalisasi app_base_url, kunci query, masukan pencarian
// =============================================================================
// landing.js — interaksi minimal halaman landing publik (index.php)
// =============================================================================
// Deskripsi : Menangani form pencarian hero (redirect ke halaman skills dengan
//             query) dan smooth scroll anchor internal. Tidak ada state global
//             selain baseUrl; seluruh handler dipasang sekali saat load.
// Role      : public
// Dipanggil  : public/index.php (via <script src=".../js/landing.js">)
// Bergantung : window.APP_BASE_URL (di-set includes/layouts/head.php) | -
// Catatan   : Search mengarah ke mahasiswa/skills.php#q=<query>; smooth scroll
//             dimatikan bila prefers-reduced-motion: reduce.
// =============================================================================

(function () {
  "use strict";

  // ==== Base URL ====
  // Sumber : normalisasi window.APP_BASE_URL -> tanpa trailing slash, "/" jadi "".
  const baseUrl = (typeof window !== "undefined" && window.APP_BASE_URL !== undefined)
    ? (window.APP_BASE_URL === "/" ? "" : window.APP_BASE_URL.replace(/\/+$/, ""))
    : "";

  // ==== Form Pencarian Hero ====
  // Search form: arahkan ke mahasiswa/skills.php dengan query.
  const searchForm = document.getElementById("hero-search");
  if (searchForm) {
    // Handler submit: cegah reload, ambil kata kunci, redirect dengan fragment #q=.
    searchForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const input = searchForm.querySelector('input[type="search"], input[name="q"]');
      const q = input ? input.value.trim() : "";
      window.location.href = `${baseUrl}/mahasiswa/skills.php` + (q ? "#q=" + encodeURIComponent(q) : "");
    });
  }

  // ==== Smooth Scroll Anchor Internal ====
  // Smooth scroll untuk anchor internal (hormati prefers-reduced-motion)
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
