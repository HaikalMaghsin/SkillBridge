/*
|==========================================================================
| FITUR        : Controller Frontend Manajemen Master Keterampilan
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/pages/admin-skills.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/admin/skills.php (melalui admin_footer.php)
| MEMANGGIL    : public/js/api.js (getMasterSkills, createMasterSkill,
|                updateMasterSkill, deleteMasterSkill), public/js/ui.js
| TABEL DB     : Tidak langsung ke DB (via /api/skills.php & /api/admin/master.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. State modul, pemuatan katalog master skills, & pengisian filter kategori
|   2. Filter pencarian/kategori & render baris tabel keterampilan
|   3. Modal edit nama & kategori keterampilan
|   4. Aksi hapus keterampilan dengan konfirmasi
|   5. Inisialisasi DOM, delegasi aksi tabel, binding filter, & modal tambah skill
|==========================================================================
*/

// Self-invoking agar seluruh logika terisolasi dari scope global.
(async () => {
  const { el, clear } = UI;

  // ------------------------------------------------------------------------
  // [TAHAP 1] State Modul, Pemuatan Master Skills, & Pengisian Filter Kategori
  // Input   : API.getMasterSkills()
  // Proses  : Menyimpan katalog ke allSkills, mengekstrak kategori unik ke #admin-cat-filter, lalu memicu applyFilter()
  // Output  : State allSkills terisi dan dropdown kategori diperbarui
  // ------------------------------------------------------------------------
  // Cache master skill dari server; dipakai untuk filter, render, dan lookup aksi.
  let allSkills = [];

  // Muat seluruh katalog master skills lalu isi opsi filter & render tabel.
  async function load() {
    try {
      allSkills = await API.getMasterSkills();
    } catch {
      allSkills = [];
    }
    fillCategoryFilter();
    applyFilter();
  }

  // Isi dropdown kategori secara dinamis berdasarkan kategori skill yang ada.
  // Tanpa parameter. Menambah <option> ke #admin-cat-filter untuk tiap kategori unik.
  function fillCategoryFilter() {
    const sel = document.getElementById("admin-cat-filter");
    if (!sel) return;
    const categories = [...new Set(allSkills.map((s) => s.category).filter(Boolean))].sort();
    for (const category of categories) {
      if ([...sel.options].some((o) => o.value === category)) continue;
      sel.append(el("option", { value: category, text: category }));
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] Filter Pencarian/Kategori & Render Baris Tabel Keterampilan
  // Input   : Nilai #admin-search, #admin-cat-filter, dan array allSkills
  // Proses  : Menyaring allSkills lalu merender baris tabel (atau empty state) ke #skills-table-body
  // Output  : Baris tabel keterampilan tampil di DOM dengan tombol aksi edit/hapus
  // ------------------------------------------------------------------------
  function applyFilter() {
    const q = (document.getElementById("admin-search")?.value || "").toLowerCase();
    const cat = document.getElementById("admin-cat-filter")?.value || "";
    const list = allSkills.filter((s) => {
      const matchQ = !q || s.name.toLowerCase().includes(q);
      const matchCat = !cat || cat === "all" || s.category === cat;
      return matchQ && matchCat;
    });
    render(list);
  }

  // Render daftar master skills ke tabel.
  // Parameter: list = array skill hasil filter. Menulis ulang isi #skills-table-body,
  // menampilkan baris kosong bila list kosong. Tanpa nilai balik.
  function render(list) {
    const body = document.getElementById("skills-table-body");
    if (!body) return;
    clear(body);

    if (list.length === 0) {
      body.append(el("tr", {}, [el("td", { colspan: "4", class: "admin-empty", text: "Tidak ada keterampilan." })]));
      return;
    }

    // Satu baris per skill: sel identitas (avatar inisial + nama + ID),
    // sel kategori, dan sel aksi (tombol edit/hapus dengan data-action + data-id).
    for (const s of list) {
      body.append(
        el("tr", {}, [
          el("td", {}, [
            el("div", { class: "admin-user-cell" }, [
              el("div", { class: "admin-user-avatar-sm", text: s.name.slice(0, 2).toUpperCase() }),
              el("div", {}, [
                el("div", { class: "admin-user-name", text: s.name }),
                el("div", { class: "admin-user-email", text: `ID ${s.id}` }),
              ]),
            ]),
          ]),
          el("td", {}, [el("span", { class: "admin-badge-pill", text: s.category || "—" })]),
          el("td", { class: "admin-text-end" }, [
            el("div", { class: "table-actions admin-actions" }, [
              el("button", {
                class: "admin-icon-btn",
                type: "button",
                "data-action": "edit", "data-id": String(s.id), "aria-label": "Edit",
                title: "Edit",
                innerHTML: '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8.5 2.5l3 3L4 13H1v-3L8.5 2.5z"/></svg>',
              }),
              el("button", {
                class: "admin-icon-btn admin-icon-btn-danger",
                type: "button",
                "data-action": "delete", "data-id": String(s.id), "aria-label": "Hapus",
                title: "Hapus",
                innerHTML: '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 3.5h10M5 3.5V2a1 1 0 011-1h2a1 1 0 011 1v1.5M5.5 6v5M8.5 6v5M3 3.5l.5 8.5h7l.5-8.5"/></svg>',
              }),
            ]),
          ]),
        ])
      );
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Modal Edit Keterampilan
  // Input   : Objek skill terpilih (id, name, category)
  // Proses  : Membuka UI.modal untuk mengubah nama & kategori lalu memanggil API.updateMasterSkill()
  // Output  : Data skill diperbarui di backend dan tabel dimuat ulang
  // ------------------------------------------------------------------------
  function openEditModal(skill) {
    UI.modal({
      title: "Edit Keterampilan",
      body: [
        el("div", { class: "field" }, [
          el("label", { for: "edit-skill-name", text: "Nama keterampilan" }),
          el("input", { type: "text", id: "edit-skill-name", value: skill.name }),
        ]),
        el("div", { class: "field" }, [
          el("label", { for: "edit-skill-cat", text: "Kategori" }),
          el("select", { id: "edit-skill-cat" }, [
            "Programming", "Database", "Web", "Tools", "Data", "Design",
          ].map((c) => el("option", { value: c, text: c, ...(c === skill.category ? { selected: true } : {}) }))),
        ]),
      ],
      submitLabel: "Simpan Perubahan",
      // onSubmit: kumpulkan nilai form, validasi nama wajib, simpan ke API.
      // Parameter: close = callback penutup modal. Beri false bila validasi/gagal, true bila sukses.
      onSubmit: async (close) => {
        const name = document.getElementById("edit-skill-name")?.value.trim();
        const category = document.getElementById("edit-skill-cat")?.value;
        if (!name) {
          UI.toast("Nama keterampilan wajib diisi");
          return false;
        }
        try {
          await API.updateMasterSkill({ id: skill.id, name, category });
          UI.toast(`Keterampilan "${name}" berhasil diperbarui`);
          close();
          load();
          return true;
        } catch (err) {
          UI.toast("Gagal memperbarui: " + err.message);
          return false;
        }
      },
    });
  }

  // ------------------------------------------------------------------------
  // [TAHAP 4] Aksi Hapus Keterampilan
  // Input   : Objek skill terpilih
  // Proses  : Meminta konfirmasi admin lalu memanggil API.deleteMasterSkill(skill.id)
  // Output  : Skill terhapus & tabel dimuat ulang atau toast error jika masih dipakai
  // ------------------------------------------------------------------------
  async function handleDelete(skill) {
    if (!confirm(`Hapus keterampilan "${skill.name}"?`)) return;
    try {
      await API.deleteMasterSkill(skill.id);
      UI.toast(`Keterampilan "${skill.name}" dihapus`);
      load();
    } catch (err) {
      UI.toast("Gagal menghapus: " + err.message);
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 5] Inisialisasi DOM, Delegasi Aksi Tabel, Filter, & Modal Tambah Skill
  // Input   : Event DOMContentLoaded, klik tabel, input filter, dan klik #btn-add-skill
  // Proses  : Memuat data awal, memasang event delegation edit/hapus, filter pencarian/kategori, dan modal create skill
  // Output  : Seluruh interaksi CRUD halaman manajemen keterampilan aktif
  // ------------------------------------------------------------------------
  document.addEventListener("DOMContentLoaded", () => {
    load();

    // Event delegation tunggal pada tbody:
    // satu listener menangani klik tombol edit/hapus via data-action + data-id.
    document.getElementById("skills-table-body")?.addEventListener("click", (e) => {
      const btn = e.target.closest("button[data-action]");
      if (!btn) return;
      const action = btn.dataset.action;
      const id = Number(btn.dataset.id);
      const s = allSkills.find((x) => x.id === id);
      if (!s) return;

      // Routing aksi berdasarkan nilai data-action tombol.
      if (action === "edit") {
        openEditModal(s);
      } else if (action === "delete") {
        handleDelete(s);
      }
    });

    // Bind filter: pencarian (input) dan kategori (change) memanggil applyFilter.
    document.getElementById("admin-search")?.addEventListener("input", applyFilter);
    document.getElementById("admin-cat-filter")?.addEventListener("change", applyFilter);

    // Buka modal tambah master skill baru.
    document.getElementById("btn-add-skill")?.addEventListener("click", () => {
      UI.modal({
        title: "Tambah Keterampilan",
        body: [
          el("div", { class: "field" }, [
            el("label", { for: "f-name", text: "Nama keterampilan" }),
            el("input", { type: "text", id: "f-name", name: "name", placeholder: "Contoh: REST APIs" }),
          ]),
          el("div", { class: "field" }, [
            el("label", { for: "f-cat", text: "Kategori" }),
            el("select", { id: "f-cat", name: "category" }, [
              "Programming", "Database", "Web", "Tools", "Data", "Design",
            ].map((c) => el("option", { value: c, text: c }))),
          ]),
        ],
        submitLabel: "Simpan",
        // onSubmit: kumpulkan nilai form, validasi nama wajib, simpan ke API.
        // Parameter: close = callback penutup modal. false bila gagal, true bila sukses.
        onSubmit: async (close) => {
          const name = document.getElementById("f-name")?.value.trim();
          const category = document.getElementById("f-cat")?.value;
          if (!name) {
            UI.toast("Nama keterampilan wajib diisi");
            return false;
          }
          try {
            await API.createMasterSkill({ name, category });
            UI.toast(`Keterampilan "${name}" berhasil ditambahkan`);
            close();
            load();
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
