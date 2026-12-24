<?php
/*
|==========================================================================
| FITUR        : Terminasi Sesi Pengguna (Logout) & Pembersihan Cache Klien
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Public Endpoint
| FILE         : public/logout.php
|--------------------------------------------------------------------------
| DIPAKAI OLEH : Tautan tombol Keluar/Logout pada layout header semua role
| MEMANGGIL    : includes/auth/auth.php (logout, base_url)
| TABEL DB     : Tidak langsung ke DB
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Terminasi sesi PHP & penghapusan cookie sesi di sisi server (logout)
|   2. Pembersihan kunci localStorage SkillBridge & redirect JS ke index.php
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Terminasi Sesi Server
// Input   : Sesi PHP aktif
// Proses  : Memuat auth.php lalu memanggil logout() sebelum output HTML
// Output  : Sesi & cookie sesi pengguna dihapus dari server/browser
// ------------------------------------------------------------------------
require_once __DIR__ . '/../includes/auth/auth.php';
logout();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logging out...</title>
</head>
<body>
  <!-- [TAHAP 2] Pembersihan State localStorage Sisi Klien & Redirect ke Beranda -->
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
