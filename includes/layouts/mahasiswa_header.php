<?php
/*
|==========================================================================
| FITUR        : Top Navigation Bar (Navbar) Area Mahasiswa
| ROLE         : Mahasiswa
| LAYER        : Layout
| FILE         : includes/layouts/mahasiswa_header.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Seluruh halaman mahasiswa (public/mahasiswa/*.php)
| MEMANGGIL    : includes/config/app.php, includes/config/r2.php,
|                current_user() (dari auth.php)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap app/r2 & persiapan daftar menu navigasi + profil sesi mahasiswa
|   2. Render markup <header class="navbar"> (brand, hamburger mobile, menu aktif,
|      avatar R2/inisial, dan tombol logout)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Dependensi & Persiapan Data Navigasi Mahasiswa
// Input   : Variabel $nav_active & sesi pengguna dari current_user()
// Proses  : Memuat app.php & r2.php lalu mendefinisikan array $nav_items
//           (Dashboard, Career Target, My Skills, Evidence, Skill Gap, Profile)
// Output  : Variabel $user, $nav_active, dan $nav_items siap dirender
// ------------------------------------------------------------------------
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/r2.php';

$nav_active = $nav_active ?? '';
$user = current_user() ?? [];

$nav_items = [
    'dashboard' => ['label' => 'Dashboard', 'href' => 'dashboard.php'],
    'career'    => ['label' => 'Career Target', 'href' => 'career.php'],
    'skills'    => ['label' => 'My Skills', 'href' => 'skills.php'],
    'evidence'  => ['label' => 'Evidence', 'href' => 'evidence.php'],
    'gap'       => ['label' => 'Skill Gap', 'href' => 'gap.php'],
    'profile'   => ['label' => 'Profile', 'href' => 'profile.php'],
];
?>
<!-- [TAHAP 2] Render Header Navbar (Brand, Toggle Mobile, Menu, Profil, & Logout) -->
<header class="navbar">
  <a class="navbar-brand" href="<?= e(base_url('index.php')) ?>" aria-label="SkillBridge home">
    <div class="navbar-logo">S</div>
    <div class="navbar-brand-text">
      <div class="navbar-brand-name">SkillBridge</div>
      <div class="navbar-brand-subtitle">STUDENT PORTFOLIO</div>
    </div>
  </a>

  <!-- ==== Mobile Hamburger Toggle ==== -->
  <button type="button" class="navbar-toggle" aria-label="Buka menu navigasi" aria-expanded="false">
    <span class="navbar-toggle-bar"></span>
    <span class="navbar-toggle-bar"></span>
    <span class="navbar-toggle-bar"></span>
  </button>

  <!-- ==== Menu Navigasi Atas ==== -->
  <div class="navbar-nav">
    <?php foreach ($nav_items as $key => $item): ?>
      <a class="nav-item <?= $nav_active === $key ? 'active' : '' ?>"
         href="<?= e(base_url('mahasiswa/' . $item['href'])) ?>"
         <?= $nav_active === $key ? 'aria-current="page"' : '' ?>>
        <?= htmlspecialchars($item['label']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- ==== Profil User & Tombol Logout ==== -->
  <div class="navbar-profile" style="position: relative;">
    <a href="<?= e(base_url('mahasiswa/profile.php')) ?>" style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px;">
      <div class="navbar-profile-text">
        <div class="navbar-profile-name"><?= htmlspecialchars($user['name'] ?? 'Jhon Doe') ?></div>
        <div class="navbar-profile-email"><?= htmlspecialchars($user['email'] ?? 'jhondoe@gmail.com') ?></div>
      </div>
      <div class="navbar-avatar" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
        <?php if (!empty($user['avatar_url'])): ?>
          <img src="<?= e(r2_display_url($user['avatar_url'])) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;" onerror="this.style.display='none'; this.parentElement.textContent='<?= e($user['initials'] ?? 'SB') ?>';">
        <?php else: ?>
          <?= htmlspecialchars($user['initials'] ?? 'JD') ?>
        <?php endif; ?>
      </div>
    </a>
    <a href="<?= e(base_url('logout.php')) ?>" title="Keluar / Logout" style="color: var(--text-muted); display: grid; place-items: center; padding: 4px; border-radius: 6px; transition: color 0.15s ease;" onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-muted)'">
      <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M6.75 15.75H3.375A1.125 1.125 0 012.25 14.625V3.375A1.125 1.125 0 013.375 2.25h3.375M12.375 12.375L15.75 9l-3.375-3.375M15.75 9H6.75"/>
      </svg>
    </a>
  </div>
</header>
