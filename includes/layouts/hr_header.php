<?php
// @frontend-doc
// @cari: role=hr | modul=Layout · Header HR | file=hr_header.php | topik=rec-header, sidebar-toggle, rec-workspace-title, rec-role-pill, hr-notif-link, hr-notif-badge, rec-avatar, notifikasi pelamar, toggle sidebar
// =============================================================================
// hr_header.php — Header konsol HR/Recruiter (nama perusahaan, profil, notifikasi)
// =============================================================================
// Deskripsi : Partial header untuk seluruh halaman konsol HR. Menampilkan tombol
//             toggle sidebar, judul workspace/perusahaan, pill role, lonceng
//             notifikasi pelamar baru, serta nama + avatar akun HR aktif.
// Role      : hr
// Dipanggil  : di-include oleh layout/halaman area HR (hr_header).
// Bergantung : config/app.php, config/r2.php | e(), base_url(), current_user(),
//             current_user_company(), r2_display_url() | CSS .rec-header*
// Catatan   : $rec_title opsional (fallback 'Perusahaan Partner'). Badge notif
//             diisi via JS (#hr-notif-link/#hr-notif-badge). Avatar fallback ke
//             inisial. Endpoint lonceng: hr/candidates.php?status=New.
// =============================================================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/r2.php';

// ==== Data Akun HR Aktif ====
// Ambil data akun HR aktif untuk tampilan nama, nama perusahaan, badge notifikasi, dan avatar
$user = current_user() ?? [];
// Judul workspace: milik halaman pemanggil, default bila tidak di-set
$rec_title = $rec_title ?? 'Perusahaan Partner';
?>
<!-- ==== Header Bar ==== -->
<header class="rec-header">
  <!-- ==== Kiri: Toggle Sidebar + Judul Workspace + Role Pill ==== -->
  <div class="rec-header-left">
    <!-- Hamburger button for Off-canvas Sidebar Mobile/Tablet -->
    <button type="button" class="sidebar-toggle" aria-label="Buka navigasi sidebar" data-toggle-sidebar>
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 5h14M3 10h14M3 15h14"/></svg>
    </button>
    <div class="rec-workspace-title">
      <svg width="18" height="18" viewBox="0 0 17 17" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 1.5L2.5 4v4.5c0 3.5 2.5 6.5 6 7.5 3.5-1 6-4 6-7.5V4L8.5 1.5z"/><path d="M6 8.5l2 2 3.5-3.5"/></svg>
      <span><?= htmlspecialchars($rec_title) ?></span>
    </div>
    <span class="rec-role-pill">Company Admin</span>
  </div>
  <!-- ==== Kanan: Lonceng Notifikasi + Profil Akun ==== -->
  <div class="rec-header-right" style="display: flex; align-items: center; gap: 12px">
    <!-- Notification Bell Button -->
    <a href="<?= e(base_url('hr/candidates.php?status=New')) ?>" id="hr-notif-link" title="Pelamar Baru" style="position: relative; display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: var(--surface-secondary, #f1f5f9); color: var(--text-primary); text-decoration: none; transition: background 0.2s">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
      <span id="hr-notif-badge" style="display: none; position: absolute; top: -2px; right: -2px; min-width: 18px; height: 18px; border-radius: 9px; background: #ef4444; color: white; font-size: 10px; font-weight: 800; display: none; align-items: center; justify-content: center; padding: 0 4px; box-shadow: 0 2px 5px rgba(239, 68, 68, 0.4)">0</span>
    </a>

    <?php
    // ==== Resolusi Label Perusahaan/Role ====
    // Utamakan company_name user; fallback ke current_user_company(); lalu fallback label role
    $header_comp = $user['company_name'] ?? null;
    if (!$header_comp && function_exists('current_user_company')) {
        $c = current_user_company();
        $header_comp = $c['name'] ?? null;
    }
    $header_role = $header_comp ? ('Admin Perusahaan · ' . $header_comp) : ($user['role_label'] ?? 'Admin Perusahaan');
    ?>
    <!-- ==== Teks Profil: Nama + Role/Perusahaan ==== -->
    <div class="rec-header-profile-text">
      <span class="rec-header-name"><?= htmlspecialchars($user['name'] ?? 'Recruiter') ?></span>
      <span class="rec-header-role"><?= htmlspecialchars($header_role) ?></span>
    </div>
    <!-- ==== Avatar Akun: Foto R2 atau Fallback Inisial ==== -->
    <div class="rec-avatar" style="overflow: hidden; display: flex; align-items: center; justify-content: center;">
      <?php if (!empty($user['avatar_url'])): ?>
        <img src="<?= e(r2_display_url($user['avatar_url'])) ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;" onerror="this.style.display='none'; this.parentElement.textContent='<?= e($user['initials'] ?? 'AP') ?>';">
      <?php else: ?>
        <?= htmlspecialchars($user['initials'] ?? 'AP') ?>
      <?php endif; ?>
    </div>
  </div>
</header>
