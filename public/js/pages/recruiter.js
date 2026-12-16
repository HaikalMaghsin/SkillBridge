// @frontend-doc
// @cari: role=hr | modul=Dashboard | file=recruiter.js | topik=getRecruiterCompany, getRecruiterStats, company-title, company-badge, hr-notif-badge, rec-stats-grid, rec-team-body, rec-role-row, terverifikasi, rekrutmen
// =============================================================================
// recruiter.js — dashboard panel Perusahaan & Recruiter (HR)
// =============================================================================
// Deskripsi : Mengisi dashboard HR: banner perusahaan, 5 kartu statistik, ringkasan
//             tim recruiter, daftar target role, dan feed aktivitas terbaru. Seluruh
//             data diambil dari endpoint API recruiter lalu dirender ke DOM.
// Role      : hr
// Dipanggil  : halaman dashboard recruiter via <script src=".../pages/recruiter.js">
// Bergantung : public/js/ui.js (UI.el, UI.clear, UI.formatDateTime), API client (API.*),
//              CSS kelas rec-* / rec-badge*
// Catatan   : Membutuhkan elemen DOM ber-id rec-*, company-*, roles-*, team-*,
//             hr-notif-badge. renderActivity menerima respons array maupun objek
//             { activities, new_count }.
// =============================================================================
const { el, clear } = UI;

// ==== Konstanta Badge & Label ====

// Map status/role tim ke badge pill (selaras desain Figma)
const STATUS_BADGE = {
  active: "rec-badge--indigo",
  inactive: "rec-badge--gray",
  pending: "rec-badge--pink",
};

const STATUS_LABEL = {
  active: "Aktif",
  inactive: "Nonaktif",
  pending: "Pending",
};

const ACTIVITY_BADGE = {
  candidate_status_update: "rec-badge--indigo",
  status_update: "rec-badge--indigo",
  candidate_shortlist: "rec-badge--indigo",
  candidate_interview: "rec-badge--pink",
  vacancy_created: "rec-badge--pink",
};

const ACTIVITY_LABEL = {
  candidate_status_update: "Kandidat",
  status_update: "Kandidat",
  candidate_shortlist: "Kandidat",
  candidate_interview: "Interview",
  vacancy_created: "Target Role",
};

// ==== Helper ====

// Ambil maksimal 2 huruf inisial untuk avatar anggota tim
// Param: name — nama lengkap; Return: string inisial (<=2 huruf, uppercase)
function initials(name) {
  return String(name || "")
    .split(" ")
    .map((w) => w.charAt(0))
    .join("")
    .slice(0, 2)
    .toUpperCase();
}

// ==== Render Bagian Dashboard ====

// Render nama dan status verifikasi perusahaan di banner atas dashboard
// (company-title, company-badge, company-sub)
async function renderCompany() {
  const data = await API.getRecruiterCompany();
  const c = data?.company;
  const title = document.getElementById("company-title");
  const badge = document.getElementById("company-badge");
  if (title) title.textContent = c ? c.name : "Profil Perusahaan";
  if (badge) badge.textContent = c ? "Terverifikasi" : "Belum terhubung";
  document.getElementById("company-sub").textContent = c
    ? `${c.name} · ${c.industry || "Mitra SkillBridge"}`
    : "Belum terhubung ke perusahaan.";
}

// Muat metrik rekrutmen, daftar role, dan kandidat publik ke 5 kartu statistik
// Gabung getRecruiterStats + getRecruiterRoles + getRecruiterCandidates; render ke #rec-stats-grid
async function renderStats() {
  const [s, roles, candidates] = await Promise.all([
    API.getRecruiterStats(),
    API.getRecruiterRoles(),
    API.getRecruiterCandidates(),
  ]);
  const metrics = {
    teamSize: 0,
    activeRecruiters: 0,
    openRoles: 0,
    totalPositions: 0,
    ...s,
  };
  const mappedSkills = new Set(
    (roles || []).flatMap((r) => r.skills || [])
  ).size;
  const grid = document.getElementById("rec-stats-grid");
  clear(grid);
  const cards = [
    { label: "Tim Recruiter", value: metrics.teamSize, context: `${metrics.activeRecruiters} aktif peninjauan kandidat` },
    { label: "Role Dibuka", value: metrics.openRoles, context: "Target role yang dibuka perusahaan" },
    { label: "Kursi Kosong", value: metrics.totalPositions, context: "Posisi yang menunggu kandidat" },
    { label: "Kandidat Publik", value: (candidates || []).length, context: "Profil publik yang dapat ditinjau" },
    { label: "Skill Terpetakan", value: mappedSkills, primary: true, context: "Kebutuhan skill dari seluruh role aktif" },
  ];
  for (const c of cards) {
    grid.appendChild(
      el("article", { class: "rec-stat-card" }, [
        el("p", { class: "rec-stat-label", text: c.label }),
        el("p", {
          class: `rec-stat-value${c.primary ? " rec-stat-value--primary" : ""}`,
          text: String(c.value),
        }),
        el("p", { class: "rec-stat-context", text: c.context }),
      ])
    );
  }
}

// Render ringkasan 4 anggota tim recruiter teratas
// Isi #team-summary (hitung aktif) + daftar baris ke #rec-team-body
async function renderTeam() {
  const [team, roles] = await Promise.all([API.getRecruiterTeam(), API.getRecruiterRoles()]);
  const active = team.filter((t) => t.status === "active").length;
  document.getElementById("team-summary").textContent =
    `${active} dari ${team.length} anggota aktif · ${roles.length} role terbuka`;

  const body = document.getElementById("rec-team-body");
  clear(body);
  if (team.length === 0) {
    body.appendChild(el("p", { class: "rec-empty", text: "Belum ada anggota tim recruiter." }));
    return;
  }
  for (const m of team.slice(0, 4)) {
    const action = el("a", {
      class: "rec-row-action",
      href: "team.php",
      text: "Lihat",
    });

    body.appendChild(
      el("div", { class: "rec-row" }, [
        el("div", { class: "rec-row-name" }, [
          el("span", { class: "rec-avatar-sm", text: initials(m.name) }),
          el("div", { class: "rec-row-name-text" }, [
            el("span", { class: "rec-row-name-main", text: m.name }),
            el("span", { class: "rec-row-name-sub", text: m.email }),
          ]),
        ]),
        el("div", { class: "rec-row-role" }, [
          el("span", { class: "rec-role-text", text: m.role || "Recruiter" }),
        ]),
        el("div", { class: "rec-row-status" }, [
          el("span", { class: `rec-badge ${STATUS_BADGE[m.status] || "rec-badge--gray"}`, text: STATUS_LABEL[m.status] || m.status }),
        ]),
        el("div", { class: "rec-row-actions" }, [action]),
      ])
    );
  }
}

// Render daftar target role yang dibuka beserta skill kebutuhan dan jumlah kandidat
// Isi #roles-summary, baris ke #rec-roles-body, footer ke #roles-footer
async function renderRoles() {
  const roles = await API.getRecruiterRoles();
  document.getElementById("roles-summary").textContent = `Sorotan dari ${roles.length} target role yang dibuka`;

  const body = document.getElementById("rec-roles-body");
  clear(body);
  for (const r of roles) {
    body.appendChild(
      el("div", { class: "rec-role-row" }, [
        el("div", { class: "rec-role-identity" }, [
          el("span", { class: "rec-role-name", text: r.name }),
          el("span", { class: "rec-role-sub", text: `${r.category} · ${r.positions} posisi` }),
        ]),
        el(
          "div",
          { class: "rec-role-skills" },
          (r.skills || []).map((s) => el("span", { class: "rec-skill-chip", text: s }))
        ),
        el("div", { class: "rec-role-match" }, [
          el("span", { class: "rec-role-match-value", text: String(r.matches) }),
          el("span", { class: "rec-role-match-label", text: "kandidat" }),
        ]),
      ])
    );
  }
  document.getElementById("roles-footer").textContent =
    `${roles.length} target role utama · Berdasarkan kecocokan skill kandidat`;
}

// Muat 4 aktivitas terbaru dan perbarui badge notifikasi pelamar baru di header
// Terima respons array atau { activities, new_count }; perbarui #hr-notif-badge + #rec-activity-body
async function renderActivity() {
  const res = await API.getRecruiterActivity();
  const items = Array.isArray(res) ? res : (res.activities || []);
  const newCount = res && typeof res.new_count === 'number' ? res.new_count : 0;

  // Update notification badge in header
  const notifBadge = document.getElementById("hr-notif-badge");
  if (notifBadge) {
    if (newCount > 0) {
      notifBadge.textContent = String(newCount);
      notifBadge.style.display = "flex";
    } else {
      notifBadge.style.display = "none";
    }
  }

  const body = document.getElementById("rec-activity-body");
  if (!body) return;
  clear(body);

  if (items.length === 0) {
    body.appendChild(el("p", { class: "rec-empty", text: "Belum ada aktivitas recruiter terbaru." }));
    return;
  }

  for (const a of items.slice(0, 4)) {
    const action = a.action || "activity";
    const label = a.type === 'application' ? 'Pelamar Baru' : (ACTIVITY_LABEL[action] || action);
    const text = a.description || `${a.actor || a.recruiter || "—"} melakukan pembaruan`;
    const time = a.time || a.timestamp || "Baru saja";

    body.appendChild(
      el("div", { class: "rec-activity-item" }, [
        el("span", { class: "rec-activity-time", text: UI.formatDateTime(time) }),
        el("div", { class: "rec-activity-content" }, [
          el("span", { class: "rec-activity-text", text }),
          el("span", {
            class: `rec-badge rec-activity-badge ${a.type === 'application' ? 'rec-badge--pink' : (ACTIVITY_BADGE[action] || "rec-badge--gray")}`,
            text: label,
          }),
        ]),
      ])
    );
  }
}

// Tampilkan tanggal hari ini dalam format Indonesia
// Isi #rec-today dengan "D Bulan YYYY" (nama bulan lokal)
function renderDate() {
  const months = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
  ];
  const now = new Date();
  document.getElementById("rec-today").textContent =
    `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
}

// ==== Inisialisasi ====

// Muat seluruh panel dashboard HR secara paralel
// (tiap sub-render dibungkus catch agar satu kegagalan tidak membatalkan sisanya)
async function load() {
  renderDate();
  await Promise.allSettled([
    renderCompany().catch(e => console.error("renderCompany err:", e)),
    renderStats().catch(e => console.error("renderStats err:", e)),
    renderTeam().catch(e => console.error("renderTeam err:", e)),
    renderRoles().catch(e => console.error("renderRoles err:", e)),
    renderActivity().catch(e => console.error("renderActivity err:", e))
  ]);
}

load();
