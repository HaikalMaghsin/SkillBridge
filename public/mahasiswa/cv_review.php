<?php
// @frontend-doc
// @cari: role=mahasiswa | modul=Review CV | file=cv_review.php | topik=detected-skills-list, skill-checkbox-item, confirm-btn, manual-selection, cv_upload_data, cv_detected_skills, katalog-skill, evidence
// =============================================================================
// cv_review.php — Review & konfirmasi skill hasil ekstraksi CV mahasiswa
// =============================================================================
// Deskripsi : Menampilkan skill yang terdeteksi dari CV yang baru diunggah dan
//             meminta mahasiswa memilih skill yang akan ditambahkan ke profil.
//             Bila tidak ada skill terdeteksi, seluruh katalog skill dimuat agar
//             mahasiswa memilih secara manual.
// Role      : mahasiswa
// Dipanggil  : direct route mahasiswa/cv_review.php (setelah upload di mahasiswa/cv.php)
// Bergantung : includes/auth/auth.php, includes/config/database.php,
//             includes/layouts/head.php, mahasiswa_header.php, mahasiswa_footer.php,
//             public/js/ui.js, public/js/api.js, public/js/pages/cv_review.js
// Catatan   : Wajib ada $_SESSION['cv_upload_data']; bila kosong redirect ke cv.php.
//             $_SESSION['cv_detected_skills'] opsional. Konfirmasi ditangani cv_review.js.
// =============================================================================

// ==== Bootstrap & Proteksi Halaman ====
require_once __DIR__ . '/../../includes/auth/auth.php';

// Wajib login sebagai mahasiswa
check_auth('mahasiswa');

// ==== Ambil Data dari Session ====
// Daftar skill terdeteksi & data CV sementara hasil upload sebelumnya
$detected_skills = $_SESSION['cv_detected_skills'] ?? [];
$cv_data = $_SESSION['cv_upload_data'] ?? null;

// Guard: kembalikan ke halaman upload bila sesi CV tidak ada
if (!$cv_data) {
    header('Location: ' . base_url('mahasiswa/cv.php'));
    exit;
}

// ==== Fallback: Muat Katalog Lengkap ====
// Bila tidak ada skill terdeteksi, ambil seluruh katalog agar mahasiswa memilih mandiri
$manual_selection = false;
if (empty($detected_skills)) {
    require_once __DIR__ . '/../../includes/config/database.php';
    $pdo = get_db_connection();
    if ($pdo) {
        $stmtCatalog = $pdo->query('SELECT id, name, category FROM skills ORDER BY category, name');
        $detected_skills = $stmtCatalog->fetchAll(PDO::FETCH_ASSOC);
        $manual_selection = true;
    }
}

// ==== Meta Halaman & Aset ====
// Judul, nav aktif, CSS role, dan JS halaman yang dimuat oleh layout
$page_title = 'Review CV Skills · SkillBridge';
$active_nav = 'cv';
$role_css = ['style.css'];
$page_js = ['pages/cv_review.js'];

// ==== Layout: Head & Header Mahasiswa ====
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/mahasiswa_header.php';
?>

<!-- ==== Konten Utama ==== -->
<main class="student-main">
  <!-- Header halaman: judul + subtitle sesuai mode deteksi/manual -->
  <header class="page-head">
    <div>
      <h1 class="page-title">Review Detected Skills</h1>
      <?php if ($manual_selection): ?>
        <p class="page-subtitle">Silakan pilih keahlian yang relevan dari dokumen CV Anda untuk ditambahkan ke profil.</p>
      <?php else: ?>
        <p class="page-subtitle">We found <?= count($detected_skills) ?> matching skills in your CV. Select which ones to add to your profile.</p>
      <?php endif; ?>
    </div>
  </header>

  <!-- ==== Card CV & Daftar Skill ==== -->
  <div class="page-content">
    <!-- Info CV: judul, link dokumen, badge jumlah skill -->
    <section class="card" style="max-width: 1000px; margin: 0 auto;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <div>
          <h2 class="card-title" style="margin-bottom: 4px;"><?= e($cv_data['title']) ?></h2>
          <?php if ($cv_data['url']): ?>
            <a href="<?= e($cv_data['url']) ?>" target="_blank" rel="noopener noreferrer" class="text-link" style="font-size: 14px;">
              View CV Document →
            </a>
          <?php endif; ?>
        </div>
        <span class="badge" style="background: var(--tint-indigo); color: var(--primary);">
          <?= count($detected_skills) ?> skills <?= $manual_selection ? 'available' : 'detected' ?>
        </span>
      </div>

      <!-- Daftar skill: satu checkbox per skill, tercentang default saat mode deteksi -->
      <div id="detected-skills-list" style="display: grid; gap: 12px;">
        <?php foreach ($detected_skills as $skill): ?>
        <label class="skill-checkbox-item" data-skill-id="<?= (int)$skill['id'] ?>">
          <input type="checkbox" name="skill_ids[]" value="<?= (int)$skill['id'] ?>" <?= $manual_selection ? '' : 'checked' ?> />
          <div class="skill-checkbox-content">
            <div class="skill-checkbox-name"><?= e($skill['name']) ?></div>
            <div class="skill-checkbox-category"><?= e($skill['category']) ?></div>
          </div>
          <svg class="skill-checkbox-icon" width="20" height="20" viewBox="0 0 20 20" fill="none">
            <circle cx="10" cy="10" r="9" stroke="currentColor" stroke-width="1.5"/>
            <path d="M6 10l3 3 5-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </label>
        <?php endforeach; ?>
      </div>

      <!-- Tombol aksi: batal kembali ke cv.php, konfirmasi ditangani cv_review.js -->
      <div class="form-actions" style="margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--border);">
        <button type="button" class="btn btn-secondary" onclick="window.location.href='<?= base_url('mahasiswa/cv.php') ?>'">
          Cancel
        </button>
        <button type="button" class="btn btn-primary" id="confirm-btn">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M3 8l4 4 6-8"/>
          </svg>
          Confirm & Add to Profile
        </button>
      </div>
    </section>

    <!-- Instruksi: penjelasan alur setelah konfirmasi (evidensi, status, tautan) -->
    <section class="card" style="max-width: 1000px; margin: 32px auto 0;">
      <h3 style="font-size: 16px; font-weight: 700; margin-bottom: 12px;">What Happens Next?</h3>
      <ul style="margin-left: 20px; line-height: 1.8; color: var(--text-muted);">
        <li>Your CV will be saved as <strong>evidence</strong> in your portfolio</li>
        <li>Selected skills will be added to your profile with <strong>candidate</strong> status</li>
        <li>The CV evidence will be automatically linked to these skills</li>
        <li>You can view and manage these skills from the <a href="<?= base_url('mahasiswa/skills.php') ?>">My Skills</a> page</li>
      </ul>
    </section>
  </div>
</main>

<!-- ==== Style Khusus Halaman (inline) ==== -->
<style>
/* ===== Item skill: kontainer checkbox per skill ===== */
.skill-checkbox-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  border: 2px solid var(--border);
  border-radius: var(--radius);
  cursor: pointer;
  transition: all 0.2s;
  background: var(--surface);
}

.skill-checkbox-item:hover {
  border-color: var(--primary);
  background: var(--tint-indigo);
}

.skill-checkbox-item input[type="checkbox"] {
  width: 20px;
  height: 20px;
  cursor: pointer;
  accent-color: var(--primary);
}

.skill-checkbox-content {
  flex: 1;
}

.skill-checkbox-name {
  font-size: 16px;
  font-weight: 600;
  color: var(--text-primary);
  margin-bottom: 4px;
}

.skill-checkbox-category {
  font-size: 13px;
  color: var(--text-muted);
}

.skill-checkbox-icon {
  color: var(--border);
  transition: color 0.2s;
}

/* ===== State terpilih: ikon & border mengikuti checkbox ===== */
.skill-checkbox-item:has(input:checked) .skill-checkbox-icon {
  color: var(--primary);
}

.skill-checkbox-item:has(input:checked) {
  border-color: var(--primary);
  background: var(--tint-indigo);
}
</style>

<!-- ==== Data CV untuk JS ==== -->
<script>
// Ekspos data CV ke window.CV_DATA agar dibaca public/js/pages/cv_review.js
window.CV_DATA = <?= json_encode([
    'title' => $cv_data['title'],
    'url' => $cv_data['url'],
    'content' => $cv_data['content']
]) ?>;
</script>

<!-- ==== Layout: Footer Mahasiswa & Script Halaman ==== -->
<?php require_once __DIR__ . '/../../includes/layouts/mahasiswa_footer.php'; ?>

    <!-- Script: helper UI, API client, lalu logika halaman cv_review -->
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <script src="<?= e(asset('js/api.js')) ?>"></script>
    <script src="<?= e(asset('js/pages/cv_review.js')) ?>"></script>
  </body>
</html>
