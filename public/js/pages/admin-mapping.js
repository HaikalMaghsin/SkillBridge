/*
|==========================================================================
| FITUR        : Controller Frontend Legacy Pemetaan Karier-Skill (Admin)
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/pages/admin-mapping.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Tidak dimuat aktif saat ini (legacy; mapping kini menyatu di
|                public/admin/careers.php & admin-careers.js)
| MEMANGGIL    : public/js/api.js (getCareerSkillMapping,
|                deleteCareerSkillMapping, createCareerSkillMapping,
|                getMasterCareers, getMasterSkills), public/js/ui.js
| TABEL DB     : Tidak langsung ke DB (via /api/admin/master.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. State modul, pemuatan relasi karier-skill, & pengisian filter karier
|   2. Filter pencarian/karier & render tabel relasi
|   3. Aksi hapus relasi karier-skill dengan konfirmasi
|   4. Inisialisasi DOM, delegasi hapus, filter, & modal tambah relasi
|==========================================================================
*/

// IIFE async: seluruh state dan handler dibungkus agar tidak bocor ke global.
(async () => {
  const { el, clear } = UI;

  // ------------------------------------------------------------------------
  // [TAHAP 1] State Modul, Pemuatan Relasi Karier-Skill, & Filter Karier
  // Input   : API.getCareerSkillMapping()
  // Proses  : Mengambil daftar relasi ke allRows, mengisi dropdown #mapping-career-filter, lalu memicu applyFilter()
  // Output  : State allRows terisi dan opsi filter karier diperbarui
  // ------------------------------------------------------------------------
  // State: cache seluruh baris relasi dari API, sumber data untuk filter & render.
  let allRows = [];

  // Muat seluruh relasi karier <-> skill dari API, lalu bangun filter dan render.
  async function load() {
    try {
      allRows = await API.getCareerSkillMapping();
    } catch {
      allRows = [];
    }
    fillCareerFilter();
    applyFilter();
  }

  // Isi dropdown filter karier dengan daftar nama karier unik dari data.
  // Param: -. Balik: void. No-op bila elemen #mapping-career-filter tidak ada.
  function fillCareerFilter() {
    const sel = document.getElementById("mapping-career-filter");
    if (!sel) return;
    clear(sel);
    sel.append(el("option", { value: "all", text: "Semua karier" }));
    const careers = [...new Set(allRows.map((r) => r.career_name))].sort();
    for (const c of careers) sel.append(el("option", { value: c, text: c }));
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] Filter Pencarian/Karier & Render Tabel Relasi
  // Input   : Nilai #admin-search, #mapping-career-filter, dan array allRows
  // Proses  : Menyaring relasi berdasarkan kata kunci dan karier lalu merender baris ke #mapping-table-body
  // Output  : Baris relasi karier-skill tampil di DOM
  // ------------------------------------------------------------------------
  function applyFilter() {
    const q = (document.getElementById("admin-search")?.value || "").toLowerCase();
    const career = document.getElementById("mapping-career-filter")?.value || "all";
    const list = allRows.filter((r) => {
      const matchQ =
        !q ||
        r.career_name.toLowerCase().includes(q) ||
        r.skill_name.toLowerCase().includes(q);
      const matchC = career === "all" || r.career_name === career;
      return matchQ && matchC;
    });
    render(list);
  }

  // Render daftar relasi ke tabel #mapping-table-body: kolom karier, keterampilan,
  // kategori, dan tombol hapus (data-action="delete" membawa data-career-id/skill-id).
  // Param: list = array baris relasi terfilter. Balik: void.
  function render(list) {
    const body = document.getElementById("mapping-table-body");
    if (!body) return;
    clear(body);

    // Keadaan kosong: satu baris placeholder span 4 kolom.
    if (list.length === 0) {
      body.append(el("tr", {}, [el("td", { colspan: "4", class: "admin-empty", text: "Belum ada relasi." })]));
      return;
    }

    for (const r of list) {
      body.append(
        el("tr", {}, [
          el("td", {}, [el("span", { class: "admin-badge-pill", style: "font-size:12px;height:28px;padding:0 12px", text: r.career_name })]),
          el("td", {}, [el("span", { class: "admin-user-name", text: r.skill_name })]),
          el("td", {}, [el("span", { class: "admin-user-email", text: r.skill_category || "—" })]),
          el("td", { class: "admin-text-end" }, [
            el("div", { class: "table-actions admin-actions" }, [
              el("button", {
                class: "admin-icon-btn admin-icon-btn-danger",
                type: "button",
                "data-action": "delete",
                "data-career-id": String(r.career_id),
                "data-skill-id": String(r.skill_id),
                "aria-label": `Hapus relasi ${r.career_name} - ${r.skill_name}`,
                title: "Hapus relasi",
                innerHTML: '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 3.5h10M5 3.5V2a1 1 0 011-1h2a1 1 0 011 1v1.5M3 3.5l.5 8.5h7l.5-8.5"/></svg>',
              }),
            ]),
          ]),
        ])
      );
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Aksi Hapus Relasi Karier-Skill
  // Input   : careerId, skillId, careerName, skillName
  // Proses  : Meminta konfirmasi admin lalu memanggil API.deleteCareerSkillMapping()
  // Output  : Relasi terhapus di backend dan daftar dimuat ulang
  // ------------------------------------------------------------------------
  async function handleDelete(careerId, skillId, careerName, skillName) {
    // Konfirmasi eksplisit sebelum operasi destruktif.
    if (!confirm(`Hapus relasi "${careerName} → ${skillName}"?`)) return;
    try {
      // Panggil API hapus, beri toast, lalu muat ulang daftar.
      await API.deleteCareerSkillMapping(careerId, skillId);
      UI.toast(`Relasi "${careerName} → ${skillName}" dihapus`);
      await load();
    } catch (err) {
      UI.toast("Gagal menghapus relasi: " + err.message);
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 4] Inisialisasi DOM, Delegasi Hapus, Filter, & Modal Tambah Relasi
  // Input   : Event DOMContentLoaded, klik tabel, input filter, dan klik #btn-add-mapping
  // Proses  : Memuat data awal, memasang delegasi hapus, filter, dan modal pemilihan pasangan karier-skill
  // Output  : Seluruh interaksi halaman legacy mapping aktif
  // ------------------------------------------------------------------------
  document.addEventListener("DOMContentLoaded", () => {
    load();

    // Delegasi klik tombol hapus pada tabel: cari baris di allRows via id karier+skill.
    document.getElementById("mapping-table-body")?.addEventListener("click", (e) => {
      const btn = e.target.closest("button[data-action='delete']");
      if (!btn) return;
      const careerId = Number(btn.dataset.careerId);
      const skillId = Number(btn.dataset.skillId);
      const r = allRows.find(x => x.career_id === careerId && x.skill_id === skillId);
      if (!r) return;
      handleDelete(careerId, skillId, r.career_name, r.skill_name);
    });

    // Filter ulang saat kotak pencarian berubah atau pilihan karier berganti.
    document.getElementById("admin-search")?.addEventListener("input", applyFilter);
    document.getElementById("mapping-career-filter")?.addEventListener("change", applyFilter);

    // Tombol "Tambah": ambil master karier & skill dulu, lalu tampilkan modal form relasi.
    document.getElementById("btn-add-mapping")?.addEventListener("click", async () => {
      let careers = [];
      let skills = [];
      try {
        // Ambil master karier dan skill paralel; gagal -> toast dan batalkan.
        const [cRes, sRes] = await Promise.all([
          API.getMasterCareers(),
          API.getMasterSkills()
        ]);
        careers = cRes || [];
        skills = sRes || [];
      } catch (err) {
        UI.toast("Gagal memuat data master: " + err.message);
        return;
      }

      // Butuh kedua master terisi; jika salah satu kosong, relasi tak bisa dibuat.
      if (careers.length === 0 || skills.length === 0) {
        UI.toast("Pastikan master karier dan master keahlian sudah terisi.");
        return;
      }

      // Modal form: dua select (karier, skill); simpan lewat API lalu reload tabel.
      UI.modal({
        title: "Tambah Relasi Karier - Keterampilan",
        body: [
          el("div", { class: "field" }, [
            el("label", { for: "f-mcareer", text: "Target karier" }),
            el("select", { id: "f-mcareer", name: "career_id" },
              careers.map((c) => el("option", { value: String(c.id), text: c.name }))
            ),
          ]),
          el("div", { class: "field" }, [
            el("label", { for: "f-mskill", text: "Keterampilan" }),
            el("select", { id: "f-mskill", name: "skill_id" },
              skills.map((s) => el("option", { value: String(s.id), text: `${s.name} (${s.category || 'General'})` }))
            ),
          ]),
        ],
        submitLabel: "Simpan",
        // Handler submit: validasi id wajib, buat relasi via API.
        // Param: close = callback penutup modal. Balik: true bila sukses (menutup modal), false bila gagal.
        onSubmit: async (close) => {
          const careerId = Number(document.getElementById("f-mcareer")?.value);
          const skillId = Number(document.getElementById("f-mskill")?.value);
          if (!careerId || !skillId) {
            UI.toast("Karier dan keterampilan wajib dipilih");
            return false;
          }
          try {
            await API.createCareerSkillMapping(careerId, skillId, true);
            UI.toast("Relasi berhasil ditambahkan");
            close();
            await load();
            return true;
          } catch (err) {
            UI.toast("Gagal menambahkan: " + err.message);
            return false;
          }
        },
      });
    });
  });
})();
