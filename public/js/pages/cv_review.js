/*
|==========================================================================
| FITUR        : Konfirmasi Skill Hasil Ekstraksi CV & Toggle Pilih Semua
| ROLE         : Mahasiswa
| LAYER        : Frontend JS
| FILE         : public/js/pages/cv_review.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/mahasiswa/cv_review.php
| MEMANGGIL    : public/js/api.js (API.confirmCVSkills), window.CV_DATA,
|                window.APP_BASE_URL
| TABEL DB     : Tidak langsung ke DB (mengirim ke PUT /api/cv.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Inisialisasi elemen tombol konfirmasi & daftar checkbox skill
|   2. Handler klik #confirm-btn (validasi, konfirmasi, API.confirmCVSkills, redirect)
|   3. Handler opsional tombol #select-all-btn untuk toggle semua checkbox
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Inisialisasi Elemen DOM & Guard Awal
// Input   : #confirm-btn & input[type="checkbox"][name="skill_ids[]"]
// Proses  : Mengambil referensi tombol konfirmasi dan seluruh checkbox skill
// Output  : Siap memasang event listener (berhenti jika #confirm-btn tak ada)
// ------------------------------------------------------------------------
(async () => {
  const confirmBtn = document.getElementById('confirm-btn');
  const checkboxes = document.querySelectorAll('input[type="checkbox"][name="skill_ids[]"]');

  if (!confirmBtn) return;

  // ------------------------------------------------------------------------
  // [TAHAP 2] Handler Konfirmasi & Simpan Skill CV ke Profil Mahasiswa
  // Input   : Checkbox terpilih & window.CV_DATA ({ title, url, content })
  // Proses  : Validasi minimal 1 skill, minta konfirmasi dialog, kirim ke
  //           API.confirmCVSkills() (PUT /api/cv.php), lalu redirect ke skills.php
  // Output  : Navigasi ke /mahasiswa/skills.php atau pemulihan tombol saat gagal
  // ------------------------------------------------------------------------
  confirmBtn.addEventListener('click', async () => {
    // Get selected skill IDs
    const selectedSkills = Array.from(checkboxes)
      .filter(cb => cb.checked)
      .map(cb => parseInt(cb.value));

    // ==== Validasi Pilihan ====
    if (selectedSkills.length === 0) {
      alert('Please select at least one skill to add to your profile');
      return;
    }

    // Confirm with user
    const confirmed = confirm(
      `You are about to add ${selectedSkills.length} skill(s) to your profile. Continue?`
    );

    if (!confirmed) return;

    // ==== Status Loading Tombol ====
    // Disable button
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = `
      <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" style="animation: spin 1s linear infinite;">
        <circle cx="8" cy="8" r="6" opacity="0.25"/>
        <path d="M8 2a6 6 0 0 1 6 6"/>
      </svg>
      Saving...
    `;

    try {
      // ==== Kirim ke API ====
      const response = await API.confirmCVSkills({
        title: window.CV_DATA.title,
        url: window.CV_DATA.url,
        content: window.CV_DATA.content,
        skill_ids: selectedSkills
      });

      if (response.success) {
        // ==== Sukses: Notifikasi & Redirect ====
        alert(`Success! ${response.skills_added} skills added to your profile.`);
        const baseUrl = (typeof window !== "undefined" && window.APP_BASE_URL !== undefined)
          ? (window.APP_BASE_URL === "/" ? "" : window.APP_BASE_URL.replace(/\/+$/, ""))
          : "";
        window.location.href = baseUrl + '/mahasiswa/skills.php';
      } else {
        // ==== Gagal: Pulihkan Tombol ====
        alert('Failed to save skills. Please try again.');
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = `
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M3 8l4 4 6-8"/>
          </svg>
          Confirm & Add to Profile
        `;
      }
    } catch (error) {
      // ==== Error Jaringan / Runtime: Pulihkan Tombol ====
      console.error('CV confirmation error:', error);
      alert('An error occurred. Please try again.');
      confirmBtn.disabled = false;
      confirmBtn.innerHTML = `
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M3 8l4 4 6-8"/>
        </svg>
        Confirm & Add to Profile
      `;
    }
  });

  // ------------------------------------------------------------------------
  // [TAHAP 3] Handler Opsional Toggle Pilih Semua Checkbox (#select-all-btn)
  // Input   : Klik pada #select-all-btn (bila elemen tersedia di DOM)
  // Proses  : Membalik status centang seluruh checkbox skill sekaligus
  // Output  : Seluruh checkbox tercentang atau tidak tercentang
  // ------------------------------------------------------------------------
  const selectAllBtn = document.getElementById('select-all-btn');
  if (selectAllBtn) {
    selectAllBtn.addEventListener('click', () => {
      const allChecked = Array.from(checkboxes).every(cb => cb.checked);
      checkboxes.forEach(cb => cb.checked = !allChecked);
    });
  }
})();
