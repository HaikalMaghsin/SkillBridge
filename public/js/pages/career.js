/*
|==========================================================================
| FITUR        : Peta Target Karier & Lowongan Aktif dengan UX Adaptif 3-Tier
| ROLE         : Mahasiswa
| LAYER        : Frontend JS
| FILE         : public/js/pages/career.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : public/mahasiswa/career.php
| MEMANGGIL    : public/js/ui.js, public/js/api.js,
|                /api/vacancies-by-career.php, /api/express-interest.php
| TABEL DB     : Tidak langsung ke DB (via REST API PHP)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Bootstrap paralel data karier, katalog skill, my-skills, targetId, & init()
|   2. State 1: tampilkan header target karier aktif & muat grid lowongan aktif
|   3. Render kartu lowongan & modal detail lowongan (skills owned vs gap)
|   4. Aksi modal adaptif 3-Tier & pengiriman express interest ke HR
|   5. State 2: grid pemilihan karier (awal & modal) + penyimpanan target baru
|   6. Helper chip skill (renderSkillChip) & navigasi fokus gap (focusToCompany)
|==========================================================================
*/

// ------------------------------------------------------------------------
// [TAHAP 1] Bootstrap Paralel Data Referensi & Inisialisasi Listener Modal
// Input   : API.getCareers(), API.getSkillCatalog(), API.getMySkills(), API.getTargetCareer()
// Proses  : Mengambil data awal paralel, membangun mineSet, mendaftarkan
//           listener tombol ganti role/tutup modal, lalu memilih State 1 atau 2
// Output  : Tampilan awal halaman Career Target ter-render
// ------------------------------------------------------------------------
(async () => {
  const { el, clear } = UI;
  // Ambil data referensi sekaligus: daftar karier, katalog skill, skill milik user
  const [careers, catalog, mine] = await Promise.all([
    API.getCareers(),
    API.getSkillCatalog(),
    API.getMySkills()
  ]);

  // Set id skill yang sudah dimiliki user, dipakai untuk menandai chip skill
  const mineSet = new Set(mine.map((s) => s.skill_id));
  let targetId = await API.getTargetCareer();
  let currentVacancy = null; // Store current vacancy for modal

  // Ikon SVG per nama karier (fallback ke Backend Developer bila tidak cocok)
  const iconMap = {
    "Backend Developer": `<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="2" y="3" width="16" height="14" rx="2"/><path d="M6 8l2 2-2 2M10 12h4"/></svg>`,
    "Frontend Developer": `<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="2" y="3" width="16" height="14" rx="2"/><path d="M2 7h16"/></svg>`,
    "Data Analyst": `<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M3 16v-6M10 16V8M17 16v-3"/><circle cx="3" cy="3" r="1.5"/><circle cx="10" cy="3" r="1.5"/><circle cx="17" cy="3" r="1.5"/></svg>`,
    "UI/UX Designer": `<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="10" cy="10" r="3"/><path d="M10 2v2M10 16v2M18 10h-2M4 10H2M15.5 4.5l-1.4 1.4M5.9 14.1l-1.4 1.4M15.5 15.5l-1.4-1.4M5.9 5.9L4.5 4.5"/></svg>`,
  };

  await init();

  // Inisialisasi listener modal & tentukan tampilan awal (target aktif vs grid pilihan karier)
  // Param: - | Balik: - (menampilkan State 1 bila targetId ada, selain itu State 2)
  async function init() {
    const btnChange = document.getElementById('btn-change-role');
    const modalClose = document.getElementById('modal-close-btn');
    const modalBackdrop = document.getElementById('modal-backdrop');
    const vacancyModalClose = document.getElementById('vacancy-modal-close-btn');
    const vacancyModalBackdrop = document.getElementById('vacancy-modal-backdrop');

    if (btnChange) btnChange.addEventListener('click', showState2Modal);
    if (modalClose) modalClose.addEventListener('click', hideRoleModal);
    if (modalBackdrop) modalBackdrop.addEventListener('click', hideRoleModal);
    if (vacancyModalClose) vacancyModalClose.addEventListener('click', hideVacancyModal);
    if (vacancyModalBackdrop) vacancyModalBackdrop.addEventListener('click', hideVacancyModal);

    if (targetId) {
      await showState1(targetId);
    } else {
      showState2Initial();
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] State 1 — Tampilkan Target Karier Aktif & Muat Lowongan
  // Input   : careerId
  // Proses  : Merender detail target karier aktif + chip skill wajib, lalu
  //           mengambil daftar lowongan dari api/vacancies-by-career.php
  // Output  : Header target aktif & daftar kartu lowongan (atau empty state)
  // ------------------------------------------------------------------------
  async function showState1(careerId) {
    const target = careers.find((c) => c.id === careerId);
    if (!target) {
      showState2Initial();
      return;
    }

    document.getElementById('career-grid').style.display = 'none';
    document.getElementById('current-target-header').style.display = 'block';
    document.getElementById('vacancies-container').style.display = 'block';

    const icon = iconMap[target.name] || iconMap["Backend Developer"];
    document.getElementById('target-icon').innerHTML = icon;
    document.getElementById('target-name').textContent = target.name;
    document.getElementById('target-desc').textContent = target.description;

    const skillNames = target.skills.map((name) => catalog.find((s) => s.name === name)).filter(Boolean);
    const chipsContainer = document.getElementById('target-skills-chips');
    clear(chipsContainer);
    for (const skill of skillNames) {
      chipsContainer.append(renderSkillChip(skill, mineSet.has(skill.id)));
    }

    await loadVacancies(careerId);
  }

  // Ambil daftar lowongan aktif untuk target karier tertentu dari API
  // Param: careerId — id karier | Balik: - (mengisi #vacancies-list atau #vacancies-empty)
  async function loadVacancies(careerId) {
    const listEl = document.getElementById('vacancies-list');
    const emptyEl = document.getElementById('vacancies-empty');

    clear(listEl);

    try {
      // Endpoint mengembalikan array lowongan; status non-OK dianggap kosong
      const response = await fetch(`${window.APP_BASE_URL}/api/vacancies-by-career.php?career_id=${careerId}`);
      if (!response.ok) {
        listEl.style.display = 'none';
        emptyEl.style.display = 'block';
        return;
      }

      const vacancies = await response.json();
      if (!vacancies || vacancies.length === 0) {
        listEl.style.display = 'none';
        emptyEl.style.display = 'block';
        return;
      }

      listEl.style.display = 'grid';
      emptyEl.style.display = 'none';

      for (const vacancy of vacancies) {
        listEl.append(renderVacancyCard(vacancy));
      }
    } catch (err) {
      console.error('Error loading vacancies:', err);
      listEl.style.display = 'none';
      emptyEl.style.display = 'block';
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Render Kartu Lowongan & Modal Detail Lowongan
  // Input   : objek vacancy (title, company, tier, skills owned/gap)
  // Proses  : Membangun kartu lowongan pada grid serta mengisi seluruh field
  //           modal #vacancy-detail-modal termasuk pemisahan skill owned vs gap
  // Output  : Elemen <article> kartu lowongan & modal detail terbuka
  // ------------------------------------------------------------------------
  function renderVacancyCard(vacancy) {
    // Warna badge per Tier (1-3), fallback Tier 3
    const tierColors = {
      1: { bg: 'var(--tint-green)', color: 'var(--success, #16a34a)' },
      2: { bg: 'var(--tint-yellow, #fefce8)', color: 'var(--warning, #ca8a04)' },
      3: { bg: 'var(--tint-blue)', color: 'var(--primary)' }
    };

    const tierConfig = tierColors[vacancy.tier] || tierColors[3];

    // Warna badge per jenis pekerjaan (job_type), fallback Full-time
    const jobTypeBadges = {
      'Internship': { bg: 'var(--tint-pink)', color: 'var(--accent)' },
      'Trainee Program': { bg: 'var(--tint-yellow, #fefce8)', color: 'var(--warning, #ca8a04)' },
      'Fresh Graduate': { bg: 'var(--tint-indigo)', color: 'var(--primary)' },
      'Full-time': { bg: 'var(--tint-gray)', color: 'var(--text-primary)' }
    };

    const jobTypeConfig = jobTypeBadges[vacancy.job_type] || jobTypeBadges['Full-time'];

    return el("article", {
      class: "vacancy-card",
      style: "background: var(--surface); border: 1px solid var(--border-light); border-radius: 16px; padding: 24px; cursor: pointer; transition: all 0.2s; position: relative; overflow: hidden",
      onClick: () => openVacancyModal(vacancy)
    }, [
      // Header
      el("div", { style: "display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px" }, [
        el("div", { style: "flex: 1; min-width: 0" }, [
          el("h3", { style: "font-size: 18px; font-weight: 700; color: var(--text-primary); margin-bottom: 8px; line-height: 1.3", text: vacancy.title }),
          el("p", { style: "font-size: 14px; color: var(--text-secondary); display: flex; align-items: center; gap: 6px; flex-wrap: wrap" }, [
            el("span", { text: vacancy.company_name }),
            el("span", { text: "•", style: "color: var(--text-muted)" }),
            el("span", { text: vacancy.industry })
          ])
        ])
      ]),

      // Badges Row
      el("div", { style: "display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap" }, [
        el("span", {
          style: `font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 20px; background: ${jobTypeConfig.bg}; color: ${jobTypeConfig.color}`,
          text: vacancy.job_type
        }),
        el("span", {
          style: `font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 20px; background: ${tierConfig.bg}; color: ${tierConfig.color}`,
          text: `${vacancy.tier_label} (${vacancy.tier_description})`
        })
      ]),

      // Description Preview
      el("p", {
        style: "font-size: 13px; line-height: 1.5; color: var(--text-secondary); margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden",
        text: vacancy.description || 'Deskripsi lowongan tidak tersedia.'
      }),

      // Skills Preview (max 5)
      el("div", { style: "margin-bottom: 12px" }, [
        el("p", { style: "font-size: 12px; color: var(--text-muted); margin-bottom: 8px; font-weight: 600", text: "Skill yang dibutuhkan:" }),
        el("div", { style: "display: flex; flex-wrap: wrap; gap: 6px" },
          vacancy.skills.slice(0, 5).map(skill =>
            el("span", {
              style: skill.owned
                ? "font-size: 12px; padding: 5px 10px; border-radius: 8px; background: var(--tint-green); color: var(--success); font-weight: 600; display: inline-flex; align-items: center; gap: 4px"
                : "font-size: 12px; padding: 5px 10px; border-radius: 8px; background: var(--surface-secondary); color: var(--text-tertiary); font-weight: 600"
            }, skill.owned ? [
              el("svg", { width: "10", height: "10", viewBox: "0 0 10 10", fill: "none", stroke: "currentColor", "stroke-width": "2", innerHTML: `<path d="M2 5l2 2 4-4"/>` }),
              document.createTextNode(skill.name)
            ] : [document.createTextNode(skill.name)])
          )
        ),
        vacancy.skills.length > 5 && el("span", {
          style: "font-size: 12px; color: var(--text-muted); margin-top: 4px; display: inline-block",
          text: `+${vacancy.skills.length - 5} skill lainnya`
        })
      ]),

      // Footer CTA
      el("div", { style: "display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border-light)" }, [
        el("span", { style: "font-size: 13px; color: var(--primary); font-weight: 600", text: "Lihat Detail Loker" }),
        el("svg", { width: "16", height: "16", viewBox: "0 0 16 16", fill: "none", stroke: "var(--primary)", "stroke-width": "2", innerHTML: `<path d="M6 12l4-4-4-4"/>` })
      ])
    ]);
  }

  // ============ Modal: Vacancy Detail ============
  // Isi & tampilkan modal detail lowongan; tandai skill dimiliki vs skill gap
  // Param: vacancy — objek lowongan lengkap (skills berisi flag owned) | Balik: -
  function openVacancyModal(vacancy) {
    currentVacancy = vacancy;

    // Populate modal
    document.getElementById('modal-vacancy-title').textContent = vacancy.title;
    document.getElementById('modal-company-name').textContent = vacancy.company_name;
    document.getElementById('modal-industry').textContent = vacancy.industry;
    document.getElementById('modal-location').textContent = vacancy.location;

    // Job type badge
    const jobTypeBadge = document.getElementById('modal-job-type-badge');
    const jobTypeColors = {
      'Internship': { bg: 'var(--tint-pink)', color: 'var(--accent)' },
      'Trainee Program': { bg: 'var(--tint-yellow, #fefce8)', color: 'var(--warning, #ca8a04)' },
      'Fresh Graduate': { bg: 'var(--tint-indigo)', color: 'var(--primary)' }
    };
    const jobTypeConfig = jobTypeColors[vacancy.job_type] || { bg: 'var(--tint-gray)', color: 'var(--text-primary)' };
    jobTypeBadge.style.background = jobTypeConfig.bg;
    jobTypeBadge.style.color = jobTypeConfig.color;
    jobTypeBadge.textContent = vacancy.job_type;

    // Tier badge
    const tierBadge = document.getElementById('modal-tier-badge');
    const tierColors = {
      1: { bg: 'var(--tint-green)', color: 'var(--success, #16a34a)' },
      2: { bg: 'var(--tint-yellow, #fefce8)', color: 'var(--warning, #ca8a04)' },
      3: { bg: 'var(--tint-blue)', color: 'var(--primary)' }
    };
    const tierConfig = tierColors[vacancy.tier];
    tierBadge.style.background = tierConfig.bg;
    tierBadge.style.color = tierConfig.color;
    tierBadge.textContent = `${vacancy.tier_label} (${vacancy.tier_description})`;

    // Company description
    document.getElementById('modal-company-desc').textContent = vacancy.company_description || 'Informasi perusahaan belum tersedia.';

    // Vision/Mission (placeholder for now)
    const visionEl = document.getElementById('modal-company-vision').querySelector('p');
    visionEl.textContent = 'Visi & Misi: Menjadi perusahaan teknologi terdepan yang memberdayakan talenta muda Indonesia untuk berinovasi dan berkembang.';

    // Job description & requirements
    document.getElementById('modal-job-desc').textContent = vacancy.description || 'Deskripsi pekerjaan tidak tersedia.';
    document.getElementById('modal-requirements').textContent = vacancy.requirements || 'Kualifikasi tidak tersedia.';

    // Pecah skill jadi yang sudah dimiliki (owned) dan yang belum (gap), lalu render chip-nya
    const ownedSkills = vacancy.skills.filter(s => s.owned);
    const gapSkills = vacancy.skills.filter(s => !s.owned);

    const ownedContainer = document.getElementById('modal-skills-owned');
    const gapContainer = document.getElementById('modal-skills-gap');

    clear(ownedContainer);
    clear(gapContainer);

    if (ownedSkills.length === 0) {
      ownedContainer.append(el("p", { style: "font-size: 13px; color: var(--text-muted); font-style: italic", text: "Belum ada skill yang cocok." }));
    } else {
      for (const skill of ownedSkills) {
        ownedContainer.append(
          el("span", {
            style: "font-size: 13px; padding: 6px 12px; border-radius: 8px; background: var(--tint-green); color: var(--success); font-weight: 600; display: inline-flex; align-items: center; gap: 4px"
          }, [
            el("svg", { width: "12", height: "12", viewBox: "0 0 12 12", fill: "none", stroke: "currentColor", "stroke-width": "2", innerHTML: `<path d="M2.5 6.5l2 2 5-5"/>` }),
            document.createTextNode(skill.name)
          ])
        );
      }
    }

    if (gapSkills.length === 0) {
      gapContainer.append(el("p", { style: "font-size: 13px; color: var(--text-muted); font-style: italic", text: "Semua skill sudah terpenuhi! 🎉" }));
    } else {
      for (const skill of gapSkills) {
        gapContainer.append(
          el("span", {
            style: "font-size: 13px; padding: 6px 12px; border-radius: 8px; background: var(--surface-secondary); color: var(--text-secondary); font-weight: 600"
          }, [document.createTextNode(skill.name)])
        );
      }
    }

    // Setup action buttons
    setupModalActions(vacancy);

    // Show modal
    document.getElementById('vacancy-detail-modal').style.display = 'flex';
    document.documentElement.classList.add('modal-open');
    document.body.classList.add('modal-open');
  }

  // ------------------------------------------------------------------------
  // [TAHAP 4] Aksi Modal Adaptif 3-Tier & Express Interest ke HR
  // Input   : objek vacancy, vacancyId, tier (1|2|3), token CSRF
  // Proses  : Menyesuaikan CTA modal sesuai Tier (langsung / jalur intern /
  //           konfirmasi Tier 3), mengirim POST ke api/express-interest.php,
  //           dan menutup modal atau mengarahkan ke dashboard.php
  // Output  : Respons minat tersimpan di pipeline HR + notifikasi toast
  // ------------------------------------------------------------------------
  function setupModalActions(vacancy) {
    const btnFocusGap = document.getElementById('modal-btn-focus-gap');
    const btnExpressInterest = document.getElementById('modal-btn-express-interest');
    const btnText = document.getElementById('modal-btn-text');

    // Remove old listeners
    btnFocusGap.replaceWith(btnFocusGap.cloneNode(true));
    btnExpressInterest.replaceWith(btnExpressInterest.cloneNode(true));

    const newBtnFocusGap = document.getElementById('modal-btn-focus-gap');
    const newBtnExpressInterest = document.getElementById('modal-btn-express-interest');
    const newBtnText = document.getElementById('modal-btn-text');

    newBtnFocusGap.addEventListener('click', () => focusToCompany(vacancy.id));

    // Adaptive button based on tier
    if (vacancy.tier === 1) {
      // Tier 1: Direct express interest
      newBtnText.textContent = 'Tandai Minat & Buka Portofolio';
      newBtnExpressInterest.disabled = false;
      newBtnExpressInterest.className = 'btn btn-accent';
      newBtnExpressInterest.addEventListener('click', () => expressInterest(vacancy.id, 1));
    } else if (vacancy.tier === 2) {
      // Tier 2: Intern track
      newBtnText.textContent = 'Tandai Minat (Jalur Intern / Pembelajar)';
      newBtnExpressInterest.disabled = false;
      newBtnExpressInterest.className = 'btn btn-accent';
      newBtnExpressInterest.addEventListener('click', () => expressInterest(vacancy.id, 2));
    } else {
      // Tier 3: Confirmation modal
      newBtnText.textContent = 'Tetap Tandai Minat (Eksplorasi Intern)';
      newBtnExpressInterest.disabled = false;
      newBtnExpressInterest.className = 'btn btn-secondary';
      newBtnExpressInterest.addEventListener('click', () => confirmTier3Interest(vacancy));
    }
  }

  // Minta konfirmasi tambahan bila mahasiswa ingin melamar lowongan Tier 3 (banyak skill gap)
  // Param: vacancy — objek lowongan | Balik: -
  function confirmTier3Interest(vacancy) {
    const gapCount = vacancy.skills_total_count - vacancy.skills_owned_count;
    const confirmed = confirm(
      `Lowongan ini membutuhkan ${gapCount} skill yang belum ada di profilmu.\n\n` +
      `Kami menyarankan kamu mengecek halaman Skill Gap terlebih dahulu untuk melihat roadmap pengembangan skill.\n\n` +
      `Tetap lanjutkan menandai minat sebagai pembelajar?`
    );

    if (confirmed) {
      expressInterest(vacancy.id, 3);
    }
  }

  // Kirim minat mahasiswa ke lowongan perusahaan (express-interest.php)
  // Param: vacancyId — id lowongan, tier — Tier kecocokan (1-3) untuk pesan toast
  // Balik: - (redirect ke dashboard mahasiswa 2 detik setelah berhasil)
  async function expressInterest(vacancyId, tier) {
    try {
      const response = await fetch(`${window.APP_BASE_URL}/api/express-interest.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ vacancy_id: vacancyId })
      });

      if (!response.ok) {
        const err = await response.json();
        throw new Error(err.error || 'Failed to express interest');
      }

      hideVacancyModal();

      if (tier === 1) {
        UI.toast('Profil dan portofoliomu sudah dibagikan ke HR perusahaan ini!');
      } else if (tier === 2) {
        UI.toast('Minat berhasil ditandai sebagai kandidat Intern/Pembelajar! Kamu bisa sambil melengkapi skill di menu Skill Gap.');
      } else {
        UI.toast('Minat berhasil ditandai! Kami sarankan fokus melengkapi skill gap terlebih dahulu.');
      }

      setTimeout(() => window.location.href = `${window.APP_BASE_URL}/mahasiswa/dashboard.php`, 2000);
    } catch (err) {
      console.error('Error expressing interest:', err);
      UI.toast(err.message || 'Gagal menandai minat', 'error');
    }
  }

  // Tutup modal detail lowongan & lepas kelas modal-open dari <html>/<body>
  // Param: - | Balik: -
  function hideVacancyModal() {
    document.getElementById('vacancy-detail-modal').style.display = 'none';
    document.documentElement.classList.remove('modal-open');
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
    currentVacancy = null;
  }

  // ------------------------------------------------------------------------
  // [TAHAP 5] State 2 — Grid Pemilihan Karier (Awal & Modal) & Simpan Target
  // Input   : daftar careers, targetId, pilihan karier baru
  // Proses  : Menampilkan grid kartu karier baik di halaman utama maupun modal
  //           "Ganti Role", lalu menyimpan pilihan baru melalui API.setTarget()
  // Output  : Target karier diperbarui di server & beralih ke State 1
  // ------------------------------------------------------------------------
  function showState2Initial() {
    const gridEl = document.getElementById('career-grid');
    const headerEl = document.getElementById('current-target-header');
    const vacanciesEl = document.getElementById('vacancies-container');

    if (gridEl) gridEl.style.display = 'grid';
    if (headerEl) headerEl.style.display = 'none';
    if (vacanciesEl) vacanciesEl.style.display = 'none';

    renderCareerGrid('career-grid', false);
  }

  // Buka grid pilihan karier di dalam modal "Ganti Role"
  // Param: - | Balik: -
  function showState2Modal() {
    document.getElementById('role-selection-modal').style.display = 'flex';
    document.documentElement.classList.add('modal-open');
    document.body.classList.add('modal-open');
    renderCareerGrid('modal-career-grid', true);
  }

  // Tutup modal pilihan role & lepas kelas modal-open
  // Param: - | Balik: -
  function hideRoleModal() {
    document.getElementById('role-selection-modal').style.display = 'none';
    document.documentElement.classList.remove('modal-open');
    document.body.classList.remove('modal-open');
    document.body.style.overflow = '';
  }

  // Render daftar kartu karier ke container; karier target ditaruh paling depan
  // Param: containerId — id elemen grid, isModal — true bila di dalam modal | Balik: -
  function renderCareerGrid(containerId, isModal) {
    const gridEl = document.getElementById(containerId);
    clear(gridEl);

    const currentTarget = careers.find((c) => c.id === targetId);
    const list = currentTarget
      ? [currentTarget, ...careers.filter((c) => c.id !== targetId)]
      : careers;

    for (const career of list) {
      const isSelected = career.id === targetId;
      gridEl.append(renderCareerCard(career, isSelected, isModal));
    }
  }

  // Bangun satu kartu karier: ikon, judul, deskripsi, chip skill, badge/CTA
  // Param: career, isSelected — karier target aktif, isModal — render dalam modal
  // Balik: elemen <article>
  function renderCareerCard(career, isSelected, isModal) {
    const icon = iconMap[career.name] || iconMap["Backend Developer"];

    const card = el("article", {
      class: isSelected ? "career-card is-selected" : "career-card"
    });

    const head = el("div", { class: "career-card-head" }, [
      el("div", { class: "career-card-icon", innerHTML: icon }),
      el("div", { style: "flex: 1; min-width: 0" }, [
        el("h3", { class: "career-card-title", text: career.name }),
      ]),
    ]);
    card.append(head);

    if (isSelected) {
      card.append(
        el("span", { class: "target-badge" }, [
          el("svg", { width: "12", height: "12", viewBox: "0 0 12 12", fill: "none", stroke: "currentColor", "stroke-width": "1.6", innerHTML: `<circle cx="6" cy="6" r="4.5"/><circle cx="6" cy="6" r="1.5"/>` }),
          document.createTextNode("Current Target"),
        ])
      );
    }

    card.append(el("p", { class: "career-card-desc", text: career.description }));

    const skillNames = career.skills.map((name) => catalog.find((s) => s.name === name)).filter(Boolean);
    card.append(
      el("div", { class: "career-card-skills" }, [
        el("p", { class: "career-card-skills-label", text: "Required skills" }),
        el("div", { class: "career-card-chips" }, skillNames.map((s) => renderSkillChip(s, mineSet.has(s.id)))),
      ])
    );

    if (isSelected && isModal) {
      card.append(
        el("button", {
          class: "btn btn-accent",
          style: "width: fit-content; gap: 7px",
          disabled: true,
        }, [
          el("svg", { width: "16", height: "16", viewBox: "0 0 16 16", fill: "none", stroke: "currentColor", "stroke-width": "1.5", innerHTML: `<circle cx="8" cy="8" r="6"/><circle cx="8" cy="8" r="2"/>` }),
          document.createTextNode("Current Target"),
        ])
      );
    } else if (!isSelected) {
      card.append(
        el("div", { class: "career-card-foot" }, [
          el("p", { class: "career-card-foot-text", text: "Review this path" }),
          el("button", {
            class: "btn btn-primary btn-sm",
            onClick: () => selectTarget(career, isModal),
          }, [
            el("svg", { width: "14", height: "14", viewBox: "0 0 14 14", fill: "none", stroke: "currentColor", "stroke-width": "1.5", innerHTML: `<circle cx="7" cy="7" r="5.5"/><circle cx="7" cy="7" r="1.8"/>` }),
            document.createTextNode("Set as Target"),
          ]),
        ])
      );
    }

    return card;
  }

  // Simpan target karier baru pilihan mahasiswa lalu tampilkan State 1
  // Param: career — karier terpilih, isModal — true bila dipilih dari modal | Balik: -
  async function selectTarget(career, isModal) {
    try {
      await API.setTarget(career.id);
      UI.toast(`${career.name} set as your target career`);

      targetId = career.id;

      if (isModal) {
        hideRoleModal();
      }

      await showState1(career.id);
    } catch (err) {
      console.error('Error setting target:', err);
      UI.toast('Failed to set target. Please try again.', 'error');
    }
  }

  // ------------------------------------------------------------------------
  // [TAHAP 6] Helper Chip Skill & Navigasi Fokus Skill Gap
  // Input   : objek skill + boolean owned, atau vacancyId
  // Proses  : Membentuk elemen chip skill berwarna sesuai kepemilikan dan
  //           mengarahkan ke mahasiswa/gap.php?vacancy_id=<id>
  // Output  : Elemen <span> chip skill / navigasi halaman gap.php
  // ------------------------------------------------------------------------
  function renderSkillChip(skill, owned) {
    const color = owned ? "var(--accent)" : "var(--primary)";
    const bg = owned ? "var(--tint-pink)" : "var(--tint-indigo)";
    return el("span", {
      class: "skill-chip",
      style: `--chip-color: ${color}; --chip-bg: ${bg}`,
    }, [
      el("span", { style: `display: inline-block; width: 5px; height: 5px; border-radius: 50%; background: ${color}` }),
      document.createTextNode(skill.name),
    ]);
  }

  // Alihkan ke halaman Skill Gap, difokuskan pada lowongan terpilih
  // Param: vacancyId — id lowongan | Balik: -
  function focusToCompany(vacancyId) {
    window.location.href = `${window.APP_BASE_URL}/mahasiswa/gap.php?vacancy_id=${vacancyId}`;
  }
})();
