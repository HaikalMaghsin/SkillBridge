<?php
/*
|==========================================================================
| FITUR        : Halaman Login Multi-Role (Mahasiswa, HR, Admin)
| ROLE         : Shared: Mahasiswa/HR/Admin (Publik)
| LAYER        : Page Shell
| FILE         : public/login.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /login.php & redirect dari auth guard
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                public/js/ui.js, public/js/api.js, public/js/pages/login.js
| TABEL DB     : Tidak langsung ke DB (delegasi ke attempt_login di auth.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth & guard redirect jika pengguna sudah login
|   2. Pemrosesan POST login (mendukung form HTML & JSON) + validasi CSRF
|   3. Render layout head & markup kartu form login (+ panel demo opsional)
|   4. Skrip inline toggle visibilitas password & pemuatan bundle JS login
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Sudah Login, & Metadata Halaman
// Input   : Sesi aktif melalui is_logged_in()
// Proses  : Jika sudah login langsung diarahkan ke dashboard sesuai role;
//           jika belum, menyiapkan variabel judul, role publik, dan $error
// Output  : Redirect (jika sudah login) atau konfigurasi siap render
// ------------------------------------------------------------------------
require_once __DIR__ . '/../includes/auth/auth.php';

if (is_logged_in()) {
    redirect_to_dashboard(get_user_role());
}

$page_title = 'Login · SkillBridge';
$role = 'public';
$path_prefix = '';
$error = '';

// ------------------------------------------------------------------------
// [TAHAP 2] Pemrosesan POST Login (Form & JSON) + Verifikasi CSRF
// Input   : $_POST['email'/'password'] atau JSON body + token CSRF
// Proses  : Memverifikasi CSRF, validasi field wajib, memanggil attempt_login(),
//           lalu mengembalikan JSON response atau redirect_to_dashboard()
// Output  : JSON response / HTTP Redirect / string $error untuk tampilan form
// ------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true) ?? [];
        $email = $json['email'] ?? '';
        $password = $json['password'] ?? '';
        $isJson = true;
    } else {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $isJson = false;
    }

    if (!csrf_verify()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $result = attempt_login($email, $password);
        if ($result['success']) {
            if ($isJson) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'role' => $result['role'],
                    'message' => 'Login berhasil'
                ]);
                exit;
            }
            redirect_to_dashboard($result['role'], $path_prefix);
        } elseif (($result['error'] ?? '') === 'unavailable') {
            $error = 'Layanan login sedang tidak tersedia. Coba lagi beberapa saat lagi.';
        } else {
            if ($isJson) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Email atau kata sandi tidak valid.']);
                exit;
            }
            $error = 'Email atau kata sandi tidak valid.';
        }
    }
}

// ------------------------------------------------------------------------
// [TAHAP 3] Render Layout Head & Markup Kartu Form Login
// Input   : $page_title, $error, csrf_token(), status demo_mode()
// Proses  : Meng-include head.php lalu merender form login, pesan error,
//           tombol akses cepat demo (jika aktif), dan tautan registrasi/lupa sandi
// Output  : Dokumen HTML halaman login
// ------------------------------------------------------------------------
require_once __DIR__ . '/../includes/layouts/head.php';
?>
    <main class="auth-main">
      <article class="auth-card card">
        <!-- ==== Logo & Judul ==== -->
        <div class="auth-logo">
          <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--primary); color: #fff; display: grid; place-items: center; font-size: 18px; font-weight: 800">S</div>
          <span>SkillBridge</span>
        </div>

        <h1 style="font-size: 28px; font-weight: 700; text-align: center; margin-bottom: 8px">Welcome back</h1>
        <p style="text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 20px">Sign in to your account to continue building your portfolio.</p>

        <!-- ==== Pesan Error ==== -->
        <?php if (!empty($error)): ?>
          <div style="background: #FEF2F2; color: #991B1B; border: 1px solid #F87171; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px;">
            <?= e($error) ?>
          </div>
        <?php endif; ?>

        <!-- ==== Akses Cepat Demo (hanya saat APP_DEMO=1) ==== -->
        <?php if (demo_mode()): ?>
        <!-- Pengalih role demo: hanya tampil saat APP_DEMO=1 -->
        <div style="background: var(--surface-subtle, #f8fafc); border: 1px dashed var(--border-light, #cbd5e1); border-radius: 8px; padding: 12px; margin-bottom: 20px;">
          <p style="font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px;">Akses Cepat Demo Role:</p>
          <div style="display: flex; gap: 6px; flex-wrap: wrap;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="setDemo('jhondoe@gmail.com', 'password123')">Mahasiswa</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="setDemo('hr@techindonesia.com', 'password123')">HR / Recruiter</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="setDemo('admin@skillbridge.id', 'password123')">Admin</button>
          </div>
        </div>
        <script>
          // Isi otomatis field email & password dari tombol demo.
          // Parameter: email (string), pass (string).
          function setDemo(email, pass) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = pass;
          }
        </script>
        <?php endif; ?>

        <!-- ==== Form Login ==== -->
        <form id="login-form" method="POST" action="<?= e(base_url('login.php')) ?>" style="display: grid; gap: 16px">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

          <div class="field">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>" />
          </div>

          <div class="field">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
              <label for="password" style="margin-bottom: 0;">Password</label>
              <a href="forgot-password.php" style="font-size: 13px; color: var(--primary); text-decoration: none; font-weight: 500;">Lupa password?</a>
            </div>
            <div class="password-input-wrap" style="position: relative; display: flex; align-items: center; width: 100%;">
              <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password" style="width: 100%; padding-right: 44px; box-sizing: border-box;" />
              <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; margin: 0; border: none !important; outline: none !important; background: transparent !important; box-shadow: none !important; -webkit-appearance: none; appearance: none; cursor: pointer; color: #64748b; z-index: 2; border-radius: 6px;">
                <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: block; pointer-events: none;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none; pointer-events: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="height: 44px">Sign In</button>
        </form>

        <!-- ==== Tautan Registrasi ==== -->
        <p style="text-align: center; font-size: 14px; color: var(--text-muted); margin-top: 20px">
          Don't have an account?
          <a href="register.php" style="color: var(--primary); font-weight: 700; text-decoration: none">Register now</a>
        </p>

        <!-- ==== Tautan Registrasi HR ==== -->
        <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--border-light, #e2e8f0); text-align: center;">
          <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Ingin bergabung sebagai mitra rekrutmen?</p>
          <a href="register-hr.php" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; color: var(--primary); font-weight: 600; font-size: 13px; text-decoration: none;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M9 8h1M9 12h1M9 16h1M14 8h1M14 12h1M14 16h1M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>
            Daftar Akun Perusahaan / HR &rarr;
          </a>
        </div>
      </article>
    </main>

    <!-- [TAHAP 4] Skrip Inline Toggle Visibilitas Password & Bundle JS Halaman -->
    <script>
      // Toggle tipe input password <-> text dan tukar ikon mata.
      // Parameter: inputId (id input), btn (tombol toggle, opsional).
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
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/pages/login.js')) ?>"></script>
  </body>
</html>
