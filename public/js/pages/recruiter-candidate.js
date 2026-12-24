/*
|==========================================================================
| FITUR        : Render Detail Profil Publik Kandidat Read-Only (HR)
| ROLE         : HR
| LAYER        : Frontend JS
| FILE         : public/js/pages/recruiter-candidate.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/hr/candidate.php
| MEMANGGIL    : public/js/ui.js (UI.el, UI.clear, UI.toast, UI.safeUrl),
|                public/js/api.js (API.getRecruiterCandidate)
| TABEL DB     : Tidak langsung ke DB (via GET /api/hr/candidate.php?id=)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Resolusi ?id dari URL & helper tanggal header + chip skill
|   2. Render profil dasar, avatar/inisial, daftar skill confirmed, & tabel evidence
|   3. Bootstrap load() untuk mengambil data kandidat dari API
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Resolusi Parameter ?id & Helper Tanggal / Chip Skill
// Input   : window.location.search (?id=)
// Proses  : Membaca candidateId numerik serta menyiapkan helper renderDate() & chip()
// Output  : Konstanta candidateId dan helper DOM siap pakai
// ------------------------------------------------------------------------
const { el, clear } = UI;

// ==== State / Init — ID kandidat dari query param ?id= ====
const candidateId = Number(new URLSearchParams(window.location.search).get("id"));

// ==== Helper: Tanggal Header ====
// Menulis tanggal hari ini (format Indonesia) ke elemen #rec-today bila ada.
// Tidak menerima parameter, tidak mengembalikan nilai.
function renderDate() {
  const months = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
  ];
  const now = new Date();
  const today = document.getElementById("rec-today");
  if (today) today.textContent = `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
}

// ==== Helper: Chip Skill ====
// Membuat elemen chip skill (dot + label). Parameter: label nama skill.
// Mengembalikan node <span class="rec-skill-chip">.
function chip(label) {
  return el("span", { class: "rec-skill-chip" }, [
    el("span", { class: "rec-skill-dot" }),
    label,
  ]);
}

// ------------------------------------------------------------------------
// [TAHAP 2] Render Profil, Avatar, Skill Confirmed, & Tabel Evidence Kandidat
// Input   : Objek data { candidate, skills[], evidence[] }
// Proses  : Mengisi detail identitas + avatar/inisial, merender chip skill
//           confirmed, dan membangun tabel evidence dengan validasi UI.safeUrl()
// Output  : Seluruh kartu halaman detail kandidat terisi di DOM
// ------------------------------------------------------------------------
function render(data) {
  const c = data.candidate || {};
  const skills = data.skills || [];
  const evidence = data.evidence || [];

  // ==== Header & Profil Dasar ====
  document.title = `${c.name || "Kandidat"} · Detail Kandidat · SkillBridge`;
  document.getElementById("cand-title").textContent = c.name || "Detail Kandidat";
  document.getElementById("cand-target").textContent = c.target_role || "Belum Ditentukan";
  document.getElementById("cand-name").textContent = c.name || "—";
  document.getElementById("cand-role").textContent = c.target_role || "Belum Ditentukan";
  document.getElementById("cand-email").textContent = c.email || "—";

  // ==== Avatar: gambar bila ada, fallback inisial nama ====
  const avatarWrap = document.getElementById("cand-avatar-wrap");
  if (avatarWrap) {
    clear(avatarWrap);
    if (c.avatar_url) {
      avatarWrap.append(el("img", {
        src: c.avatar_url,
        alt: c.name || "Candidate Avatar",
        style: "width: 52px; height: 52px; border-radius: 50%; object-fit: cover; border: 2px solid var(--rec-border, #e2e8f0)"
      }));
    } else {
      const initials = (c.name || "K").split(" ").map(w => w[0]).slice(0, 2).join("").toUpperCase();
      avatarWrap.append(el("div", {
        style: "width: 52px; height: 52px; border-radius: 50%; background: #6366f1; color: #ffffff; display: grid; place-items: center; font-weight: 700; font-size: 18px",
        text: initials
      }));
    }
  }

  // ==== Skill Confirmed: daftar chip + jumlah ====
  const skillWrap = document.getElementById("cand-skills");
  clear(skillWrap);
  if (!skills.length) {
    skillWrap.append(el("p", { class: "rec-empty", text: "Belum ada skill confirmed." }));
  } else {
    for (const name of skills) skillWrap.append(chip(name));
  }
  document.getElementById("cand-skill-count").textContent =
    `${skills.length} skill confirmed`;

  // ==== Evidence: tabel tautan (judul, tipe, link) ====
  // URL difilter via UI.safeUrl; link dokumen khusus untuk skema http/https,
  // tautan lain ditampilkan tanpa gaya tombol, URL tidak aman jadi teks "—".
  const body = document.getElementById("cand-evidence");
  clear(body);
  if (!evidence.length) {
    body.append(el("tr", {}, [
      el("td", { colspan: "3", class: "rec-empty", text: "Belum ada evidence." }),
    ]));
  } else {
    for (const item of evidence) {
      // Tentukan sel tautan: aman+http = tombol dokumen, aman = tautan biasa, lain = "—"
      const safe = UI.safeUrl(item.url);
      const isHttp = /^https?:\/\//i.test(item.url || "");
      let linkCell;
      if (safe && isHttp) {
        linkCell = el("a", {
          href: safe,
          target: "_blank",
          rel: "noopener noreferrer",
          class: "rec-pager-link",
          style: "display: inline-flex; align-items: center; gap: 4px; font-weight: 600; color: #4338ca; text-decoration: none; background: #e0e7ff; padding: 4px 10px; border-radius: 6px; border: 1px solid #c7d2fe; font-size: 12px;",
          text: "📄 Buka / Unduh Dokumen",
        });
      } else if (safe) {
        linkCell = el("a", {
          href: safe,
          target: "_blank",
          rel: "noopener noreferrer",
          class: "rec-pager-link",
          text: "Buka tautan",
        });
      } else {
        linkCell = el("span", { text: "—" });
      }
      body.append(el("tr", {}, [
        el("td", { text: item.title || "—" }),
        el("td", {}, [el("span", { class: "rec-badge rec-badge--indigo", text: item.type || "—" })]),
        el("td", {}, [linkCell]),
      ]));
    }
  }
  document.getElementById("cand-evidence-count").textContent =
    `${evidence.length} evidence`;
}

// ------------------------------------------------------------------------
// [TAHAP 3] Bootstrap Pengambilan Data Detail Kandidat dari API (load)
// Input   : candidateId & API.getRecruiterCandidate(candidateId)
// Proses  : Validasi ID kandidat, fetch API, lalu memanggil render(data) atau
//           menampilkan toast error saat gagal/tidak ditemukan
// Output  : Halaman detail kandidat selesai dimuat
// ------------------------------------------------------------------------
async function load() {
  renderDate();
  if (!candidateId) {
    UI.toast("ID kandidat tidak valid.");
    document.getElementById("cand-title").textContent = "Kandidat tidak ditemukan";
    return;
  }
  try {
    const data = await API.getRecruiterCandidate(candidateId);
    render(data);
  } catch (err) {
    UI.toast("Gagal memuat detail kandidat: " + err.message);
    document.getElementById("cand-title").textContent = "Kandidat tidak ditemukan";
  }
}

// ==== Entry Point ====
// Jalankan pemuatan data saat script dieksekusi.
load();
