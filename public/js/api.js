/*
|==========================================================================
| FITUR        : Client REST API Tunggal (window.API) untuk Seluruh Role
| ROLE         : Shared: Mahasiswa/HR/Admin
| LAYER        : Frontend JS
| FILE         : public/js/api.js
|--------------------------------------------------------------------------
| DIPAKAI OLEH : includes/layouts/scripts.php, public/login.php,
|                public/register.php, dan seluruh skrip public/js/pages/*.js
| MEMANGGIL    : Endpoint backend public/api/*.php, <meta name="csrf-token">,
|                window.APP_BASE_URL
| TABEL DB     : Tidak langsung ke DB (berkomunikasi lewat REST API PHP)
|--------------------------------------------------------------------------
| ALUR PROSES DI FILE INI (sesuai hasil audit kode aktual):
|   1. Core HTTP client: getBaseUrl(), csrfToken(), & wrapper fetchAPI()
|   2. Domain Mahasiswa — Skills & Careers (katalog, my-skills, custom skill)
|   3. Domain Mahasiswa — Evidence (GET, POST, PUT JSON/FormData, DELETE)
|   4. Domain Mahasiswa — Target Career, Skill Gap, Profile, & Pipeline Status
|   5. Domain Admin — Master Data, Users, Stats, & Legacy Dummy Collection
|   6. Domain Recruiter (HR) — Company, Team, Email Settings, Roles, Candidates
|   7. Export singleton window.API (+ endpoint Admin Vacancies & CV Processing)
|==========================================================================
*/

const API = (() => {
  // ------------------------------------------------------------------------
  // [TAHAP 1] Core HTTP Client: Base URL, Token CSRF, & Wrapper fetchAPI()
  // Input   : window.APP_BASE_URL, <meta name="csrf-token">, endpoint & options
  // Proses  : Menyusun URL /api/{endpoint}, menyisipkan Content-Type JSON
  //           (kecuali FormData) dan header X-CSRF-Token untuk mutasi, lalu
  //           melakukan fetch same-origin dan melempar Error saat !response.ok
  // Output  : Promise hasil JSON dari backend API
  // ------------------------------------------------------------------------
  function getBaseUrl() {
    return (typeof window !== "undefined" && window.APP_BASE_URL !== undefined)
      ? (window.APP_BASE_URL === "/" ? "" : window.APP_BASE_URL.replace(/\/+$/, ""))
      : "";
  }

  // Ambil CSRF token dari meta tag csrf-token di <head>.
  // @returns {string} token, "" jika meta tidak ada.
  function csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : "";
  }

  // Wrapper utama semua request REST: susun URL, header, CSRF, lalu fetch.
  // @param {string} endpoint - path relatif, mis. "skills.php".
  // @param {object} [options] - opsi fetch (method, body, headers, dst).
  // @returns {Promise<any>} body respons ter-parse JSON.
  // @throws {Error} pesan dari JSON {error} atau "HTTP <status>".
  async function fetchAPI(endpoint, options = {}) {
    const base = getBaseUrl();
    const url = `${base}/api/${endpoint}`;

    const headers = {
      ...options.headers
    };

    // Jangan set Content-Type jika body adalah FormData (biarkan browser mengatur boundary multipart/form-data)
    if (!(options.body instanceof FormData)) {
      if (!headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
      }
    }

    // Tambahkan CSRF token untuk POST/PUT/DELETE
    if (options.method && ['POST', 'PUT', 'DELETE', 'PATCH'].includes(options.method.toUpperCase())) {
      headers['X-CSRF-Token'] = csrfToken();
    }

    const response = await fetch(url, {
      ...options,
      headers,
      credentials: 'same-origin'
    });

    if (!response.ok) {
      const error = await response.json().catch(() => ({ error: 'Request failed' }));
      throw new Error(error.error || `HTTP ${response.status}`);
    }

    return response.json();
  }

  // ------------------------------------------------------------------------
  // [TAHAP 2] Domain Mahasiswa — Skills & Careers
  // Input   : skill_id, name, category, description, evidenceId, skillIds
  // Proses  : Memanggil api/skills.php, api/my-skills.php, dan relasi skill
  //           pada api/evidence.php (PUT)
  // Output  : Promise daftar katalog/skill saya atau hasil mutasi
  // ------------------------------------------------------------------------
  async function getSkillCatalog() {
    const data = await fetchAPI('skills.php');
    return data.skills || [];
  }

  // Ambil daftar karir master dari endpoint yang sama.
  // @returns {Promise<Array>} daftar karir ([] jika kosong).
  async function getCareers() {
    const data = await fetchAPI('skills.php');
    return data.careers || [];
  }

  // GET api/my-skills.php
  // Mengembalikan array dengan format: { skill_id, evidence_count, label }
  // Ambil skill milik mahasiswa aktif lalu normalisasi field.
  // @returns {Promise<Array>} { id, skill_id, name, category, evidence_count, label }.
  async function getMySkills() {
    const skills = await fetchAPI('my-skills.php');
    // Transform untuk kompatibilitas dengan kode lama yang expect { skill_id, evidence_count, label }
    return skills.map(s => ({
      id: s.id,
      skill_id: s.skill_id,
      name: s.name,
      category: s.category,
      evidence_count: s.evidence_count,
      label: s.label
    }));
  }

  // POST api/my-skills.php { skill_id }
  // Tambahkan satu skill ke profil mahasiswa.
  // @param {number|string} skill_id - id skill master.
  // @returns {Promise<any>} respons server.
  async function addMySkill(skill_id) {
    return await fetchAPI('my-skills.php', {
      method: 'POST',
      body: JSON.stringify({ skill_id })
    });
  }

  // DELETE api/my-skills.php { skill_id }
  // Hapus satu skill dari profil mahasiswa.
  // @param {number|string} skill_id - id skill master.
  // @returns {Promise<any>} respons server.
  async function removeMySkill(skill_id) {
    return await fetchAPI('my-skills.php', {
      method: 'DELETE',
      body: JSON.stringify({ skill_id })
    });
  }

  // POST api/skills.php { name, category, description }
  // Buat skill baru (custom) pada katalog.
  // @param {string} name, @param {string} category, @param {string} [description=''].
  // @returns {Promise<any>} respons server.
  async function addCustomSkill(name, category, description = '') {
    return await fetchAPI('skills.php', {
      method: 'POST',
      body: JSON.stringify({ name, category, description })
    });
  }

  // Alias untuk kompatibilitas dengan kode lama
  const addSkill = addMySkill;
  const removeSkill = removeMySkill;

  // PUT api/evidence.php { id, skill_ids } - Update skill links for evidence
  // Sinkronkan relasi evidence ke daftar skill.
  // @param {number} evidenceId - id evidence.
  // @param {Array<number>} skillIds - id skill yang ditautkan.
  // @returns {Promise<any>} respons server.
  async function updateEvidenceSkills(evidenceId, skillIds) {
    return await fetchAPI('evidence.php', {
      method: 'PUT',
      body: JSON.stringify({ id: evidenceId, skill_ids: skillIds })
    });
  }

  // ------------------------------------------------------------------------
  // [TAHAP 3] Domain Mahasiswa — Evidence (CRUD JSON & Multipart FormData)
  // Input   : FormData / objek evidence / evidence id
  // Proses  : Mengelola GET/POST/PUT/DELETE ke api/evidence.php termasuk
  //           override method POST + X-HTTP-Method-Override: PUT untuk FormData
  // Output  : Promise daftar evidence atau respons mutasi
  // ------------------------------------------------------------------------
  async function getEvidence() {
    return await fetchAPI('evidence.php');
  }

  // POST api/evidence.php { source_type, title, description, file_url, metadata, skill_ids } atau FormData
  // Tambah evidence baru; terima FormData (upload) atau objek JSON.
  // @param {FormData|object} data - FormData untuk upload, atau objek berisi
  //        source_type/type, title, description/summary, file_url, metadata, skill_ids, file_base64, file_name.
  // @returns {Promise<any>} respons server.
  async function addEvidence(data) {
    if (data instanceof FormData) {
      return await fetchAPI('evidence.php', {
        method: 'POST',
        body: data
      });
    }

    // Normalisasi field dari berbagai alias kode lama ke payload backend.
    const rawSkills = data.skill_ids || data.skillIds || data.skills || data.metadata?.skills || [];
    const payload = {
      source_type: data.source_type || data.type,
      title: data.title,
      description: data.description || data.summary || '',
      file_url: data.file_url || data.attachment || null,
      metadata: data.metadata || {
        date: new Date().toISOString().split('T')[0],
        level: data.level || 'intermediate',
        skills: rawSkills
      },
      skill_ids: rawSkills
    };

    if (data.file_base64) {
      payload.file_base64 = data.file_base64;
    }
    if (data.file_name) {
      payload.file_name = data.file_name;
    }

    return await fetchAPI('evidence.php', {
      method: 'POST',
      body: JSON.stringify(payload)
    });
  }

  // PUT api/evidence.php { id, source_type, title, description, file_url, metadata, skill_ids } atau (id, FormData)
  // Update evidence; dukung beberapa bentuk argumen untuk kompatibilitas kode lama:
  // (FormData), (objek), (objek, FormData), atau (id, objek).
  // @param {number|FormData|object} idOrData - id, FormData, atau objek data.
  // @param {FormData|object} [maybeFormData] - payload saat arg pertama hanya id.
  // @returns {Promise<any>} respons server.
  async function updateEvidence(idOrData, maybeFormData) {
    let id;
    let payload;

    // Deteksi bentuk argumen: FormData / objek data / (id, payload).
    if (idOrData instanceof FormData) {
      payload = idOrData;
      id = payload.get('id');
    } else if (typeof idOrData === 'object' && idOrData !== null && !(maybeFormData instanceof FormData)) {
      id = idOrData.id;
      payload = idOrData;
    } else {
      id = idOrData;
      payload = maybeFormData || idOrData;
    }

    if (payload instanceof FormData) {
      // Endpoint menerima POST + override method untuk upload multipart.
      if (id && !payload.has('id')) {
        payload.append('id', String(id));
      }
      if (!payload.has('_method')) {
        payload.append('_method', 'PUT');
      }
      return await fetchAPI('evidence.php', {
        method: 'POST',
        headers: { 'X-HTTP-Method-Override': 'PUT' },
        body: payload
      });
    }

    // Jalur JSON: susun ulang payload dengan alias yang dinormalisasi.
    const data = payload;
    const rawSkills = data.skill_ids || data.skillIds || data.skills || data.metadata?.skills || [];
    const jsonPayload = {
      id: data.id || id,
      source_type: data.source_type || data.type,
      title: data.title,
      description: data.description || data.summary || '',
      file_url: data.file_url || data.attachment || null,
      metadata: data.metadata || {
        level: data.level || 'intermediate',
        skills: rawSkills
      },
      skill_ids: rawSkills
    };

    if (data.file_base64) {
      jsonPayload.file_base64 = data.file_base64;
    }
    if (data.file_name) {
      jsonPayload.file_name = data.file_name;
    }

    return await fetchAPI('evidence.php', {
      method: 'PUT',
      body: JSON.stringify(jsonPayload)
    });
  }

  // DELETE api/evidence.php { id }
  // Hapus satu evidence.
  // @param {number} id - id evidence.
  // @returns {Promise<any>} respons server.
  async function removeEvidence(id) {
    return await fetchAPI('evidence.php', {
      method: 'DELETE',
      body: JSON.stringify({ id })
    });
  }

  // ------------------------------------------------------------------------
  // [TAHAP 4] Domain Mahasiswa — Target Career, Skill Gap, Profile, & Pipeline
  // Input   : career_id, data profil, password, is_public, avatar_base64, pipelineId
  // Proses  : Mengelola api/target.php (dengan cache sinkron getTargetId),
  //           api/gap.php, api/profile.php, dan api/pipeline-status.php
  // Output  : Promise respons masing-masing endpoint mahasiswa
  // ------------------------------------------------------------------------
  async function getTargetCareer() {
    const data = await fetchAPI('target.php');
    return data.target_career_id;
  }

  // Alias untuk kompatibilitas - sinkron (dipanggil di dashboard.js tanpa await)
  // Dashboard.js menggunakan API.getTargetId() secara sinkron, jadi kita perlu cache
  // Cache id karir target agar getTargetId() bisa dipakai sinkron.
  let cachedTargetId = null;

  // Fetch id karir target lalu simpan ke cache.
  // @returns {Promise<number|null>} id karir target.
  async function fetchAndCacheTargetId() {
    cachedTargetId = await getTargetCareer();
    return cachedTargetId;
  }

  // Baca id karir target dari cache (sinkron).
  // @returns {number|null} nilai cache, null bila belum di-fetch.
  function getTargetId() {
    // Return cached value jika ada, atau null jika belum di-fetch
    return cachedTargetId;
  }

  // POST api/target.php { career_id }
  // Set karir target mahasiswa.
  // @param {number} career_id - id karir.
  // @returns {Promise<any>} respons server.
  async function setTargetCareer(career_id) {
    return await fetchAPI('target.php', {
      method: 'POST',
      body: JSON.stringify({ career_id })
    });
  }

  // Alias untuk kompatibilitas
  // Alias setTargetCareer untuk kode lama.
  // @param {number} id - id karir.
  // @returns {Promise<any>} respons server.
  async function setTarget(id) {
    return await setTargetCareer(id);
  }

  // ============ MAHASISWA: Skill Gap ============

  // GET api/gap.php -> { career, have, explore }
  // Ambil analisis skill gap terhadap karir target.
  // @returns {Promise<{career:any, have:Array, explore:Array}>}
  async function getSkillGap() {
    return await fetchAPI('gap.php');
  }

  // ============ MAHASISWA: Profile ============

  // GET api/profile.php
  // Ambil profil mahasiswa aktif.
  // @returns {Promise<any>} data profil.
  async function getProfile() {
    return await fetchAPI('profile.php');
  }

  // POST api/profile.php { action: 'update_info', name, email }
  // Update nama/email profil.
  // @param {object} data - field profil yang diubah.
  // @returns {Promise<any>} respons server.
  async function updateProfile(data) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'update_info',
        ...data
      })
    });
  }

  // POST api/profile.php { action: 'change_password', current_password, new_password }
  // Ganti password dengan verifikasi password lama.
  // @param {string} current_password, @param {string} new_password.
  // @returns {Promise<any>} respons server.
  async function changePassword(current_password, new_password) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'change_password',
        current_password,
        new_password
      })
    });
  }

  // POST api/profile.php { action: 'update_visibility', is_public }
  // Atur apakah profil terlihat publik.
  // @param {boolean} is_public - status visibilitas.
  // @returns {Promise<any>} respons server.
  async function updateVisibility(is_public) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'update_visibility',
        is_public
      })
    });
  }

  // POST api/profile.php { action: 'upload_avatar', avatar_base64 }
  // Unggah avatar profil (base64).
  // @param {string} avatar_base64 - data URI/base64 gambar.
  // @returns {Promise<any>} respons server.
  async function uploadAvatar(avatar_base64) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({
        action: 'upload_avatar',
        avatar_base64
      })
    });
  }

  // GET api/pipeline-status.php
  // Ambil status pipeline mahasiswa; error ditelan -> [] agar UI tidak gagal.
  // @returns {Promise<Array>} daftar status pipeline.
  async function getPipelineStatus() {
    try {
      return await fetchAPI('pipeline-status.php');
    } catch (e) {
      console.error('Failed to get pipeline status:', e);
      return [];
    }
  }

  // POST api/pipeline-status.php { pipeline_id, response, reply_note }
  // Kirim respons mahasiswa terhadap tawaran pipeline (terima/tolak + catatan).
  // @param {number} pipelineId, @param {string} response, @param {string} [replyNote=''].
  // @returns {Promise<any>} respons server.
  async function respondPipeline(pipelineId, response, replyNote = '') {
    return await fetchAPI('pipeline-status.php', {
      method: 'POST',
      body: JSON.stringify({
        pipeline_id: pipelineId,
        response,
        reply_note: replyNote
      })
    });
  }

  // ------------------------------------------------------------------------
  // [TAHAP 5] Domain Admin — Master Data, Users, Stats, & Legacy Collection
  // Input   : Data user/skill/career/mapping atau nama koleksi legacy
  // Proses  : Memanggil api/admin/users.php, stats.php, master.php serta
  //           fallback localStorage untuk koleksi dummy lama
  // Output  : Promise respons backend admin atau koleksi localStorage
  // ------------------------------------------------------------------------
  async function getMasterSkills() {
    return await getSkillCatalog(); // Sama dengan katalog biasa
  }

  // Alias daftar karir untuk konteks admin.
  // @returns {Promise<Array>} daftar karir master.
  async function getMasterCareers() {
    return await getCareers(); // Sama dengan careers biasa
  }

  // Ambil pemetaan karir->skill dari endpoint skills.php.
  // @returns {Promise<Array>} daftar mapping ([] jika kosong).
  async function getCareerSkillMapping() {
    const data = await fetchAPI('skills.php');
    return data.mappings || [];
  }

  // ============ ADMIN: Users Management ============

  // GET admin/users.php — ambil semua user.
  // @returns {Promise<any>} daftar user.
  async function getAdminUsers() {
    return await fetchAPI('admin/users.php');
  }

  // POST admin/users.php — buat user baru.
  // @param {object} data - data user.
  // @returns {Promise<any>} respons server.
  async function createAdminUser(data) {
    return await fetchAPI('admin/users.php', {
      method: 'POST',
      body: JSON.stringify(data)
    });
  }

  // PUT admin/users.php — update user.
  // @param {object} data - data user (termasuk id).
  // @returns {Promise<any>} respons server.
  async function updateAdminUser(data) {
    return await fetchAPI('admin/users.php', {
      method: 'PUT',
      body: JSON.stringify(data)
    });
  }

  // DELETE admin/users.php — hapus user.
  // @param {number} id - id user.
  // @returns {Promise<any>} respons server.
  async function deleteAdminUser(id) {
    return await fetchAPI('admin/users.php', {
      method: 'DELETE',
      body: JSON.stringify({ id })
    });
  }

  // GET admin/stats.php — statistik dashboard admin.
  // @returns {Promise<any>} data statistik.
  async function getAdminStats() {
    return await fetchAPI('admin/stats.php');
  }

  // ============ ADMIN: Master Data Management ============

  // POST admin/master.php — buat skill master.
  // @param {object} data - field skill.
  // @returns {Promise<any>} respons server.
  async function createMasterSkill(data) {
    return await fetchAPI('admin/master.php', {
      method: 'POST',
      body: JSON.stringify({ entity: 'skill', ...data })
    });
  }

  // PUT admin/master.php — update skill master.
  // @param {object} data - field skill (termasuk id).
  // @returns {Promise<any>} respons server.
  async function updateMasterSkill(data) {
    return await fetchAPI('admin/master.php', {
      method: 'PUT',
      body: JSON.stringify({ entity: 'skill', ...data })
    });
  }

  // DELETE admin/master.php — hapus skill master.
  // @param {number} id - id skill.
  // @returns {Promise<any>} respons server.
  async function deleteMasterSkill(id) {
    return await fetchAPI('admin/master.php', {
      method: 'DELETE',
      body: JSON.stringify({ entity: 'skill', id })
    });
  }

  // POST admin/master.php — buat karir master.
  // @param {object} data - field karir.
  // @returns {Promise<any>} respons server.
  async function createMasterCareer(data) {
    return await fetchAPI('admin/master.php', {
      method: 'POST',
      body: JSON.stringify({ entity: 'career', ...data })
    });
  }

  // PUT admin/master.php — update karir master.
  // @param {object} data - field karir (termasuk id).
  // @returns {Promise<any>} respons server.
  async function updateMasterCareer(data) {
    return await fetchAPI('admin/master.php', {
      method: 'PUT',
      body: JSON.stringify({ entity: 'career', ...data })
    });
  }

  // DELETE admin/master.php — hapus karir master.
  // @param {number} id - id karir.
  // @returns {Promise<any>} respons server.
  async function deleteMasterCareer(id) {
    return await fetchAPI('admin/master.php', {
      method: 'DELETE',
      body: JSON.stringify({ entity: 'career', id })
    });
  }

  // POST admin/master.php — tautkan skill ke karir.
  // @param {number} career_id, @param {number} skill_id, @param {boolean} [is_mandatory=true].
  // @returns {Promise<any>} respons server.
  async function createCareerSkillMapping(career_id, skill_id, is_mandatory = true) {
    return await fetchAPI('admin/master.php', {
      method: 'POST',
      body: JSON.stringify({ entity: 'mapping', career_id, skill_id, is_mandatory })
    });
  }

  // DELETE admin/master.php — lepas tautan skill dari karir.
  // @param {number} career_id, @param {number} skill_id.
  // @returns {Promise<any>} respons server.
  async function deleteCareerSkillMapping(career_id, skill_id) {
    return await fetchAPI('admin/master.php', {
      method: 'DELETE',
      body: JSON.stringify({ entity: 'mapping', career_id, skill_id })
    });
  }

  // ============ ADMIN: Legacy (Dummy - akan dihapus) ============

  // Kunci localStorage per koleksi dummy admin.
  const ADMIN_LS = {
    jobs: "sb.admin.jobs",
    vacancies: "sb.admin.vacancies",
    content: "sb.admin.content",
  };

  // Fungsi dummy untuk Job Admins, Vacancies, Content (belum ada backend)
  // Ambil koleksi job admin (dummy, dari localStorage/JSON seed).
  // @returns {Promise<Array>} daftar job.
  async function getJobAdmins() {
    return readAdminCollection("jobs", "../data/admin-jobs.json");
  }

  // Ambil koleksi lowongan (dummy, dari localStorage/JSON seed).
  // @returns {Promise<Array>} daftar lowongan.
  async function getVacancies() {
    return readAdminCollection("vacancies", "../data/admin-vacancies.json");
  }

  // Ambil koleksi konten (dummy, dari localStorage/JSON seed).
  // @returns {Promise<Array>} daftar konten.
  async function getAdminContent() {
    return readAdminCollection("content", "../data/admin-content.json");
  }

  // Ubah status satu record koleksi dummy, simpan ke localStorage.
  // @param {string} collection - "jobs" | "vacancies" | "content".
  // @param {number|string} id - id record.
  // @param {string} status - status baru.
  // @returns {Promise<Array|null>} list terbaru, null jika koleksi tak dikenal.
  async function setAdminRecordStatus(collection, id, status) {
    // Dummy - untuk jobs, vacancies, content yang belum ada backend
    const key = ADMIN_LS[collection];
    if (!key) return null;
    const list = await readAdminCollection(collection, `../data/admin-${collection}.json`);
    const item = list.find((row) => row.id === id);
    if (!item) return list;
    item.status = status;
    localStorage.setItem(key, JSON.stringify(list));
    return list;
  }

  // Hapus record koleksi: "users" lewat backend, lainnya dummy localStorage.
  // @param {string} collection - nama koleksi.
  // @param {number|string} id - id record.
  // @returns {Promise<any>} list terbaru / respons server.
  async function removeAdminRecord(collection, id) {
    // Untuk users, gunakan backend
    if (collection === 'users') {
      return await deleteAdminUser(id);
    }

    // Dummy - untuk jobs, vacancies, content yang belum ada backend
    const key = ADMIN_LS[collection];
    if (!key) return null;
    const list = (await readAdminCollection(collection, `../data/admin-${collection}.json`)).filter(
      (row) => row.id !== id
    );
    localStorage.setItem(key, JSON.stringify(list));
    return list;
  }

  // Deklarasi ulang getAdminStats — hoisting membuat yang terakhir menang (duplikasi lama).
  // @returns {Promise<any>} data statistik admin.
  async function getAdminStats() {
    return await fetchAPI('admin/stats.php');
  }

  // Baca koleksi dummy: localStorage dulu, jika kosong seed dari file JSON.
  // @param {string} name - kunci koleksi (jobs|vacancies|content).
  // @param {string} url - path JSON seed relatif base URL.
  // @returns {Promise<Array>} isi koleksi.
  async function readAdminCollection(name, url) {
    const raw = localStorage.getItem(ADMIN_LS[name]);
    if (raw !== null) return JSON.parse(raw);
    const base = getBaseUrl();
    const res = await fetch(`${base}/${url}`);
    const seeded = await res.json();
    localStorage.setItem(ADMIN_LS[name], JSON.stringify(seeded));
    return seeded;
  }

  // ------------------------------------------------------------------------
  // [TAHAP 6] Domain Recruiter (HR) — Company, Team, Email, Roles, Candidates
  // Input   : Data perusahaan, anggota tim, preferensi email, lowongan, kandidat
  // Proses  : Memanggil endpoint api/hr/*.php dan api/profile.php untuk HR
  // Output  : Promise respons backend HR
  // ------------------------------------------------------------------------
  async function getRecruiterCompany() {
    return await fetchAPI('hr/company.php');
  }

  // POST hr/company.php — update profil perusahaan.
  // @param {object} data - field perusahaan.
  // @returns {Promise<any>} respons server.
  async function updateRecruiterCompany(data) {
    return await fetchAPI('hr/company.php', {
      method: 'POST',
      body: JSON.stringify(data)
    });
  }

  // GET hr/team.php — daftar anggota tim recruiter.
  // @returns {Promise<any>} daftar tim.
  async function getRecruiterTeam() {
    return await fetchAPI('hr/team.php');
  }

  // POST hr/team.php — tambah anggota tim.
  // @param {object} data - data anggota.
  // @returns {Promise<any>} respons server.
  async function addRecruiterTeamMember(data) {
    return await fetchAPI('hr/team.php', {
      method: 'POST',
      body: JSON.stringify(data)
    });
  }

  // PUT hr/team.php — update anggota tim.
  // @param {object} data - data anggota (termasuk id).
  // @returns {Promise<any>} respons server.
  async function updateRecruiterTeamMember(data) {
    return await fetchAPI('hr/team.php', {
      method: 'PUT',
      body: JSON.stringify(data)
    });
  }

  // DELETE hr/team.php — hapus anggota tim.
  // @param {number} id - id anggota.
  // @returns {Promise<any>} respons server.
  async function deleteRecruiterTeamMember(id) {
    return await fetchAPI('hr/team.php', {
      method: 'DELETE',
      body: JSON.stringify({ id })
    });
  }

  // GET hr/email_settings.php — preferensi email recruiter.
  // @returns {Promise<any>} pengaturan email.
  async function getEmailSettings() {
    return await fetchAPI('hr/email_settings.php');
  }

  // POST hr/email_settings.php — simpan preferensi email.
  // @param {object} data - preferensi yang diubah.
  // @returns {Promise<any>} respons server.
  async function updateEmailSettings(data) {
    return await fetchAPI('hr/email_settings.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'update_preferences', ...data })
    });
  }

  // POST hr/email_settings.php — kirim email percobaan.
  // @param {string} email - alamat tujuan.
  // @returns {Promise<any>} respons server.
  async function sendTestEmail(email) {
    return await fetchAPI('hr/email_settings.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'send_test', email })
    });
  }

  // POST profile.php — update info user (alias updateProfile untuk konteks HR).
  // @param {object} data - field profil.
  // @returns {Promise<any>} respons server.
  async function updateUserProfile(data) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'update_info', ...data })
    });
  }

  // POST profile.php — ganti password (alias changePassword untuk konteks HR).
  // @param {string} current_password, @param {string} new_password.
  // @returns {Promise<any>} respons server.
  async function changeUserPassword(current_password, new_password) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'change_password', current_password, new_password })
    });
  }

  // POST profile.php — unggah avatar (deklarasi ulang; versi ini yang aktif).
  // @param {string} avatar_base64 - data URI/base64 gambar.
  // @returns {Promise<any>} respons server.
  async function uploadAvatar(avatar_base64) {
    return await fetchAPI('profile.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'upload_avatar', avatar_base64 })
    });
  }

  // GET hr/roles.php — daftar posisi/role rekrutmen.
  // @returns {Promise<any>} daftar role.
  async function getRecruiterRoles() {
    return await fetchAPI('hr/roles.php');
  }

  // POST hr/roles.php — buat role baru.
  // @param {object} data - data role.
  // @returns {Promise<any>} respons server.
  async function createRecruiterRole(data) {
    return await fetchAPI('hr/roles.php', {
      method: 'POST',
      body: JSON.stringify(data)
    });
  }

  // PUT hr/roles.php — update role.
  // @param {object} data - data role (termasuk id).
  // @returns {Promise<any>} respons server.
  async function updateRecruiterRole(data) {
    return await fetchAPI('hr/roles.php', {
      method: 'PUT',
      body: JSON.stringify(data)
    });
  }

  // DELETE hr/roles.php — hapus role.
  // @param {number} id - id role.
  // @returns {Promise<any>} respons server.
  async function deleteRecruiterRole(id) {
    return await fetchAPI('hr/roles.php', {
      method: 'DELETE',
      body: JSON.stringify({ id })
    });
  }

  // GET hr/activity.php — log aktivitas recruiter.
  // @returns {Promise<any>} daftar aktivitas.
  async function getRecruiterActivity() {
    return await fetchAPI('hr/activity.php');
  }

  // GET hr/candidates.php — daftar kandidat.
  // @returns {Promise<any>} daftar kandidat.
  async function getRecruiterCandidates() {
    return await fetchAPI('hr/candidates.php');
  }

  // GET hr/candidate.php?id= — detail satu kandidat.
  // @param {number|string} id - id kandidat.
  // @returns {Promise<any>} detail kandidat.
  async function getRecruiterCandidate(id) {
    return await fetchAPI(`hr/candidate.php?id=${encodeURIComponent(id)}`);
  }

  // Ringkas metrik dari data perusahaan untuk kartu statistik recruiter.
  // @returns {Promise<object>} metrics; default nol bila tidak ada.
  async function getRecruiterStats() {
    const data = await getRecruiterCompany();
    return data.metrics || {
      teamSize: 0,
      activeRecruiters: 0,
      openRoles: 0,
      totalPositions: 0,
      pipelineCandidates: 0
    };
  }

  // ------------------------------------------------------------------------
  // [TAHAP 7] Export Singleton window.API (+ Admin Vacancies & CV Processing)
  // Input   : Seluruh fungsi domain dari Tahap 1-6 + helper inline vacancies & CV
  // Proses  : Mengembalikan objek publik API (termasuk extractCVSkills &
  //           confirmCVSkills ke api/cv.php) lalu mengeksposnya ke window.API
  // Output  : Global object window.API
  // ------------------------------------------------------------------------
  return {
    // Core
    getBaseUrl,
    BASE_URL: getBaseUrl(),
    csrfToken,

    // Skills & Careers
    getCareers,
    getSkillCatalog,
    getMySkills,
    addMySkill,
    removeMySkill,
    addCustomSkill,
    addSkill,        // alias
    removeSkill,     // alias

    // Evidence
    getEvidence,
    addEvidence,
    updateEvidence,
    removeEvidence,
    updateEvidenceSkills,

    // Target Career
    getTargetCareer,
    setTargetCareer,
    getTargetId,     // alias
    setTarget,       // alias

    // Skill Gap
    getSkillGap,

    // Profile
    getProfile,
    updateProfile,
    uploadAvatar,
    changePassword,
    updateVisibility,

    // Student Pipeline
    getPipelineStatus,
    respondPipeline,

    // Admin - Stats & Users
    getAdminStats,
    getAdminUsers,
    createAdminUser,
    updateAdminUser,
    deleteAdminUser,

    // Admin - Master Data
    getMasterSkills,
    getMasterCareers,
    getCareerSkillMapping,
    createMasterSkill,
    updateMasterSkill,
    deleteMasterSkill,
    createMasterCareer,
    updateMasterCareer,
    deleteMasterCareer,
    createCareerSkillMapping,
    deleteCareerSkillMapping,

    // Admin - Legacy (dummy)
    getJobAdmins,
    getVacancies,
    getAdminContent,
    setAdminRecordStatus,
    removeAdminRecord,

    // Recruiter
    getRecruiterCompany,
    updateRecruiterCompany,
    getRecruiterTeam,
    addRecruiterTeamMember,
    updateRecruiterTeamMember,
    deleteRecruiterTeamMember,
    getEmailSettings,
    updateEmailSettings,
    sendTestEmail,
    updateUserProfile,
    changeUserPassword,
    uploadAvatar,
    getRecruiterRoles,
    createRecruiterRole,
    updateRecruiterRole,
    deleteRecruiterRole,
    getRecruiterActivity,
    getRecruiterCandidates,
    getRecruiterCandidate,
    getRecruiterStats,

    // Admin - Vacancies
    // Ambil lowongan (menimpa dummy getVacancies di atas — backend versi ini yang aktif).
    getVacancies: async () => await fetchAPI('admin/vacancies.php'),
    // Ubah status lowongan.
    updateVacancyStatus: async (data) => await fetchAPI('admin/vacancies.php', { method: 'PUT', body: JSON.stringify(data) }),
    // Hapus lowongan by id.
    deleteVacancy: async (id) => await fetchAPI('admin/vacancies.php', { method: 'DELETE', body: JSON.stringify({ id }) }),

    // CV Processing
    // Ekstrak skill dari CV (base64/teks) via cv.php.
    extractCVSkills: async (data) => await fetchAPI('cv.php', { method: 'POST', body: JSON.stringify(data) }),
    // Konfirmasi skill hasil ekstraksi CV.
    confirmCVSkills: async (data) => await fetchAPI('cv.php', { method: 'PUT', body: JSON.stringify(data) }),
  };
})();

// Ekspos singleton ke global window untuk seluruh halaman.
window.API = API;
