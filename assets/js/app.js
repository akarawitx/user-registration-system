// assets/js/app.js
// ─── ระบบหลักของ Frontend ─────────────────────────────────────

const API_BASE = 'api/users.php';
const LOC_API  = 'api/locations.php';

// ══════════════════════════════════════════════════════════════
//  Toast Notification
// ══════════════════════════════════════════════════════════════
const Toast = (() => {
  const container = document.getElementById('toastContainer');

  function show(message, type = 'success', duration = 3500) {
    const icons = { success: '✅', error: '❌', warning: '⚠️' };
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.innerHTML = `<span class="toast-icon">${icons[type] || '💬'}</span>
                    <span class="toast-msg">${message}</span>`;
    container.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transform = 'translateX(20px)';
                        el.style.transition = 'all .3s ease';
                        setTimeout(() => el.remove(), 320); }, duration);
  }

  return { show };
})();

// ══════════════════════════════════════════════════════════════
//  Form Validation (Client-side)
// ══════════════════════════════════════════════════════════════
const ClientValidator = {
  rules: {
    first_name:     { required: true, maxLen: 100, label: 'ชื่อ' },
    last_name:      { required: true, maxLen: 100, label: 'นามสกุล' },
    email:          { required: true, email: true,  label: 'อีเมล' },
    phone:          { required: true, phone: true,  label: 'เบอร์โทรศัพท์' },
    address:        { required: true, maxLen: 255,  label: 'บ้านเลขที่/ที่อยู่' },
    province_id:    { required: true, label: 'จังหวัด' },
    district_id:    { required: true, label: 'อำเภอ/เขต' },
    subdistrict_id: { required: true, label: 'ตำบล/แขวง' },
    zipcode:        { required: true, pattern: /^\d{5}$/, label: 'รหัสไปรษณีย์' },
  },

  validate(formEl) {
    let valid = true;
    // ล้าง error เก่า
    formEl.querySelectorAll('.form-group').forEach(g => g.classList.remove('has-error'));
    formEl.querySelectorAll('.form-error').forEach(e => e.textContent = '');

    for (const [field, rule] of Object.entries(this.rules)) {
      const el  = formEl.querySelector(`[name="${field}"]`);
      if (!el) continue;
      const val = el.value.trim();
      let   err = '';

      if (rule.required && !val)      err = `กรุณากรอก${rule.label}`;
      else if (val) {
        if (rule.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val))
          err = 'รูปแบบอีเมลไม่ถูกต้อง';
        else if (rule.phone && !/^0[0-9]{8,9}$/.test(val.replace(/[\s\-]/g, '')))
          err = 'เบอร์โทรศัพท์ไม่ถูกต้อง เช่น 0812345678';
        else if (rule.pattern && !rule.pattern.test(val))
          err = `${rule.label}ไม่ถูกต้อง`;
        else if (rule.maxLen && val.length > rule.maxLen)
          err = `${rule.label}ต้องไม่เกิน ${rule.maxLen} ตัวอักษร`;
      }

      if (err) {
        valid = false;
        const group = el.closest('.form-group');
        if (group) {
          group.classList.add('has-error');
          const errEl = group.querySelector('.form-error');
          if (errEl) errEl.textContent = err;
        }
      }
    }
    return valid;
  },

  showServerErrors(formEl, errors) {
    for (const [field, msg] of Object.entries(errors)) {
      const el = formEl.querySelector(`[name="${field}"]`);
      if (!el) continue;
      const group = el.closest('.form-group');
      if (group) {
        group.classList.add('has-error');
        const errEl = group.querySelector('.form-error');
        if (errEl) errEl.textContent = msg;
      }
    }
  },
};

// ══════════════════════════════════════════════════════════════
//  Location Dropdown (Dependent)
// ══════════════════════════════════════════════════════════════
const LocationDropdown = (() => {
  async function load(action, params = {}) {
    const qs  = new URLSearchParams({ action, ...params });
    const res = await fetch(`${LOC_API}?${qs}`);
    const j   = await res.json();
    if (!j.success) throw new Error(j.message);
    return j.data || [];
  }

  function populate(selectEl, items, placeholder, valueKey = 'id', labelKey = 'name_th') {
    selectEl.innerHTML = `<option value="">${placeholder}</option>`;
    items.forEach(item => {
      const opt = document.createElement('option');
      opt.value        = item[valueKey];
      opt.textContent  = item[labelKey];
      selectEl.appendChild(opt);
    });
    selectEl.disabled = items.length === 0;
  }

  function reset(selectEl, placeholder) {
    selectEl.innerHTML = `<option value="">${placeholder}</option>`;
    selectEl.disabled  = true;
    selectEl.value     = '';
  }

  async function initForm(form) {
    const selProv = form.querySelector('[name="province_id"]');
    const selDist = form.querySelector('[name="district_id"]');
    const selSub  = form.querySelector('[name="subdistrict_id"]');
    const inpZip  = form.querySelector('[name="zipcode"]');

    // โหลดจังหวัด
    try {
      const provinces = await load('provinces');
      populate(selProv, provinces, '— เลือกจังหวัด —');
    } catch (e) { console.error('Load provinces error:', e); }

    // จังหวัด → อำเภอ
    selProv.addEventListener('change', async () => {
      reset(selDist, '— เลือกอำเภอ/เขต —');
      reset(selSub,  '— เลือกตำบล/แขวง —');
      if (inpZip) { inpZip.value = ''; inpZip.readOnly = false; }

      if (!selProv.value) return;
      try {
        const districts = await load('districts', { province_id: selProv.value });
        populate(selDist, districts, '— เลือกอำเภอ/เขต —');
      } catch (e) { Toast.show('โหลดข้อมูลอำเภอไม่สำเร็จ', 'error'); }
    });

    // อำเภอ → ตำบล
    selDist.addEventListener('change', async () => {
      reset(selSub, '— เลือกตำบล/แขวง —');
      if (inpZip) { inpZip.value = ''; inpZip.readOnly = false; }

      if (!selDist.value) return;
      try {
        const subs = await load('subdistricts', { district_id: selDist.value });
        populate(selSub, subs, '— เลือกตำบล/แขวง —');
      } catch (e) { Toast.show('โหลดข้อมูลตำบลไม่สำเร็จ', 'error'); }
    });

    // ตำบล → รหัสไปรษณีย์
    selSub.addEventListener('change', async () => {
      if (!selSub.value || !inpZip) return;
      try {
        const res = await fetch(`${LOC_API}?action=zipcode&subdistrict_id=${selSub.value}`);
        const j   = await res.json();
        if (j.success && j.zipcode) {
          inpZip.value    = j.zipcode;
          inpZip.readOnly = true;
        } else {
          inpZip.readOnly = false;
        }
      } catch (e) { console.error(e); }
    });
  }

  // เซ็ตค่าที่อยู่เมื่อแก้ไข (ต้องโหลดตามลำดับ)
  async function prefill(form, data) {
    const selProv = form.querySelector('[name="province_id"]');
    const selDist = form.querySelector('[name="district_id"]');
    const selSub  = form.querySelector('[name="subdistrict_id"]');
    const inpZip  = form.querySelector('[name="zipcode"]');

    if (!data.province_id) return;

    // โหลดอำเภอตามจังหวัด
    try {
      const districts = await load('districts', { province_id: data.province_id });
      populate(selDist, districts, '— เลือกอำเภอ/เขต —');
      selProv.value = data.province_id;
    } catch (e) { console.error(e); return; }

    if (!data.district_id) return;

    // โหลดตำบลตามอำเภอ
    try {
      const subs = await load('subdistricts', { district_id: data.district_id });
      populate(selSub, subs, '— เลือกตำบล/แขวง —');
      selDist.value = data.district_id;
    } catch (e) { console.error(e); return; }

    selSub.value = data.subdistrict_id;
    if (inpZip) { inpZip.value = data.zipcode; inpZip.readOnly = true; }
  }

  return { initForm, prefill };
})();

// ══════════════════════════════════════════════════════════════
//  User List (Table + Pagination)
// ══════════════════════════════════════════════════════════════
const UserList = (() => {
  let currentPage = 1;
  let currentSearch = '';
  let totalPages = 1;

  const tableBody  = document.getElementById('userTableBody');
  const paginationEl = document.getElementById('pagination');
  const totalCountEl = document.getElementById('totalCount');
  const searchInput  = document.getElementById('searchInput');

  async function load(page = 1, search = '') {
    currentPage   = page;
    currentSearch = search;
    if (!tableBody) return;

    tableBody.innerHTML = '<tr><td colspan="8" class="text-center" style="padding:40px;color:#64748B">กำลังโหลดข้อมูล…</td></tr>';

    const qs  = new URLSearchParams({ page, search });
    const res = await fetch(`${API_BASE}?${qs}`);
    const j   = await res.json();

    if (!j.success) { Toast.show('โหลดข้อมูลไม่สำเร็จ', 'error'); return; }

    const { data, meta } = j;
    totalPages = meta.pages;

    if (totalCountEl) totalCountEl.textContent = `ทั้งหมด ${meta.total.toLocaleString()} รายการ`;

    if (!data.length) {
      tableBody.innerHTML = `
        <tr><td colspan="8">
          <div class="empty-state">
            <div class="empty-icon">👤</div>
            <h3>ไม่พบข้อมูล</h3>
            <p>${search ? `ไม่พบผลการค้นหา "${search}"` : 'ยังไม่มีผู้ใช้งานในระบบ'}</p>
          </div>
        </td></tr>`;
      renderPagination(meta);
      return;
    }

    tableBody.innerHTML = data.map((u, idx) => `
      <tr>
        <td style="color:var(--color-muted);font-size:13px">${(page - 1) * meta.per_page + idx + 1}</td>
        <td>
          <div style="font-weight:600">${escHtml(u.first_name)} ${escHtml(u.last_name)}</div>
        </td>
        <td><span style="font-size:13px">${escHtml(u.email)}</span></td>
        <td>${escHtml(u.phone)}</td>
        <td style="font-size:13px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${escHtml(u.address)}">${escHtml(u.address)}</td>
        <td>
          <div style="font-size:13px">${escHtml(u.subdistrict_name || '')} ${escHtml(u.district_name || '')}</div>
          <div style="font-size:12px;color:var(--color-muted)">${escHtml(u.province_name || '')}</div>
        </td>
        <td><span class="badge badge-primary">${escHtml(u.zipcode)}</span></td>
        <td>
          <div style="display:flex;gap:6px">
            <button class="btn btn-outline btn-sm btn-icon" title="แก้ไข" onclick="App.editUser(${u.id})">✏️</button>
            <button class="btn btn-danger btn-sm btn-icon" title="ลบ"    onclick="App.deleteUser(${u.id}, '${escHtml(u.first_name)} ${escHtml(u.last_name)}')">🗑️</button>
          </div>
        </td>
      </tr>`).join('');

    renderPagination(meta);
    loadStats();
  }

  function renderPagination(meta) {
    if (!paginationEl) return;
    const { page, pages } = meta;
    if (pages <= 1) { paginationEl.innerHTML = ''; return; }

    let html = `<button class="page-btn" onclick="UserList.goto(${page - 1})" ${page <= 1 ? 'disabled' : ''}>‹</button>`;

    for (let p = 1; p <= pages; p++) {
      if (pages > 7 && Math.abs(p - page) > 2 && p !== 1 && p !== pages) {
        if (p === page - 3 || p === page + 3) html += '<span style="padding:0 4px;color:#94A3B8">…</span>';
        continue;
      }
      html += `<button class="page-btn ${p === page ? 'active' : ''}" onclick="UserList.goto(${p})">${p}</button>`;
    }

    html += `<button class="page-btn" onclick="UserList.goto(${page + 1})" ${page >= pages ? 'disabled' : ''}>›</button>`;
    paginationEl.innerHTML = html;
  }

  function goto(page) {
    if (page < 1 || page > totalPages) return;
    load(page, currentSearch);
  }

  // ค้นหาแบบ debounce
  let searchTimer;
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => load(1, searchInput.value.trim()), 400);
    });
  }

  return { load, goto };
})();

// ══════════════════════════════════════════════════════════════
//  Stats Cards
// ══════════════════════════════════════════════════════════════
async function loadStats() {
  const res = await fetch(`${API_BASE}?page=1&search=`);
  const j   = await res.json();
  if (!j.success) return;
  const el = document.getElementById('statTotal');
  if (el) el.textContent = j.meta.total.toLocaleString();
}

// ══════════════════════════════════════════════════════════════
//  Utility
// ══════════════════════════════════════════════════════════════
function escHtml(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function getFormData(formEl) {
  const fd = new FormData(formEl);
  const obj = {};
  fd.forEach((v, k) => { obj[k] = v.trim(); });
  return obj;
}

// ══════════════════════════════════════════════════════════════
//  App Controller
// ══════════════════════════════════════════════════════════════
const App = (() => {
  const modalOverlay  = document.getElementById('userModal');
  const modalTitle    = document.getElementById('modalTitle');
  const userForm      = document.getElementById('userForm');
  const submitBtn     = document.getElementById('submitBtn');
  const confirmModal  = document.getElementById('confirmModal');
  const confirmMsg    = document.getElementById('confirmMsg');
  const confirmBtn    = document.getElementById('confirmDeleteBtn');

  let editingId = null;

  // ─── Init Form ───────────────────────────────────────────────
  if (userForm) {
    LocationDropdown.initForm(userForm);
  }

  // ─── Open Create Modal ───────────────────────────────────────
  function openCreate() {
    editingId = null;
    modalTitle.textContent = '➕ เพิ่มผู้ใช้งานใหม่';
    userForm.reset();
    // reset dropdowns
    ['district_id', 'subdistrict_id'].forEach(n => {
      const el = userForm.querySelector(`[name="${n}"]`);
      if (el) { el.innerHTML = `<option value="">— เลือก —</option>`; el.disabled = true; }
    });
    const zip = userForm.querySelector('[name="zipcode"]');
    if (zip) zip.readOnly = false;
    userForm.querySelectorAll('.form-group').forEach(g => g.classList.remove('has-error'));
    submitBtn.textContent = '💾 บันทึก';
    modalOverlay.classList.add('active');
  }

  // ─── Open Edit Modal ─────────────────────────────────────────
  async function editUser(id) {
    editingId = id;
    modalTitle.textContent = '✏️ แก้ไขข้อมูลผู้ใช้';
    submitBtn.textContent  = '💾 บันทึกการแก้ไข';
    userForm.reset();
    userForm.querySelectorAll('.form-group').forEach(g => g.classList.remove('has-error'));

    // reset dropdowns ก่อน
    const selProv = userForm.querySelector('[name="province_id"]');
    const selDist = userForm.querySelector('[name="district_id"]');
    const selSub  = userForm.querySelector('[name="subdistrict_id"]');

    modalOverlay.classList.add('active');
    submitBtn.disabled = true;
    submitBtn.textContent = '⏳ กำลังโหลด…';

    try {
      const res = await fetch(`${API_BASE}?id=${id}`);
      const j   = await res.json();
      if (!j.success) { Toast.show('โหลดข้อมูลไม่สำเร็จ', 'error'); closeModal(); return; }

      const u = j.data;
      ['first_name','last_name','email','phone','address','zipcode'].forEach(f => {
        const el = userForm.querySelector(`[name="${f}"]`);
        if (el) el.value = u[f] || '';
      });

      await LocationDropdown.prefill(userForm, u);
    } catch (e) {
      Toast.show('เกิดข้อผิดพลาด', 'error');
    } finally {
      submitBtn.disabled    = false;
      submitBtn.textContent = '💾 บันทึกการแก้ไข';
    }
  }

  // ─── Submit Form ─────────────────────────────────────────────
  if (userForm) {
    userForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!ClientValidator.validate(userForm)) return;

      const data   = getFormData(userForm);
      const method = editingId ? 'PUT' : 'POST';
      const url    = editingId ? `${API_BASE}?id=${editingId}` : API_BASE;

      submitBtn.disabled    = true;
      submitBtn.textContent = '⏳ กำลังบันทึก…';

      try {
        const res = await fetch(url, {
          method,
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });
        const j = await res.json();

        if (j.success) {
          Toast.show(j.message, 'success');
          closeModal();
          UserList.load(1, '');
          if (document.getElementById('searchInput'))
            document.getElementById('searchInput').value = '';
        } else {
          if (j.errors) ClientValidator.showServerErrors(userForm, j.errors);
          Toast.show(j.message || 'เกิดข้อผิดพลาด', 'error');
        }
      } catch (err) {
        Toast.show('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
      } finally {
        submitBtn.disabled    = false;
        submitBtn.textContent = editingId ? '💾 บันทึกการแก้ไข' : '💾 บันทึก';
      }
    });
  }

  // ─── Delete ──────────────────────────────────────────────────
  let deleteTargetId = null;
  function deleteUser(id, name) {
    deleteTargetId = id;
    confirmMsg.textContent = `ยืนยันลบข้อมูล "${name}" ออกจากระบบ?`;
    confirmModal.classList.add('active');
  }

  if (confirmBtn) {
    confirmBtn.addEventListener('click', async () => {
      if (!deleteTargetId) return;
      confirmBtn.disabled    = true;
      confirmBtn.textContent = '⏳ กำลังลบ…';
      try {
        const res = await fetch(`${API_BASE}?id=${deleteTargetId}`, { method: 'DELETE' });
        const j   = await res.json();
        if (j.success) { Toast.show('ลบข้อมูลสำเร็จ', 'success'); UserList.load(1); }
        else Toast.show(j.message, 'error');
      } catch { Toast.show('เกิดข้อผิดพลาด', 'error'); }
      finally {
        confirmBtn.disabled    = false;
        confirmBtn.textContent = 'ยืนยันลบ';
        closeConfirm();
      }
    });
  }

  // ─── Close Modals ────────────────────────────────────────────
  function closeModal()   { modalOverlay.classList.remove('active'); }
  function closeConfirm() { confirmModal.classList.remove('active'); deleteTargetId = null; }

  // ─── Click outside modal ─────────────────────────────────────
  [modalOverlay, confirmModal].forEach(el => {
    if (el) el.addEventListener('click', (e) => {
      if (e.target === el) {
        if (el === modalOverlay)  closeModal();
        if (el === confirmModal)  closeConfirm();
      }
    });
  });

  // ─── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    UserList.load();
    loadStats();

    // ปุ่มเปิด sidebar บน mobile
    const menuBtn = document.getElementById('menuBtn');
    const sidebar = document.querySelector('.sidebar');
    if (menuBtn && sidebar) {
      menuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    }
  });

  return { openCreate, editUser, deleteUser, closeModal, closeConfirm };
})();
