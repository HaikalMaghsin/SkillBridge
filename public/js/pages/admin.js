// @frontend-doc
// @cari: role=admin | modul=Dashboard | file=admin.js | topik=statistik, csrf-token, admin-stats-grid, system-activity-body, admin-activity-body, aktivitas sistem, fetch, app_base_url
// =============================================================================
// admin.js — render dashboard Admin Console (statistik + panel aktivitas)
// =============================================================================
// Deskripsi : Skrip halaman dashboard admin. Mengambil statistik real-time dari
//             API, merender kartu statistik, lalu mengisi panel aktivitas sistem
//             dan aktivitas admin (data masih statis untuk fase mendatang).
// Role      : admin
// Dipanggil  : halaman dashboard admin (include layout admin)
// Bergantung : public/js/ui.js (UI.el, UI.clear, UI.toast), window.APP_BASE_URL,
//              meta[name="csrf-token"]
// Catatan   : endpoint GET /api/admin/stats.php; header X-CSRF-Token wajib.
// =============================================================================

// IIFE async: seluruh render dashboard dijalankan sekali saat skrip dimuat.
(async () => {
  const { el } = UI;

  // ==== Statistik Real-time ====
  // ---- Render kartu statistik real-time dari PostgreSQL ----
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

  // ==== Aktivitas Sistem ====
  // ---- Recent Activity (untuk fase mendatang - saat ini static) ----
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

  // ==== Aktivitas Admin ====
  // ---- Admin activity (untuk fase mendatang - saat ini static) ----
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
