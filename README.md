<div align="center">

# SkillBridge

**Platform *Evidence-Driven Talent Readiness & Discovery* untuk Mahasiswa, Perusahaan Mitra (HR), dan Administrator**

[![Web Live](https://img.shields.io/badge/Web%20Live-skillsbridge.my.id-1e3a8a?style=for-the-badge)](https://skillsbridge.my.id/)
[![Video Demo](https://img.shields.io/badge/Video%20Promosi-YouTube%20Unlisted-ff1377?style=for-the-badge&logo=youtube&logoColor=white)](https://youtu.be/DfS29XRXSqs)
[![PHP](https://img.shields.io/badge/PHP-8.3%20Native-4f5b93?style=for-the-badge&logo=php&logoColor=white)](#teknologi)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16%20(3NF)-336791?style=for-the-badge&logo=postgresql&logoColor=white)](#arsitektur--basis-data)

Project-Based Learning (PBL) · Kelas **TI-2D** · Program Studi **D-IV Teknik Informatika**  
Jurusan Teknologi Informasi · **Politeknik Negeri Malang** · Semester Gasal 2026/2027

</div>

---

## Tautan Cepat

| Sumber | Tautan |
| :--- | :--- |
| Aplikasi Web Live | https://skillsbridge.my.id/ |
| Video Promosi (YouTube *Unlisted*, 3:06) | https://youtu.be/DfS29XRXSqs |
| Repositori GitHub | https://github.com/HaikalMaghsin/SkillBridge.git |
| Ruang Tim Proyek (Notion) | https://app.notion.com/p/SkillBridge-Ruang-Tim-Proyek-3d163d52a5b380f3b2d6dba6ad4729e4 |
| Desain UI/UX (Figma) | https://www.figma.com/design/JjHoDHJQ9Cs3OM5JQiNDtR/SkillBridge?node-id=534-2 |

---

## Tentang SkillBridge

**SkillBridge** membantu mahasiswa dan *fresh graduate* menerjemahkan CV naratif menjadi **profil kompetensi berbasis bukti (*evidence*)** serta memetakan kesenjangan keterampilan (*skill gap*) secara **deskriptif tanpa skor persentase artifisial**.

### Prinsip Produk
- **Bukan Job Portal Konvensional:** Mahasiswa tidak melakukan *Easy Apply* dengan CV kosong; kompetensi dibuktikan terlebih dahulu melalui portofolio nyata.
- **Bukan LMS:** Tidak ada modul/video kursus internal; halaman *Skill Gap* berfungsi sebagai kompas proyek mandiri.
- **Tanpa Skor Persentase Semu:** Kesiapan dinilai secara kualitatif melalui triangulasi bukti (**Growing → Strong**), bukan angka `% match`.

---

## Fitur Utama (3 Peran)

| Peran | Enum DB | Fitur yang Tersedia |
| :--- | :---: | :--- |
| **Mahasiswa / Fresh Graduate** | `user` | Registrasi, login & reset sandi; unggah & scan CV PDF (maks. 5 MB) sisi klien via **Mozilla PDF.js `3.11.174`**; review & konfirmasi kandidat skill; CRUD *My Skills* (*Growing*/*Strong*); manajemen *Evidence* (6 tipe: `cv`, `project`, `portfolio`, `certificate`, `github`, `assessment`) dengan metadata `JSONB` di **Cloudflare R2**; analisis *Skill Gap* deskriptif via `v_skill_gap`; katalog lowongan adaptif Tier 1/2/3; *express interest*; portofolio publik read-only (`public/p.php?token=<uuid>`); serta respons dua arah terhadap status seleksi HR. |
| **Perusahaan Mitra (HR / Recruiter)** | `hr` | Registrasi mandiri perusahaan & PIC (`public/register-hr.php`); pengelolaan profil & logo perusahaan; CRUD lowongan (`job_vacancies`); pipeline seleksi kandidat dua arah (`New` → `Shortlisted` → `Interview` → `Accepted` / `Rejected`) dengan `decision_payload` JSONB; tinjauan detail kandidat publik read-only; log aktivitas tim; manajemen anggota recruiter; serta pengaturan notifikasi email perusahaan. |
| **Administrator** | `admin` | Dashboard statistik platform real-time; manajemen pengguna & *soft-delete* akun (`users.is_active`); manajemen akun administrator dengan proteksi anti-lockout; CRUD master `skills`, `careers`, dan pemetaan `career_skill_requirements`; serta moderasi status lowongan lintas perusahaan (`active`, `inactive`, `closed`). |

---

## Teknologi

| Lapisan | Teknologi | Keterangan |
| :--- | :--- | :--- |
| **Backend** | PHP 8.3 Native (`PDO_PGSQL`) | Arsitektur modular `includes/` & `public/` tanpa framework |
| **Database** | PostgreSQL 16 (3NF) | **15 tabel domain** + 2 tabel sistem (`mail_logs`, `schema_migrations`) + 1 view (`v_skill_gap`) |
| **Frontend** | HTML5, **Native CSS3**, Vanilla JS (ES6+) | `style.css`, `admin.css`, `recruiter.css`, tanpa Tailwind CSS |
| **Ekstraksi CV** | Mozilla PDF.js `3.11.174` | Parsing teks PDF langsung di peramban klien |
| **Object Storage** | Cloudflare R2 (pure-PHP AWS SigV4) | Proxy same-origin `public/media.php` + fallback Data URI/lokal |
| **Email & Auth** | Native SMTP Client (RFC 5321) | Reset sandi bertoken SHA-256 (masa berlaku 1 jam), bcrypt, CSRF token |
| **Deployment** | cPanel & Docker | `.cpanel.yml`, `Dockerfile` (`php:8.3-apache`), `tools/migrate.php` |

---

## Arsitektur & Basis Data

```text
[ Browser (HTML5 · Native CSS3 · Vanilla JS · PDF.js 3.11.174) ]
                         │
              HTTPS / JSON + X-CSRF-Token
                         ▼
[ PHP 8.3 Native · Auth/Session/CSRF · SMTP RFC 5321 · media.php ]
         │                        │                      │
         ▼                        ▼                      ▼
[ PostgreSQL 16 ]        [ Cloudflare R2 ]         [ SMTP Server ]
15 Tabel Domain          CV, Evidence,             Reset Sandi &
+ 2 Tabel Sistem         Avatar, Logo              Fallback mail_logs
+ 1 View v_skill_gap
```

**Ringkasan 15 tabel domain:**
- *Pengguna & Kompetensi (9 tabel):* `users`, `password_reset_tokens`, `student_profiles`, `careers`, `skills`, `career_skill_requirements`, `user_skills`, `evidence`, `evidence_skills`.
- *Perusahaan, Lowongan & Rekrutmen (6 tabel):* `companies`, `company_recruiters`, `recruiter_activity_logs`, `job_vacancies`, `candidate_pipelines`, `company_email_settings`.
- *Objek tambahan:* view `v_skill_gap` serta tabel sistem `mail_logs` dan `schema_migrations`.

---

## Cara Menjalankan secara Lokal

### Prasyarat
- **PHP 8.x** dengan ekstensi `pdo_pgsql` (cek: `php -m | grep pdo_pgsql`)
- **PostgreSQL 13+** (lokal atau Supabase)

### Langkah-langkah
1. **Salin template environment:**
   ```bash
   cp .env.example .env
   ```
   Sesuaikan konfigurasi database, Cloudflare R2, dan SMTP pada `.env`. **Jangan pernah commit berkas `.env`.**

2. **Inisialisasi skema, seed, dan migrasi:**
   ```bash
   psql -U postgres -d skillbridge -f db/schema.sql
   psql -U postgres -d skillbridge -f db/seed.sql

   php tools/migrate.php --status
   php tools/migrate.php
   ```
   *(Opsional: jalankan `db/seed_vacancies_intern.sql` setelah tabel `companies` terisi untuk contoh lowongan magang.)*

3. **Jalankan server lokal (document root wajib `public/`):**
   ```bash
   php -S localhost:8000 -t public
   ```
   Akses `http://localhost:8000` di peramban.

4. **Alternatif via Docker:**
   ```bash
   docker build -t skillbridge .
   docker run -p 8080:80 --env-file .env skillbridge
   ```

---

## Akun Uji

Untuk menjaga keamanan dan privasi, kata sandi akun nyata tidak disimpan di repositori ini. Akun uji demo untuk evaluasi dosen disampaikan secara terpisah oleh tim pengembang.

| Peran | Halaman Login | Keterangan Akun Uji |
| :--- | :--- | :--- |
| Mahasiswa | `/login.php` | Akun contoh diberikan terpisah kepada dosen pengampu |
| HR / Recruiter | `/login.php` | Akun contoh diberikan terpisah (atau daftar baru via `/register-hr.php`) |
| Administrator | `/login.php` | Akun contoh diberikan terpisah kepada dosen pengampu |

Panduan pembuatan akun uji lokal melalui CLI tersedia di [`docs/USER_CREATION_GUIDE.md`](docs/USER_CREATION_GUIDE.md).

---

## Struktur Direktori

```text
SkillBridge/
├── public/       # Web document root (publik, mahasiswa, hr, admin, api, css, js)
├── includes/     # Konfigurasi DB/R2, auth, CSRF, password reset, mailer SMTP, layout
├── db/           # schema.sql, seed.sql, seed_vacancies_intern.sql, migrations/
├── tools/        # migrate.php (CLI migration runner)
├── docker/       # entrypoint.sh
├── docs/         # PRD, arsitektur, aturan UI/responsive, dan panduan akun
├── .cpanel.yml   # Konfigurasi auto-deployment cPanel
├── .env.example  # Template variabel environment (aman di-commit)
└── Dockerfile    # Image PHP 8.3 + Apache
```

---

## Tim Pengembang (Kelas TI-2D)

| Nama | NIM | Peran |
| :--- | :---: | :--- |
| **Haikal Maghsin** | 254107020189 | Ketua Tim & Lead Backend Developer |
| **Geraldi Rama Nugraha** | 254107020100 | Lead UI/UX Designer (Figma), Frontend Slicer & QA Tester |
| **M. Javier Thufail** | 254107020019 | Sekretaris, Lead Documentator (Notion) & Finishing UI |
| **Marvelino Husca** | 254107020184 | Analis & Asisten Basis Data / Security Auditor |

---

## Laporan Kontribusi & Dokumentasi — M. Javier Thufail (Milestone 1–3)

Bagian ini merangkum catatan pekerjaan terverifikasi **khusus untuk M. Javier Thufail** (`254107020019`, GitHub author: `Thufaill`) sebagai dokumentasi resmi proyek di repositori.

### 1. Inisiasi 12 Dokumen Manajemen Proyek di Notion (1 Okt – 16 Nov 2026)

Berdasarkan metadata `created_by` pada ruang kerja [Notion SkillBridge](https://app.notion.com/p/SkillBridge-Ruang-Tim-Proyek-3d163d52a5b380f3b2d6dba6ad4729e4):

| No | Nama Dokumen | Tanggal Dibuat | Cakupan |
| :---: | :--- | :---: | :--- |
| 1 | Project Charter — SkillBridge | 01 Okt 2026 | Piagam proyek, tujuan, batasan ruang lingkup, dan pemangku kepentingan |
| 2 | Scope Statement — SkillBridge | 03 Okt 2026 | Pernyataan ruang lingkup dan daftar *deliverable* sistem |
| 3 | Work Breakdown Structure (WBS) | 03 Okt 2026 | Hierarki paket kerja proyek Level 0–2 |
| 4 | Model Kebutuhan (Use Case) | 03 Okt 2026 | Pemodelan aktor Mahasiswa, HR, dan Admin |
| 5 | Jadwal Proyek *(Database 15 Task)* | 09 Okt 2026 | Penjadwalan tugas tim (pembaruan terakhir 24 Okt 2026) |
| 6 | Governance Log — SkillBridge | 18 Okt 2026 | Catatan tata kelola dan perubahan proyek |
| 7 | Sustainability Assessment — SkillBridge | 18 Okt 2026 | Analisis keberlanjutan produk |
| 8 | Team Charter & RACI Matrix | 18 Okt 2026 | Kesepakatan kerja tim dan matriks tanggung jawab |
| 9 | Resource Plan — SkillBridge | 24 Okt 2026 | Perencanaan sumber daya proyek |
| 10 | Budget Plan — SkillBridge | 02 Nov 2026 | Estimasi biaya dan anggaran pengembangan |
| 11 | Communication Plan *(Database)* | 08 Nov 2026 | Matriks komunikasi tim & stakeholder (diperbarui 12 Nov 2026) |
| 12 | Risk Register *(Database)* | 16 Nov 2026 | Identifikasi risiko teknis beserta rencana mitigasi |

### 2. Riwayat Kontribusi Kode di Git (Author: `Thufaill`)

| Tanggal | Commit | Berkas Utama | Ringkasan Perubahan |
| :---: | :---: | :--- | :--- |
| 10 Nov 2026 | `63ea628` | `README.md` | Pembaruan awal dokumentasi repositori |
| 25 Nov 2026 | `aec05f6` | `.gitignore`, `public/css/style.css`, `public/js/ui.js`, `login.php`, `register.php`, `register-hr.php` | Styling CSS form autentikasi & komponen UI pendukung |
| 25 Nov 2026 | `1e27b86` | *(merge)* | Sinkronisasi branch `origin/main` |
| 25 Nov 2026 | `bbbd6b4` | `public/css/recruiter.css`, `recruiter-activity.js`, `recruiter.js`, `ui.js` | Penataan gaya & antarmuka panel aktivitas recruiter |
| 25 Nov 2026 | `2f8fa49` | `includes/layouts/public_header.php`, `public/css/style.css` | Standardisasi layout header pada halaman publik |
| 25 Nov 2026 | `706b0ea` | `public/logout.php` | Pembersihan penyimpanan lokal sisi klien saat logout |
| 25 Nov 2026 | `ce954ab`, `f0b19dd`, `9994996` | `includes/layouts/public_header.php`, `public/css/style.css` | Iterasi & finalisasi stylesheet global serta header publik |
| 26 Nov 2026 | `9478c2c` | `public/css/recruiter.css` | Penataan layout kartu dan dashboard panel recruiter (+132 baris) |
| 27 Nov 2026 | `db73b24` | `public/js/ui.js` | Pembaruan helper DOM, modal, toast, dan navigasi |
| 24 Des 2026 | *(commit ini)* | `README.md` | Penyempurnaan dokumentasi proyek lengkap & laporan kontribusi M3 |

### 3. Penyelesaian Luaran Akhir Milestone 3 (Minggu 13–17)

- **Audit Teknis & Basis Data:** Mencocokkan perubahan PDM **8 → 15 tabel domain** (+ 2 tabel sistem & view `v_skill_gap`) terhadap `db/schema.sql`, seluruh migrasi di `db/migrations/`, dan kode PHP; mendokumentasikan temuan `BUG-03` (`career.js:204`), `BUG-04` (perbedaan kolom `company_email_settings` migrasi vs DDL inline API), `BUG-06` (CSS `mahasiswa/cv.php`), dan `BUG-07` (teks UI minor).
- **Tangkapan Layar Versi Akhir:** Pengambilan **29 tangkapan layar** (publik, Mahasiswa, HR, dan Admin) dari `https://skillsbridge.my.id/` menggunakan Playwright dengan penyamaran data/email pribadi serta pemetaan 30 rute UI (`daftar-fitur.md`).
- **Laporan Akhir Milestone 3:** Penyusunan `M3_TI-2D_SkillBridge_Laporan.pdf` (42 halaman, dilengkapi `pdm_lengkap.png` orientasi lanskap) dan `M3_TI-2D_SkillBridge_Laporan.docx`.
- **Buku Manual Pengguna:** Penyusunan `M3_TI-2D_SkillBridge_Manual.pdf` (18 halaman, 15 tangkapan layar asli versi akhir, mencakup seluruh fitur 3 peran dan pesan galat asli aplikasi).
- **Poster A2 Siap Cetak:** Perancangan hingga peningkatan visual akhir `M3_TI-2D_SkillBridge_Poster.pdf` & `.png` (`420 × 594 mm`, ~240 DPI) lengkap dengan logo resmi JTI & Politeknik Negeri Malang serta dua kode QR (Web Live & Video Promosi).
- **Slide Presentasi & Video Promosi:** Penyusunan `M3_TI-2D_SkillBridge_Slide.pdf` (10 slide 16:9), perekaman & pengunggahan **Video Promosi YouTube *Unlisted*** (**`https://youtu.be/DfS29XRXSqs`**, durasi `3:06`, terverifikasi HTTP `200`).
- **Dokumentasi Repositori:** Pembaruan `README.md` ini dengan panduan instalasi, arsitektur, teknologi aktual, dan ringkasan keamanan tanpa membocorkan kredensial.

---

## Catatan Keamanan

- Jangan menyimpan `.env`, kunci API, atau kata sandi akun nyata di dalam repositori.
- Panduan arsitektur & pengembangan tersedia di `Agents.md` dan folder `docs/`.
- Panduan pemecahan masalah koneksi PostgreSQL lokal tersedia di [`TROUBLESHOOTING.md`](TROUBLESHOOTING.md).
