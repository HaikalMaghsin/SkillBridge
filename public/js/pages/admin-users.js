/*
|==========================================================================
| FITUR        : Controller Frontend Manajemen Pengguna Mahasiswa (Admin)
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/pages/admin-users.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/admin/users.php (melalui admin_footer.php)
| MEMANGGIL    : public/js/api.js (getAdminUsers, createAdminUser,
|                updateAdminUser), public/js/ui.js
| TABEL DB     : Tidak langsung ke DB (via /api/admin/users.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Konstanta status, state allUsers, & helper inisial avatar
|   2. Pemuatan daftar pengguna dari API & filter pencarian/status
|   3. Render baris tabel pengguna ke #users-table-body
|   4. Modal edit pengguna & delegasi aksi baris (edit / toggle aktif-nonaktif)
|   5. Binding filter, modal tambah pengguna baru, & pemuatan data awal
|==========================================================================
*/

document.addEventListener("DOMContentLoaded", () => {
  const { el, clear } = UI;

  // ------------------------------------------------------------------------
  // [TAHAP 1] Konstanta Status, State Modul, & Helper Inisial
  // Input   : Nama lengkap pengguna untuk helper initials()
  // Proses  : Menyiapkan mapping badge STATUS, cache array allUsers, dan generator 2 huruf inisial
  // Output  : Konstanta STATUS, state allUsers, dan fungsi initials()
  // ------------------------------------------------------------------------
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

  // ------------------------------------------------------------------------
  // [TAHAP 2] Pemuatan Data Pengguna & Filter Pencarian/Status
  // Input   : API.getAdminUsers(), input #user-search, dan select #user-status-filter
  // Proses  : Memuat daftar mahasiswa ke allUsers lalu menyaring berdasarkan nama/email dan status
  // Output  : Daftar pengguna terfilter diteruskan ke render()
  // ------------------------------------------------------------------------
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

  // ------------------------------------------------------------------------
  // [TAHAP 3] Render Baris Tabel Pengguna
  // Input   : Array list pengguna hasil filter
  // Proses  : Mengosongkan #users-table-body lalu merender baris profil, target karier, skill, evidence, status, tanggal, dan tombol aksi
  // Output  : Baris tabel pengguna (atau empty state) tampil di DOM
  // ------------------------------------------------------------------------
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

  // ------------------------------------------------------------------------
  // [TAHAP 4] Modal Edit Pengguna & Delegasi Aksi Baris Tabel
  // Input   : Objek pengguna u dan event klik pada #users-table-body
  // Proses  : Membuka modal ubah nama/email (API.updateAdminUser) serta menangani toggle aktif/non-aktif dengan konfirmasi
  // Output  : Perubahan akun tersimpan di backend dan tabel dimuat ulang
  // ------------------------------------------------------------------------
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

  // ------------------------------------------------------------------------
  // [TAHAP 5] Binding Filter, Modal Tambah Pengguna Baru, & Muat Data Awal
  // Input   : Event input/change filter dan klik #btn-add-user
  // Proses  : Memasang listener filter, membuka modal registrasi pengguna baru (validasi password 8-72), lalu memanggil load()
  // Output  : Halaman manajemen pengguna terinisialisasi penuh
  // ------------------------------------------------------------------------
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
