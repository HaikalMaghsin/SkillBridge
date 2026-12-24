/*
|==========================================================================
| FITUR        : Render & Filter Daftar Log Aktivitas Tim Recruiter (HR)
| ROLE         : HR
| LAYER        : Frontend JS
| FILE         : public/js/pages/recruiter-activity.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/hr/activity.php
| MEMANGGIL    : public/js/ui.js (UI.el, UI.clear, UI.formatDateTime),
|                public/js/api.js (API.getRecruiterActivity)
| TABEL DB     : Tidak langsung ke DB (via GET /api/hr/activity.php)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Konstanta peta badge/label tipe aktivitas, state allActivity, & tanggal header
|   2. Filter sisi klien (kata kunci & jenis aksi) + render daftar aktivitas
|   3. Bootstrap load() dari API & binding event listener search/filter
|==========================================================================
*/

const { el, clear } = UI;

// ------------------------------------------------------------------------
// [TAHAP 1] Konstanta Peta Tipe Aksi, State, & Helper Tanggal Header
// Input   : Kode action aktivitas & tanggal sistem
// Proses  : Memetakan action ke kelas CSS badge + label tampilan dan mengisi #rec-today
// Output  : Kamus TYPE_BADGE/TYPE_LABEL, state allActivity, & helper renderDate()
// ------------------------------------------------------------------------
const TYPE_BADGE = {
  candidate_status_update: "rec-badge--indigo",
  status_update: "rec-badge--indigo",
  candidate_shortlist: "rec-badge--indigo",
  candidate_interview: "rec-badge--pink",
  vacancy_created: "rec-badge--pink",
};

// Label tampilan per tipe aksi
const TYPE_LABEL = {
  candidate_status_update: "Kandidat",
  status_update: "Kandidat",
  candidate_shortlist: "Kandidat",
  candidate_interview: "Interview",
  vacancy_created: "Target Role",
};

// Penyimpanan seluruh aktivitas tanpa filter (sumber applyFilter)
let allActivity = [];

// ==== Tanggal Hari Ini ====
// Isi elemen #rec-today dengan tanggal sekarang berformat "DD Bulan YYYY"
function renderDate() {
  const months = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
  ];
  const now = new Date();
  document.getElementById("rec-today").textContent =
    `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
}

// ------------------------------------------------------------------------
// [TAHAP 2] Filter Sisi Klien & Render Daftar Log Aktivitas
// Input   : #rec-act-search, #rec-act-type, array allActivity
// Proses  : Menyaring aktivitas berdasarkan tipe & kata kunci lalu merender
//           baris .rec-activity-item ke #rec-act-body dan jumlah ke #rec-act-count
// Output  : Daftar log aktivitas ter-render di DOM
// ------------------------------------------------------------------------
function applyFilter() {
  const q = (document.getElementById("rec-act-search")?.value || "").toLowerCase();
  const type = document.getElementById("rec-act-type")?.value || "";
  return allActivity.filter((a) => {
    if (type && a.action !== type) return false;
    if (q && !`${a.recruiter || ""} ${a.description || ""}`.toLowerCase().includes(q)) return false;
    return true;
  });
}

// Render daftar log aktivitas tim HR ke kontainer halaman
// Tanpa parameter/return; menulis langsung ke #rec-act-body dan #rec-act-count.
function render() {
  const body = document.getElementById("rec-act-body");
  clear(body);
  const list = applyFilter();
  document.getElementById("rec-act-count").textContent =
    list.length ? `${list.length} aktivitas` : "";

  if (!list.length) {
    body.append(el("p", { class: "rec-empty", text: "Tidak ada aktivitas yang cocok." }));
    return;
  }

  for (const a of list) {
    const action = a.action || "activity";
    const text = `${a.recruiter || "—"} ${a.description || ""}`.trim();
    body.append(
      el("div", { class: "rec-activity-item" }, [
        el("span", { class: "rec-activity-time", text: UI.formatDateTime(a.timestamp) }),
        el("div", { class: "rec-activity-content" }, [
          el("span", { class: "rec-activity-text", text }),
          el("span", {
            class: `rec-badge rec-activity-badge ${TYPE_BADGE[action] || "rec-badge--gray"}`,
            text: TYPE_LABEL[action] || action,
          }),
        ]),
      ])
    );
  }
}

// ------------------------------------------------------------------------
// [TAHAP 3] Bootstrap Pengambilan Data API (load) & Binding Listener Filter
// Input   : API.getRecruiterActivity(), event input/change toolbar
// Proses  : Memuat data aktivitas ke allActivity, merender tampilan awal, dan
//           memasang listener pada input pencarian serta dropdown jenis aksi
// Output  : Halaman Log Aktivitas Recruiter siap dipakai
// ------------------------------------------------------------------------
async function load() {
  renderDate();
  try {
    const res = await API.getRecruiterActivity();
    allActivity = Array.isArray(res) ? res : (res.activities || []);
  } catch {
    allActivity = [];
  }
  render();
}

// ==== Binding Event & Init ====
// Filter ulang saat kata kunci pencarian berubah
document.getElementById("rec-act-search").addEventListener("input", render);
// Filter ulang saat tipe aksi berubah
document.getElementById("rec-act-type").addEventListener("change", render);

// Muat data saat halaman dibuka
load();
