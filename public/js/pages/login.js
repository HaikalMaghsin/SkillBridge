// @frontend-doc
// @cari: role=public | modul=Auth · Login | file=login.js | topik=form autentikasi, toggle kata sandi, wajib isi email, pesan kesalahan toast, ikon mata, aria-pressed, validasi submit, domcontentloaded
// =============================================================================
// login.js — validasi sisi klien form login + toggle lihat kata sandi
// =============================================================================
// Deskripsi : Skrip halaman login. Memvalidasi email & kata sandi sudah terisi
//             sebelum form dikirim, dan menangani tombol tampil/sembunyi kata
//             sandi. Dipakai pada halaman login publik SkillBridge.
// Role      : public
// Dipanggil  : dimuat oleh halaman login (layout auth/login)
// Bergantung : UI.toast (public/js), elemen form#login-form, input#password
// Catatan   : Tidak mencegah submit; verifikasi CSRF + kredensial dilakukan
//             server-side oleh login.php. Toggle butuh [data-password-toggle].
// =============================================================================

// ==== Inisialisasi Halaman Login ====
// Jalankan setelah DOM siap; berhenti bila form login tidak ada di halaman ini.
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("login-form");
  if (!form) return;

  // ==== Validasi Submit ====
  // Handler submit: pastikan email & kata sandi terisi; batalkan kirim + toast bila kosong.
  form.addEventListener("submit", (e) => {
    const email = form.email.value.trim();
    const password = form.password.value;

    if (!email || !password) {
      e.preventDefault();
      UI.toast("Email and password required");
    }
  });

  // ==== Toggle Tampil/Sembunyi Kata Sandi ====
  // Tombol [data-password-toggle]: alihkan type input password<->text, tukar ikon
  // mata, dan perbarui aria-pressed/aria-label/title untuk aksesibilitas.
  const toggleBtn = form.querySelector("[data-password-toggle]");
  if (toggleBtn) {
    toggleBtn.addEventListener("click", (e) => {
      e.preventDefault();
      const input = document.getElementById("password");
      if (!input) return;
      const isHidden = input.type === "password";
      input.type = isHidden ? "text" : "password";
      const eye = toggleBtn.querySelector('.icon-eye');
      const eyeOff = toggleBtn.querySelector('.icon-eye-off');
      if (eye) eye.style.display = isHidden ? 'none' : 'block';
      if (eyeOff) eyeOff.style.display = isHidden ? 'block' : 'none';
      toggleBtn.setAttribute("aria-pressed", isHidden ? "true" : "false");
      toggleBtn.setAttribute("aria-label", isHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
      toggleBtn.setAttribute("title", isHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
    });
  }
});
