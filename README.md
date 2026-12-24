<div align="center">

# SkillBridge

**Evidence-Driven Talent Readiness & Discovery Platform**

Platform berbasis web yang membantu mahasiswa mengubah CV naratif menjadi **profil kompetensi berbasis bukti**, memetakan **skill gap secara deskriptif tanpa skor persentase semu**, dan terhubung langsung dengan **perusahaan mitra (HR)**.

<p>
  <a href="https://skillsbridge.my.id/"><img src="https://img.shields.io/badge/Web%20Live-skillsbridge.my.id-1e3a8a?style=for-the-badge" alt="Web Live" /></a>
  <a href="https://youtu.be/DfS29XRXSqs"><img src="https://img.shields.io/badge/Video%20Demo-YouTube%20Unlisted-ff1377?style=for-the-badge&logo=youtube&logoColor=white" alt="Video Demo" /></a>
  <img src="https://img.shields.io/badge/PHP-8.3%20Native-4f5b93?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3" />
  <img src="https://img.shields.io/badge/PostgreSQL-16%20(3NF)-336791?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL 16" />
  <img src="https://img.shields.io/badge/Cloudflare-R2%20Storage-f38020?style=for-the-badge&logo=cloudflare&logoColor=white" alt="Cloudflare R2" />
</p>

<p>
  <a href="#tentang-skillbridge">Tentang</a> ·
  <a href="#fitur-utama">Fitur</a> ·
  <a href="#alur--arsitektur">Arsitektur</a> ·
  <a href="#basis-data">Basis Data</a> ·
  <a href="#cara-menjalankan-secara-lokal">Instalasi</a> ·
  <a href="#akun-uji">Akun Uji</a> ·
  <a href="#tim-pengembang">Tim</a>
</p>

<sub>Project-Based Learning (PBL) · Kelas <b>TI-2D</b> · D-IV Teknik Informatika · Jurusan Teknologi Informasi · <b>Politeknik Negeri Malang</b> · Gasal 2026/2027</sub>

</div>

---

## Tautan Penting

| Sumber | Tautan |
| :--- | :--- |
| **Aplikasi Web Live** | https://skillsbridge.my.id/ |
| **Video Promosi** *(YouTube Unlisted, 3:06)* | https://youtu.be/DfS29XRXSqs |
| **Desain UI/UX** *(Figma)* | https://www.figma.com/design/JjHoDHJQ9Cs3OM5JQiNDtR/SkillBridge?node-id=534-2 |
| **Ruang Kerja Proyek** *(Notion)* | https://app.notion.com/p/SkillBridge-Ruang-Tim-Proyek-3d163d52a5b380f3b2d6dba6ad4729e4 |

---

## Tentang SkillBridge

SkillBridge dirancang untuk menjembatani kesenjangan antara kesiapan mahasiswa dan kebutuhan kompetensi industri melalui tiga prinsip utama:

| Bukan Job Portal Konvensional | Bukan LMS | Tanpa Skor `%` Semu |
| :--- | :--- | :--- |
| Tidak ada *Easy Apply* dengan CV kosong. Kompetensi dibuktikan terlebih dahulu lewat **Evidence** yang terhubung ke keahlian nyata. | Tidak menyediakan video atau modul kursus internal. **Skill Gap** berfungsi sebagai kompas proyek belajar mandiri mahasiswa. | Kesiapan ditampilkan secara kualitatif melalui triangulasi bukti (**Exploring → Growing → Strong**), bukan persentase kecocokan yang menekan. |

---

## Fitur Utama

### Mahasiswa (`user` ↔ `mahasiswa`)
- **Autentikasi & Reset Sandi** — Registrasi, login aman (bcrypt + cek `is_active`), serta lupa/reset kata sandi bertoken SHA-256 berlaku 1 jam.
- **Scan CV ATS Sisi Klien** — Unggah berkas PDF (maks. 5 MB) yang diparsing langsung di peramban menggunakan **Mozilla PDF.js `3.11.174`** dan pencocokan regex kamus skill.
- **Review & Konfirmasi Manual** — Kandidat keahlian hasil pemindaian berstatus `candidate` hingga ditinjau dan dikonfirmasi pengguna.
- **My Skills & Triangulasi Bukti** — Kelola daftar keahlian mandiri dengan status kualitatif *Growing* atau *Strong*.
- **Evidence Portofolio** — Simpan 6 jenis bukti (`cv`, `project`, `portfolio`, `certificate`, `github`, `assessment`) bermetadata `JSONB` di **Cloudflare R2** melalui proxy `public/media.php`.
- **Skill Gap Deskriptif** — Perbandingan otomatis *Skills You Already Have* vs *What to Explore Next* menggunakan view `v_skill_gap`.
- **Target Karier, Lowongan & Respons 2 Arah** — Pilih arah karier, lihat lowongan aktif dengan label Tier 1/2/3, *express interest*, buka portofolio publik read-only (`public/p.php?token=<uuid>`), dan balas status seleksi HR langsung dari dashboard.

### Perusahaan Mitra / HR (`hr`)
- **Pendaftaran Mandiri Perusahaan** — Jalur registrasi khusus perusahaan & PIC recruiter (`public/register-hr.php`).
- **Profil & Logo Perusahaan** — Pengelolaan identitas perusahaan, deskripsi, tautan situs, logo (lokal/R2), dan metrik rekrutmen real-time.
- **Manajemen Lowongan (Target Roles)** — CRUD posisi di `job_vacancies` yang terhubung langsung ke katalog karier mahasiswa.
- **Pipeline Seleksi Kandidat 2 Arah** — Filter pelamar, perbarui status (`New` → `Shortlisted` → `Interview` → `Accepted` / `Rejected`) beserta `decision_payload` JSONB, dan terima konfirmasi balasan dari mahasiswa.
- **Detail Kandidat Publik** — Tinjau skill terkonfirmasi dan bukti portofolio khusus untuk mahasiswa yang membuka akses publik.
- **Tim Recruiter, Log Aktivitas & Pengaturan Email** — Kelola anggota tim, pantau riwayat aksi, serta atur preferensi notifikasi email perusahaan.

### Administrator (`admin`)
- **Dashboard Statistik Real-Time** — Pantau jumlah pengguna, admin, master skill, karier, pemetaan, evidence, dan lowongan aktif.
- **Manajemen Pengguna & Anti-Lockout** — Kelola akun, ubah peran, dan *soft-delete* (`users.is_active`) dengan proteksi agar admin tidak mengunci dirinya sendiri.
- **Master Data & Pemetaan** — CRUD `skills`, `careers`, dan relasi `career_skill_requirements` (`is_mandatory`).
- **Moderasi Lowongan** — Tinjau dan atur status lowongan lintas perusahaan (`active`, `inactive`, `closed`).

---

## Alur & Arsitektur

### Alur Utama Ekosistem 3 Peran

```mermaid
flowchart LR
    A["1. Daftar / Login<br/>(Mhs · HR · Admin)"] --> B["2. Scan CV PDF.js<br/>& Review Manual"]
    B --> C["3. Evidence (R2)<br/>& Skill Gap"]
    C --> D["4. Minat Lowongan &<br/>Portofolio Publik UUID"]
    D --> E["5. Seleksi HR &<br/>Balasan 2 Arah"]
```

### Arsitektur 3-Tier

```mermaid
flowchart TD
    C["Presentation Layer<br/>HTML5 · Native CSS3 · Vanilla JS (ES6+) · Mozilla PDF.js 3.11.174"]
    S["Application Logic Layer<br/>PHP 8.3 Native · PDO · Session & Multi-Role · CSRF · media.php · SMTP RFC 5321"]
    DB[("PostgreSQL 16 (3NF)<br/>15 Tabel Domain + 2 Sistem + v_skill_gap")]
    R2[("Cloudflare R2<br/>CV · Evidence · Avatar · Logo")]
    SMTP["SMTP Server<br/>Reset Sandi & Notifikasi"]

    C -->|"HTTPS / JSON + X-CSRF-Token"| S
    S --> DB
    S --> R2
    S --> SMTP
```

---

## Basis Data

Basis data **PostgreSQL 16** dirancang dalam **15 tabel domain** (3NF), ditambah **2 tabel sistem/operasional** dan **1 view aktif**:

| Kelompok | Tabel / View | Fungsi |
| :--- | :--- | :--- |
| **Pengguna & Kompetensi (9)** | `users`, `password_reset_tokens`, `student_profiles`, `careers`, `skills`, `career_skill_requirements`, `user_skills`, `evidence`, `evidence_skills` | Akun multi-role, reset sandi SHA-256, profil publik UUID, katalog karier & skill, keahlian pengguna, dan bukti JSONB |
| **Perusahaan & Rekrutmen (6)** | `companies`, `company_recruiters`, `recruiter_activity_logs`, `job_vacancies`, `candidate_pipelines`, `company_email_settings` | Identitas perusahaan, tim HR, log aktivitas, lowongan, seleksi dua arah, dan pengaturan email |
| **View & Tabel Sistem** | `v_skill_gap` *(view)*, `mail_logs`, `schema_migrations` | Kalkulasi skill gap real-time, fallback log email, dan pelacak migrasi CLI |

---

## Teknologi

| Lapisan | Teknologi | Detail |
| :--- | :--- | :--- |
| **Backend** | PHP 8.3 Native | Arsitektur modular `includes/` & `public/`, `PDO_PGSQL`, tanpa framework |
| **Database** | PostgreSQL 16 | `JSONB`, indeks GIN & B-Tree, `CHECK` & `UNIQUE` constraint, ACID |
| **Frontend** | HTML5, Native CSS3, Vanilla JS | `style.css`, `admin.css`, `recruiter.css` — ringan tanpa build step |
| **Parsing PDF** | Mozilla PDF.js `3.11.174` | Ekstraksi teks CV sisi klien + pratinjau dokumen bukti |
| **Storage** | Cloudflare R2 | Pure-PHP AWS Signature V4, proxy same-origin `public/media.php`, fallback Data URI |
| **Email & Keamanan** | Native SMTP RFC 5321 | `password_hash` bcrypt, CSRF token, prepared statements, soft-delete `is_active` |
| **Deployment** | cPanel & Docker | Auto-deploy `.cpanel.yml`, `Dockerfile` (`php:8.3-apache`), `tools/migrate.php` |

---

## Pratinjau Wireframe Desain (Figma)

<details>
<summary><b>Klik untuk membuka pratinjau wireframe antarmuka mahasiswa</b></summary>
<br />

| Dashboard | Career Target | My Skills |
| :---: | :---: | :---: |
| ![Dashboard](docs/design/Dashboard.jpg) | ![Career Target](docs/design/Career-Target.jpg) | ![My Skills](docs/design/My-Skills.jpg) |

| Evidence | Skill Gap |
| :---: | :---: |
| ![Evidence](docs/design/Evidence.jpg) | ![Skill Gap](docs/design/Skill-Gap.jpg) |

</details>

---

## Cara Menjalankan secara Lokal

### Prasyarat
- **PHP 8.x** dengan ekstensi `pdo_pgsql` (verifikasi: `php -m | grep pdo_pgsql`)
- **PostgreSQL 13+** lokal atau **Supabase PostgreSQL**

### 1. Konfigurasi Environment
```bash
cp .env.example .env
```
Isi kredensial database, Cloudflare R2 (opsional — otomatis fallback ke Data URI/lokal), dan SMTP (opsional — otomatis fallback ke tabel `mail_logs`). **Jangan pernah commit berkas `.env`.**

### 2. Siapkan Skema, Seed & Migrasi
```bash
psql -U postgres -d skillbridge -f db/schema.sql
psql -U postgres -d skillbridge -f db/seed.sql

php tools/migrate.php --status
php tools/migrate.php
```
> *Tips:* Setelah tabel `companies` memiliki data, Anda dapat menjalankan `db/seed_vacancies_intern.sql` untuk mengisi contoh lowongan magang.

### 3. Jalankan Web Server Lokal
Document root aplikasi **wajib** mengarah ke folder `public/`:
```bash
php -S localhost:8000 -t public
```
Buka **http://localhost:8000** di peramban.

### Alternatif: Docker
```bash
docker build -t skillbridge .
docker run -p 8080:80 --env-file .env skillbridge
```

---

## Akun Uji

Demi keamanan, kata sandi akun nyata tidak dicantumkan di repositori ini.

| Peran | Halaman Login | Keterangan |
| :--- | :--- | :--- |
| **Mahasiswa** | `/login.php` | Akun uji demo disampaikan terpisah kepada dosen pengampu |
| **HR / Recruiter** | `/login.php` | Akun uji demo disampaikan terpisah, atau buat baru via `/register-hr.php` |
| **Administrator** | `/login.php` | Akun uji demo disampaikan terpisah kepada dosen pengampu |

Untuk membuat akun baru di database lokal via CLI, ikuti panduan pada [`docs/USER_CREATION_GUIDE.md`](docs/USER_CREATION_GUIDE.md).

---

## Struktur Direktori

```text
SkillBridge/
├── public/          # Web document root (halaman publik, mahasiswa, hr, admin, api, css, js)
├── includes/        # Kode backend non-publik (config, auth, csrf, password_reset, mail, layouts)
├── db/              # schema.sql, seed.sql, seed_vacancies_intern.sql, migrations/
├── tools/           # migrate.php (CLI migration runner)
├── docker/          # entrypoint.sh untuk container Apache + PHP 8.3
├── docs/            # PRD, spesifikasi teknis, arsitektur, dan panduan responsivitas
├── .cpanel.yml      # Konfigurasi auto-deployment cPanel
├── .env.example     # Template variabel environment (aman di-commit)
├── Dockerfile       # Definisi image Docker produksi
└── TROUBLESHOOTING.md
```

---

## Dokumentasi Terkait

- [`docs/rumusan_final_arsitektur_skillbridge.md`](docs/rumusan_final_arsitektur_skillbridge.md) — Arsitektur & alur kerja 3 peran
- [`docs/SPEC_EVIDENCE_DAN_ATS_SCANNER.md`](docs/SPEC_EVIDENCE_DAN_ATS_SCANNER.md) — Spesifikasi Evidence & CV ATS Scanner
- [`docs/PRD.md`](docs/PRD.md) & [`docs/PRD-admin-hr.md`](docs/PRD-admin-hr.md) — Product Requirements Document
- [`docs/USER_CREATION_GUIDE.md`](docs/USER_CREATION_GUIDE.md) — Panduan pembuatan akun lokal
- [`TROUBLESHOOTING.md`](TROUBLESHOOTING.md) — Panduan debug koneksi PostgreSQL lokal

---

## Tim Pengembang

<div align="center">

| Nama Anggota | NIM | Peran |
| :--- | :---: | :--- |
| **Haikal Maghsin** | `254107020189` | Ketua Tim & Lead Backend Developer |
| **Geraldi Rama Nugraha** | `254107020100` | Lead UI/UX Designer (Figma), Frontend Slicer & QA Tester |
| **M. Javier Thufail** | `254107020019` | Sekretaris, Lead Documentator (Notion) & Finishing UI |
| **Marvelino Husca** | `254107020184` | Analis & Asisten Basis Data / Security Auditor |

<sub>Jurusan Teknologi Informasi · Program Studi D-IV Teknik Informatika · Politeknik Negeri Malang · 2026</sub>

</div>
