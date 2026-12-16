<?php
// @frontend-doc
// @cari: role=admin | modul=Target Karier | file=careers.php | topik=target karier, keterampilan, admin-search, btn-add-career, careers-table-body, admin-card, admin-page-heading, admin-toolbar
// =============================================================================
// careers.php — Halaman manajemen target karier & skill mapping (panel admin)
// =============================================================================
// Deskripsi : Halaman admin untuk mengelola daftar target karier beserta
//             keterampilan yang dipersyaratkan. Menyediakan pencarian, tabel
//             data (diisi JS), dan tombol tambah karier. Aksi CRUD lewat API.
// Role      : admin
// Dipanggil  : langsung via URL public/admin/careers.php
// Bergantung : includes/auth/auth.php, includes/layouts/{head,admin_sidebar,
//             admin_header,admin_footer}.php, public/js/pages/admin-careers.js
// Catatan   : Data tabel diisi oleh admin-careers.js ke #careers-table-body;
//             data-admin-page pada body memicu script halaman.
// =============================================================================
require_once __DIR__ . '/../../includes/auth/auth.php';

// ==== Autentikasi ====
// Proteksi halaman: wajib login sebagai admin
check_auth('admin');

// ==== Konfigurasi Halaman ====
// Variabel yang dibaca oleh layout (head/sidebar/header/footer) dan script
$page_title = 'Manajemen Target Karier · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'careers';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="careers"';
$page_script = 'admin-careers.js';

// ==== Layout: Head & Sidebar ====
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ===== MAIN ===== -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <main class="admin-page-content">
      <!-- ==== Judul Halaman & Tombol Tambah ==== -->
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Data master</p>
          <h1 class="admin-page-title">Manajemen Target Karier</h1>
          <p class="admin-page-desc">Kelola daftar target karier dan keterampilan yang dipersyaratkan.</p>
        </div>
        <!-- Tombol pemicu form/modal tambah karier (ditangani admin-careers.js) -->
        <button class="btn btn-accent" type="button" id="btn-add-career">+ Tambah Karier</button>
      </div>

      <!-- ==== Kartu Tabel Karier ==== -->
      <div class="admin-card">
        <!-- ==== Toolbar Pencarian ==== -->
        <div class="admin-toolbar">
          <!-- Input live-search: filter karier/keterampilan, id dibaca admin-careers.js -->
          <div class="admin-search" style="flex:1;min-width:200px">
            <input type="search" id="admin-search" placeholder="Cari karier atau keterampilan..."
              style="width:100%;height:40px;padding:0 12px;border:1px solid var(--border);border-radius:10px;background:var(--admin-surface);font-size:14px" />
          </div>
        </div>
        <!-- ==== Tabel Data Karier ==== -->
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Karier</th>
                <th>Keterampilan Diperlukan</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <!-- Baris data di-render oleh admin-careers.js -->
            <tbody id="careers-table-body"></tbody>
          </table>
        </div>
      </div>
    </main>

<?php // ==== Layout: Footer Admin ==== ?>
<?php require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>