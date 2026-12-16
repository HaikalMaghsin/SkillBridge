// @frontend-doc
// @cari: role=public | modul=Auth · Registrasi HR | file=register-hr.js | topik=form pendaftaran perusahaan, nama perusahaan, industri, validasi field wajib, panjang sandi delapan karakter, toggle visibilitas sandi, fallback alert, pesan kesalahan
// =============================================================================
// register-hr.js — validasi klien form registrasi perusahaan / HR partner
// =============================================================================
// Deskripsi : Menangani submit form registrasi HR: cek field wajib terisi,
//             validasi panjang kata sandi (min 8 karakter), dan toggle
//             visibilitas kata sandi. Hanya validasi sisi klien; validasi
//             final tetap dilakukan di server.
// Role      : public
// Dipanggil  : halaman registrasi HR (views/pages/register-hr.php / route terkait)
// Bergantung : helper global UI.toast (opsional), window.togglePasswordVisibility (opsional)
// Catatan   : Membutuhkan elemen #register-hr-form; jika tidak ada, script berhenti.
//             Fallback alert() dipakai bila UI.toast tidak tersedia.
// =============================================================================

// ==== Inisialisasi Halaman ====
// Menunggu DOM siap, mengambil form registrasi HR, lalu memasang handler.
// Tidak melakukan apa pun bila form tidak ditemukan di halaman.
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("register-hr-form");
  if (!form) return;

  // ==== Validasi Submit ====
  // Handler submit: cek semua field wajib dan panjang kata sandi.
  // Membatalkan submit (preventDefault) bila validasi gagal.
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

  // ==== Toggle Visibilitas Kata Sandi ====
  // Tombol toggle password; pakai window.togglePasswordVisibility bila ada,
  // jika tidak, lakukan toggle manual (type, ikon mata, atribut aksesibilitas).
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
