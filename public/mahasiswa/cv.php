<?php
// public/mahasiswa/cv.php
// Halaman Upload & Ekstraksi Skill CV Mahasiswa (FR-MHS-05)
require_once __DIR__ . '/../../includes/auth/auth.php';

// Proteksi halaman: wajib login sebagai mahasiswa
check_auth('mahasiswa');

// Konfigurasi asset & script halaman upload CV
$page_title = 'CV Upload · SkillBridge';
$active_nav = 'cv';
$role_css = ['style.css'];
$page_js = ['pages/cv.js'];

require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/mahasiswa_header.php';
?>

<main class="student-main">
  <header class="page-head">
    <div>
      <h1 class="page-title">CV Upload & Skill Extraction</h1>
      <p class="page-subtitle">Upload your CV and let us extract relevant skills for your profile</p>
    </div>
  </header>

  <div class="page-content">
    <!-- Upload Section -->
    <section class="card" style="max-width: 800px; margin: 0 auto;">
      <h2 class="card-title">Upload Your CV</h2>
      <p class="card-desc" style="margin-bottom: 24px;">
        Provide your CV details below. We'll analyze the content and suggest relevant skills from our catalog.
      </p>

      <form id="cv-upload-form" class="form-stack">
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

    <!-- Instructions -->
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

<?php require_once __DIR__ . '/../../includes/layouts/mahasiswa_footer.php'; ?>

    <!-- Mozilla PDF.js v3.11.174 -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>
      if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
      }
    </script>
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/pages/cv.js')) ?>"></script>
  </body>
</html>
