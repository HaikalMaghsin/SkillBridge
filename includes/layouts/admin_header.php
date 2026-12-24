<?php
/*
|==========================================================================
| FITUR        : Layout Header Konsol Admin
| ROLE         : Admin
| LAYER        : Layout
| FILE         : includes/layouts/admin_header.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman panel admin (public/admin/*.php)
| MEMANGGIL    : includes/config/app.php (current_user, e),
|                includes/config/r2.php (r2_display_url)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap konfigurasi, ambil data user admin login & judul header
|   2. Render markup <header class="admin-header"> (toggle mobile, judul, profil & avatar)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Konfigurasi, Data User Admin, & Judul Header
// Input   : Variabel opsional $admin_header_title dari halaman pemanggil, sesi user aktif
// Proses  : Memuat config/app.php dan config/r2.php, mengambil current_user(), dan menyiapkan judul default
// Output  : Variabel $user dan $admin_header_title siap dirender
// ------------------------------------------------------------------------
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/r2.php';

// Ambil data user login untuk menampilkan nama, label role, dan avatar di pojok kanan atas
$user = current_user() ?? [];
// Judul header: pakai $admin_header_title dari halaman pemanggil bila ada, else default
$admin_header_title = $admin_header_title ?? 'Admin SkillBridge';
?>
<!-- ------------------------------------------------------------------------
     [TAHAP 2] Render Header Admin (Toggle Sidebar, Judul, Identitas & Avatar)
     Input   : $admin_header_title, $user (name, role_label, avatar_url, initials)
     Proses  : Merender tombol hamburger mobile, judul halaman, badge Admin, serta foto/inisial avatar via R2
     Output  : Markup HTML <header class="admin-header">
     ------------------------------------------------------------------------ -->
<header class="admin-header">
  <!-- Kiri: toggle sidebar, ikon perisai, judul halaman, badge Admin -->
  <div class="admin-header-left">
    <!-- Hamburger button for Off-canvas Sidebar Mobile/Tablet -->
    <button type="button" class="sidebar-toggle" aria-label="Buka navigasi sidebar" data-toggle-sidebar>
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 5h14M3 10h14M3 15h14"/></svg>
    </button>
    <svg width="18" height="18" viewBox="0 0 17 17" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 1.5L2.5 4v4.5c0 3.5 2.5 6.5 6 7.5 3.5-1 6-4 6-7.5V4L8.5 1.5z"/><path d="M6 8.5l2 2 3.5-3.5"/></svg>
    <span class="admin-header-title"><?= htmlspecialchars($admin_header_title) ?></span>
    <span class="admin-badge-pill">Admin</span>
  </div>
  <!-- Kanan: identitas user login (teks nama/role + avatar) -->
  <div class="admin-header-right">
    <!-- Teks profil: nama & label role user -->
    <div class="admin-header-profile-text">
      <span class="admin-header-name"><?= htmlspecialchars($user['name'] ?? 'Aditya Pratama') ?></span>
      <span class="admin-header-role"><?= htmlspecialchars($user['role_label'] ?? 'Admin utama · Dilindungi') ?></span>
    </div>
    <!-- Avatar: gambar dari R2 bila ada, else inisial; onerror ganti ke inisial -->
    <div class="admin-avatar" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
      <?php if (!empty($user['avatar_url'])): ?>
        <img src="<?= e(r2_display_url($user['avatar_url'])) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;" onerror="this.style.display='none'; this.parentElement.textContent='<?= e($user['initials'] ?? 'AP') ?>';">
      <?php else: ?>
        <?= htmlspecialchars($user['initials'] ?? 'AP') ?>
      <?php endif; ?>
    </div>
  </div>
</header>
