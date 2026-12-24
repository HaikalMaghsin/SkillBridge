<?php
/*
|==========================================================================
| FITUR        : Halaman Pengaturan Sistem & Profil Admin
| ROLE         : Admin
| LAYER        : Page Shell
| FILE         : public/admin/settings.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Route langsung /public/admin/settings.php (sidebar admin)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/admin_sidebar.php,
|                includes/layouts/admin_header.php,
|                includes/layouts/admin_footer.php,
|                public/js/pages/admin-settings.js
| TABEL DB     : Tidak langsung ke DB (profil via /api/profile.php; config lokal)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap autentikasi admin (check_auth) & konfigurasi metadata halaman
|   2. Render layout head & sidebar navigasi admin
|   3. Render workspace pengaturan (form profil admin, form config platform, strip keamanan)
|   4. Script inline toggle visibilitas password & include footer konsol admin
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Autentikasi Admin & Konfigurasi Metadata Halaman
// Input   : Sesi user aktif
// Proses  : Memvalidasi role 'admin' via check_auth('admin') dan menyiapkan metadata layout & $page_script
// Output  : Variabel layout siap dipakai partial head/sidebar/footer
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

// Proteksi halaman: wajib login sebagai admin
check_auth('admin');

// Konfigurasi layout & script halaman pengaturan
$page_title = 'Pengaturan Sistem · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'settings';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="settings"';
$page_script = 'admin-settings.js';

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Sidebar Navigasi Admin
// Input   : Metadata halaman ($page_title, $admin_page, $body_class)
// Proses  : Meng-include partial head.php dan admin_sidebar.php
// Output  : Output awal dokumen HTML dan sidebar admin
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ------------------------------------------------------------------------
         [TAHAP 3] Render Workspace Pengaturan Sistem (Profil, Config, Info Keamanan)
         Input   : Form #form-admin-profile dan #form-platform-config
         Proses  : Merender admin_header.php, kartu profil administrator, kartu konfigurasi platform, dan strip catatan keamanan
         Output  : Kerangka halaman pengaturan sistem siap dikontrol admin-settings.js
         ------------------------------------------------------------------------ -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">
      <!-- ==== Page Heading ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Konfigurasi</p>
          <h1 class="admin-page-title">Pengaturan Sistem</h1>
          <p class="admin-page-desc">Pengaturan akun administrator dan konfigurasi platform SkillBridge.</p>
        </div>
      </div>

      <!-- ==== Kartu Profil Administrator ==== -->
      <!-- Profil administrator -->
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <p class="admin-card-title">Profil Administrator</p>
            <p class="admin-card-sub">Informasi akun Admin yang sedang aktif.</p>
          </div>
        </div>
        <form id="form-admin-profile">
          <div class="field">
            <label for="set-name">Nama lengkap</label>
            <input type="text" id="set-name" name="name" value="" required />
          </div>
          <div class="field">
            <label for="set-email">Email</label>
            <input type="email" id="set-email" name="email" value="" required />
          </div>
          <div class="field">
            <label for="set-password">Password baru</label>
            <!-- Input password + tombol toggle tampil/sembunyikan (JS: togglePasswordVisibility) -->
            <div class="password-input-wrap" style="position: relative; display: flex; align-items: center; width: 100%;">
              <input type="password" id="set-password" name="password" placeholder="Biarkan kosong jika tidak diubah" minlength="8" style="width: 100%; padding-right: 44px; box-sizing: border-box;" />
              <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('set-password', this)" data-password-toggle="set-password" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; margin: 0; border: none !important; outline: none !important; background: transparent !important; box-shadow: none !important; -webkit-appearance: none; appearance: none; cursor: pointer; color: #64748b; z-index: 2; border-radius: 6px;">
                <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: block; pointer-events: none;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none; pointer-events: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>
            <small style="color: #6b7280; font-size: 13px;">Minimal 8 karakter jika ingin diubah</small>
          </div>
        </form>
        <div class="row-end" style="display:flex;justify-content:flex-end">
          <!-- Submit form profil admin (terhubung via atribut form) -->
          <button class="btn btn-primary" type="submit" form="form-admin-profile">Simpan Perubahan</button>
        </div>
      </div>

      <!-- ==== Kartu Konfigurasi Platform ==== -->
      <!-- Konfigurasi platform -->
      <div class="admin-card">
        <div class="admin-card-head">
          <div>
            <p class="admin-card-title">Konfigurasi Platform</p>
            <p class="admin-card-sub">Preferensi umum yang berlaku untuk seluruh pengguna.</p>
          </div>
        </div>
        <form id="form-platform-config">
          <div class="field">
            <label for="set-sitename">Nama platform</label>
            <input type="text" id="set-sitename" name="site_name" value="SkillBridge" />
          </div>
          <div class="field">
            <label for="set-maxevidence">Batas maksimum evidence per pengguna</label>
            <input type="number" id="set-maxevidence" name="max_evidence" value="50" min="1" max="500" />
          </div>
          <div class="field">
            <label for="set-visibility">Visibilitas portofolio default</label>
            <select id="set-visibility" name="default_visibility">
              <option value="private">Private</option>
              <option value="public">Public</option>
            </select>
          </div>
          <div class="field" style="display:flex;align-items:center;gap:10px;margin-bottom:16px">
            <input type="checkbox" id="set-registration" name="registration_open" checked style="width:auto" />
            <label for="set-registration" style="margin:0">Buka pendaftaran pengguna baru</label>
          </div>
        </form>
        <div style="display:flex;justify-content:flex-end">
          <!-- Submit form konfigurasi platform (terhubung via atribut form) -->
          <button class="btn btn-primary" type="submit" form="form-platform-config">Simpan Konfigurasi</button>
        </div>
      </div>

      <!-- ==== Info Keamanan ==== -->
      <!-- Info keamanan -->
      <div class="admin-welcome-strip">
        <div class="admin-welcome-icon">
          <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"
            stroke-linecap="round" stroke-linejoin="round">
            <path d="M10 2L3 5.5v5c0 4 3 7.5 7 8.5 4-1 7-4.5 7-8.5v-5L10 2z" />
            <path d="M7 10l2.5 2.5L14 8" />
          </svg>
        </div>
        <div class="admin-welcome-text">
          <strong>Catatan keamanan</strong>
          <span>Pembatasan peran di sisi klien hanya untuk prototipe. Otorisasi wajib ditegakkan di server.</span>
        </div>
      </div>
    </main>

    <script>
      // ------------------------------------------------------------------------
      // [TAHAP 4] Script Inline Toggle Password & Footer Konsol Admin
      // Input   : inputId dan elemen tombol toggle password
      // Proses  : Mengalihkan tipe input password/text, memperbarui ikon mata + ARIA, lalu meng-include admin_footer.php
      // Output  : Helper global window.togglePasswordVisibility dan penutup HTML admin
      // ------------------------------------------------------------------------
      function togglePasswordVisibility(inputId, btn) {
        var input = null;
        if (btn && btn.closest) {
          var wrap = btn.closest('.password-input-wrap');
          if (wrap) input = wrap.querySelector('input');
        }
        if (!input && inputId) {
          input = document.getElementById(inputId);
        }
        if (!input) return;
        var isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        if (btn) {
          var eye = btn.querySelector('.icon-eye');
          var eyeOff = btn.querySelector('.icon-eye-off');
          if (eye) eye.style.display = isPassword ? 'none' : 'block';
          if (eyeOff) eyeOff.style.display = isPassword ? 'block' : 'none';
          btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
          btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
          btn.setAttribute('title', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }
      }
      window.togglePasswordVisibility = togglePasswordVisibility;
    </script>
<?php // ==== Include Footer Layout ====
require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>