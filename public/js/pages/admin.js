/*
|==========================================================================
| FITUR        : Controller Frontend Dashboard KPI Admin
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/pages/admin.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/admin/index.php (melalui admin_footer.php)
| MEMANGGIL    : GET /api/admin/stats.php, public/js/ui.js (UI.el, UI.clear, UI.toast)
| TABEL DB     : Tidak langsung ke DB (via API /api/admin/stats.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Fetch metrik real-time dari /api/admin/stats.php & render 7 kartu KPI
|   2. Render panel aktivitas sistem (baris placeholder statis)
|   3. Render panel aktivitas administrasi (baris placeholder statis)
|==========================================================================
*/

// IIFE async: seluruh render dashboard dijalankan sekali saat skrip dimuat.
(async () => {
  const { el } = UI;

  // ------------------------------------------------------------------------
  // [TAHAP 1] Fetch Statistik Real-Time & Render 7 Kartu KPI
  // Input   : GET /api/admin/stats.php dengan header X-CSRF-Token
  // Proses  : Mengambil agregasi KPI PostgreSQL, menghitung total pengguna (mahasiswa + HR), lalu merender 7 kartu ke #admin-stats-grid
  // Output  : Kartu KPI tampil di DOM atau notifikasi UI.toast error
  // ------------------------------------------------------------------------
  try {
    const response = await fetch(`${window.APP_BASE_URL}/api/admin/stats.php`, {
      headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
    });

    if (!response.ok) throw new Error('Failed to load stats');

    const stats = await response.json();
    const grid = document.getElementById("admin-stats-grid");

    if (grid) {
      UI.clear(grid);

      // Hitung total pengguna gabungan (mahasiswa + HR aktif)
      const totalStudents = Number(stats.total_students ?? 0);
      const totalHR = Number(stats.total_hr ?? 0);
      const totalUsers = totalStudents + totalHR;

      // Daftar 7 kartu statistik yang dirender ke grid dashboard
      const cards = [
        {
          label: "Total Pengguna",
          value: totalUsers,
          context: `${totalStudents} mahasiswa · ${totalHR} HR`
        },
        {
          label: "Administrator",
          value: Number(stats.total_admins ?? 0),
          context: "Platform owner & admin"
        },
        {
          label: "Keterampilan",
          value: Number(stats.total_skills ?? 0),
          context: "Master skill database"
        },
        {
          label: "Target Karier",
          value: Number(stats.total_careers ?? 0),
          context: "Kategori karier master"
        },
        {
          label: "Relasi Mapping",
          value: Number(stats.total_mappings ?? 0),
          context: "Karier–skill requirements"
        },
        {
          label: "Evidence",
          value: Number(stats.total_evidence ?? 0),
          context: "Bukti kompetensi mahasiswa"
        },
        {
          label: "Lowongan Aktif",
          value: Number(stats.active_vacancies ?? 0),
          context: "Job vacancies dari perusahaan"
        },
      ];

      // Render tiap kartu statistik ke grid (label, nilai terformat, konteks).
      for (const c of cards) {
        grid.append(
          el("div", { class: "admin-stat-card" }, [
            el("div", { class: "admin-stat-card-main" }, [
              el("span", { class: "admin-stat-label", text: c.label }),
              el("span", { class: "admin-stat-value", text: c.value.toLocaleString("id-ID") }),
            ]),
            el("p", { class: "admin-stat-context", text: c.context }),
          ])
        );
      }
    }
  } catch (err) {
    console.error('Error loading admin stats:', err);
    UI.toast('Gagal memuat statistik', 'error');
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] Render Panel Aktivitas Sistem (Placeholder Statis)
  // Input   : Array statis systemRows & elemen #system-activity-body
  // Proses  : Mengosongkan kontainer dan merender baris aktivitas sistem placeholder
  // Output  : Daftar baris aktivitas sistem di DOM
  // ------------------------------------------------------------------------
  // Baris placeholder; nanti diganti data log aktivitas dari API.
  const systemRows = [
    { time: "Baru saja", text: "Sistem siap digunakan", cat: "Sistem" },
    { time: "—", text: "Log aktivitas akan muncul di sini", cat: "Info" },
  ];

  // Wadah panel aktivitas sistem; render hanya jika elemen ada di halaman.
  const sysBody = document.getElementById("system-activity-body");
  if (sysBody) {
    UI.clear(sysBody);
    // Render satu baris aktivitas: waktu, teks, dan badge kategori.
    for (const r of systemRows) {
      sysBody.append(
        el("div", { class: "admin-row" }, [
          el("span", { class: "admin-row-time", text: r.time }),
          el("span", { class: "admin-row-text col-activity", text: r.text }),
          el("span", { class: "admin-row-cat" }, [
            el("span", { class: "admin-badge-pill", text: r.cat }),
          ]),
        ])
      );
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Render Panel Aktivitas Administrasi (Placeholder Statis)
  // Input   : Array statis adminRows & elemen #admin-activity-body
  // Proses  : Mengosongkan kontainer dan merender baris audit trail admin placeholder
  // Output  : Daftar baris aktivitas administrasi di DOM
  // ------------------------------------------------------------------------
  // Baris placeholder; nanti diganti data audit trail admin dari API.
  const adminRows = [
    {
      actor: "Administrator",
      detail: "Dashboard Admin terhubung ke PostgreSQL",
      time: "Baru saja",
    },
  ];

  // Wadah panel aktivitas admin; render hanya jika elemen ada di halaman.
  const admBody = document.getElementById("admin-activity-body");
  if (admBody) {
    UI.clear(admBody);
    // Render satu baris aktivitas admin: aktor, detail, waktu.
    for (const r of adminRows) {
      admBody.append(
        el("div", { class: "admin-admin-row" }, [
          el("div", { class: "admin-admin-main" }, [
            el("p", { class: "admin-admin-actor", text: r.actor }),
            el("p", { class: "admin-admin-detail", text: r.detail }),
          ]),
          el("span", { class: "admin-admin-time", text: r.time }),
        ])
      );
    }
  }
})();
