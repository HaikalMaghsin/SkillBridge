// @frontend-doc
// @cari: role=admin | modul=Master Keterampilan | file=admin-skills.js | topik=skills-table-body, admin-cat-filter, admin-search, btn-add-skill, kategori, createmasterskill, updatemasterskill, deletemasterskill
// =============================================================================
// admin-skills.js — Manajemen katalog master keterampilan (Admin Console)
// =============================================================================
// Deskripsi : Loader + renderer tabel keterampilan master. Memuat katalog dari API,
//             menyaring via pencarian/kategori, merender baris tabel, serta menangani
//             modal tambah/edit dan hapus keterampilan. Markup tabel kosong disediakan
//             oleh public/admin/skills.php (#skills-table-body diisi di sini).
// Role      : admin
// Dipanggil  : public/admin/skills.php via $page_script = 'admin-skills.js'
// Bergantung : public/js/ui.js (UI: el, clear, modal, toast), public/js/api.js (API),
//              endpoint public/api/admin/master.php
// Catatan   : Backend menolak hapus bila skill masih dipakai relasi lain. Kategori pada
//             modal edit/tambah memakai daftar statis (bukan dari API).
// =============================================================================

// ==== Awal Modul (IIFE async) ====
// Self-invoking agar seluruh logika terisolasi dari scope global.
(async () => {
  const { el, clear } = UI;

  // ==== State Modul ====
  // Cache master skill dari server; dipakai untuk filter, render, dan lookup aksi.
  let allSkills = [];

  // ==== Muat & Filter Data ====
  // Muat seluruh katalog master skills lalu isi opsi filter & render tabel.
  // Tidak ada parameter. Gagal muat -> fallback ke array kosong.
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

  // ==== Filter & Render Tabel ====
  // Filter skill berdasarkan pencarian nama dan kategori terpilih.
  // Tanpa parameter; membaca #admin-search dan #admin-cat-filter, lalu panggil render().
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

  // ==== Modal Edit ====
  // Buka modal edit nama dan kategori skill.
  // Parameter: skill = objek skill terpilih. onSubmit memanggil API.updateMasterSkill,
  // lalu menutup modal + memuat ulang tabel. Nilai balik: -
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

  // ==== Hapus Skill ====
  // Hapus skill via API (backend akan menolak jika skill masih dipakai).
  // Parameter: skill = objek skill terpilih. Minta konfirmasi lalu reload tabel. Nilai balik: -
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

  // ==== Inisialisasi & Binding Event ====
  // Jalankan setelah DOM siap: muat data, pasang delegasi klik tabel, input filter, tombol tambah.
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
