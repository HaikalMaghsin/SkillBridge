// @frontend-doc
// @cari: role=admin | modul=Pengaturan Sistem | file=admin-settings.js | topik=form-admin-profile, form-platform-config, profile.php, localstorage, sb.admin.config, site_name, max_evidence, registration_open
// =============================================================================
// admin-settings.js — halaman pengaturan sistem (Admin Console)
// =============================================================================
// Deskripsi : Mengisi form profil admin dari API, menyimpan perubahan nama/email
//             password ke /api/profile.php, dan menyimpan konfigurasi platform
//             ke localStorage (belum persisten ke database).
// Role      : admin
// Dipanggil  : halaman admin settings (include layout admin)
// Bergantung : window.APP_BASE_URL, UI.toast (public/js/ui.js), meta[name="csrf-token"]
// Catatan   : /api/profile.php GET = baca profil, POST action=update_info = simpan profil.
//             Konfigurasi platform masih placeholder lokal (key localStorage: sb.admin.config).
// =============================================================================

// ==== Bootstrap Halaman ====
document.addEventListener("DOMContentLoaded", async () => {
  // ==== Muat Profil Admin Awal ====
  // Muat profil admin aktif dari API untuk mengisi form awal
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

  // ==== Form Profil Admin ====
  // Handler simpan perubahan nama, email, dan password admin ke database (/api/profile.php)
  // Parameter: event submit form; Efek: POST action=update_info lalu reload halaman.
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

  // ==== Form Konfigurasi Platform ====
  // Handler konfigurasi platform (untuk fase mendatang - saat ini hanya UI)
  // Simpan: site_name, max_evidence, default_visibility, registration_open ke localStorage.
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
