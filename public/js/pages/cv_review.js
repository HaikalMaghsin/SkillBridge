// @frontend-doc
// @cari: role=mahasiswa | modul=Review CV | file=cv_review.js | topik=konfirmasi skill, skill terpilih, confirm btn, select all, skill ids, redirect skills, ekstraksi skill, cv data
// =============================================================================
// cv_review.js — Halaman review CV: konfirmasi skill hasil ekstraksi
// =============================================================================
// Deskripsi : Menangani tombol "Confirm & Add to Profile" pada halaman review CV.
//             Mengumpulkan skill terpilih, memanggil API, lalu redirect ke halaman skills.
// Role      : mahasiswa
// Dipanggil  : halaman mahasiswa/cv_review.php
// Bergantung : API.confirmCVSkills (public/js/api.js), window.CV_DATA, tombol #confirm-btn,
//              checkbox name="skill_ids[]", tombol #select-all-btn (opsional)
// Catatan   : window.CV_DATA wajib berisi title, url, content. Redirect memakai window.APP_BASE_URL.
// =============================================================================

// ==== Ambil Elemen & Guard Awal ====
(async () => {
  const confirmBtn = document.getElementById('confirm-btn');
  const checkboxes = document.querySelectorAll('input[type="checkbox"][name="skill_ids[]"]');

  if (!confirmBtn) return;

  // ==== Handler Konfirmasi Skill ====
  // Konfirmasi skill terpilih dari hasil ekstraksi CV lalu simpan ke profil mahasiswa.
  // Klik #confirm-btn -> validasi pilihan -> API.confirmCVSkills -> redirect ke /mahasiswa/skills.php.
  // Tidak ada parameter; tidak mengembalikan nilai.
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

  // ==== Toggle Semua Checkbox ====
  // Toggle all checkboxes functionality (optional enhancement).
  // Klik #select-all-btn: centang semua jika belum semua tercentang, kosongkan jika sudah semua.
  // Tidak ada parameter; tidak mengembalikan nilai.
  const selectAllBtn = document.getElementById('select-all-btn');
  if (selectAllBtn) {
    selectAllBtn.addEventListener('click', () => {
      const allChecked = Array.from(checkboxes).every(cb => cb.checked);
      checkboxes.forEach(cb => cb.checked = !allChecked);
    });
  }
})();
