// @frontend-doc
// @cari: role=public | modul=Auth · Registrasi Mahasiswa | file=register.js | topik=form pendaftaran akun, validasi field wajib, panjang kata sandi minimal, toggle visibilitas sandi, password-toggle-btn, pesan kesalahan toast, fallback toggle manual, atribut aksesibilitas
// =============================================================================
// register.js — validasi sisi klien form pendaftaran akun.
// =============================================================================
// Deskripsi : Menangani submit form registrasi (validasi field wajib & panjang
//             kata sandi) dan toggle show/hide kata sandi. Validasi di sini
//             hanya untuk UX; validasi & penyimpanan resmi di register.php.
// Role      : public
// Dipanggil  : dimuat oleh halaman register.php (public/register.php)
// Bergantung : UI (public/js/ui.js) untuk UI.toast; window.togglePasswordVisibility opsional
// Catatan   : Form dikirim via <form method="POST"> biasa ke register.php yang
//             memverifikasi CSRF, memvalidasi ulang, dan menyimpan ke database.
// =============================================================================
// register.js - validasi sisi klien saja.
// Pengiriman dilakukan oleh <form method="POST"> biasa ke register.php (PHP yang memverifikasi
// CSRF, memvalidasi ulang, dan menyimpan ke database).

// ==== Inisialisasi Halaman ====

document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("register-form");
  if (!form) return;

  // ==== Validasi Submit Form ====
  // Handler submit form: cegah kirim bila field kosong atau kata sandi < 8 karakter.
  // Parameter: e (SubmitEvent) — dicegah default-nya saat validasi gagal.
  // Nilai balik: -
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

  // ==== Toggle Visibilitas Kata Sandi ====
  // Ambil tombol toggle; dukung selektor data-password-toggle atau .password-toggle-btn.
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
