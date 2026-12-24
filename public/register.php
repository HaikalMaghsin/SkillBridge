<?php
/*
|==========================================================================
| FITUR        : Halaman Registrasi Akun Mahasiswa Baru
| ROLE         : Mahasiswa (Publik)
| LAYER        : Page Shell
| FILE         : public/register.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /register.php & ditautkan dari login.php
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                public/js/ui.js, public/js/api.js, public/js/pages/register.js
| TABEL DB     : users (INSERT), student_profiles (INSERT)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth, guard redirect jika sudah login, & metadata halaman
|   2. Validasi input POST registrasi (CSRF, panjang, format email, sandi 8-72)
|   3. Transaksi PDO pembuatan akun (INSERT users + student_profiles) & auto-login
|   4. Render layout head, markup kartu form registrasi, & bundle skrip
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Sesi, & Metadata Halaman
// Input   : Sesi pengguna aktif (is_logged_in)
// Proses  : Mengalihkan pengguna yang sudah login ke dashboard role-nya;
//           menyiapkan $page_title, $role, $path_prefix, dan $error
// Output  : Redirect (jika sudah login) atau state awal halaman registrasi
// ------------------------------------------------------------------------
require_once __DIR__ . '/../includes/auth/auth.php';

if (is_logged_in()) {
    redirect_to_dashboard(get_user_role());
}

$page_title = 'Register · SkillBridge';  // judul tab dokumen
$role = 'public';                        // akses publik
$path_prefix = '';                       // halaman di root public/
$error = '';                             // pesan error form (string kosong = tidak ada)

// ------------------------------------------------------------------------
// [TAHAP 2] Validasi Input POST Registrasi
// Input   : $_POST['name'], $_POST['email'], $_POST['password'], CSRF token
// Proses  : Menormalisasi input lalu memeriksa CSRF, field wajib, batas
//           karakter nama/email, format email, dan panjang sandi 8-72 byte
// Output  : $error terisi jika gagal, atau lanjut ke Tahap 3
// ------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil & normalisasi input: name dipangkas, email lowercase + dipangkas.
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // Rantai validasi berurutan: CSRF, field kosong, panjang, format email, panjang sandi.
    if (!csrf_verify()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($name === '' || $email === '' || $password === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (mb_strlen($name) > 100 || strlen($email) > 150) {
        $error = 'Nama maksimal 100 karakter dan email maksimal 150 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Kata sandi minimal harus 8 karakter.';
    } elseif (strlen($password) > 72) {
        // bcrypt hanya memakai 72 byte pertama
        $error = 'Kata sandi maksimal 72 karakter.';
    } else {
        // ------------------------------------------------------------------------
        // [TAHAP 3] Transaksi PDO Pembuatan Akun Mahasiswa & Auto-Login
        // Input   : $name, $email, $password tervalidasi
        // Proses  : Membuka transaksi PDO, menyisipkan baris ke users (role='user')
        //           dan student_profiles, commit, lalu memanggil attempt_login()
        //           dan menangani pelanggaran unik email (PG SQLSTATE 23505)
        // Output  : Redirect ke dashboard mahasiswa / login.php atau pesan $error
        // ------------------------------------------------------------------------
        $pdo = get_db_connection();
        if (!$pdo) {
            $error = 'Layanan pendaftaran sedang tidak tersedia. Coba lagi beberapa saat lagi.';
        } else {
            try {
                $pdo->beginTransaction();
                // password_hash: PASSWORD_DEFAULT (bcrypt). RETURNING id -> id user baru.
                $ins = $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, role)
                     VALUES (:name, :email, :hash, :role) RETURNING id'
                );
                $ins->execute([
                    ':name'  => $name,
                    ':email' => $email,
                    ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                    ':role'  => app_role_to_db_role('mahasiswa'), // 'user'
                ]);
                $user_id = (int) $ins->fetchColumn();

                // Setiap mahasiswa punya satu baris profil (target karier diisi kemudian).
                $pdo->prepare('INSERT INTO student_profiles (user_id) VALUES (:id)')
                    ->execute([':id' => $user_id]);
                $pdo->commit();

                // Setelah akun dibuat, coba auto-login lalu redirect ke dashboard.
                $result = attempt_login($email, $password);
                if ($result['success']) {
                    redirect_to_dashboard($result['role'], $path_prefix);
                }
                // Fallback bila auto-login gagal: kembali ke halaman login.
                header('Location: ' . base_url('login.php'));
                exit;
            } catch (PDOException $e) {
                // Batalkan transaksi bila masih berjalan.
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e->getCode() === '23505') { // unique_violation (email)
                    $error = 'Email ini sudah terdaftar. Silakan login.';
                } else {
                    // Log detail server-side, tampilkan pesan generik ke pengguna.
                    error_log('Register error: ' . $e->getMessage());
                    $error = 'Terjadi kesalahan sistem saat mendaftar.';
                }
            }
        }
    }
}

// ------------------------------------------------------------------------
// [TAHAP 4] Render Layout Head, Form Registrasi, & Bundle Skrip
// Input   : $page_title, $error, csrf_token(), nilai $_POST sebelumnya
// Proses  : Meng-include head.php lalu mencetak form registrasi, skrip
//           toggle visibilitas sandi, dan ui.js/api.js/pages/register.js
// Output  : Dokumen HTML halaman registrasi
// ------------------------------------------------------------------------
require_once __DIR__ . '/../includes/layouts/head.php';
?>
    <!-- ==== Kartu Registrasi ==== -->
    <main class="auth-main">
      <article class="auth-card card">
        <!-- ==== Logo & Judul ==== -->
        <div class="auth-logo">
          <div style="width: 32px; height: 32px; border-radius: 8px; background: var(--primary); color: #fff; display: grid; place-items: center; font-size: 18px; font-weight: 800">S</div>
          <span>SkillBridge</span>
        </div>

        <h1 style="font-size: 28px; font-weight: 700; text-align: center; margin-bottom: 8px">Create account</h1>
        <p style="text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 24px">Start tracking your skills and building evidence.</p>

        <!-- ==== Pesan Error Validasi ==== -->
        <?php if (!empty($error)): ?>
          <div style="background: #FEF2F2; color: #991B1B; border: 1px solid #F87171; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 16px;">
            <?= e($error) ?>
          </div>
        <?php endif; ?>

        <!-- ==== Form Registrasi (CSRF token + field nama/email/sandi) ==== -->
        <form id="register-form" method="POST" action="<?= e(base_url('register.php')) ?>" style="display: grid; gap: 16px">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

          <!-- Field: Nama lengkap (nilai dipertahankan saat re-render) -->
          <div class="field">
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" placeholder="Jhon Doe" required maxlength="100" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>" />
          </div>

          <!-- Field: Email -->
          <div class="field">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required maxlength="150" autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>" />
          </div>

          <!-- Field: Kata sandi + tombol toggle visibilitas (ikon mata) -->
          <div class="field">
            <label for="password">Password</label>
            <div class="password-input-wrap" style="position: relative; display: flex; align-items: center; width: 100%;">
              <input type="password" id="password" name="password" placeholder="At least 8 characters" minlength="8" maxlength="72" required autocomplete="new-password" style="width: 100%; padding-right: 44px; box-sizing: border-box;" />
              <button type="button" class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false" title="Tampilkan kata sandi" style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; margin: 0; border: none !important; outline: none !important; background: transparent !important; box-shadow: none !important; -webkit-appearance: none; appearance: none; cursor: pointer; color: #64748b; z-index: 2; border-radius: 6px;">
                <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: block; pointer-events: none;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="icon-eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none; pointer-events: none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; height: 44px">Create Account</button>
        </form>

        <!-- ==== Tautan ke halaman Login ==== -->
        <p style="text-align: center; font-size: 14px; color: var(--text-muted); margin-top: 20px">
          Already have an account?
          <a href="login.php" style="color: var(--primary); font-weight: 700; text-decoration: none">Sign in</a>
        </p>

        <!-- ==== Tautan registrasi HR / Perusahaan ==== -->
        <div style="margin-top: 20px; padding-top: 16px; border-top: 1px solid var(--border-light, #e2e8f0); text-align: center;">
          <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 6px;">Merekrut talenta mahasiswa untuk perusahaan Anda?</p>
          <a href="register-hr.php" style="display: inline-flex; align-items: center; justify-content: center; gap: 6px; color: var(--primary); font-weight: 700; font-size: 13px; text-decoration: none;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M9 8h1M9 12h1M9 16h1M14 8h1M14 12h1M14 16h1M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>
            Daftar sebagai Perusahaan / HR &rarr;
          </a>
        </div>
      </article>
    </main>

    <!-- ==== Script inline: toggle visibilitas kata sandi ==== -->
    <script>
      // Toggle tampil/sembunyi kata sandi pada input field.
      // Param: inputId (id input fallback), btn (tombol toggle, sumber wrapper .password-input-wrap).
      // Return: void.
      function togglePasswordVisibility(inputId, btn) {
        var input = null;
        // Cari input di dalam wrapper tombol bila memungkinkan.
        if (btn && btn.closest) {
          var wrap = btn.closest('.password-input-wrap');
          if (wrap) input = wrap.querySelector('input');
        }
        // Fallback: ambil input berdasarkan id.
        if (!input && inputId) {
          input = document.getElementById(inputId);
        }
        if (!input) return;
        // Bolak-balik tipe input antara password <-> text.
        var isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        if (btn) {
          // Tukar ikon mata dan perbarui atribut aksesibilitas.
          var eye = btn.querySelector('.icon-eye');
          var eyeOff = btn.querySelector('.icon-eye-off');
          if (eye) eye.style.display = isPassword ? 'none' : 'block';
          if (eyeOff) eyeOff.style.display = isPassword ? 'block' : 'none';
          btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
          btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
          btn.setAttribute('title', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }
      }
      // Ekspos ke global agar dapat dipanggil dari atribut onclick.
      window.togglePasswordVisibility = togglePasswordVisibility;
    </script>
    <!-- ==== Bundle script halaman ==== -->
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/pages/register.js')) ?>"></script>
  </body>
</html>
