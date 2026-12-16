<?php
// @frontend-doc
// @cari: role=public | modul=Auth · Logout | file=logout.php | topik=sesi, localStorage, redirect, base_url, keluar, beranda, profil, karier
// =============================================================================
// logout.php — Menghapus sesi pengguna lalu mengalihkan ke halaman beranda
// =============================================================================
// Deskripsi : Endpoint logout. Memanggil logout() untuk menghancurkan sesi server,
//             lalu mengirim HTML kecil yang membersihkan localStorage sisi klien
//             dan mengalihkan pengguna ke index.php.
// Role      : semua (berguna untuk pengguna terautentikasi maupun tamu)
// Dipanggil  : ditautkan dari menu navigasi / tombol "Keluar" pada layout
// Bergantung : includes/auth/auth.php (fungsi logout & base_url)
// Catatan   : logout() harus dipanggil sebelum output apa pun; redirect memakai
//             JS karena localStorage hanya dapat dibersihkan di sisi klien.
// =============================================================================
// ==== Inisialisasi Sesi & Logout ====
require_once __DIR__ . '/../includes/auth/auth.php';
logout();
?>
<!DOCTYPE html>
<html lang="id">
<!-- ==== Kepala Halaman ==== -->
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logging out...</title>
</head>
<body>
  <!-- ==== Script Klien: Bersihkan State & Redirect ==== -->
  <script>
    // Bersihkan localStorage sebelum redirect
    // Hapus data skill yang ditandai pengguna
    localStorage.removeItem('sb.mySkills');
    // Hapus daftar bukti/evidence skill
    localStorage.removeItem('sb.myEvidence');
    // Hapus target karier pilihan
    localStorage.removeItem('sb.targetCareer');
    // Hapus cache profil pengguna
    localStorage.removeItem('sb.profile');
    // Hapus preferensi visibilitas portofolio
    localStorage.removeItem('sb.portfolioVisibility');
    // Alihkan ke beranda setelah state klien dibersihkan
    window.location.href = <?= json_encode(base_url('index.php')) ?>;
  </script>
</body>
</html>
