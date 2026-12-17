/*
|==========================================================================
| FITUR        : Validasi Sisi Klien Form Login & Toggle Visibilitas Sandi
| ROLE         : Shared: Mahasiswa/HR/Admin (Publik)
| LAYER        : Frontend JS
| FILE         : public/js/pages/login.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/login.php
| MEMANGGIL    : UI.toast (public/js/ui.js)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Inisialisasi listener DOMContentLoaded & pencarian form#login-form
|   2. Validasi sisi klien saat submit form (cek email & password tidak kosong)
|   3. Handler toggle tampil/sembunyi kata sandi pada tombol [data-password-toggle]
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi Listener Halaman Login
// Input   : Event DOMContentLoaded & elemen DOM #login-form
// Proses  : Memastikan form#login-form tersedia sebelum mendaftarkan handler
// Output  : Pendaftaran event listener submit dan klik toggle password
// ------------------------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("login-form");
  if (!form) return;

  // ------------------------------------------------------------------------
  // [TAHAP 2] Validasi Submit Form Login
  // Input   : Nilai input email & password dari form#login-form
  // Proses  : Mencegah submit dan menampilkan UI.toast bila salah satu kosong
  // Output  : Form diteruskan ke login.php (jika valid) atau dibatalkan
  // ------------------------------------------------------------------------
  form.addEventListener("submit", (e) => {
    const email = form.email.value.trim();
    const password = form.password.value;

    if (!email || !password) {
      e.preventDefault();
      UI.toast("Email and password required");
    }
  });

  // ------------------------------------------------------------------------
  // [TAHAP 3] Toggle Tampil/Sembunyi Kata Sandi
  // Input   : Klik pada tombol [data-password-toggle]
  // Proses  : Mengubah tipe input#password antara password <-> text, menukar
  //           ikon .icon-eye/.icon-eye-off, dan memperbarui atribut ARIA
  // Output  : Perubahan visibilitas input password di DOM
  // ------------------------------------------------------------------------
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
