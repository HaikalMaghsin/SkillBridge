<?php
// @frontend-doc
// @cari: role=admin | modul=Moderasi Lowongan | file=vacancies.php | topik=vacancy-search, vacancy-status-filter, vacancies-table-body, admin-toolbar, admin-table, status aktif, perusahaan mitra, kuota
// =============================================================================
// vacancies.php — Halaman moderasi lowongan perusahaan (admin)
// =============================================================================
// Deskripsi : Menampilkan tabel semua lowongan kerja yang diposting perusahaan
//             mitra dengan pencarian judul/perusahaan dan filter status.
//             Data tabel dimuat via admin-vacancies.js (endpoint API lowongan).
// Role      : admin
// Dipanggil  : router admin (langsung, prefix /public/admin/)
// Bergantung : includes/auth/auth.php, includes/layouts/head.php,
//              admin_sidebar.php, admin_header.php, admin_footer.php,
//              public/js/admin-vacancies.js
// Catatan   : Tabel kosong di markup; baris diisi JS dari endpoint API lowongan.
//             Sidebar disorot lewat $admin_page = 'vacancies'.
// =============================================================================

// ==== Bootstrap & Proteksi Halaman ====
require_once __DIR__ . '/../../includes/auth/auth.php';

// Proteksi halaman: wajib login sebagai admin
check_auth('admin');

// ==== Konfigurasi Halaman ====
// Variabel layout: judul tab, role, prefix path relatif, penanda sidebar aktif,
// kelas/atribut body, dan nama file script halaman.
$page_title = 'Manajemen Lowongan · SkillBridge';
$role = 'admin';
$path_prefix = '../';
$admin_page = 'vacancies';
$body_class = 'admin-body';
$body_attrs = 'data-admin-page="vacancies"';
$page_script = 'admin-vacancies.js';

// ==== Include Layout (head, sidebar, header) ====
require_once __DIR__ . '/../../includes/layouts/head.php';
require_once __DIR__ . '/../../includes/layouts/admin_sidebar.php';
?>

    <!-- ===== MAIN ===== -->
    <div class="admin-workspace">
      <?php require_once __DIR__ . '/../../includes/layouts/admin_header.php'; ?>

      <!-- ==== Judul Halaman ==== -->
      <main class="admin-page-content">
      <div class="admin-page-heading">
        <div>
          <p class="admin-eyebrow">Lowongan</p>
          <h1 class="admin-page-title">Manajemen Lowongan</h1>
          <p class="admin-page-desc">Pantau dan moderasi semua lowongan kerja yang diposting perusahaan mitra di platform SkillBridge.</p>
        </div>
      </div>

      <!-- ==== Toolbar: Pencarian & Filter Status ==== -->
      <!-- Input #vacancy-search dan select #vacancy-status-filter dibaca oleh admin-vacancies.js -->
      <div class="admin-toolbar">
        <div class="admin-search" style="flex:1;min-width:200px">
          <input type="search" id="vacancy-search" placeholder="Cari judul atau perusahaan..." />
        </div>
        <select id="vacancy-status-filter" class="admin-select">
          <option value="all">Semua status</option>
          <option value="active">Aktif</option>
          <option value="inactive">Non-aktif</option>
          <option value="closed">Ditutup</option>
        </select>
      </div>

      <!-- ==== Tabel Lowongan ==== -->
      <!-- Baris tabel diisi oleh admin-vacancies.js ke dalam tbody#vacancies-table-body -->
      <div class="admin-card">
        <div class="admin-table-wrap table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Posisi & Kategori</th>
                <th>Perusahaan</th>
                <th>Kuota</th>
                <th>Status</th>
                <th>Diposting oleh</th>
                <th>Dibuat</th>
                <th class="admin-text-end">Aksi</th>
              </tr>
            </thead>
            <tbody id="vacancies-table-body"></tbody>
          </table>
        </div>
      </div>
    </main>

<!-- ==== Footer Layout (penutup body + script halaman) ==== -->
<?php require_once __DIR__ . '/../../includes/layouts/admin_footer.php'; ?>