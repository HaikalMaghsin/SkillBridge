/*
|==========================================================================
| FITUR        : Controller Frontend Pengaturan Sistem & Profil Admin
| ROLE         : Admin
| LAYER        : Frontend JS
| FILE         : public/js/pages/admin-settings.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/admin/settings.php (melalui admin_footer.php)
| MEMANGGIL    : GET/POST /api/profile.php, localStorage (sb.admin.config),
|                public/js/ui.js (UI.toast)
| TABEL DB     : Tidak langsung ke DB (profil via /api/profile.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Muat profil admin aktif dari /api/profile.php & isi form awal
|   2. Handler submit form profil admin (POST /api/profile.php update_info)
|   3. Handler konfigurasi platform lokal (simpan & pulihkan via localStorage)
|==========================================================================
*/

document.addEventListener("DOMContentLoaded", async () => {
  // ------------------------------------------------------------------------
  // [TAHAP 1] Muat Profil Admin Aktif & Isi Form Awal
  // Input   : GET /api/profile.php dengan header X-CSRF-Token
  // Proses  : Mengambil nama dan email admin login dari backend lalu mengisikannya ke #form-admin-profile
  // Output  : Field nama & email form profil admin terisi
  // ------------------------------------------------------------------------
  try {
    const response = await fetch(`${window.APP_BASE_URL}/api/profile.php`, {
      headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || '' }
    });

    if (response.ok) {
      const profile = await response.json();

      // Populate form dengan data dari database
      const formProfile = document.getElementById("form-admin-profile");
      if (formProfile) {
        formProfile.name.value = profile.name || '';
        formProfile.email.value = profile.email || '';
      }
    }
  } catch (err) {
    console.error('Error loading admin profile:', err);
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] Handler Submit Form Profil Admin (POST /api/profile.php)
  // Input   : Event submit #form-admin-profile (name, email, password opsional)
  // Proses  : Memvalidasi nama & email, mengirim POST action='update_info' dengan CSRF, lalu me-reload halaman
  // Output  : Profil admin diperbarui di database dan toast konfirmasi ditampilkan
  // ------------------------------------------------------------------------
  const formProfile = document.getElementById("form-admin-profile");
  if (formProfile) {
    formProfile.addEventListener("submit", async (e) => {
      e.preventDefault();

      const name = formProfile.name.value.trim();
      const email = formProfile.email.value.trim();
      const password = formProfile.password.value.trim();

      if (!name || !email) {
        UI.toast("Nama dan email wajib diisi", "error");
        return;
      }

      try {
        const payload = { action: 'update_info', name, email };
        if (password) {
          payload.password = password;
        }

        const response = await fetch(`${window.APP_BASE_URL}/api/profile.php`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
          },
          body: JSON.stringify(payload)
        });

        if (!response.ok) {
          const err = await response.json();
          throw new Error(err.error || 'Failed to update profile');
        }

        UI.toast("Profil administrator berhasil diperbarui");

        // Clear password field
        formProfile.password.value = '';

        // Reload profile
        setTimeout(() => window.location.reload(), 1500);
      } catch (err) {
        console.error('Error updating profile:', err);
        UI.toast(err.message || 'Gagal memperbarui profil', 'error');
      }
    });
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Handler Konfigurasi Platform Lokal (Simpan & Restore localStorage)
  // Input   : Event submit #form-platform-config & key localStorage 'sb.admin.config'
  // Proses  : Menyimpan preferensi platform ke localStorage (belum persisten DB) dan memulihkan nilai tersimpan saat halaman dibuka
  // Output  : State konfigurasi platform tersimpan/terpulihkan di localStorage browser
  // ------------------------------------------------------------------------
  const formConfig = document.getElementById("form-platform-config");
  if (formConfig) {
    formConfig.addEventListener("submit", (e) => {
      e.preventDefault();

      // Simpan sementara ke localStorage (untuk fase mendatang akan ke DB) — key: sb.admin.config
      const config = {
        site_name: formConfig.site_name.value.trim(),
        max_evidence: Number(formConfig.max_evidence.value),
        default_visibility: formConfig.default_visibility.value,
        registration_open: formConfig.registration_open.checked,
      };

      localStorage.setItem("sb.admin.config", JSON.stringify(config));
      UI.toast("Konfigurasi platform disimpan (lokal)");
    });

    // Load saved config if any — pulihkan isi form dari localStorage (diabaikan bila JSON rusak)
    const saved = localStorage.getItem("sb.admin.config");
    if (saved) {
      try {
        const cfg = JSON.parse(saved);
        if (cfg.site_name) formConfig.site_name.value = cfg.site_name;
        if (cfg.max_evidence) formConfig.max_evidence.value = cfg.max_evidence;
        if (cfg.default_visibility) formConfig.default_visibility.value = cfg.default_visibility;
        if (typeof cfg.registration_open === "boolean") formConfig.registration_open.checked = cfg.registration_open;
      } catch {}
    }
  }
});
