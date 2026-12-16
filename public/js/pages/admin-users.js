// @frontend-doc
// @cari: role=admin | modul=Manajemen Pengguna | file=admin-users.js | topik=mahasiswa, user-search, user-status-filter, users-table-body, btn-add-user, is_active, createadminuser, updateadminuser
// =============================================================================
// admin-users.js — Manajemen pengguna (daftar, tambah, edit, aktif/nonaktif)
// =============================================================================
// Deskripsi : Halaman Admin Console untuk mengelola akun pengguna. Memuat daftar
//             mahasiswa, filter pencarian + status, tambah pengguna baru via modal,
//             edit nama/email, serta toggle status aktif akun.
// Role      : admin
// Dipanggil  : halaman admin users (layout admin)
// Bergantung : UI (el, clear, modal, toast, formatDate), API.getAdminUsers,
//              API.createAdminUser, API.updateAdminUser, public/api/admin/users.php
// Catatan   : allUsers di-cache di memori; setiap mutasi melakukan load() ulang.
//             Password awal baru divalidasi 8-72 karakter di sisi klien.
// =============================================================================

document.addEventListener("DOMContentLoaded", () => {
  const { el, clear } = UI;

  // ==== Konstanta & State ====

  // Mapping badge status aktif/non-aktif akun pengguna
  const STATUS = {
    active: { cls: "", label: "Aktif" },
    inactive: { cls: "admin-badge-danger", label: "Non-aktif" },
  };

  let allUsers = [];

  // ==== Helper ====

  // Ambil maksimal 2 huruf inisial untuk avatar default pengguna
  // Param: name (string) — nama lengkap; Return: string inisial uppercase (maks 2 huruf)
  function initials(name) {
    return name.split(" ").map((w) => w[0]).slice(0, 2).join("").toUpperCase();
  }

  // ==== Pemuatan Data & Filter ====

  // Muat daftar pengguna mahasiswa dari API admin/users.php
  // Param: - ; Return: Promise<void> — mengisi allUsers lalu memicu render
  async function load() {
    try {
      allUsers = await API.getAdminUsers();
    } catch {
      allUsers = [];
    }
    applyFilter();
  }

  // Filter daftar berdasarkan kata kunci pencarian (nama/email) dan status
  // Param: - ; Return: void — membaca input filter lalu memanggil render(list)
  function applyFilter() {
    const q = (document.getElementById("user-search")?.value || "").toLowerCase();
    const status = document.getElementById("user-status-filter")?.value || "all";
    const list = allUsers.filter((u) => {
      const matchQ =
        !q || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q);
      const matchS = status === "all" || u.status === status;
      return matchQ && matchS;
    });
    render(list);
  }

  // ==== Render Tabel ====

  // Render baris tabel pengguna atau state kosong jika tidak ada hasil
  // Param: list (Array) — pengguna hasil filter; Return: void
  function render(list) {
    const body = document.getElementById("users-table-body");
    if (!body) return;
    clear(body);

    if (list.length === 0) {
      body.append(
        el("tr", {}, [
          el("td", { colspan: "7", class: "admin-empty", text: "Tidak ada pengguna yang cocok." }),
        ])
      );
      return;
    }

    for (const u of list) {
      const badge = STATUS[u.status] || STATUS.active;
      body.append(
        el("tr", {}, [
          el("td", {}, [
            el("div", { class: "admin-user-cell" }, [
              el("div", { class: "admin-user-avatar-sm", text: initials(u.name) }),
              el("div", {}, [
                el("p", { class: "admin-user-name", text: u.name }),
                el("p", { class: "admin-user-email", text: u.email }),
              ]),
            ]),
          ]),
          el("td", { text: u.career_target || "—" }),
          el("td", { text: String(u.skills_count ?? 0) }),
          el("td", { text: String(u.evidence_count ?? 0) }),
          el("td", {}, [el("span", { class: `admin-badge-pill ${badge.cls}`, text: badge.label })]),
          el("td", { text: UI.formatDate(u.created_at) }),
          el("td", { class: "admin-text-end" }, [
            el("div", { class: "table-actions admin-actions" }, [
              el("button", {
                type: "button",
                class: "admin-icon-btn",
                "data-action": "edit", "data-id": String(u.id), "aria-label": `Edit ${u.name}`,
                title: "Edit",
                innerHTML:
                  '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M8.5 2.5l3 3L4 13H1v-3L8.5 2.5z"/></svg>',
              }),
              el("button", {
                type: "button",
                class: `admin-icon-btn${u.status === "active" ? " admin-icon-btn-danger" : ""}`,
                "data-action": "toggle", "data-id": String(u.id),
                "aria-label": `${u.status === "active" ? "Nonaktifkan" : "Aktifkan"} ${u.name}`,
                title: u.status === "active" ? "Nonaktifkan" : "Aktifkan",
                innerHTML:
                  '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M7 1.5v5"/><path d="M3.8 3.8a4.8 4.8 0 106.4 0"/></svg>',
              }),
            ]),
          ]),
        ])
      );
    }
  }

  // ==== Modal Edit Pengguna ====

  // Buka modal untuk mengedit nama dan email pengguna
  // Param: u (object) — data pengguna {id, name, email}; Return: void
  function openEditModal(u) {
    UI.modal({
      title: "Edit Pengguna",
      body: [
        el("div", { class: "field" }, [
          el("label", { for: "edit-u-name", text: "Nama lengkap" }),
          el("input", { type: "text", id: "edit-u-name", value: u.name }),
        ]),
        el("div", { class: "field" }, [
          el("label", { for: "edit-u-email", text: "Email" }),
          el("input", { type: "email", id: "edit-u-email", value: u.email }),
        ]),
      ],
      submitLabel: "Simpan Perubahan",
      onSubmit: async (close) => {
        const name = document.getElementById("edit-u-name")?.value.trim();
        const email = document.getElementById("edit-u-email")?.value.trim();
        if (!name || !email) {
          UI.toast("Nama dan email wajib diisi");
          return false;
        }
        try {
          await API.updateAdminUser({ id: u.id, name, email });
          UI.toast(`Data pengguna "${name}" berhasil diperbarui`);
          close();
          await load();
          return true;
        } catch (err) {
          UI.toast("Gagal memperbarui: " + err.message);
          return false;
        }
      },
    });
  }

  // ==== Handler Aksi Baris Tabel ====

  // Event delegation untuk tombol edit dan toggle aktif/non-aktif pada setiap baris
  document.getElementById("users-table-body")?.addEventListener("click", async (e) => {
    const btn = e.target.closest("button[data-action]");
    if (!btn) return;
    const action = btn.dataset.action;
    const id = Number(btn.dataset.id);
    const u = allUsers.find(x => x.id === id);
    if (!u) return;

    if (action === "edit") {
      openEditModal(u);
    } else if (action === "toggle") {
      const nextActive = u.status !== "active";
      const verb = nextActive ? "Aktifkan" : "Nonaktifkan";
      if (!confirm(`${verb} akun "${u.name}"?`)) return;
      try {
        await API.updateAdminUser({ id: u.id, is_active: nextActive });
        UI.toast(`Akun "${u.name}" ${nextActive ? "diaktifkan" : "dinonaktifkan"}`);
        await load();
      } catch (err) {
        UI.toast(`Gagal ${verb.toLowerCase()}: ` + err.message);
      }
    }
  });

  // ==== Handler Filter ====

  document.getElementById("user-search")?.addEventListener("input", applyFilter);
  document.getElementById("user-status-filter")?.addEventListener("change", applyFilter);

  // ==== Modal Tambah Pengguna ====

  // Modal tambah pengguna mahasiswa baru beserta validasi panjang password (8-72 karakter)
  document.getElementById("btn-add-user")?.addEventListener("click", () => {
    UI.modal({
      title: "Tambah Pengguna Baru",
      body: [
        el("div", { class: "field" }, [
          el("label", { for: "f-name", text: "Nama lengkap" }),
          el("input", { type: "text", id: "f-name", name: "name", placeholder: "Nama lengkap pengguna" }),
        ]),
        el("div", { class: "field" }, [
          el("label", { for: "f-email", text: "Email" }),
          el("input", {
            type: "email",
            id: "f-email",
            name: "email",
            placeholder: "email@mahasiswa.ac.id",
          }),
        ]),
        el("div", { class: "field" }, [
          el("label", { for: "f-pass", text: "Password awal (8-72 karakter)" }),
          el("input", {
            type: "password",
            id: "f-pass",
            name: "password",
            placeholder: "Minimal 8 karakter",
            required: "required",
            minlength: "8",
            maxlength: "72",
            autocomplete: "new-password",
          }),
        ]),
      ],
      submitLabel: "Simpan Pengguna",
      onSubmit: async (close) => {
        const name = document.getElementById("f-name")?.value.trim();
        const email = document.getElementById("f-email")?.value.trim();
        const password = document.getElementById("f-pass")?.value || "";
        if (!name || !email) {
          UI.toast("Nama dan email wajib diisi");
          return false;
        }
        if (password.length < 8 || password.length > 72) {
          UI.toast("Password wajib diisi 8-72 karakter");
          return false;
        }
        try {
          await API.createAdminUser({ name, email, password, role: "mahasiswa" });
          UI.toast(`Pengguna "${name}" berhasil didaftarkan`);
          close();
          await load();
          return true;
        } catch (err) {
          UI.toast("Gagal mendaftarkan: " + err.message);
          return false;
        }
      },
    });
  });

  // ==== Inisialisasi ====

  // Muat data awal saat halaman siap
  load();
});
