// @frontend-doc
// @cari: role=hr | modul=Pipeline Kandidat | file=recruiter-candidates.js | topik=rec-cand-search, rec-cand-role, rec-cand-evidence, rec-cand-body, rec-cand-prev, matched_skills, gap_skills, evidence_count, debounce, paginasi
// =============================================================================
// recruiter-candidates.js — Pipeline kandidat: tabel + search + filter + pagination
// =============================================================================
// Deskripsi : Mengisi tabel kandidat pada halaman recruiter: pencarian nama/skill,
//             filter target role & jumlah evidence, pagination 4 baris per halaman,
//             serta tanggal hari ini di header halaman.
// Role      : hr
// Dipanggil  : halaman recruiter (recruiter-candidates.php) setelah UI.js & API client
// Bergantung : UI.el / UI.clear / UI.toast, API.getRecruiterRoles, API.getRecruiterCandidates,
//             markup id rec-* di halaman, kelas CSS rec-*
// Catatan   : Wajib ada elemen #rec-today, #rec-cand-search, #rec-cand-role,
//             #rec-cand-evidence, #rec-cand-count, #rec-cand-shown, #rec-cand-page,
//             #rec-cand-prev, #rec-cand-next, #rec-cand-body.
// =============================================================================

// ==== Dependensi & State ====
const { el, clear } = UI;

const PAGE_SIZE = 4;

let all = [];
let page = 1;

// Isi tanggal hari ini (format "d Bulan yyyy") ke elemen #rec-today. Tanpa parameter/return.
function renderDate() {
  const months = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember",
  ];
  const now = new Date();
  document.getElementById("rec-today").textContent =
    `${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
}

// Buat elemen chip skill. Param: value (teks), variant (kelas modifier opsional). Return: elemen span.
function chip(value, variant = "") {
  return el("span", { class: `rec-skill-chip rec-skill-chip--sm${variant ? " " + variant : ""}` }, value);
}

// ==== Filter Kandidat ====
// Filter kandidat berdasarkan kata kunci nama/skill, target role, dan jumlah evidence
// Param: - (membaca input #rec-cand-search/#rec-cand-role/#rec-cand-evidence). Return: array kandidat terfilter.
function applyFilter() {
  const q = (document.getElementById("rec-cand-search")?.value || "").toLowerCase();
  const role = document.getElementById("rec-cand-role")?.value || "";
  const ev = document.getElementById("rec-cand-evidence")?.value || "";

  let list = all;
  if (q) list = list.filter((c) => c.name.toLowerCase().includes(q) || (c.matched_skills || []).some((s) => s.toLowerCase().includes(q)));
  if (role) list = list.filter((c) => c.target_role === role);
  if (ev === "high") list = list.filter((c) => c.evidence_count >= 5);
  if (ev === "low") list = list.filter((c) => c.evidence_count < 5);
  return list;
}

// ==== Dropdown Role ====
// Isi opsi dropdown filter Target Role dari daftar lowongan perusahaan
// Param: - . Return: Promise<void>. Sumber data: API.getRecruiterRoles().
async function loadRoleOptions() {
  const roles = await API.getRecruiterRoles();
  const sel = document.getElementById("rec-cand-role");
  clear(sel);
  sel.append(el("option", { value: "", text: "Target Role" }));
  for (const r of roles) {
    sel.append(el("option", { value: r.name, text: r.name }));
  }
}

// ==== Render Tabel ====
// Render tabel kandidat terpaginasi (4 baris per halaman)
// Param: - . Return: void. Efek: mengisi #rec-cand-body, counter, dan status tombol prev/next.
function render() {
  const list = applyFilter();
  const total = list.length;
  const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
  if (page > totalPages) page = totalPages;
  const start = (page - 1) * PAGE_SIZE + 1;
  const end = Math.min(page * PAGE_SIZE, total);
  const slice = list.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);

  document.getElementById("rec-cand-count").textContent = `${total} kandidat tersedia`;
  document.getElementById("rec-cand-shown").textContent = `Menampilkan ${start}–${end} dari ${total} kandidat`;
  document.getElementById("rec-cand-page").textContent = String(page);
  document.getElementById("rec-cand-prev").disabled = page <= 1;
  document.getElementById("rec-cand-next").disabled = page >= totalPages;

  const body = document.getElementById("rec-cand-body");
  clear(body);
  if (!slice.length) {
    body.append(
      el("tr", {}, [
        el("td", { colspan: 6, class: "rec-empty", text: "Tidak ada kandidat yang cocok." }),
      ])
    );
    return;
  }
  for (const c of slice) {
    body.append(
      el("tr", { class: "rec-cand-row" }, [
        el("td", { class: "rec-cand-id" }, [
          el("div", { class: "table-actions rec-cell" }, [
            el("span", { class: "rec-avatar-sm", text: initials(c.name) }),
            el("div", { class: "rec-row-name-text" }, [
              el("span", { class: "rec-row-name-main", text: c.name }),
            ]),
          ]),
        ]),
        el("td", { class: "rec-cand-role" }, [
          el("span", { class: "rec-badge rec-badge--indigo", text: c.target_role }),
        ]),
        el("td", { class: "rec-cand-skills" }, [
          el("div", { class: "rec-cell rec-cell--wrap" }, (c.matched_skills || []).map((s) => chip(s))),
        ]),
        el("td", { class: "rec-cand-gaps" }, [
          el("div", { class: "rec-cell rec-cell--wrap" }, (c.gap_skills || []).map((s) => chip(s, "rec-chip--gap"))),
        ]),
        el("td", { class: "rec-cand-evidence", text: `${c.evidence_count} Items` }),
        el("td", { class: "rec-cand-actions" }, [
          el("div", { class: "table-actions rec-cell" }, [
            el("a", { class: "rec-cand-btn", href: `candidate.php?id=${encodeURIComponent(c.id)}`, text: "Lihat Detail" }),
          ]),
        ]),
      ])
    );
  }
}

// Ambil inisial nama (maks 2 huruf kapital) untuk avatar. Param: name (string). Return: string.
function initials(name) {
  return String(name || "")
    .split(" ")
    .map((w) => w.charAt(0))
    .join("")
    .slice(0, 2)
    .toUpperCase();
}

// ==== Bootstrap & Event ====
// Muat dropdown role dan daftar kandidat publik saat halaman dibuka
// Param: - . Return: Promise<void>. Error ditangani via UI.toast.
async function load() {
  renderDate();
  try {
    await loadRoleOptions();
    all = await API.getRecruiterCandidates();
    render();
  } catch (err) {
    UI.toast("Gagal memuat kandidat: " + err.message);
  }
}

// ==== Debounce & Listener ====
// Bungkus fn agar hanya dipanggil 250ms setelah input terakhir. Param: fn. Return: fungsi ter-debounce.
const deb = (fn) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), 250); }; };

// Listener: search (debounce) + semua filter/pagination reset halaman ke 1 lalu render ulang.
document.getElementById("rec-cand-search").addEventListener("input", deb(() => { page = 1; render(); }));
document.getElementById("rec-cand-role").addEventListener("change", () => { page = 1; render(); });
document.getElementById("rec-cand-evidence").addEventListener("change", () => { page = 1; render(); });
document.getElementById("rec-cand-prev").addEventListener("click", () => { page -= 1; render(); });
document.getElementById("rec-cand-next").addEventListener("click", () => { page += 1; render(); });

load();
