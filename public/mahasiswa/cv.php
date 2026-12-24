<?php
/*
|==========================================================================
| FITUR        : Halaman Unggah CV & Ekstraksi Skill (Jalur CV Terpisah)
| ROLE         : Mahasiswa
| LAYER        : Page Shell
| FILE         : public/mahasiswa/cv.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Diakses langsung via /mahasiswa/cv.php (mengarahkan ke cv_review.php)
| MEMANGGIL    : includes/auth/auth.php, includes/layouts/head.php,
|                includes/layouts/mahasiswa_header.php, mahasiswa_footer.php,
|                Mozilla PDF.js CDN, public/js/ui.js, api.js, pages/cv.js
| TABEL DB     : Tidak langsung ke DB (proses ekstraksi via api/cv.php oleh cv.js)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap auth, guard role mahasiswa (check_auth), & metadata layout
|   2. Render layout head & navbar mahasiswa
|   3. Render form unggah CV (#cv-upload-form) & kartu petunjuk alur kerja
|   4. Render footer mahasiswa, konfigurasi PDF.js worker, & bundle skrip
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Auth, Guard Role Mahasiswa, & Metadata Halaman
// Input   : Sesi aktif melalui check_auth('mahasiswa')
// Proses  : Memproteksi halaman khusus mahasiswa dan menyiapkan variabel layout
// Output  : Variabel $page_title, $active_nav, $role_css, dan $page_js
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/auth/auth.php';

check_auth('mahasiswa');

$page_title = 'CV Upload · SkillBridge';
$active_nav = 'cv';
$role_css = ['style.css'];
$page_js = ['pages/cv.js'];

// ------------------------------------------------------------------------
// [TAHAP 2] Render Layout Head & Navbar Mahasiswa
// Input   : Variabel metadata dari Tahap 1
// Proses  : Meng-include head.php dan mahasiswa_header.php
// Output  : Struktur HTML awal + top navigation bar mahasiswa
// ------------------------------------------------------------------------
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/mahasiswa_header.php';
?>

<!-- [TAHAP 3] Render Form Unggah CV (#cv-upload-form) & Petunjuk Alur -->
<main class="student-main">
  <!-- ==== Judul Halaman ==== -->
  <header class="page-head">
    <div>
      <h1 class="page-title">CV Upload & Skill Extraction</h1>
      <p class="page-subtitle">Upload your CV and let us extract relevant skills for your profile</p>
    </div>
  </header>

  <div class="page-content">
    <!-- ==== Bagian Upload CV ==== -->
    <!-- Upload Section -->
    <!-- Form utama: id="cv-upload-form" ditangani oleh js/pages/cv.js -->
    <section class="card" style="max-width: 800px; margin: 0 auto;">
      <h2 class="card-title">Upload Your CV</h2>
      <p class="card-desc" style="margin-bottom: 24px;">
        Provide your CV details below. We'll analyze the content and suggest relevant skills from our catalog.
      </p>

      <form id="cv-upload-form" class="form-stack">
        <!-- ==== Field: Judul CV (wajib) ==== -->
        <div class="form-field">
          <label for="cv-title" class="form-label">CV Title *</label>
          <input
            type="text"
            id="cv-title"
            name="title"
            class="form-input"
            placeholder="e.g., Software Engineer CV 2024"
            required
          />
        </div>

        <!-- ==== Field: Unggah Berkas PDF (opsional, tersimpan ke R2) ==== -->
        <div class="form-field">
          <label for="cv-file" class="form-label">Upload Berkas CV PDF (Tersimpan ke Cloudflare R2)</label>
          <input
            type="file"
            id="cv-file"
            name="file"
            accept=".pdf,application/pdf"
            class="form-input"
          />
          <p class="form-hint">Unggah berkas CV PDF asli Anda. Berkas akan otomatis disimpan aman di Cloudflare R2.</p>
        </div>

        <!-- ==== Field: Tautan CV (alternatif unggah berkas) ==== -->
        <div class="form-field">
          <label for="cv-url" class="form-label">CV Link (Opsional jika upload berkas di atas)</label>
          <input
            type="url"
            id="cv-url"
            name="url"
            class="form-input"
            placeholder="https://drive.google.com/your-cv.pdf"
          />
          <p class="form-hint">Atau masukkan tautan ke berkas CV Anda (Google Drive, Dropbox, website pribadi, dll.)</p>
        </div>

        <!-- ==== Field: Konten Teks CV (wajib, sumber deteksi skill) ==== -->
        <div class="form-field">
          <label for="cv-content" class="form-label">CV Content / Summary *</label>
          <textarea
            id="cv-content"
            name="content"
            class="form-input"
            rows="12"
            placeholder="Paste your CV text content here or write a summary of your experience, skills, and qualifications...

Example:
- Experience: 2 years as Junior Web Developer at PT ABC
- Skills: PHP, JavaScript, MySQL, React, Git, REST API
- Education: Bachelor of Computer Science
- Projects: E-commerce platform, Inventory management system"
            required
          ></textarea>
          <p class="form-hint">Paste the text content of your CV or write a comprehensive summary. This will be used to detect matching skills.</p>
        </div>

        <!-- ==== Tombol Submit ==== -->
        <div class="form-actions">
          <button type="submit" class="btn btn-primary" id="submit-btn">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M8 2v12M2 8h12"/>
            </svg>
            Extract Skills from CV
          </button>
        </div>
      </form>
    </section>

    <!-- ==== Bagian Petunjuk Alur ==== -->
    <section class="card" style="max-width: 800px; margin: 32px auto 0;">
      <h3 style="font-size: 18px; font-weight: 700; margin-bottom: 12px;">How It Works</h3>
      <ol style="margin-left: 20px; line-height: 1.8; color: var(--text-muted);">
        <li>Fill in your CV title and paste the text content of your CV</li>
        <li>Click "Extract Skills from CV" to analyze the content</li>
        <li>Review the detected skills on the next page</li>
        <li>Confirm skills you want to add to your profile</li>
        <li>Your CV will be saved as evidence and linked to confirmed skills</li>
      </ol>
    </section>
  </div>
</main>

<!-- [TAHAP 4] Render Footer Mahasiswa, Inisialisasi PDF.js CDN, & Bundle Skrip -->
<?php require_once __DIR__ . '/../../includes/layouts/mahasiswa_footer.php'; ?>

    <!-- ==== Script Halaman ==== -->
    <!-- PDF.js: parsing teks PDF di sisi klien sebelum dikirim ke API -->
    <!-- Mozilla PDF.js v3.11.174 -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
      // Set path worker PDF.js; di-guard agar tidak error bila CDN gagal dimuat
      if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
      }
    </script>
    <!-- ui.js: helper UI global (toast/modal/dsb.) -->
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <!-- api.js: klien API (fetch wrapper + auth) -->
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <!-- cv.js: handler form upload & ekstraksi skill -->
    <script src="<?= e(asset('js/pages/cv.js')) ?>"></script>
  </body>
</html>
