/*
|==========================================================================
| FITUR        : Validasi Sisi Klien Form Registrasi & Toggle Visibilitas Sandi
| ROLE         : Mahasiswa (Publik)
| LAYER        : Frontend JS
| FILE         : public/js/pages/register.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/register.php
| MEMANGGIL    : UI.toast (public/js/ui.js), window.togglePasswordVisibility (opsional)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Inisialisasi listener DOMContentLoaded & pencarian form#register-form
|   2. Validasi sisi klien saat submit form (cek wajib isi & sandi >= 8 char)
|   3. Handler toggle tampil/sembunyi kata sandi (delegasi global / fallback manual)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi Listener Halaman Registrasi
// Input   : Event DOMContentLoaded & elemen DOM #register-form
// Proses  : Memastikan form#register-form ada sebelum memasang event listener
// Output  : Pendaftaran listener submit dan klik tombol toggle sandi
// ------------------------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("register-form");
  if (!form) return;

  // ------------------------------------------------------------------------
  // [TAHAP 2] Validasi Submit Form Registrasi
  // Input   : Nilai name, email, dan password pada form#register-form
  // Proses  : Membatalkan submit dan menampilkan UI.toast bila ada field
  //           kosong atau panjang password kurang dari 8 karakter
  // Output  : Form dikirim via POST ke register.php atau dibatalkan
  // ------------------------------------------------------------------------
  form.addEventListener("submit", (e) => {
    const name = form.name.value.trim();
    const email = form.email.value.trim();
    const password = form.password.value;

    if (!name || !email || !password) {
      e.preventDefault();
      UI.toast("All fields are required");
      return;
    }

    if (password.length < 8) {
      e.preventDefault();
      UI.toast("Password must be at least 8 characters");
    }
  });

  // ------------------------------------------------------------------------
  // [TAHAP 3] Handler Toggle Visibilitas Kata Sandi
  // Input   : Klik pada [data-password-toggle] atau .password-toggle-btn
  // Proses  : Memanggil window.togglePasswordVisibility bila tersedia, atau
  //           fallback mengganti tipe input, ikon mata, serta atribut ARIA
  // Output  : Perubahan visibilitas input password pada DOM
  // ------------------------------------------------------------------------
  const toggleBtn = form.querySelector("[data-password-toggle], .password-toggle-btn");
  if (toggleBtn) {
    // Handler klik tombol: pakai window.togglePasswordVisibility bila tersedia,
    // jika tidak lakukan fallback manual (ganti tipe input + ikon + atribut a11y).
    // Parameter: e (MouseEvent) — selalu dicegah default-nya.
    // Nilai balik: -
    toggleBtn.addEventListener("click", (e) => {
      e.preventDefault();
      if (typeof window.togglePasswordVisibility === "function") {
        window.togglePasswordVisibility("password", toggleBtn);
      } else {
        const input = document.getElementById("password") || form.querySelector("input[name='password']");
        if (!input) return;
        const isHidden = input.type === "password";
        input.type = isHidden ? "text" : "password";
        const eye = toggleBtn.querySelector(".icon-eye");
        const eyeOff = toggleBtn.querySelector(".icon-eye-off");
        if (eye) eye.style.display = isHidden ? "none" : "block";
        if (eyeOff) eyeOff.style.display = isHidden ? "block" : "none";
        toggleBtn.setAttribute("aria-pressed", isHidden ? "true" : "false");
        toggleBtn.setAttribute("aria-label", isHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
        toggleBtn.setAttribute("title", isHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi");
      }
    });
  }
});
