/*
|==========================================================================
| FITUR        : Controller Frontend Manajemen Akun Administrator
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/pages/admin-admins.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/admin/admins.php (melalui admin_footer.php)
| MEMANGGIL    : GET/PUT /api/admin/users.php?role=admin, public/js/ui.js
| TABEL DB     : Tidak langsung ke DB (via /api/admin/users.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Helper inisial, state modul, & pemuatan daftar akun admin dari API
|   2. Filter pencarian/status & render tabel administrator (guard akun sendiri)
|   3. Inisialisasi DOM, delegasi toggle status aktif/non-aktif, & binding filter
|==========================================================================
*/

// IIFE async: enkapsulasi state & fungsi halaman admin-admins.
(async () => {
  const { el, clear } = UI;

  // ------------------------------------------------------------------------
  // [TAHAP 1] Helper Inisial, State Modul, & Pemuatan Daftar Admin
  // Input   : GET /api/admin/users.php?role=admin dengan header X-CSRF-Token
  // Proses  : Mengambil daftar akun admin dan current_user_id ke state lokal lalu memicu applyFilter()
  // Output  : State allAdmins dan currentUserId terisi
  // ------------------------------------------------------------------------
  // Ambil inisial nama administrator untuk avatar tabel
  function initials(name) {
    return name.split(" ").map((w) => w[0]).slice(0, 2).join("").toUpperCase();
  }

  // ==== State Halaman ====
  // allAdmins: cache seluruh admin dari API; currentUserId: ID admin login (guard self-toggle)
  let allAdmins = [];
  let currentUserId = null;

  // ==== Data: Muat Daftar Admin ====
  // Muat daftar akun ber-role 'admin' beserta ID admin yang sedang login
  // @return {Promise<void>}
  async function load() {
    try {
      // Ambil daftar admin dari endpoint users.php dengan filter role=admin
      const response = await fetch(`${window.APP_BASE_URL}/api/admin/users.php?role=admin`, {
        headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
      });

      if (!response.ok) throw new Error('Failed to load admins');

      const data = await response.json();
      allAdmins = data.users || [];
      currentUserId = data.current_user_id || null;
    } catch (err) {
      console.error('Error loading admins:', err);
      UI.toast('Gagal memuat data administrator', 'error');
      allAdmins = [];
    }
    applyFilter();
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] Filter Pencarian/Status & Render Tabel Administrator
  // Input   : Nilai #admin-search, #admin-status-filter, allAdmins, dan currentUserId
  // Proses  : Menyaring daftar admin lalu merender baris tabel ke #admins-table-body dengan tombol toggle disabled untuk akun sendiri
  // Output  : Baris tabel administrator tampil di DOM
  // ------------------------------------------------------------------------
  function applyFilter() {
    const q = (document.getElementById("admin-search").value || "").toLowerCase();
    const status = document.getElementById("admin-status-filter").value;

    const list = allAdmins.filter((a) => {
      const matchQ =
        !q ||
        a.name.toLowerCase().includes(q) ||
        a.email.toLowerCase().includes(q);
      const matchStatus = status === "all" ||
        (status === "active" && a.is_active) ||
        (status === "inactive" && !a.is_active);
      return matchQ && matchStatus;
    });
    render(list);
  }

  // Render tabel daftar administrator (tombol toggle dinonaktifkan untuk akun sendiri)
  // @param {Array<Object>} list - admin hasil filter
  // @return {void}
  function render(list) {
    const body = document.getElementById("admins-table-body");
    clear(body);

    if (list.length === 0) {
      body.append(el("tr", {}, [el("td", { colspan: "5", class: "admin-empty", text: "Tidak ada administrator yang cocok." })]));
      return;
    }

    for (const a of list) {
      const isCurrentUser = a.id === currentUserId;
      const active = a.is_active;

      body.append(
        el("tr", {}, [
          el("td", {}, [
            el("div", { class: "admin-user-cell" }, [
              el("div", { class: "admin-user-avatar-sm", text: initials(a.name) }),
              el("div", {}, [
                el("p", { class: "admin-user-name", text: a.name + (isCurrentUser ? " (Anda)" : "") }),
                el("p", { class: "admin-user-email", text: a.email }),
              ]),
            ]),
          ]),
          el("td", {}, [
            el("span", {
              class: active ? "admin-badge-pill" : "admin-badge-pill admin-badge-inactive",
              text: active ? "Aktif" : "Non-aktif",
            }),
          ]),
          el("td", { text: UI.formatDate(a.created_at) }),
          el("td", { text: UI.formatDate(a.updated_at) }),
          el("td", { class: "admin-text-end" }, [
            el("div", { class: "table-actions admin-actions" }, [
              // Tombol toggle status (disabled jika diri sendiri atau admin terakhir)
              el("button", {
                type: "button",
                class: "admin-icon-btn",
                disabled: isCurrentUser,
                title: isCurrentUser ? "Tidak dapat mengubah status sendiri" : `Ubah status ${a.name}`,
                "data-action": "toggle-status",
                "data-id": String(a.id),
                "aria-label": `Ubah status ${a.name}`,
              }, [
                el("svg", { width: "14", height: "14", viewBox: "0 0 16 16", fill: "none", stroke: "currentColor", "stroke-width": "1.5", "stroke-linecap": "round", "stroke-linejoin": "round" }, [
                  el("path", { d: "M2 8a6 6 0 0111.2-3M14 8a6 6 0 01-11.2 3" }),
                  el("path", { d: "M13.5 2v3h-3M2.5 14v-3h3" }),
                ]),
              ]),
            ]),
          ]),
        ])
      );
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Inisialisasi DOM, Delegasi Toggle Status Admin, & Binding Filter
  // Input   : Event DOMContentLoaded, klik tombol toggle-status, dan input filter
  // Proses  : Memuat data awal, mengirim PUT /api/admin/users.php untuk mengubah is_active admin lain, dan memasang listener filter
  // Output  : Status admin diperbarui di backend dan tabel dimuat ulang
  // ------------------------------------------------------------------------
  document.addEventListener("DOMContentLoaded", () => {
    load();

    // Handler klik tabel (event delegation): toggle status admin lain
    // @param {MouseEvent} e
    document.getElementById("admins-table-body")?.addEventListener("click", async (e) => {
      const btn = e.target.closest("button[data-action]");
      if (!btn) return;
      if (btn.disabled) return;

      const action = btn.dataset.action;
      const id = Number(btn.dataset.id);
      const admin = allAdmins.find(x => x.id === id);
      if (!admin) return;

      if (action === "toggle-status") {
        const nextStatus = !admin.is_active;
        const statusText = nextStatus ? "aktif" : "nonaktif";

        if (!confirm(`${nextStatus ? "Aktifkan" : "Nonaktifkan"} administrator ${admin.name}?`)) return;

        try {
          const response = await fetch(`${window.APP_BASE_URL}/api/admin/users.php`, {
            method: 'PUT',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({
              id: admin.id,
              is_active: nextStatus
            })
          });

          if (!response.ok) {
            const err = await response.json();
            throw new Error(err.error || 'Failed to update status');
          }

          UI.toast(`Status ${admin.name} diubah menjadi ${statusText}`);
          await load();
        } catch (err) {
          console.error('Error updating admin status:', err);
          UI.toast(err.message || 'Gagal mengubah status', 'error');
        }
      }
    });

    // Input pencarian & perubahan filter status memicu filter ulang client-side
    document.getElementById("admin-search")?.addEventListener("input", applyFilter);
    document.getElementById("admin-status-filter")?.addEventListener("change", applyFilter);
  });
})();
