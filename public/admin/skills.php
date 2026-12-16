<?php
// @frontend-doc
// @cari: role=admin | modul=Master Keterampilan | file=skills.php | topik=tambah keterampilan, cari keterampilan, filter kategori, tabel keterampilan, admin-search, admin-cat-filter, btn-add-skill, skills-table-body, toolbar
// =============================================================================
// skills.php — Halaman manajemen master keterampilan
// =============================================================================
// Deskripsi : Antarmuka admin untuk melihat, mencari, dan mengelola katalog
//             keterampilan master yang dipakai seluruh platform SkillBridge.
// Role      : admin
// Dipanggil  : akses langsung lewat route admin (public/admin/skills.php)
// Bergantung : includes/auth/auth.php, includes/layouts/head|admin_sidebar|admin_header|admin_footer,
//              public/js/pages/admin-skills.js (loader + renderer tabel)
// Catatan   : Hanya kerangka markup; seluruh isi tabel diisi via JS dari API admin skills.
// =============================================================================
require_once __DIR__ . '/../../includes/auth/auth.php';

// ==== Proteksi Akses ====
// Wajib sesi aktif sebagai admin; redirect bila tidak berhak.
check_auth('admin');

// ==== Konfigurasi Halaman ====
// Variabel layout yang dibaca includes/layouts/* (judul, role, prefix path, script halaman).
$page_title = 'Manajemen Keterampilan · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'skills';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="skills"';
$page_script = 'admin-skills.js';

// ==== Layout: Head + Sidebar ====
// head.php memuat <head>/CSS; admin_sidebar.php merender navigasi samping admin.
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ===== MAIN ===== -->
    <!-- Workspace admin: sidebar + area konten utama -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">
      <!-- ==== Heading Halaman ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Data master</p>
          <h1 class="admin-page-title">Manajemen Keterampilan</h1>
          <p class="admin-page-desc">Katalog keterampilan master yang dipakai seluruh platform SkillBridge.</p>
        </div>
      </div>

      <!-- ==== Toolbar: Cari, Filter Kategori, Tambah ==== -->
      <div class="admin-toolbar">
        <!-- Input pencarian keterampilan (dibaca #admin-search di admin-skills.js) -->
        <div class="admin-search"><input type="text" id="admin-search" placeholder="Cari keterampilan..." /></div>
        <!-- Filter kategori; opsi diisi dinamis oleh JS -->
        <select id="admin-cat-filter" class="admin-select">
          <option value="all">Semua kategori</option>
        </select>
        <!-- Tombol buka form tambah keterampilan -->
        <button type="button" class="btn btn-accent btn-44" id="btn-add-skill">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round">
            <path d="M3.333 8h9.334M8 3.333v9.334" />
          </svg>
          Tambah Keterampilan
        </button>
      </div>

      <!-- ==== Tabel Keterampilan ==== -->
      <div class="admin-card">
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Keterampilan</th>
                <th>Kategori</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <!-- Body tabel diisi baris keterampilan oleh admin-skills.js -->
            <tbody id="skills-table-body"></tbody>
          </table>
        </div>
      </div>
    </main>

<?php require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>