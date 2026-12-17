/*
|==========================================================================
| FITUR        : Logika Manajemen Anggota Tim Recruiter (CRUD, Filter, Paginasi)
| ROLE         : HR
| LAYER        : Frontend JS
| FILE         : public/js/pages/recruiter-team.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/hr/team.php
| MEMANGGIL    : public/js/ui.js (UI.el, UI.clear, UI.toast, UI.formatDate),
|                public/js/api.js (getRecruiterTeam, addRecruiterTeamMember,
|                updateRecruiterTeamMember, deleteRecruiterTeamMember)
| TABEL DB     : Tidak langsung ke DB (via REST API HR)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Konstanta badge/label status, state paginasi (PAGE_SIZE=8), & helper avatar/tanggal
|   2. Render 3 kartu statistik tim (#rec-team-stats)
|   3. Filter sisi klien (nama/email, role, status) & render tabel terpaginasi
|   4. Aksi cepat toggle status aktif/nonaktif & hapus anggota tim
|   5. Kontrol & event listener 2 modal (Tambah Anggota & Ubah Role/Status)
|   6. Bootstrap data awal (load), listener filter/paginasi, & inisialisasi halaman
|==========================================================================
*/

const { el, clear } = UI;

// ------------------------------------------------------------------------
// [TAHAP 1] Konstanta Badge/Label, State Paginasi, & Helper Avatar/Tanggal
// Input   : Kode status tim, nama anggota, tanggal sistem
// Proses  : Menyiapkan kamus STATUS_BADGE/LABEL, array allTeam, dan helper
//           initials() + renderDate()
// Output  : Variabel state & helper siap dipakai
// ------------------------------------------------------------------------
const STATUS_BADGE = {
  active: "rec-badge--indigo",
  inactive: "rec-badge--gray",
  pending: "rec-badge--pink",
};

// Peta status anggota ke label bahasa Indonesia.
const STATUS_LABEL = {
  active: "Aktif",
  inactive: "Nonaktif",
  pending: "Pending"
};

// ==== Helper ====
// Jumlah baris per halaman tabel anggota.
const PAGE_SIZE = 8;
// Cache seluruh anggota tim dari API (sebelum filter/paginasi).
let allTeam = [];
// Halaman tabel aktif (1-based).
let page = 1;

// Ambil inisial maksimal 2 huruf dari nama untuk avatar. Param: name. Return: string.
function initials(name) {
  return String(name || "")
    .split(" ")
    .map((w) => w.charAt(0))
    .join("")
    .slice(0, 2)
    .toUpperCase();
}

// Tanggal hari ini ke elemen #rec-today (format "D Bulan YYYY"). Tanpa return.
function renderDate() {
  const months = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
  ];
  const now = new Date();
  const dateEl = document.getElementById("rec-today");
  if (dateEl) {
    dateEl.textContent = `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
  }
}

// ------------------------------------------------------------------------
// [TAHAP 2] Render 3 Kartu Statistik Ringkasan Tim Recruiter
// Input   : Array allTeam
// Proses  : Menghitung total anggota, aktif/nonaktif, Lead/Manager, & Recruiter Staff
// Output  : 3 kartu statistik tercetak di #rec-team-stats
// ------------------------------------------------------------------------
async function renderStats() {
  const team = allTeam;
  const grid = document.getElementById("rec-team-stats");
  if (!grid) return;
  clear(grid);

  const activeCount = team.filter((t) => t.status === "active").length;
  const inactiveCount = team.filter((t) => t.status !== "active").length;
  const leadManagerCount = team.filter((t) => t.role && t.role !== "Recruiter").length;

  const cards = [
    {
      label: "Total Anggota Tim",
      value: team.length,
      context: `${activeCount} aktif · ${inactiveCount} nonaktif`
    },
    {
      label: "Lead & Manager",
      value: leadManagerCount,
      context: "Memiliki hak akses ke konfigurasi & pipeline"
    },
    {
      label: "Recruiter Staff",
      value: team.filter((t) => t.role === "Recruiter").length,
      context: "Akses peninjauan pelamar & wawancara"
    },
  ];

  for (const c of cards) {
    grid.appendChild(
      el("article", { class: "rec-stat-card" }, [
        el("p", { class: "rec-stat-label", text: c.label }),
        el("p", { class: "rec-stat-value", text: String(c.value) }),
        el("p", { class: "rec-stat-context", text: c.context }),
      ])
    );
  }
}

// ------------------------------------------------------------------------
// [TAHAP 3] Filter Sisi Klien & Render Tabel Anggota Tim Terpaginasi
// Input   : Input search, filter role/status, allTeam, variabel page
// Proses  : Menyaring daftar anggota lalu merender slice 8 baris/halaman ke
//           #rec-team-tbody beserta tombol aksi (atau label "Akun Anda")
// Output  : Tabel anggota & status tombol paginasi diperbarui di DOM
// ------------------------------------------------------------------------
function applyFilter() {
  const q = (document.getElementById("rec-team-search")?.value || "").toLowerCase();
  const role = document.getElementById("rec-team-role-filter")?.value || "all";
  const status = document.getElementById("rec-team-status-filter")?.value || "all";

  return allTeam.filter((m) => {
    const hit = m.name.toLowerCase().includes(q) || m.email.toLowerCase().includes(q);
    const roleMatch = (role === "all" || m.role === role);
    const statusMatch = (status === "all" || m.status === status);
    return hit && roleMatch && statusMatch;
  });
}

// Render tabel anggota terpaginasi + tombol aksi (ubah role, toggle status, hapus) + kontrol paginasi. Tanpa return.
function render() {
  const list = applyFilter();
  const totalPages = Math.max(1, Math.ceil(list.length / PAGE_SIZE));
  if (page > totalPages) page = totalPages;

  const slice = list.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);
  const tbody = document.getElementById("rec-team-tbody");
  if (!tbody) return;
  clear(tbody);

  // Kondisi kosong: tampilkan baris placeholder.
  if (slice.length === 0) {
    const td = el("td", { colspan: "5", class: "rec-empty", text: "Tidak ada anggota tim yang cocok dengan filter pencarian." });
    tbody.appendChild(el("tr", {}, [td]));
  } else {
    for (const m of slice) {
      // Sel aksi: label "Akun Anda" untuk diri sendiri, atau tombol aksi untuk anggota lain.
      const actionsTd = el("td", { style: "text-align: right;" });

      if (m.is_self) {
        actionsTd.appendChild(
          el("span", {
            style: "font-size: 12px; color: #64748b; font-weight: 500; background: #f1f5f9; padding: 4px 8px; border-radius: 6px;",
            text: "Akun Anda"
          })
        );
      } else {
        const actionWrap = el("div", { style: "display: inline-flex; gap: 6px; justify-content: flex-end;" });

        // Tombol Ubah Role
        const btnEditRole = el("button", {
          type: "button",
          class: "btn btn-secondary btn-sm",
          style: "padding: 4px 10px; font-size: 12px;",
          text: "Ubah Role",
          click: () => openEditRoleModal(m)
        });

        // Tombol Quick Toggle Status
        const isCurrentlyActive = (m.status === "active");
        const btnToggleStatus = el("button", {
          type: "button",
          class: `btn ${isCurrentlyActive ? "btn-secondary" : "btn-primary"} btn-sm`,
          style: "padding: 4px 10px; font-size: 12px;",
          text: isCurrentlyActive ? "Nonaktifkan" : "Aktifkan",
          click: () => toggleMemberStatus(m)
        });

        // Tombol Hapus
        const btnDelete = el("button", {
          type: "button",
          class: "btn btn-danger btn-sm",
          style: "padding: 4px 8px; font-size: 12px; color: #ef4444; background: #fef2f2; border: 1px solid #fecaca;",
          title: "Hapus dari Tim",
          text: "Hapus",
          click: () => deleteMember(m)
        });

        actionWrap.appendChild(btnEditRole);
        actionWrap.appendChild(btnToggleStatus);
        actionWrap.appendChild(btnDelete);
        actionsTd.appendChild(actionWrap);
      }

      tbody.appendChild(
        // Baris: nama+email (avatar), role, badge status, tanggal gabung, aksi.
        el("tr", {}, [
          el("td", {}, [
            el("div", { class: "rec-row-name" }, [
              el("span", { class: "rec-avatar-sm", text: initials(m.name) }),
              el("div", { class: "rec-row-name-text" }, [
                el("span", { class: "rec-row-name-main", text: m.name }),
                el("span", { class: "rec-row-name-sub", text: m.email }),
              ]),
            ]),
          ]),
          el("td", {}, [
            el("span", {
              class: "rec-role-text",
              style: "font-weight: 600; color: #1e293b;",
              text: m.role || "Recruiter"
            }),
          ]),
          el("td", {}, [
            el("span", {
              class: `rec-badge ${STATUS_BADGE[m.status] || "rec-badge--gray"}`,
              text: STATUS_LABEL[m.status] || m.status,
            }),
          ]),
          el("td", { text: UI.formatDate(m.joined || m.created_at) }),
          actionsTd,
        ])
      );
    }
  }

  const pageNum = document.getElementById("rec-team-page");
  if (pageNum) pageNum.textContent = String(page);
  const prevBtn = document.getElementById("rec-team-prev");
  if (prevBtn) prevBtn.disabled = page <= 1;
  const nextBtn = document.getElementById("rec-team-next");
  if (nextBtn) nextBtn.disabled = page >= totalPages;
}

// ------------------------------------------------------------------------
// [TAHAP 4] Aksi Cepat Toggle Status & Hapus Anggota Tim
// Input   : Objek member terpilih
// Proses  : Meminta konfirmasi pengguna lalu memanggil API.updateRecruiterTeamMember()
//           atau API.deleteRecruiterTeamMember() dan memuat ulang tabel
// Output  : Status/keanggotaan tim diperbarui di backend & DOM
// ------------------------------------------------------------------------
async function toggleMemberStatus(member) {
  const newStatus = (member.status === "active") ? "inactive" : "active";
  const actionText = (newStatus === "active") ? "mengaktifkan" : "menonaktifkan";

  if (!confirm(`Apakah Anda yakin ingin ${actionText} akses untuk ${member.name}?`)) {
    return;
  }

  try {
    const res = await API.updateRecruiterTeamMember({ id: member.id, status: newStatus });
    UI.toast(res.message || `Status ${member.name} berhasil diubah`);
    await load();
  } catch (err) {
    UI.toast(err.message || "Gagal mengubah status", "error");
  }
}

// Hapus anggota dari tim lewat API setelah konfirmasi. Param: member. Return: Promise<void>.
async function deleteMember(member) {
  if (!confirm(`Hapus ${member.name} (${member.email}) dari tim perusahaan ini?`)) {
    return;
  }

  try {
    const res = await API.deleteRecruiterTeamMember(member.id);
    UI.toast(res.message || "Anggota tim berhasil dihapus");
    await load();
  } catch (err) {
    UI.toast(err.message || "Gagal menghapus anggota tim", "error");
  }
}

// ------------------------------------------------------------------------
// [TAHAP 5] Kontrol & Event Listener 2 Modal (Tambah Anggota & Ubah Role/Status)
// Input   : Interaksi klik buka/tutup modal & submit #form-add-member / #form-edit-role
// Proses  : Menampilkan/menutup modal dan mengirim mutasi tambah/edit anggota ke API
// Output  : Anggota baru terdaftar atau peran/status diperbarui
// ------------------------------------------------------------------------
function openEditRoleModal(member) {
  const modal = document.getElementById("modal-edit-role");
  const idInput = document.getElementById("edit-member-id");
  const nameInput = document.getElementById("edit-member-name");
  const roleSelect = document.getElementById("edit-member-role");
  const statusSelect = document.getElementById("edit-member-status");

  if (!modal) return;

  if (idInput) idInput.value = member.id;
  if (nameInput) nameInput.value = `${member.name} (${member.email})`;
  if (roleSelect) roleSelect.value = member.role || "Recruiter";
  if (statusSelect) statusSelect.value = member.status || "active";

  modal.style.display = "flex";
}

// Tutup modal ubah role/status. Tanpa return.
function closeEditRoleModal() {
  const modal = document.getElementById("modal-edit-role");
  if (modal) modal.style.display = "none";
}

// Buka modal tambah anggota dan reset form. Tanpa return.
function openAddMemberModal() {
  const modal = document.getElementById("modal-add-member");
  const form = document.getElementById("form-add-member");
  if (form) form.reset();
  if (modal) modal.style.display = "flex";
}

// Tutup modal tambah anggota. Tanpa return.
function closeAddMemberModal() {
  const modal = document.getElementById("modal-add-member");
  if (modal) modal.style.display = "none";
}

// ==== Event Modal ====
// Pasang semua listener modal tambah anggota & ubah role/status (open/close/submit). Tanpa return.
function initModals() {
  // Trigger Tambah Anggota
  const btnOpenAdd = document.getElementById("btn-open-add-member");
  if (btnOpenAdd) btnOpenAdd.addEventListener("click", openAddMemberModal);

  const btnCloseAdd = document.getElementById("btn-close-add-modal");
  if (btnCloseAdd) btnCloseAdd.addEventListener("click", closeAddMemberModal);

  const btnCancelAdd = document.getElementById("btn-cancel-add-member");
  if (btnCancelAdd) btnCancelAdd.addEventListener("click", closeAddMemberModal);

  // Submit Tambah Anggota
  const formAdd = document.getElementById("form-add-member");
  const btnSubmitAdd = document.getElementById("btn-submit-add-member");
  if (formAdd) {
    formAdd.addEventListener("submit", async (e) => {
      e.preventDefault();
      // Ambil nilai form; password opsional.
      const name = document.getElementById("add-member-name")?.value.trim() || "";
      const email = document.getElementById("add-member-email")?.value.trim() || "";
      const role_title = document.getElementById("add-member-role")?.value || "Recruiter";
      const password = document.getElementById("add-member-password")?.value.trim() || "";

      if (!name || !email) {
        UI.toast("Nama lengkap dan email wajib diisi", "error");
        return;
      }

      if (btnSubmitAdd) {
        btnSubmitAdd.disabled = true;
        btnSubmitAdd.textContent = "Mendaftarkan...";
      }

      try {
        const payload = { name, email, role_title };
        if (password) payload.password = password;

        const res = await API.addRecruiterTeamMember(payload);
        UI.toast(res.message || "Anggota tim baru berhasil didaftarkan!");
        closeAddMemberModal();
        await load();
      } catch (err) {
        UI.toast(err.message || "Gagal mendaftarkan anggota tim", "error");
      } finally {
        if (btnSubmitAdd) {
          btnSubmitAdd.disabled = false;
          btnSubmitAdd.textContent = "Daftarkan Anggota";
        }
      }
    });
  }

  // Trigger Ubah Role Modal
  const btnCloseEdit = document.getElementById("btn-close-edit-modal");
  if (btnCloseEdit) btnCloseEdit.addEventListener("click", closeEditRoleModal);

  const btnCancelEdit = document.getElementById("btn-cancel-edit-member");
  if (btnCancelEdit) btnCancelEdit.addEventListener("click", closeEditRoleModal);

  // Submit Ubah Role
  const formEdit = document.getElementById("form-edit-role");
  const btnSubmitEdit = document.getElementById("btn-submit-edit-member");
  if (formEdit) {
    formEdit.addEventListener("submit", async (e) => {
      e.preventDefault();
      // Ambil id, role baru, dan status dari form.
      const id = parseInt(document.getElementById("edit-member-id")?.value, 10);
      const role_title = document.getElementById("edit-member-role")?.value || "Recruiter";
      const status = document.getElementById("edit-member-status")?.value || "active";

      if (!id) return;

      if (btnSubmitEdit) {
        btnSubmitEdit.disabled = true;
        btnSubmitEdit.textContent = "Menyimpan...";
      }

      try {
        const res = await API.updateRecruiterTeamMember({ id, role_title, status });
        UI.toast(res.message || "Hak akses dan status anggota diperbarui!");
        closeEditRoleModal();
        await load();
      } catch (err) {
        UI.toast(err.message || "Gagal memperbarui data", "error");
      } finally {
        if (btnSubmitEdit) {
          btnSubmitEdit.disabled = false;
          btnSubmitEdit.textContent = "Simpan Perubahan";
        }
      }
    });
  }
}

// ------------------------------------------------------------------------
// [TAHAP 6] Bootstrap Data Awal (load), Listener Filter/Paginasi, & Inisialisasi
// Input   : API.getRecruiterTeam() & event input/change/click toolbar
// Proses  : Memuat daftar tim, merender statistik + tabel, dan memasang
//           listener filter pencarian, dropdown, serta paginasi
// Output  : Halaman Manajemen Tim Recruiter siap interaktif
// ------------------------------------------------------------------------
async function load() {
  renderDate();
  try {
    allTeam = await API.getRecruiterTeam();
    await renderStats();
    render();
  } catch (err) {
    UI.toast("Gagal memuat tim recruiter: " + err.message, "error");
  }
}

// ==== Event Filter & Paginasi ====
// Event filter & pagination
const searchInput = document.getElementById("rec-team-search");
if (searchInput) {
  searchInput.addEventListener("input", () => {
    page = 1;
    render();
  });
}

const roleFilter = document.getElementById("rec-team-role-filter");
if (roleFilter) {
  roleFilter.addEventListener("change", () => {
    page = 1;
    render();
  });
}

const statusFilter = document.getElementById("rec-team-status-filter");
if (statusFilter) {
  statusFilter.addEventListener("change", () => {
    page = 1;
    render();
  });
}

const prevBtn = document.getElementById("rec-team-prev");
if (prevBtn) {
  prevBtn.addEventListener("click", () => {
    page -= 1;
    render();
  });
}

const nextBtn = document.getElementById("rec-team-next");
if (nextBtn) {
  nextBtn.addEventListener("click", () => {
    page += 1;
    render();
  });
}

// ==== Inisialisasi Halaman ====
// Bootstrap saat DOM siap: pasang modal listener dan muat data.
document.addEventListener("DOMContentLoaded", () => {
  initModals();
  load();
});

// Fallback: jalankan jika DOMContentLoaded sudah lewat (script dimuat di akhir body).
initModals();
load();
