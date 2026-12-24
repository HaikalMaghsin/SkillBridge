/*
|==========================================================================
| FITUR        : Validasi Sisi Klien Form Registrasi Perusahaan / HR
| ROLE         : HR (Publik)
| LAYER        : Frontend JS
| FILE         : public/js/pages/register-hr.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/register-hr.php
| MEMANGGIL    : UI.toast (opsional), window.togglePasswordVisibility (opsional)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Inisialisasi listener DOMContentLoaded & pencarian form#register-hr-form
|   2. Validasi submit (field bertanda * wajib terisi & kata sandi >= 8 char)
|   3. Handler toggle visibilitas kata sandi (delegasi global / fallback manual)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi Listener Halaman Registrasi HR
// Input   : Event DOMContentLoaded & elemen #register-hr-form
// Proses  : Memastikan form tersedia sebelum memasang event listener
// Output  : Pendaftaran handler submit dan toggle password
// ------------------------------------------------------------------------
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("register-hr-form");
  if (!form) return;

  // ------------------------------------------------------------------------
  // [TAHAP 2] Validasi Submit Form Registrasi HR
  // Input   : Nilai company_name, industry, name, email, dan password
  // Proses  : Membatalkan submit dan menampilkan toast/alert bila ada kolom
  //           wajib yang kosong atau panjang sandi < 8 karakter
  // Output  : Form dikirim POST ke register-hr.php atau dibatalkan
  // ------------------------------------------------------------------------
  form.addEventListener("submit", (e) => {
    const compName = form.company_name?.value.trim();
    const industry = form.industry?.value.trim();
    const name = form.name?.value.trim();
    const email = form.email?.value.trim();
    const password = form.password?.value;

    // Validasi field wajib: batalkan submit bila ada yang kosong.
    if (!compName || !industry || !name || !email || !password) {
      e.preventDefault();
      if (typeof UI !== "undefined" && UI.toast) {
        UI.toast("Semua kolom bertanda bintang (*) wajib diisi.");
      } else {
        alert("Semua kolom bertanda bintang (*) wajib diisi.");
      }
      return;
    }

    // Validasi panjang kata sandi minimal 8 karakter.
    if (password.length < 8) {
      e.preventDefault();
      if (typeof UI !== "undefined" && UI.toast) {
        UI.toast("Kata sandi minimal harus 8 karakter.");
      } else {
        alert("Kata sandi minimal harus 8 karakter.");
      }
    }
  });

  // ------------------------------------------------------------------------
  // [TAHAP 3] Handler Toggle Visibilitas Kata Sandi
  // Input   : Klik pada [data-password-toggle] atau .password-toggle-btn
  // Proses  : Memanggil window.togglePasswordVisibility jika ada, atau fallback
  //           mengganti tipe input, ikon mata, serta atribut ARIA
  // Output  : Perubahan visibilitas input password di DOM
  // ------------------------------------------------------------------------
  const toggleBtn = form.querySelector("[data-password-toggle], .password-toggle-btn");
  if (toggleBtn) {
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
