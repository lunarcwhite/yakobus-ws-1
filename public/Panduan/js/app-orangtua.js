// =================== STATE ===================
const STORAGE_KEY_BASE = 'panduan-orangtua-mockup-v1';
let currentUnit = 'SMA';
let CONFIG = {};
let activeSection = 'cover';
let savedAt = null;

let selectedDraftId = null;
let draftsList = [];

const LOCAL_SAVE_DELAY = 2000;
let localSaveTimer = null;
let lastObservedConfig = '';
let lastDatabaseConfig = '';
let isApplyingStoredConfig = false;

let DB_CALENDAR = null;
const KATEGORI_MASTER = [];

const FREQ_MAP = {
  0: 'Sekali',
  1: 'Harian',
  2: 'Mingguan',
  3: 'Bulanan',
  4: '2x Seminggu',
  5: '2 Bulan Sekali',
  6: 'Kuartal',
  7: '2 Minggu Sekali'
};
const MULTI_FREQ = [3, 5, 6];

function loadDbCalendar() {
  const el = document.getElementById('calendar-db-data');
  if (el && el.dataset.json) {
    try {
      DB_CALENDAR = JSON.parse(el.dataset.json);
      KATEGORI_MASTER.length = 0;
      (DB_CALENDAR.kategoriOptions || []).forEach(k => {
        KATEGORI_MASTER.push({
          id: k.id.toString(),
          label: k.kategori_program_kerja,
          icon: '📅'
        });
      });
      KATEGORI_MASTER.push({ id: 'none', label: 'Tanpa Kategori', icon: '📁' });
    } catch (e) {
      console.warn("Failed to parse DB calendar data", e);
    }
  }
}

function getStorageKey(draftId = selectedDraftId) {
  return `${STORAGE_KEY_BASE}-${currentUnit}-${draftId || 'unsaved'}`;
}

function serializeConfig() {
  try {
    return JSON.stringify(CONFIG);
  } catch (error) {
    console.warn('Failed to serialize CONFIG', error);
    return '';
  }
}

function readLocalDraft() {
  try {
    const raw = localStorage.getItem(getStorageKey());
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    return parsed && parsed.config ? parsed : null;
  } catch (error) {
    console.warn('Failed to read local draft', error);
    return null;
  }
}

function persistLocalDraft() {
  clearTimeout(localSaveTimer);
  localSaveTimer = null;
  const serialized = serializeConfig();
  if (!serialized || serialized === lastObservedConfig) return;

  const savedLocallyAt = new Date().toISOString();
  localStorage.setItem(getStorageKey(), JSON.stringify({
    config: CONFIG,
    savedAt: savedLocallyAt,
    draftId: selectedDraftId,
    unit: currentUnit,
  }));
  lastObservedConfig = serialized;
  updateSaveStatus();
}

function scheduleLocalSave() {
  if (isApplyingStoredConfig || localSaveTimer) return;
  localSaveTimer = setTimeout(persistLocalDraft, LOCAL_SAVE_DELAY);
  updateSaveStatus(true);
}

function clearLocalDraft() {
  localStorage.removeItem(getStorageKey());
  lastObservedConfig = serializeConfig();
  updateSaveStatus();
}

function hasDatabaseChanges() {
  return serializeConfig() !== lastDatabaseConfig;
}

function updateSaveStatus(isPending = false) {
  const el = document.getElementById('save-status');
  if (!el) return;

  if (isPending || serializeConfig() !== lastObservedConfig) {
    el.textContent = '● Menyimpan lokal...';
    el.className = 'text-amber-600';
  } else if (hasDatabaseChanges()) {
    el.textContent = '✔ Aman di browser · belum ke database';
    el.className = 'text-amber-600';
  } else {
    el.textContent = '✔ Tersimpan ke database';
    el.className = 'text-emerald-600';
  }
}

function initializeSaveTracking() {
  lastDatabaseConfig = serializeConfig();
  lastObservedConfig = lastDatabaseConfig;
  updateSaveStatus();
  maybeRestoreLocalDraft();
}

function maybeRestoreLocalDraft() {
  const localDraft = readLocalDraft();
  if (!localDraft || String(localDraft.draftId) !== String(selectedDraftId)) return;

  const localTime = new Date(localDraft.savedAt || 0);
  const databaseTime = savedAt ? new Date(savedAt) : null;
  if (databaseTime && localTime <= databaseTime) {
    localStorage.removeItem(getStorageKey());
    return;
  }

  if (!confirm(`Ditemukan perubahan lokal dari ${localTime.toLocaleString('id-ID')} yang belum tersimpan ke database. Pulihkan?`)) {
    localStorage.removeItem(getStorageKey());
    return;
  }

  isApplyingStoredConfig = true;
  CONFIG = { ...getUnitDefaultData(currentUnit), ...(localDraft.config || {}) };
  syncDbCalendarToConfig();
  lastObservedConfig = serializeConfig();
  isApplyingStoredConfig = false;
  refresh();
  updateSaveStatus();
  showToast('💻 Perubahan lokal berhasil dipulihkan. Klik Simpan untuk menyimpan ke database.');
}

function getUnitDefaultData(unit) {
  const data = JSON.parse(JSON.stringify(PANDUAN_DATA));
  let fullName = '';
  if (unit === 'TK') fullName = 'TK Santo Yakobus';
  else if (unit === 'SD') fullName = 'SD Santo Yakobus';
  else if (unit === 'SMP') fullName = 'SMP Santo Yakobus';
  else fullName = 'SMA Santo Yakobus';

  data.schoolInfo.name = fullName;
  data.schoolInfo.brand = `GREAT ${unit === 'TK' ? 'Yakobian Kid' : 'Yakobian'}`;

  data.pengantar = data.pengantar.replace(/SMA Santo Yakobus/g, fullName);
  data.kurikulumFase = data.kurikulumFase.replace(/SMA Santo Yakobus/g, fullName);
  data.sistemPenilaian = data.sistemPenilaian.replace(/SMA Santo Yakobus/g, fullName);

  data.waliKelas = [];

  return data;
}

async function changeUnit(unit) {
  persistLocalDraft();
  currentUnit = unit;
  const selectEl = document.getElementById('unit-select');
  if (selectEl) selectEl.value = unit;

  if (window.dbActions) {
    try {
      showToast(`⏳ Memuat data unit ${unit}...`, 'info');
      const res = await window.dbActions.changeUnit(unit);
      if (res) {
        selectedDraftId = res.selectedDraftId;
        draftsList = res.draftsList || [];
        CONFIG = { ...getUnitDefaultData(unit), ...(res.config || {}) };
        syncDbCalendarToConfig();
        setSavedAt(res.savedAt);
        updateDraftSelect();
        refresh();
        initializeSaveTracking();
        showToast(`⚡ Beralih ke unit ${unit}`);
      }
    } catch (e) {
      console.error(e);
      showToast(`❌ Gagal memuat data dari database`, 'error');
    }
  } else {
    loadUnitData();
    refresh();
    showToast(`⚡ Beralih ke unit ${unit}`);
  }
}

async function changeDraft(draftId) {
  if (!draftId) return;
  persistLocalDraft();
  if (window.dbActions) {
    try {
      showToast(`⏳ Memuat versi draf...`, 'info');
      const res = await window.dbActions.loadDraft(draftId);
      if (res && res.success) {
        selectedDraftId = draftId;
        draftsList = res.draftsList || [];
        CONFIG = { ...getUnitDefaultData(currentUnit), ...(res.config || {}) };
        syncDbCalendarToConfig();
        setSavedAt(res.savedAt);
        updateDraftSelect();
        refresh();
        initializeSaveTracking();
        showToast(`⚡ Versi draf berhasil dimuat`);
      } else {
        showToast(`❌ ${res.message || 'Gagal memuat versi draf'}`, 'error');
      }
    } catch (e) {
      console.error(e);
      showToast(`❌ Gagal memuat versi draf`, 'error');
    }
  }
}

function updateDraftSelect() {
  const selectEl = document.getElementById('draft-select');
  if (!selectEl) return;

  selectEl.innerHTML = draftsList.map(d => {
    const activeMarker = d.is_active ? ' (Aktif)' : '';
    const selected = String(d.id) === String(selectedDraftId) ? 'selected' : '';
    return `<option value="${d.id}" ${selected}>${escAttr(d.nama_versi)}${activeMarker}</option>`;
  }).join('');
}

function loadUnitData() {
  if (!DB_CALENDAR) {
    loadDbCalendar();
  }

  const initEl = document.getElementById('initial-db-data');
  if (initEl && initEl.dataset.initialConfig) {
    try {
      selectedDraftId = initEl.dataset.selectedDraftId;
      draftsList = JSON.parse(initEl.dataset.draftsList || '[]');
      const config = JSON.parse(initEl.dataset.initialConfig || '{}');
      const ts = initEl.dataset.savedAt || null;

      CONFIG = { ...getUnitDefaultData(currentUnit), ...config };
      setSavedAt(ts);

      initEl.removeAttribute('data-initial-config');
      initEl.removeAttribute('data-saved-at');
      initEl.removeAttribute('data-selected-draft-id');
      initEl.removeAttribute('data-drafts-list');
    } catch (e) {
      console.warn("Failed to load initial db config", e);
      CONFIG = getUnitDefaultData(currentUnit);
      setSavedAt(null);
    }
  } else {
    try {
      const raw = localStorage.getItem(getStorageKey());
      if (raw) {
        const { config, savedAt: ts } = JSON.parse(raw);
        CONFIG = { ...getUnitDefaultData(currentUnit), ...config };
        setSavedAt(ts);
      } else {
        CONFIG = getUnitDefaultData(currentUnit);
        setSavedAt(null);
      }
    } catch (e) {
      console.warn('Restore failed:', e);
      CONFIG = getUnitDefaultData(currentUnit);
      setSavedAt(null);
    }
  }

  syncDbCalendarToConfig();
  updateDraftSelect();
}

function syncDbCalendarToConfig() {
  if (!DB_CALENDAR || !DB_CALENDAR.unitsData || !DB_CALENDAR.unitsData[currentUnit]) {
    return;
  }
  const uData = DB_CALENDAR.unitsData[currentUnit];

  if (DB_CALENDAR.tahunPelajaranLabel) {
    CONFIG.schoolInfo.academic_year = DB_CALENDAR.tahunPelajaranLabel;
  }

  CONFIG.selectedProgramKerja = uData.selectedProgramKerja || [];
  CONFIG.programKerjaOptions = uData.programKerjaOptions || [];
  CONFIG.eventConfig = uData.eventConfig || {};
  CONFIG.showConflicts = uData.showConflicts ?? true;
  CONFIG.kategoriEnabled = uData.kategoriEnabled || {};
  CONFIG.liburOptions = DB_CALENDAR.liburOptions || [];
  CONFIG.pondasiOptions = DB_CALENDAR.pondasiOptions || [];
  if (!CONFIG.employeeList || CONFIG.employeeList.length === 0) {
    CONFIG.employeeList = uData.employeeList || [];
  }
  if (!CONFIG.waliKelas || CONFIG.waliKelas.length === 0) {
    CONFIG.waliKelas = uData.dbWaliKelas || [];
  }

  const hasEkskulNewKeys = CONFIG.ekstrakurikuler?.[0] && ('extracurricular_name' in CONFIG.ekstrakurikuler[0]);
  if (!CONFIG.ekstrakurikuler || CONFIG.ekstrakurikuler.length === 0 || !hasEkskulNewKeys) {
    CONFIG.ekstrakurikuler = uData.dbEkskul || [];
  }

  const hasNewKeys = CONFIG.jamBelajar?.rows?.[0] && ('kelas' in CONFIG.jamBelajar.rows[0]);
  if (!CONFIG.jamBelajar || !CONFIG.jamBelajar.rows || CONFIG.jamBelajar.rows.length === 0 || !hasNewKeys) {
    CONFIG.jamBelajar = {
      rows: uData.dbJamBelajar || [],
      catatan: CONFIG.jamBelajar?.catatan || ''
    };
  }

  CONFIG.classes = uData.classes || [];

  if (!Array.isArray(CONFIG.strukturKurikulum)) {
    const classes = uData.classes || [];
    const defaultSubjects = [];
    const oldFaseE = CONFIG.strukturKurikulum?.fase_e || [];
    const oldFaseF = CONFIG.strukturKurikulum?.fase_f || [];

    const allOldMapels = new Set();
    oldFaseE.forEach(m => allOldMapels.add(m.mapel));
    oldFaseF.forEach(m => allOldMapels.add(m.mapel));

    allOldMapels.forEach(mapel => {
      defaultSubjects.push({
        mapel: mapel,
        classes: classes.map(c => c.id)
      });
    });

    if (defaultSubjects.length === 0) {
      const subjects = [
        'Pendidikan Agama dan Budi Pekerti',
        'Pendidikan Pancasila',
        'Bahasa Indonesia',
        'Matematika',
        'Sejarah',
        'Bahasa Inggris',
        'PJOK',
        'Seni dan Prakarya',
        'Mulok: Bahasa Mandarin',
        'Bimbingan Konseling'
      ];
      subjects.forEach(s => {
        defaultSubjects.push({
          mapel: s,
          classes: classes.map(c => c.id)
        });
      });
    }
    CONFIG.strukturKurikulum = defaultSubjects;
  }

  rebuildEvents();
  computeConflicts();

  if (!Array.isArray(CONFIG.hiddenSections)) {
    CONFIG.hiddenSections = [];
  }
}

// =================== HELPERS ===================
function escAttr(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function escHtml(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function showToast(text, type = 'success') {
  const el = document.createElement('div');
  el.className = 'toast';
  el.style.background = type === 'error' ? '#dc2626' : (type === 'info' ? '#3b82f6' : '#16a34a');
  el.textContent = text;
  document.getElementById('toast-container').appendChild(el);
  setTimeout(() => el.remove(), 2800);
}

function refresh() {
  renderNav();
  renderSection();
  const ayEl = document.getElementById('header-ay');
  if (ayEl) ayEl.textContent = CONFIG.schoolInfo.academic_year;
}

function setSavedAt(ts) {
  savedAt = ts;
  const el = document.getElementById('last-saved');
  if (el) {
    if (!ts) {
      el.textContent = 'Belum disimpan';
    } else {
      el.textContent = 'Tersimpan: ' + new Date(ts).toLocaleString('id-ID');
    }
  }
}

function showModal(title, bodyHtml) {
  closeModal();
  const modal = document.createElement('div');
  modal.id = 'history-modal';
  modal.innerHTML = `
    <div class="history-modal-backdrop" onclick="closeModal()"></div>
    <div class="history-modal-panel" role="dialog" aria-modal="true" aria-label="${escAttr(title)}">
      <div class="history-modal-header">
        <h3>${escHtml(title)}</h3>
        <button type="button" onclick="closeModal()" aria-label="Tutup">✕</button>
      </div>
      <div class="history-modal-body">${bodyHtml}</div>
    </div>`;
  document.body.appendChild(modal);
}

function closeModal() {
  document.getElementById('history-modal')?.remove();
}

async function openHistory() {
  if (!window.dbActions || !selectedDraftId) {
    showToast('Riwayat hanya tersedia untuk draf database.', 'error');
    return;
  }

  showToast('⏳ Memuat riwayat...', 'info');
  try {
    const res = await window.dbActions.getSnapshots(selectedDraftId);
    const snapshots = res?.snapshots || [];
    const localDraft = readLocalDraft();
    let bodyHtml = '';

    if (localDraft) {
      bodyHtml += `
        <div class="history-item history-item-local">
          <div><strong>Perubahan lokal browser</strong><small>${new Date(localDraft.savedAt).toLocaleString('id-ID')}</small></div>
          <button type="button" class="btn btn-secondary" onclick="restoreLocalDraft()">Pulihkan</button>
        </div>`;
    }

    bodyHtml += snapshots.map(snapshot => `
      <div class="history-item">
        <div><strong>${escHtml(snapshot.label)}</strong><small>${new Date(snapshot.createdAt).toLocaleString('id-ID')}</small></div>
        <button type="button" class="btn btn-secondary" onclick="restoreSnapshot(${Number(snapshot.id)})">Pulihkan</button>
      </div>`).join('');

    if (!bodyHtml) {
      bodyHtml = '<p class="history-empty">Belum ada riwayat tersimpan. Riwayat dibuat setiap tombol Simpan ditekan.</p>';
    }

    showModal('Riwayat Versi (maksimal 15)', bodyHtml);
  } catch (error) {
    console.error(error);
    showToast('❌ Gagal memuat riwayat.', 'error');
  }
}

async function restoreSnapshot(snapshotId) {
  if (!confirm('Pulihkan versi ini? Kondisi database saat ini akan diamankan sebagai snapshot terlebih dahulu.')) return;

  try {
    const res = await window.dbActions.restoreSnapshot(selectedDraftId, snapshotId);
    if (!res?.success) {
      showToast(`❌ ${res?.message || 'Gagal memulihkan versi.'}`, 'error');
      return;
    }

    isApplyingStoredConfig = true;
    CONFIG = { ...getUnitDefaultData(currentUnit), ...(res.config || {}) };
    syncDbCalendarToConfig();
    setSavedAt(res.savedAt);
    lastDatabaseConfig = serializeConfig();
    lastObservedConfig = lastDatabaseConfig;
    isApplyingStoredConfig = false;
    clearLocalDraft();
    closeModal();
    refresh();
    showToast(`✅ ${res.message}`);
  } catch (error) {
    console.error(error);
    showToast('❌ Gagal memulihkan versi.', 'error');
  }
}

function restoreLocalDraft() {
  const localDraft = readLocalDraft();
  if (!localDraft || !confirm('Pulihkan perubahan lokal browser ini?')) return;

  isApplyingStoredConfig = true;
  CONFIG = { ...getUnitDefaultData(currentUnit), ...(localDraft.config || {}) };
  syncDbCalendarToConfig();
  lastObservedConfig = serializeConfig();
  isApplyingStoredConfig = false;
  closeModal();
  refresh();
  updateSaveStatus();
  showToast('💻 Perubahan lokal dipulihkan. Klik Simpan untuk menyimpan ke database.');
}

// =================== ACTIONS ===================
async function saveDraft() {
  if (window.dbActions && selectedDraftId) {
    try {
      showToast(`⏳ Menyimpan ke database...`, 'info');
      const res = await window.dbActions.saveDraft(selectedDraftId, CONFIG);
      if (res && res.success) {
        setSavedAt(res.savedAt);
        lastDatabaseConfig = serializeConfig();
        clearLocalDraft();
        showToast(`💾 ${res.message || 'Tersimpan ke database'}`);
        renderSection();
      } else {
        showToast(`❌ ${res.message || 'Gagal menyimpan'}`, 'error');
      }
    } catch (e) {
      console.error(e);
      showToast(`❌ Gagal menyimpan ke database`, 'error');
    }
  } else {
    persistLocalDraft();
    const ts = new Date().toISOString();
    setSavedAt(ts);
    showToast(`💾 Konfigurasi unit ${currentUnit} tersimpan (Lokal)`);
  }
}

async function createNewVersion() {
  const name = prompt("Masukkan nama versi baru:");
  if (!name) return;

  if (window.dbActions) {
    try {
      showToast(`⏳ Membuat versi baru...`, 'info');
      const res = await window.dbActions.createNewVersion(currentUnit, name, CONFIG);
      if (res && res.success) {
        selectedDraftId = res.draftId;
        draftsList = res.draftsList || [];
        setSavedAt(res.savedAt);
        updateDraftSelect();
        refresh();
        initializeSaveTracking();
        showToast(`✨ ${res.message}`);
      } else {
        showToast(`❌ ${res.message || 'Gagal membuat versi baru'}`, 'error');
      }
    } catch (e) {
      console.error(e);
      showToast(`❌ Gagal membuat versi baru`, 'error');
    }
  }
}

async function deleteCurrentVersion() {
  if (!selectedDraftId) return;
  if (!confirm(`Apakah Anda yakin ingin menghapus versi draf ini? Data akan dihapus permanen.`)) return;

  if (window.dbActions) {
    try {
      showToast(`⏳ Menghapus versi...`, 'info');
      const res = await window.dbActions.deleteVersion(currentUnit, selectedDraftId);
      if (res && res.success) {
        selectedDraftId = res.selectedDraftId;
        draftsList = res.draftsList || [];
        CONFIG = { ...getUnitDefaultData(currentUnit), ...(res.config || {}) };
        syncDbCalendarToConfig();
        setSavedAt(res.savedAt);
        updateDraftSelect();
        refresh();
        showToast(`🗑️ ${res.message}`);
      } else {
        showToast(`❌ ${res.message || 'Gagal menghapus'}`, 'error');
      }
    } catch (e) {
      console.error(e);
      showToast(`❌ Gagal menghapus versi`, 'error');
    }
  }
}

async function resetConfig() {
  if (!confirm(`Reset semua konfigurasi unit ${currentUnit} ke default? Perubahan akan hilang.`)) return;
  if (window.dbActions && selectedDraftId) {
    CONFIG = getUnitDefaultData(currentUnit);
    syncDbCalendarToConfig();
    refresh();
    await saveDraft();
  } else {
    localStorage.removeItem(getStorageKey());
    loadUnitData();
    refresh();
    showToast(`↺ Direset ke default (${currentUnit})`);
  }
}

function exportJson() {
  const blob = new Blob([JSON.stringify(CONFIG, null, 2)], { type: 'application/json' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `panduan-orangtua-${currentUnit}-${CONFIG.schoolInfo.academic_year.replace('/', '-')}.json`;
  a.click();
  URL.revokeObjectURL(url);
  showToast('📥 JSON diunduh');
}

function importJson() {
  document.getElementById('json-input').click();
}

document.getElementById('json-input').addEventListener('change', (e) => {
  const f = e.target.files?.[0];
  if (!f) return;
  const fr = new FileReader();
  fr.onload = (ev) => {
    try {
      CONFIG = { ...getUnitDefaultData(currentUnit), ...JSON.parse(ev.target.result) };
      syncDbCalendarToConfig();
      refresh();
      showToast(`📤 Konfigurasi unit ${currentUnit} dimuat dari file`);
    } catch {
      showToast('❌ JSON tidak valid', 'error');
    }
  };
  fr.readAsText(f);
  e.target.value = '';
});

function openPreview() {
  const html = buildPreviewHtml(CONFIG);
  const win = window.open('', '_blank');
  if (!win) {
    showToast('⚠ Popup diblokir browser', 'error');
    return;
  }
  win.document.open();
  win.document.write(html);
  win.document.close();
}

// =================== COVER IMAGE ===================
async function uploadCoverImage() {
  const input = document.getElementById('cover-image-input');
  if (!input || !input.files || !input.files[0]) return;

  const file = input.files[0];
  if (file.size > 10 * 1024 * 1024) {
    showToast('Ukuran gambar maksimal 10MB', 'error');
    return;
  }

  const formData = new FormData();
  formData.append('file', file);

  const csrfToken = document.querySelector('input[name="_token"]')?.value
    || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    || (window.Livewire ? window.Livewire.components?.components()?.[0]?.csrfToken : null);

  showToast('⏳ Mengunggah gambar cover...', 'info');

  try {
    const response = await fetch('/upload-panduan-image', {
      method: 'POST',
      body: formData,
      headers: { 'X-CSRF-TOKEN': csrfToken || '' }
    });
    if (!response.ok) throw new Error('HTTP ' + response.status);
    const result = await response.json();

    if (result && result.location) {
      CONFIG.schoolInfo.coverImage = result.location;
      renderSection(); // re-render cover editor to show preview + remove button
      showToast('✅ Gambar cover berhasil diupload!');
    } else {
      showToast('❌ Gagal mengunggah gambar', 'error');
    }
  } catch (e) {
    console.error(e);
    showToast('❌ Gagal mengunggah gambar: ' + e.message, 'error');
  }
}

function removeCoverImage() {
  CONFIG.schoolInfo.coverImage = '';
  renderSection();
  showToast('🗑 Gambar cover dihapus, akan menggunakan cover default');
}

// =================== CALENDAR REBUILDER ===================
function formatShortDate(str) {
  if (!str) return '';
  const parts = str.split(' ')[0].split('-');
  if (parts.length === 3) {
    const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return `${parseInt(parts[2])} ${bulan[parseInt(parts[1]) - 1]} ${parts[0]}`;
  }
  return str;
}

function formatEventDate(d) {
  if (!d.tanggal_mulai_kegiatan) return '';
  const dStart = formatShortDate(d.tanggal_mulai_kegiatan);
  const dEnd = formatShortDate(d.tanggal_selesai_kegiatan);
  let s = dStart;
  if (dEnd && dEnd !== dStart) s += ' s/d ' + dEnd;
  const namaKegiatan = d.nama_kegiatan ? `<strong class="text-gray-800 block mb-0.5">${d.nama_kegiatan}</strong>` : '';
  const freq = parseInt(d.frekuensi);
  if (isNaN(freq) || freq === 0) {
    return `${namaKegiatan}<span class="text-xs text-gray-500">${s}</span>`;
  }
  const freqLabel = FREQ_MAP[freq] || 'Rutinitas';
  return `${namaKegiatan}<div class="mb-1"><span class="font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded text-[10px] uppercase">${freqLabel}</span></div> <span class="text-xs text-gray-500">${s}</span>`;
}

function rebuildEvents() {
  CONFIG.events = [];
  CONFIG.detailEvents = [];
  const selected = new Set((CONFIG.selectedProgramKerja || []).map(String));
  const bulanOrder = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  function pushEvent(targetArray, tanggal_mulai, tanggal_selesai, deskripsi, kategori) {
    if (!tanggal_mulai) return;
    const dObj = new Date(tanggal_mulai);
    if (isNaN(dObj.getTime())) return;

    const blnStr = bulanOrder[dObj.getMonth()] + ' ' + dObj.getFullYear();
    const sBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    let tStr = `${dObj.getDate()} ${sBulan[dObj.getMonth()]}`;

    let dObj2 = dObj;
    if (tanggal_selesai && tanggal_selesai !== tanggal_mulai) {
      const parsedEnd = new Date(tanggal_selesai);
      if (!isNaN(parsedEnd.getTime())) {
        dObj2 = parsedEnd;
        if (dObj.getFullYear() !== dObj2.getFullYear()) {
          tStr = `${dObj.getDate()} ${sBulan[dObj.getMonth()]} ${dObj.getFullYear()} - ${dObj2.getDate()} ${sBulan[dObj2.getMonth()]} ${dObj2.getFullYear()}`;
        } else {
          tStr = `${dObj.getDate()} ${sBulan[dObj.getMonth()]} - ${dObj2.getDate()} ${sBulan[dObj2.getMonth()]}`;
        }
      }
    }

    targetArray.push({
      bulan: blnStr,
      tanggal: tStr,
      deskripsi: deskripsi,
      kategori: kategori,
      _dateObj: dObj,
      _startDate: dObj,
      _endDate: dObj2
    });
  }

  for (const lb of CONFIG.liburOptions || []) {
    pushEvent(CONFIG.events, lb.start_date, lb.end_date, lb.name, 'libur');
    pushEvent(CONFIG.detailEvents, lb.start_date, lb.end_date, lb.name, 'libur');
  }

  for (const pd of CONFIG.pondasiOptions || []) {
    pushEvent(CONFIG.events, pd.start_date, pd.end_date, pd.name, 'pondasi');
    pushEvent(CONFIG.detailEvents, pd.start_date, pd.end_date, pd.name, 'pondasi');
  }

  // Include custom calendar events
  for (const cev of CONFIG.customCalendarEvents || []) {
    pushEvent(CONFIG.events, cev.tanggal_mulai, cev.tanggal_selesai, cev.nama_kegiatan, cev.kategori);
    pushEvent(CONFIG.detailEvents, cev.tanggal_mulai, cev.tanggal_selesai, cev.nama_kegiatan, cev.kategori);
  }
}

function computeConflicts() {
  const activeEvents = (CONFIG.events || []).filter(e => CONFIG.kategoriEnabled?.[e.kategori] !== false);
  activeEvents.sort((a, b) => a._startDate.getTime() - b._startDate.getTime());

  const clusters = [];
  let currentCluster = [];
  let currentEnd = null;

  for (const ev of activeEvents) {
    if (currentCluster.length === 0) {
      currentCluster.push(ev);
      currentEnd = ev._endDate.getTime();
    } else {
      if (ev._startDate.getTime() <= currentEnd) {
        currentCluster.push(ev);
        currentEnd = Math.max(currentEnd, ev._endDate.getTime());
      } else {
        if (currentCluster.length > 1) {
          clusters.push(currentCluster);
        }
        currentCluster = [ev];
        currentEnd = ev._endDate.getTime();
      }
    }
  }
  if (currentCluster.length > 1) {
    clusters.push(currentCluster);
  }

  CONFIG.conflicts = clusters.map(cluster => {
    const minStart = new Date(Math.min(...cluster.map(e => e._startDate.getTime())));
    const maxEnd = new Date(Math.max(...cluster.map(e => e._endDate.getTime())));
    const formatDt = (d) => {
      const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      return `${d.getDate()} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
    };
    let periodStr = formatDt(minStart);
    if (minStart.getTime() !== maxEnd.getTime()) {
      periodStr += ' s/d ' + formatDt(maxEnd);
    }
    return {
      periode: periodStr,
      events: Array.from(new Set(cluster.map(e => e.deskripsi)))
    };
  });
}

function getSectionTitle(id) {
  if (!CONFIG.customSectionTitles || Array.isArray(CONFIG.customSectionTitles)) {
    CONFIG.customSectionTitles = {};
  }
  if (CONFIG.customSectionTitles && CONFIG.customSectionTitles[id]) {
    return CONFIG.customSectionTitles[id];
  }
  const s = SECTIONS.find(sec => sec.id === id);
  if (s) return s.label;
  return '';
}

function isSectionHidden(id) {
  if (!CONFIG.hiddenSections || CONFIG.hiddenSections.length === 0) return false;
  if (CONFIG.hiddenSections.includes(id)) return true;
  const s = SECTIONS.find(sec => sec.id === id);
  if (s && s.parent && CONFIG.hiddenSections.includes(s.parent)) return true;
  return false;
}

function isAncestorOf(ancestorId, descendantId) {
  let current = descendantId;
  while (current) {
    const ds = (CONFIG.dynamicSections || []).find(d => d.id === current);
    if (!ds) return false;
    if (ds.parentId === ancestorId) return true;
    current = ds.parentId;
  }
  return false;
}

function renderTitleEditor(sectionId) {
  if (!CONFIG.customSectionTitles || Array.isArray(CONFIG.customSectionTitles)) {
    CONFIG.customSectionTitles = {};
  }
  const isDynamic = sectionId.startsWith('dynamic_');
  if (isDynamic) {
    return '';
  }
  const currentTitle = getSectionTitle(sectionId);
  return `
    <div class="card mb-4 !pb-4 !pt-3 bg-blue-50/20 border-blue-200">
      <label class="field-label !text-blue-900 uppercase tracking-wider mb-1">✍️ Edit Nama Bab / Sub Bab</label>
      <div class="flex gap-2">
        <input type="text" class="field-input !py-1 !px-2.5 text-sm" value="${escAttr(currentTitle)}" 
          oninput="CONFIG.customSectionTitles['${sectionId}'] = this.value; renderNav();" />
      </div>
    </div>
  `;
}

// =================== NAV ===================
function renderNav() {
  const nav = document.getElementById('section-nav');
  if (!CONFIG.dynamicSections) {
    CONFIG.dynamicSections = [];
  }

  const allSectionIds = new Set(SECTIONS.map(s => s.id));
  CONFIG.dynamicSections.forEach(ds => { if (ds.id) allSectionIds.add(ds.id); });

  const renderNavItem = (item, depth = 0) => {
    const isCore = SECTIONS.some(s => s.id === item.id);
    const isHeader = item.isHeader;
    let paddingLeft = 0;
    let fontSize = '';
    if (depth === 1) {
      paddingLeft = 24;
      fontSize = 'font-size:12.5px;';
    } else if (depth >= 2) {
      paddingLeft = 36;
      fontSize = 'font-size:12px;';
    }

    if (isCore && isHeader) {
      return `
        <div class="nav-item ${item.id === activeSection ? 'active' : ''} !text-[11.5px] font-bold mt-4 mb-1.5 px-2 tracking-wider uppercase flex items-center gap-1.5 cursor-pointer" onclick="setSection('${item.id}')" style="padding-top: 4px; padding-bottom: 4px;">
          <span style="width:18px;text-align:center">${item.icon}</span>
          <span style="flex:1">${escAttr(getSectionTitle(item.id))}</span>
        </div>
      `;
    }

    return `
      <div class="nav-item ${item.id === activeSection ? 'active' : ''}" onclick="setSection('${item.id}')" style="padding-left: ${paddingLeft}px;">
        <span style="width:18px;text-align:center">${item.icon || '📄'}</span>
        <span style="flex:1; ${fontSize}">${escAttr(getSectionTitle(item.id) || item.label || item.title)}</span>
      </div>
    `;
  };

  const renderSectionTree = (items, depth = 0) => {
    let treeHtml = '';
    items.forEach(item => {
      treeHtml += renderNavItem(item, depth);

      const children = CONFIG.dynamicSections.filter(ds => ds.parentId === item.id);
      if (children.length > 0) {
        treeHtml += renderSectionTree(children, depth + 1);
      }
    });
    return treeHtml;
  };

  let html = '';

  // Render built-in sections top-level; dynamic children attach recursively
  SECTIONS.forEach((s) => {
    if (isSectionHidden(s.id)) return;
    const depth = s.parent ? 1 : 0;
    html += renderNavItem(s, depth);

    const children = CONFIG.dynamicSections.filter(ds => ds.parentId === s.id);
    if (children.length > 0) {
      html += renderSectionTree(children, depth + 1);
    }
  });

  // Render dynamic sections with no valid parent
  const rootDynamic = CONFIG.dynamicSections.filter(ds => {
    if (!ds.parentId || ds.parentId === 'none' || ds.parentId === 'cover') return true;
    return !allSectionIds.has(ds.parentId);
  });

  if (rootDynamic.length > 0) {
    html += `<div class="text-[10px] font-bold text-gray-400 px-2 mt-4 mb-2 tracking-wider">MENU TAMBAHAN</div>`;
    rootDynamic.forEach(sm => {
      html += renderNavItem(sm, 0);
      const children = CONFIG.dynamicSections.filter(ds => ds.parentId === sm.id);
      if (children.length > 0) {
        html += renderSectionTree(children, 1);
      }
    });
  }

  // Show hidden sections with restore option
  if (CONFIG.hiddenSections && CONFIG.hiddenSections.length > 0) {
    html += `<div class="text-[10px] font-bold text-gray-400 px-2 mt-4 mb-2 tracking-wider">MENU DISEMBUNYIKAN</div>`;
    CONFIG.hiddenSections.forEach(hid => {
      const s = SECTIONS.find(sec => sec.id === hid);
      if (s) {
        html += `<div class="nav-item !text-gray-400" style="opacity:0.6;font-size:12px">
          <span style="width:18px;text-align:center">${s.icon}</span>
          <span style="flex:1;text-decoration:line-through">${escAttr(getSectionTitle(s.id))}</span>
          <button onclick="event.stopPropagation();restoreSection('${s.id}')" class="text-green-600 hover:text-green-800 font-bold" title="Pulihkan">↩</button>
        </div>`;
      }
    });
  }

  nav.innerHTML = html;
}

function setSection(id) {
  activeSection = id;
  renderNav();
  renderSection();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function hideSection(id) {
  const s = SECTIONS.find(sec => sec.id === id);
  if (!s) return;
  let idsToHide = [id];
  if (s.isHeader) {
    SECTIONS.filter(sec => sec.parent === id).forEach(c => idsToHide.push(c.id));
  }
  const label = getSectionTitle(id);
  const cascadeMsg = idsToHide.length > 1 ? '\nSub-menu di bawahnya juga akan disembunyikan.' : '';
  if (!confirm('Sembunyikan menu "' + label + '"?' + cascadeMsg + '\n\nMenu dapat dipulihkan kembali.')) return;
  if (!CONFIG.hiddenSections) CONFIG.hiddenSections = [];
  idsToHide.forEach(function(hid) {
    if (!CONFIG.hiddenSections.includes(hid)) CONFIG.hiddenSections.push(hid);
  });
  activeSection = 'cover';
  refresh();
}

function restoreSection(id) {
  CONFIG.hiddenSections = (CONFIG.hiddenSections || []).filter(function(hid) { return hid !== id; });
  const s = SECTIONS.find(sec => sec.id === id);
  if (s && s.isHeader) {
    SECTIONS.filter(sec => sec.parent === id).forEach(function(c) {
      CONFIG.hiddenSections = CONFIG.hiddenSections.filter(function(hid) { return hid !== c.id; });
    });
  }
  refresh();
}

// =================== TABLE EDITOR ===================
function tableEditor(rows, cols, onChange, opts = {}) {
  const tableId = 'tbl_' + Math.random().toString(36).slice(2, 8);
  window['_t_' + tableId] = { rows, cols, onChange };
  const headerCells = cols.map((c) => `<th>${c.label}</th>`).join('') + '<th style="width:36px"></th>';
  const rowsHtml = rows.map((row, idx) => {
    const cells = cols.map((c) => {
      const val = row[c.key] ?? '';
      if (c.type === 'select') {
        const optHtml = (c.options || []).map(opt => {
          const optVal = typeof opt === 'object' ? opt.value : opt;
          const optLbl = typeof opt === 'object' ? opt.label : opt;
          const selected = String(optVal) === String(val) ? 'selected' : '';
          return `<option value="${escAttr(optVal)}" ${selected}>${escAttr(optLbl)}</option>`;
        }).join('');
        return `<td><select class="field-input !py-1 !px-2 text-xs" onchange="updCell('${tableId}', ${idx}, '${c.key}', this.value, 'text')"><option value="">-- Pilih --</option>${optHtml}</select></td>`;
      }
      const inputType = (c.type === 'number' || c.type === 'date') ? c.type : 'text';
      const readonlyAttr = c.readonly || c.key === 'jml' ? 'readonly style="background:#f3f4f6;cursor:not-allowed;"' : '';
      return `<td><input type="${inputType}" ${readonlyAttr} value="${escAttr(val)}" onchange="updCell('${tableId}', ${idx}, '${c.key}', this.value, '${c.type || 'text'}')" /></td>`;
    }).join('');
    return `<tr>${cells}<td class="text-center"><button onclick="rmRow('${tableId}', ${idx})" class="text-red-500 hover:text-red-700 text-base">✕</button></td></tr>`;
  }).join('');
  return `
    <div class="overflow-x-auto rounded-lg border border-gray-200">
      <table class="editor-table">
        <thead><tr>${headerCells}</tr></thead>
        <tbody id="tbody_${tableId}">${rowsHtml}</tbody>
      </table>
    </div>
    <button onclick="addRow('${tableId}')" class="btn btn-secondary mt-3 text-xs">+ ${opts.addLabel || 'Tambah Baris'}</button>
  `;
}

function updCell(tableId, idx, key, val, type) {
  const ctx = window['_t_' + tableId];
  ctx.rows[idx][key] = type === 'number' ? Number(val) : val;

  if (key === 'l' || key === 'p') {
    const lVal = Number(ctx.rows[idx].l) || 0;
    const pVal = Number(ctx.rows[idx].p) || 0;
    ctx.rows[idx].jml = lVal + pVal;

    const tbody = document.getElementById(`tbody_${tableId}`);
    if (tbody) {
      const rowEl = tbody.children[idx];
      if (rowEl) {
        const jmlColIndex = ctx.cols.findIndex(c => c.key === 'jml');
        if (jmlColIndex !== -1) {
          const inputEl = rowEl.children[jmlColIndex].querySelector('input');
          if (inputEl) {
            inputEl.value = ctx.rows[idx].jml;
          }
        }
      }
    }
  }

  ctx.onChange(ctx.rows);
}

function rmRow(tableId, idx) {
  const ctx = window['_t_' + tableId];
  ctx.rows.splice(idx, 1);
  ctx.onChange(ctx.rows);
  renderSection();
}

function addRow(tableId) {
  const ctx = window['_t_' + tableId];
  const blank = Object.fromEntries(ctx.cols.map((c) => [c.key, c.type === 'number' ? 0 : '']));
  ctx.rows.push(blank);
  ctx.onChange(ctx.rows);
  renderSection();
}

function updStrukturSubject(idx, val) {
  CONFIG.strukturKurikulum[idx].mapel = val;
}

function updStrukturCheckbox(idx, classId, checked) {
  if (!CONFIG.strukturKurikulum[idx].classes) {
    CONFIG.strukturKurikulum[idx].classes = [];
  }
  if (checked) {
    if (!CONFIG.strukturKurikulum[idx].classes.includes(classId)) {
      CONFIG.strukturKurikulum[idx].classes.push(classId);
    }
  } else {
    CONFIG.strukturKurikulum[idx].classes = CONFIG.strukturKurikulum[idx].classes.filter(id => id !== classId);
  }
}

function rmStrukturRow(idx) {
  CONFIG.strukturKurikulum.splice(idx, 1);
  renderSection();
}

function addStrukturRow() {
  if (!CONFIG.strukturKurikulum) {
    CONFIG.strukturKurikulum = [];
  }
  CONFIG.strukturKurikulum.push({
    mapel: '',
    classes: []
  });
  renderSection();
}

function updJamBelajarCell(idx, key, val) {
  CONFIG.jamBelajar.rows[idx][key] = val;
}

function rmJamBelajarRow(idx) {
  CONFIG.jamBelajar.rows.splice(idx, 1);
  renderSection();
}

function addJamBelajarRow() {
  if (!CONFIG.jamBelajar) {
    CONFIG.jamBelajar = { rows: [], catatan: '' };
  }
  if (!CONFIG.jamBelajar.rows) {
    CONFIG.jamBelajar.rows = [];
  }
  CONFIG.jamBelajar.rows.push({
    hari: 'Senin',
    kelas: currentUnit + ' kelas X',
    masuk: '07:00',
    pulang: '15:00',
    efektif_mulai: '07:10',
    efektif_selesai: '14:45',
    istirahat: '08:40 - 09:05'
  });
  renderSection();
}

// =================== SECTIONS ===================
const sectionRenderers = {
  cover: () => {
    const c = CONFIG.schoolInfo;
    const upd = (k) => `oninput="CONFIG.schoolInfo.${k} = this.value; document.getElementById('header-ay').textContent = CONFIG.schoolInfo.academic_year"`;
    return `
      <div class="card">
        <div class="card-title">📕 Halaman Cover Dokumen</div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="field-label">Nama Sekolah</label>
            <input class="field-input" value="${escAttr(c.name)}" ${upd('name')}>
          </div>
          <div>
            <label class="field-label">Yayasan</label>
            <input class="field-input" value="${escAttr(c.yayasan)}" ${upd('yayasan')}>
          </div>
          <div>
            <label class="field-label">Tahun Ajaran</label>
            <input class="field-input" value="${escAttr(c.academic_year)}" ${upd('academic_year')}>
          </div>
          <div>
            <label class="field-label">Brand / Identitas Lulusan</label>
            <input class="field-input" value="${escAttr(c.brand)}" ${upd('brand')}>
          </div>
          <div class="col-span-2">
            <label class="field-label">Motto</label>
            <input class="field-input" value="${escAttr(c.motto)}" ${upd('motto')}>
          </div>
          <div>
            <label class="field-label">Kepala Sekolah</label>
            <input class="field-input" value="${escAttr(c.kepala_sekolah)}" ${upd('kepala_sekolah')}>
          </div>
          <div>
            <label class="field-label">Tampilkan Daftar Isi</label>
            <select class="field-input" onchange="CONFIG.showToc = this.value === 'true'; renderSection();">
              <option value="true" ${CONFIG.showToc !== false ? 'selected' : ''}>Tampilkan</option>
              <option value="false" ${CONFIG.showToc === false ? 'selected' : ''}>Sembunyikan</option>
            </select>
          </div>
          <div class="col-span-2">
            <label class="field-label">Posisi Nomor Halaman</label>
            <select class="field-input" onchange="CONFIG.pageNumberPosition = this.value; renderSection();">
              <option value="bottom-right" ${CONFIG.pageNumberPosition === 'bottom-right' || !CONFIG.pageNumberPosition ? 'selected' : ''}>Kanan Bawah (Default)</option>
              <option value="bottom-center" ${CONFIG.pageNumberPosition === 'bottom-center' ? 'selected' : ''}>Tengah Bawah</option>
              <option value="bottom-left" ${CONFIG.pageNumberPosition === 'bottom-left' ? 'selected' : ''}>Kiri Bawah</option>
              <option value="top-right" ${CONFIG.pageNumberPosition === 'top-right' ? 'selected' : ''}>Kanan Atas</option>
              <option value="top-center" ${CONFIG.pageNumberPosition === 'top-center' ? 'selected' : ''}>Tengah Atas</option>
              <option value="top-left" ${CONFIG.pageNumberPosition === 'top-left' ? 'selected' : ''}>Kiri Atas</option>
              <option value="none" ${CONFIG.pageNumberPosition === 'none' ? 'selected' : ''}>Sembunyikan Nomor Halaman</option>
            </select>
          </div>
        </div>

        <div class="grid grid-cols-4 gap-3 mb-4">
          <div>
            <label class="field-label">Margin Atas (mm)</label>
            <input type="number" class="field-input" value="${CONFIG.pageMargins?.top ?? 20}" min="0" max="60" step="1" oninput="CONFIG.pageMargins = CONFIG.pageMargins || {}; CONFIG.pageMargins.top = parseInt(this.value) || 20; renderSection();">
          </div>
          <div>
            <label class="field-label">Margin Bawah (mm)</label>
            <input type="number" class="field-input" value="${CONFIG.pageMargins?.bottom ?? 20}" min="0" max="60" step="1" oninput="CONFIG.pageMargins = CONFIG.pageMargins || {}; CONFIG.pageMargins.bottom = parseInt(this.value) || 20; renderSection();">
          </div>
          <div>
            <label class="field-label">Margin Kiri (mm)</label>
            <input type="number" class="field-input" value="${CONFIG.pageMargins?.left ?? 20}" min="0" max="60" step="1" oninput="CONFIG.pageMargins = CONFIG.pageMargins || {}; CONFIG.pageMargins.left = parseInt(this.value) || 20; renderSection();">
          </div>
          <div>
            <label class="field-label">Margin Kanan (mm)</label>
            <input type="number" class="field-input" value="${CONFIG.pageMargins?.right ?? 20}" min="0" max="60" step="1" oninput="CONFIG.pageMargins = CONFIG.pageMargins || {}; CONFIG.pageMargins.right = parseInt(this.value) || 20; renderSection();">
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-title">🖼️ Gambar Cover Kustom</div>
        <p class="text-xs text-gray-500 mb-3">Upload gambar sendiri untuk mengganti tampilan cover default. Kosongkan untuk menggunakan cover bawaan.</p>
        <div class="flex items-center gap-3 mb-3">
          <input type="file" id="cover-image-input" accept="image/*" class="field-input" style="flex:1;" onchange="uploadCoverImage()">
          ${c.coverImage ? `<button type="button" class="btn btn-danger" onclick="removeCoverImage()">🗑 Hapus Gambar Cover</button>` : ''}
        </div>
        <div id="cover-image-preview" class="mt-3">
          ${c.coverImage ? `<img src="${escAttr(c.coverImage)}" alt="Cover Image" style="max-width: 300px; border-radius: 6px; border: 1px solid #e5e7eb; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">` : '<div class="text-xs text-gray-400 italic">Belum ada gambar cover kustom</div>'}
        </div>
      </div>

      <div class="card bg-gray-50 border-gray-200">
        <div class="text-sm font-semibold text-gray-900 mb-2">📋 Preview Cover</div>
        <div class="rounded-lg p-8 text-white text-center" style="background: linear-gradient(135deg, #050F54, #C10800); border-top: 6px solid #FFD100;">
          <div class="inline-block px-4 py-1 border-2 border-white/40 rounded-full text-xs font-bold tracking-widest mb-4" id="prev-brand">${escAttr(c.brand)}</div>
          <div class="text-3xl font-extrabold tracking-widest mb-1 text-white">PANDUAN ORANG TUA</div>
          <div class="text-lg font-semibold mb-1 text-white" id="prev-name">${escAttr(c.name)}</div>
          <div class="text-sm opacity-90">TAHUN AJARAN <span id="prev-ay">${escAttr(c.academic_year)}</span></div>
        </div>
      </div>
    `;
  },

  pengantar: () => `
    <div class="card">
      <div class="card-title">✍️ A. Pengantar Kepala Sekolah</div>
      <label class="field-label">Isi Pengantar</label>
      <div class="rich-text-editor" data-field="pengantar" style="height: 350px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  visi_misi: () => `
    <div class="card">
      <div class="card-title">🎯 BAB I: Visi Misi dan Spiritualitas Sekolah</div>

      <label class="field-label">I.A. Visi Sekolah</label>
      <div class="rich-text-editor" data-field="visiMisi.visi" style="height: 120px; background: white; margin-top: 8px; margin-bottom: 16px;"></div>

      <label class="field-label mt-4">I.B. Misi Sekolah</label>
      <div class="rich-text-editor" data-field="visiMisi.misi" style="height: 200px; background: white; margin-top: 8px; margin-bottom: 16px;"></div>

      <label class="field-label mt-4">I.C. Spiritualitas Sekolah</label>
      <div class="rich-text-editor" data-field="spiritualitas" style="height: 200px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  kaldik: () => {
    const cats = KATEGORI_MASTER || [];
    const enabledCount = cats.filter((c) => CONFIG.kategoriEnabled?.[c.id] !== false).length;
    const totalEvents = (CONFIG.events || []).filter(e => CONFIG.kategoriEnabled?.[e.kategori] !== false).length;

    const rows = cats.map((c) => {
      const isEnabled = CONFIG.kategoriEnabled?.[c.id] !== false;
      const count = (CONFIG.events || []).filter(e => e.kategori === c.id).length;
      return `
      <label class="flex items-center gap-3 py-2.5 px-3 rounded-lg hover:bg-blue-50/50 cursor-pointer border-b border-gray-100 last:border-0 transition">
        <input type="checkbox" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
          ${isEnabled ? 'checked' : ''}
          onchange="CONFIG.kategoriEnabled['${c.id}'] = this.checked; rebuildEvents(); computeConflicts(); renderSection();">
        <span class="text-xl w-7 text-center">${c.icon || '📌'}</span>
        <div class="flex-1 min-w-0">
          <div class="font-medium text-sm text-gray-900 truncate">${escAttr(c.label)}</div>
        </div>
        <span class="text-xs font-mono text-gray-500 bg-gray-100 px-2 py-0.5 rounded shrink-0">${count} event</span>
      </label>
    `;
    }).join('');

    const conflicts = (CONFIG.conflicts || []).map((cf) => `
      <div class="bg-red-50 border-l-4 border-red-400 px-3 py-2 rounded-r mb-2 text-sm">
        <div class="font-bold text-red-900 text-xs">${escAttr(cf.periode)}</div>
        <ul class="text-red-800 text-xs mt-1 space-y-0.5 list-disc list-inside">
          ${cf.events.map((e) => `<li>${escAttr(e)}</li>`).join('')}
        </ul>
      </div>
    `).join('');

    return `
      <div class="card">
        <div class="card-title">📅 II.A. Kalender Akademik</div>
        
        <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
          <strong>💡 Sumber Data Sistem:</strong> Bagian ini otomatis mengambil data dari yang sudah dipilih/dikonfigurasi di menu <strong>Kalender Akademik</strong>.
        </div>

        <div class="grid grid-cols-2 gap-3 mb-4">
          <div class="bg-blue-50/50 border border-blue-200 rounded-lg px-4 py-3">
            <div class="text-xs text-blue-700 font-semibold uppercase tracking-wider">Total Event</div>
            <div class="text-2xl font-bold text-blue-900 mt-1" id="stat-events">${totalEvents}</div>
          </div>
          <div class="bg-blue-50/50 border border-blue-200 rounded-lg px-4 py-3">
            <div class="text-xs text-blue-700 font-semibold uppercase tracking-wider">Periode</div>
            <div class="text-sm font-bold text-blue-900 mt-2">Juli 2024 — Juni 2025</div>
          </div>
        </div>
      </div>
      
      <div class="card mt-4">
        <div class="card-title">📝 Manajemen Kalender Mandiri</div>
        <p class="text-xs text-gray-500 mb-3">Kelola kegiatan tambahan khusus untuk Panduan Orang Tua. Anda bisa menambahkan kegiatan secara manual, import dari master Program Kerja, atau upload file Excel.</p>
        
        <div class="flex gap-2 mb-4">
          <button class="btn btn-secondary text-xs" onclick="openImportProgramKerjaModal()">+ Import dari Program Kerja</button>
          <button class="btn btn-secondary text-xs" onclick="document.getElementById('excel-calendar-input').click()">📄 Import dari Excel (.xlsx)</button>
          <input type="file" id="excel-calendar-input" accept=".xlsx, .xls" style="display:none" onchange="importExcelCalendar(this)">
        </div>

        ${tableEditor(CONFIG.customCalendarEvents || [], [
          { key: 'nama_kegiatan', label: 'Nama Kegiatan' },
          { key: 'tanggal_mulai', label: 'Tanggal Mulai', type: 'date' },
          { key: 'tanggal_selesai', label: 'Tanggal Selesai', type: 'date' }
        ], (rows) => { CONFIG.customCalendarEvents = rows; rebuildEvents(); computeConflicts(); renderSection(); }, { addLabel: 'Tambah Manual' })}
      </div>
    `;
  },

  tim_pengajar: () => {
    return `
      <div class="card">
        <div class="flex items-center justify-between card-title" style="padding-bottom:12px;border-bottom:1px solid #f3f4f6;margin-bottom:16px;">
          <span style="font-weight:700;">📚 II.B. Formasi Tim Pengajar & Tugas Tambahan</span>
          <button onclick="exportSectionAsImage('tim_pengajar')" class="btn btn-secondary !py-1 !px-3 text-xs">📷 Export Gambar</button>
        </div>
        
        <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
          <strong>💡 Sumber Data Sistem:</strong> Daftar guru otomatis diambil dari data <strong>MPP Teacher Assignment</strong> berdasarkan unit sekolah yang dipilih. Anda tinggal menyesuaikan atau menambah data guru jika diperlukan.
        </div>
        ${tableEditor(CONFIG.employeeList || [], [
      { key: 'nama', label: 'Employee Name' },
      { key: 'job_position', label: 'Job Position' },
      { key: 'job_level', label: 'Structural Jobs' },
    ], (rows) => CONFIG.employeeList = rows, { addLabel: 'Tambah Guru' })}
        
        <label class="field-label mt-6">Keterangan / Narasi Tambahan (Opsional)</label>
        <div class="rich-text-editor" data-field="timPengajarExtra" style="height: 150px; background: white; margin-top: 8px;"></div>
      </div>
    `;
  },

  wali_kelas: () => `
    <div class="card">
      <div class="flex items-center justify-between card-title" style="padding-bottom:12px;border-bottom:1px solid #f3f4f6;margin-bottom:16px;">
        <span style="font-weight:700;">👥 II.C. Formasi Wali Kelas</span>
        <button onclick="exportSectionAsImage('wali_kelas')" class="btn btn-secondary !py-1 !px-3 text-xs">📷 Export Gambar</button>
      </div>
      
      <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
        <strong>💡 Sumber Data Sistem:</strong> Data wali kelas, kapasitas siswa L/P, dan nama kelas otomatis diambil dari data <strong>Pembagian Kelas (Branch Kelas)</strong>. Anda tinggal menyesuaikan data di bawah ini jika diperlukan.
      </div>
      ${tableEditor(CONFIG.waliKelas || [], [
    { key: 'kelas', label: 'Kelas' },
    { key: 'l', label: 'L', type: 'number' },
    { key: 'p', label: 'P', type: 'number' },
    { key: 'jml', label: 'Jumlah', type: 'number', readonly: true },
    {
      key: 'wali',
      label: 'Wali Kelas',
      type: 'select',
      options: DB_CALENDAR ? DB_CALENDAR.employeeNames : []
    },
  ], (rows) => CONFIG.waliKelas = rows, { addLabel: 'Tambah Wali Kelas' })}
      
      <label class="field-label mt-6">Keterangan / Narasi Tambahan (Opsional)</label>
      <div class="rich-text-editor" data-field="waliKelasExtra" style="height: 150px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  kurikulum_struktur: () => {
    const classes = DB_CALENDAR?.unitsData?.[currentUnit]?.classes || [];

    if (!Array.isArray(CONFIG.strukturKurikulum)) {
      const defaultSubjects = [];
      const oldFaseE = CONFIG.strukturKurikulum?.fase_e || [];
      const oldFaseF = CONFIG.strukturKurikulum?.fase_f || [];

      const allOldMapels = new Set();
      oldFaseE.forEach(m => allOldMapels.add(m.mapel));
      oldFaseF.forEach(m => allOldMapels.add(m.mapel));

      allOldMapels.forEach(mapel => {
        defaultSubjects.push({
          mapel: mapel,
          classes: classes.map(c => c.id)
        });
      });

      if (defaultSubjects.length === 0) {
        const subjects = [
          'Pendidikan Agama dan Budi Pekerti',
          'Pendidikan Pancasila',
          'Bahasa Indonesia',
          'Matematika',
          'Sejarah',
          'Bahasa Inggris',
          'PJOK',
          'Seni dan Prakarya',
          'Mulok: Bahasa Mandarin',
          'Bimbingan Konseling'
        ];
        subjects.forEach(s => {
          defaultSubjects.push({
            mapel: s,
            classes: classes.map(c => c.id)
          });
        });
      }

      CONFIG.strukturKurikulum = defaultSubjects;
    }

    const rows = CONFIG.strukturKurikulum || [];

    const headerCells = `
      <th>Mata Pelajaran</th>
      ${classes.map(c => `<th class="text-center" style="font-size:11px;">${escAttr(c.nama_kelas)}</th>`).join('')}
      <th style="width:36px"></th>
    `;

    const rowsHtml = rows.map((row, idx) => {
      const subjectInput = `<td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.mapel)}" onchange="updStrukturSubject(${idx}, this.value)" /></td>`;
      const checkboxCells = classes.map(c => {
        const checked = (row.classes || []).includes(c.id) ? 'checked' : '';
        return `
          <td style="text-align: center !important; vertical-align: middle !important;">
            <div style="display: flex !important; justify-content: center !important; align-items: center !important; width: 100% !important; height: 100% !important;">
              <input type="checkbox" style="width: 16px !important; height: 16px !important; padding: 0 !important; cursor: pointer; margin: 0 !important;" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500" 
                ${checked} 
                onchange="updStrukturCheckbox(${idx}, ${c.id}, this.checked)" />
            </div>
          </td>
        `;
      }).join('');

      return `
        <tr>
          ${subjectInput}
          ${checkboxCells}
          <td class="text-center">
            <button onclick="rmStrukturRow(${idx})" class="text-red-500 hover:text-red-700 text-base">✕</button>
          </td>
        </tr>
      `;
    }).join('');

    return `
      <div class="card">
        <div class="card-title">📖 III. Struktur Kurikulum Pembelajaran</div>
        
        <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
          <strong>💡 Sumber Data Sistem:</strong> Kolom kelas pada tabel Struktur Kurikulum otomatis diambil dari master data <strong>Kelas</strong> berdasarkan unit sekolah yang dipilih. Anda tinggal memetakan mata pelajaran untuk masing-masing kelas.
        </div>
        
        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-2 mb-2">Alokasi Waktu — Semester Gasal</div>
        ${tableEditor(CONFIG.alokasiWaktu.gasal, [
      { key: 'bulan', label: 'Bulan' },
      { key: 'minggu', label: 'Minggu', type: 'number' },
      { key: 'te', label: 'TE', type: 'number' },
      { key: 'efektif', label: 'Efektif', type: 'number' },
      { key: 'kegiatan', label: 'Kegiatan Utama' },
      { key: 'waktu', label: 'Keterangan Waktu' },
    ], (rows) => CONFIG.alokasiWaktu.gasal = rows)}

        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">Alokasi Waktu — Semester Genap</div>
        ${tableEditor(CONFIG.alokasiWaktu.genap, [
      { key: 'bulan', label: 'Bulan' },
      { key: 'minggu', label: 'Minggu', type: 'number' },
      { key: 'te', label: 'TE', type: 'number' },
      { key: 'efektif', label: 'Efektif', type: 'number' },
      { key: 'kegiatan', label: 'Kegiatan Utama' },
      { key: 'waktu', label: 'Keterangan Waktu' },
    ], (rows) => CONFIG.alokasiWaktu.genap = rows)}

        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">Struktur Kurikulum</div>
        <p class="text-xs text-gray-500 -mt-1 mb-3">Centang mata pelajaran yang diajarkan pada masing-masing kelas (dinamis dari database).</p>
        
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
          <table class="editor-table w-full text-left">
            <thead>
              <tr class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                ${headerCells}
              </tr>
            </thead>
            <tbody>
              ${rowsHtml || `<tr><td colspan="${classes.length + 2}" class="text-center text-gray-500 py-4">Belum ada mata pelajaran.</td></tr>`}
            </tbody>
          </table>
        </div>
        
        <button onclick="addStrukturRow()" class="btn btn-secondary mt-3 text-xs">+ Tambah Mata Pelajaran</button>
        
        <label class="field-label mt-6">Keterangan / Narasi Tambahan (Opsional)</label>
        <div class="rich-text-editor" data-field="kurikulumStrukturExtra" style="height: 150px; background: white; margin-top: 8px;"></div>
      </div>
    `;
  },

  jam_belajar: () => {
    const rows = CONFIG.jamBelajar.rows || [];

    const grouped = {};
    rows.forEach((row, idx) => {
      const cls = row.kelas || 'Umum';
      if (!grouped[cls]) grouped[cls] = [];
      grouped[cls].push({ row, idx });
    });

    let html = `
      <div class="card">
        <div class="flex items-center justify-between card-title" style="padding-bottom:12px;border-bottom:1px solid #f3f4f6;margin-bottom:16px;">
          <span style="font-weight:700;">⏰ III. Jam Pembelajaran Sekolah</span>
          <button onclick="exportSectionAsImage('jam_belajar')" class="btn btn-secondary !py-1 !px-3 text-xs">📷 Export Gambar</button>
        </div>
        
        <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
          <strong>💡 Sumber Data Sistem:</strong> Jam sekolah, jam efektif, dan jam istirahat otomatis diambil dari menu <strong>Penjadwalan Kelas</strong> berdasarkan unit sekolah yang dipilih. Anda tinggal menyesuaikan jika diperlukan.
        </div>
    `;

    for (const cls in grouped) {
      const groupRows = grouped[cls];

      const rowsHtml = groupRows.map(({ row, idx }) => `
        <tr>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.hari)}" onchange="updJamBelajarCell(${idx}, 'hari', this.value)" /></td>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.kelas)}" onchange="updJamBelajarCell(${idx}, 'kelas', this.value)" /></td>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.masuk)}" onchange="updJamBelajarCell(${idx}, 'masuk', this.value)" /></td>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.pulang)}" onchange="updJamBelajarCell(${idx}, 'pulang', this.value)" /></td>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.efektif_mulai)}" onchange="updJamBelajarCell(${idx}, 'efektif_mulai', this.value)" /></td>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.efektif_selesai)}" onchange="updJamBelajarCell(${idx}, 'efektif_selesai', this.value)" /></td>
          <td><input type="text" class="field-input !py-1 !px-2 text-xs" value="${escAttr(row.istirahat)}" onchange="updJamBelajarCell(${idx}, 'istirahat', this.value)" /></td>
          <td class="text-center">
            <button onclick="rmJamBelajarRow(${idx})" class="text-red-500 hover:text-red-700 text-base">✕</button>
          </td>
        </tr>
      `).join('');

      html += `
        <div class="mb-6">
          <div class="text-xs font-bold text-blue-900 bg-blue-50 px-3 py-1.5 rounded-t-lg border border-blue-200 border-b-0 w-fit">${escAttr(cls)}</div>
          <div class="overflow-x-auto rounded-b-lg rounded-r-lg border border-gray-200 bg-white">
            <table class="editor-table w-full text-left">
              <thead>
                <tr class="bg-gray-50 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                  <th>Hari</th>
                  <th>Kelas</th>
                  <th>Jam Masuk</th>
                  <th>Jam Pulang</th>
                  <th>Mulai Pembelajaran</th>
                  <th>Selesai Pembelajaran</th>
                  <th>Jam Istirahat</th>
                  <th style="width:36px"></th>
                </tr>
              </thead>
              <tbody>
                ${rowsHtml}
              </tbody>
            </table>
          </div>
        </div>
      `;
    }

    html += `
        <button onclick="addJamBelajarRow()" class="btn btn-secondary mt-1 text-xs">+ Tambah Jadwal Baru</button>
        
        <label class="field-label mt-6">Catatan Tambahan Jam Belajar</label>
        <div class="rich-text-editor" data-field="jamBelajar.catatan" style="height: 120px; background: white; margin-top: 8px;"></div>
      </div>
    `;

    return html;
  },

  kurikulum_fase: () => `
    <div class="card">
      <div class="card-title">📈 III. Fase pembelajaran dan Syarat Kelanjutan Fase</div>
      <label class="field-label">Deskripsi Syarat & Kriteria Kenaikan</label>
      <div class="rich-text-editor" data-field="kurikulumFase" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  sistem_penilaian: () => `
    <div class="card">
      <div class="card-title">📝 III. Sistem Penilaian</div>
      <label class="field-label">Deskripsi Mekanisme & Kriteria Penilaian</label>
      <div class="rich-text-editor" data-field="sistemPenilaian" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  kurikulum_lain: () => `
    <div class="card">
      <div class="card-title">📎 III. Lain-lain (Kurikulum)</div>
      <label class="field-label">Keterangan Tambahan Bidang Kurikulum</label>
      <div class="rich-text-editor" data-field="kurikulumLain" style="height: 200px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  kesiswaan_sipp: () => {
    const prokerList = DB_CALENDAR?.unitsData?.[currentUnit]?.programKerjaOptions || [];
    const prokerOptions = [];
    prokerList.forEach(pk => {
      const dates = pk.tanggal_pelaksanaan_kegiatan || [];
      dates.forEach(tgl => {
        const tglName = tgl.nama_kegiatan || 'Kegiatan Utama';
        prokerOptions.push({
          value: tgl.id,
          label: `${pk.nama_program_kerja} - ${tglName}`
        });
      });
      if (dates.length === 0) {
        prokerOptions.push({
          value: pk.id,
          label: pk.nama_program_kerja
        });
      }
    });

    if (!Array.isArray(CONFIG.kesiswaanSippTable)) {
      CONFIG.kesiswaanSippTable = [];
    }

    return `
      <div class="card">
        <div class="flex items-center justify-between card-title" style="padding-bottom:12px;border-bottom:1px solid #f3f4f6;margin-bottom:16px;">
          <span style="font-weight:700;">🌱 IV.A. Program Pengembangan Karakter</span>
          <button onclick="exportSectionAsImage('kesiswaan_sipp')" class="btn btn-secondary !py-1 !px-3 text-xs">📷 Export Gambar</button>
        </div>

        <label class="field-label">Deskripsi Program Pengembangan Karakter</label>
        <div class="rich-text-editor" data-field="kesiswaanSipp" style="height: 150px; background: white; margin-top: 8px; margin-bottom: 16px;"></div>

        <label class="field-label mt-4">Tabel Program Pengembangan Karakter</label>
        <p class="text-xs text-gray-500 mb-3">Pilih Program Kerja unit ${currentUnit} dan tambahkan catatan pendukung.</p>
        ${tableEditor(CONFIG.kesiswaanSippTable, [
      {
        key: 'id_program_kerja',
        label: 'Program Kerja',
        type: 'select',
        options: prokerOptions
      },
      {
        key: 'catatan',
        label: 'Catatan'
      }
    ], (rows) => CONFIG.kesiswaanSippTable = rows, { addLabel: 'Tambah Program Karakter' })}
      </div>
    `;
  },

  ekstrakurikuler: () => `
    <div class="card">
      <div class="flex items-center justify-between card-title" style="padding-bottom:12px;border-bottom:1px solid #f3f4f6;margin-bottom:16px;">
        <span style="font-weight:700;">⚽ IV.B. Program Ekstrakurikuler</span>
        <button onclick="exportSectionAsImage('ekstrakurikuler')" class="btn btn-secondary !py-1 !px-3 text-xs">📷 Export Gambar</button>
      </div>
      
      <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
        <strong>💡 Sumber Data Sistem:</strong> Daftar ekstrakurikuler otomatis ditarik dari data <strong>Ekstrakurikuler WS4</strong> dan difilter berdasarkan unit sekolah yang dipilih. Anda tinggal menyesuaikan data di bawah ini jika diperlukan.
      </div>
      ${tableEditor(CONFIG.ekstrakurikuler || [], [
    { key: 'extracurricular_name', label: 'Nama Ekstrakurikuler' },
    { key: 'employee_name', label: 'Pembina / Pelatih' },
    { key: 'position', label: 'Jabatan / Peran' }
  ], (rows) => CONFIG.ekstrakurikuler = rows, { addLabel: 'Tambah Ekstrakurikuler' })}
      
      <label class="field-label mt-6">Keterangan / Narasi Tambahan (Opsional)</label>
      <div class="rich-text-editor" data-field="ekstrakurikulerExtra" style="height: 150px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  kokurikuler: () => {
    const prokerList = DB_CALENDAR?.unitsData?.[currentUnit]?.programKerjaOptions || [];
    const prokerOptions = [];
    prokerList.forEach(pk => {
      const dates = pk.tanggal_pelaksanaan_kegiatan || [];
      dates.forEach(tgl => {
        const tglName = tgl.nama_kegiatan || 'Kegiatan Utama';
        prokerOptions.push({
          value: tgl.id,
          label: `${pk.nama_program_kerja} - ${tglName}`
        });
      });
      if (dates.length === 0) {
        prokerOptions.push({
          value: pk.id,
          label: pk.nama_program_kerja
        });
      }
    });

    if (!Array.isArray(CONFIG.kokurikulerTable)) {
      CONFIG.kokurikulerTable = [];
    }

    return `
      <div class="card">
        <div class="flex items-center justify-between card-title" style="padding-bottom:12px;border-bottom:1px solid #f3f4f6;margin-bottom:16px;">
          <span style="font-weight:700;">🎒 IV.C. Program Kokurikuler</span>
          <button onclick="exportSectionAsImage('kokurikuler')" class="btn btn-secondary !py-1 !px-3 text-xs">📷 Export Gambar</button>
        </div>
        
        <div class="bg-blue-50/80 border-l-4 border-blue-500 p-3 mb-4 rounded-r-lg text-xs text-blue-800">
          <strong>💡 Sumber Data Sistem:</strong> Pilihan Program Kerja di bawah ini ditarik otomatis dari data <strong>Program Kerja</strong> berdasarkan unit sekolah yang dipilih.
        </div>
        ${tableEditor(CONFIG.kokurikulerTable, [
      {
        key: 'id_program_kerja',
        label: 'Program Kerja',
        type: 'select',
        options: prokerOptions
      },
      {
        key: 'catatan',
        label: 'Catatan'
      }
    ], (rows) => CONFIG.kokurikulerTable = rows, { addLabel: 'Tambah Program Kokurikuler' })}
        
        <label class="field-label mt-6">Keterangan / Narasi Tambahan (Opsional)</label>
        <div class="rich-text-editor" data-field="kokurikulerExtra" style="height: 150px; background: white; margin-top: 8px;"></div>
      </div>
    `;
  },

  budaya_sekolah: () => `
    <div class="card">
      <div class="card-title">🏆 BAB V. Budaya Sekolah: GREAT YAKOBIAN</div>
      <p class="text-xs text-gray-500 mb-4">Internalisasi budaya sekolah GREAT Yakobian beserta kebiasaan operasionalnya.</p>
      
      <div class="text-sm font-bold text-gray-800 mb-2">Budaya Kebiasaan Sekolah</div>
      ${tableEditor(CONFIG.budayaSekolah, [
    { key: 'nama', label: 'Nama Budaya' },
    { key: 'full', label: 'Kepanjangan' },
    { key: 'desc', label: 'Deskripsi Singkat' },
  ], (rows) => CONFIG.budayaSekolah = rows, { addLabel: 'Tambah Budaya Sekolah' })}
    </div>
  `,

  peraturan_umum: () => {
    return `
      <div class="card">
        <div class="card-title">📋 VI. Peraturan dan Tata Tertib Sekolah</div>
        <label class="field-label">Kewajiban Orang Tua & Siswa</label>
        <div class="rich-text-editor" data-field="tataTertib.kewajiban" style="height: 150px; background: white; margin-top: 8px; margin-bottom: 16px;"></div>
        
        <label class="field-label mt-4">Hak Orang Tua & Siswa</label>
        <div class="rich-text-editor" data-field="tataTertib.hak" style="height: 150px; background: white; margin-top: 8px; margin-bottom: 16px;"></div>

        <label class="field-label mt-4">Larangan</label>
        <div class="rich-text-editor" data-field="tataTertib.larangan" style="height: 150px; background: white; margin-top: 8px; margin-bottom: 16px;"></div>

        <label class="field-label mt-4">Sanksi Kategori</label>
        <div class="rich-text-editor" data-field="tataTertib.sanksi" style="height: 150px; background: white; margin-top: 8px;"></div>
      </div>
    `;
  },

  pelanggaran_sanksi: () => `
    <div class="card">
      <div class="card-title">⚠️ VI. Pelanggaran dan Sanksi</div>
      <label class="field-label">Ketentuan Pelanggaran, Poin Negatif, & Sanksi</label>
      <div class="rich-text-editor" data-field="pelanggaranSanksi" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  poin_prestasi: () => `
    <div class="card">
      <div class="card-title">⭐ VI. Poin Prestasi</div>
      <label class="field-label">Apresiasi Poin Prestasi Positif Siswa</label>
      <div class="rich-text-editor" data-field="poinPrestasi" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  apresiasi_lomba: () => `
    <div class="card">
      <div class="card-title">🎓 VI. Peraturan Sistem Apresiasi Lomba dan Seminar</div>
      <label class="field-label">Ketentuan Dispensasi, Bimbingan & Reward Lomba</label>
      <div class="rich-text-editor" data-field="apresiasiLomba" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  penghargaan_siswa: () => `
    <div class="card">
      <div class="card-title">🏅 BAB VII. Penetapan Penghargaan Siswa Berprestasi</div>
      <label class="field-label">Kriteria Pemilihan & Penghargaan Siswa Berprestasi</label>
      <div class="rich-text-editor" data-field="penghargaanSiswa" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,

  perpustakaan: () => `
    <div class="card">
      <div class="card-title">📚 BAB VIII. Perpustakaan</div>
      <label class="field-label">Tata Tertib Layanan & Peminjaman Perpustakaan</label>
      <div class="rich-text-editor" data-field="perpustakaan" style="height: 250px; background: white; margin-top: 8px;"></div>
    </div>
  `,
  bab_ii_header: () => `
    <div class="card">
      <div class="card-title">📅 BAB II. Kalender Akademik dan Tim Pengajar</div>
      <p class="text-xs text-gray-500">Bab ini berfungsi sebagai pengelompokan (header) untuk sub-bab di bawahnya.</p>
    </div>
  `,
  bab_iii_header: () => `
    <div class="card">
      <div class="card-title">📖 BAB III. Program Kurikulum</div>
      <p class="text-xs text-gray-500">Bab ini berfungsi sebagai pengelompokan (header) untuk sub-bab di bawahnya.</p>
    </div>
  `,
  bab_iv_header: () => `
    <div class="card">
      <div class="card-title">🌱 BAB IV. Program Kesiswaan</div>
      <p class="text-xs text-gray-500">Bab ini berfungsi sebagai pengelompokan (header) untuk sub-bab di bawahnya.</p>
    </div>
  `,
  bab_vi_header: () => `
    <div class="card">
      <div class="card-title">📋 BAB VI. Peraturan Sekolah</div>
      <p class="text-xs text-gray-500">Bab ini berfungsi sebagai pengelompokan (header) untuk sub-bab di bawahnya.</p>
    </div>
  `,
};

function toggleAllKaldik(enabled) {
  KATEGORI_MASTER.forEach((c) => { CONFIG.kategoriEnabled[c.id] = !!enabled; });
  rebuildEvents();
  computeConflicts();
  renderSection();
}

function updateKaldikSummary() {
  const cats = KATEGORI_MASTER || [];
  const enabledCount = cats.filter((c) => CONFIG.kategoriEnabled?.[c.id] !== false).length;
  const totalEvents = (CONFIG.events || []).filter(e => CONFIG.kategoriEnabled?.[e.kategori] !== false).length;
  const elCats = document.getElementById('stat-cats');
  const elEvents = document.getElementById('stat-events');
  if (elCats) elCats.innerHTML = `${enabledCount} <span class="text-sm text-blue-700 font-normal">/ ${cats.length}</span>`;
  if (elEvents) elEvents.textContent = totalEvents;
}

function getPathValue(obj, path) {
  return path.split('.').reduce((acc, part) => acc && acc[part], obj);
}

function setPathValue(obj, path, val) {
  const parts = path.split('.');
  const last = parts.pop();
  const target = parts.reduce((acc, part) => {
    if (!acc[part]) acc[part] = {};
    return acc[part];
  }, obj);
  target[last] = val;
}

// ================== EXPORT SECTION AS IMAGE ==================
function resolveProkerName(id) {
  if (!id) return '-';
  const prokerList = DB_CALENDAR?.unitsData?.[currentUnit]?.programKerjaOptions || [];
  for (const pk of prokerList) {
    const dates = pk.tanggal_pelaksanaan_kegiatan || [];
    for (const tgl of dates) {
      if (String(tgl.id) === String(id)) {
        return `${pk.nama_program_kerja} - ${tgl.nama_kegiatan || 'Kegiatan Utama'}`;
      }
    }
    if (String(pk.id) === String(id)) {
      return pk.nama_program_kerja || '-';
    }
  }
  return '-';
}

function buildExportTableHtml(title, headers, rows) {
  const tableCellStyle = 'padding:8px 12px;border:1px solid #d1d5db;font-size:13px;';
  const headerCellStyle = tableCellStyle + 'background:#050F54;color:white;font-weight:700;text-align:left;';
  const headerCellsHtml = headers.map(h => `<th style="${headerCellStyle}${h.center ? 'text-align:center;' : ''}">${h.label}</th>`).join('');
  const rowsHtml = rows.map(row =>
    '<tr>' + row.map((cell, ci) =>
      `<td style="${tableCellStyle}${headers[ci]?.center ? 'text-align:center;' : ''}${ci === 0 ? 'font-weight:600;' : ''}">${cell}</td>`
    ).join('') + '</tr>'
  ).join('');

  return `
    <div style="font-family:Inter,Helvetica,Arial,sans-serif;padding:32px;background:#fff;width:900px;">
      <div style="font-size:18px;font-weight:800;color:#050F54;margin-bottom:4px;padding-bottom:8px;border-bottom:3px solid #FFD100;">${title}</div>
      <div style="font-size:11px;color:#6b7280;margin-bottom:16px;">${CONFIG.schoolInfo?.name || 'SMA Santo Yakobus'} — ${CONFIG.schoolInfo?.academic_year || ''}</div>
      <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead><tr>${headerCellsHtml}</tr></thead>
        <tbody>${rowsHtml}</tbody>
      </table>
    </div>`;
}

function exportSectionAsImage(sectionId) {
  let title = '';
  let headers = [];
  let rows = [];

  switch (sectionId) {
    case 'tim_pengajar': {
      const emps = CONFIG.employeeList || [];
      title = 'II.B. Formasi Tim Pengajar';
      headers = [
        { label: 'No', center: true },
        { label: 'Employee Name' },
        { label: 'Job Position' },
        { label: 'Structural Jobs' }
      ];
      rows = emps.map((e, i) => [i + 1, e.nama || '-', e.job_position || '-', e.job_level || '-']);
      break;
    }
    case 'wali_kelas': {
      const wali = CONFIG.waliKelas || [];
      title = 'II.C. Formasi Wali Kelas';
      headers = [
        { label: 'No', center: true },
        { label: 'Kelas', center: true },
        { label: 'L', center: true },
        { label: 'P', center: true },
        { label: 'Jml', center: true },
        { label: 'Wali Kelas' }
      ];
      rows = wali.map((r, i) => [i + 1, r.kelas || '-', r.l || 0, r.p || 0, r.jml || 0, r.wali || '-']);
      break;
    }
    case 'jam_belajar': {
      const jamRows = CONFIG.jamBelajar?.rows || [];
      title = 'III.B. Jam Pembelajaran Sekolah';
      headers = [
        { label: 'Hari' },
        { label: 'Kelas' },
        { label: 'Jam Masuk', center: true },
        { label: 'Jam Pulang', center: true },
        { label: 'Efektif Pembelajaran', center: true },
        { label: 'Jam Istirahat' }
      ];
      rows = jamRows.map(r => [
        r.hari || '-',
        r.kelas || '-',
        r.masuk || '-',
        r.pulang || '-',
        (r.efektif_mulai || '-') + ' — ' + (r.efektif_selesai || '-'),
        r.istirahat || '-'
      ]);
      break;
    }
    case 'ekstrakurikuler': {
      const ekskul = CONFIG.ekstrakurikuler || [];
      title = 'IV.B. Program Ekstrakurikuler';
      headers = [
        { label: 'No', center: true },
        { label: 'Ekstrakurikuler' },
        { label: 'Pembina / Pelatih' },
        { label: 'Jabatan / Peran' }
      ];
      rows = ekskul.map((e, i) => [
        i + 1,
        e.extracurricular_name || e.nama_ekskul || e.nama || '-',
        e.employee_name || '-',
        e.position || '-'
      ]);
      break;
    }
    case 'kesiswaan_sipp': {
      const sippTable = CONFIG.kesiswaanSippTable || [];
      title = 'IV.A. Program Pengembangan Karakter';
      headers = [
        { label: 'No', center: true },
        { label: 'Program Kerja' },
        { label: 'Catatan' }
      ];
      rows = sippTable.map((r, i) => [i + 1, resolveProkerName(r.id_program_kerja), r.catatan || '-']);
      break;
    }
    case 'kokurikuler': {
      const kokTable = CONFIG.kokurikulerTable || [];
      title = 'IV.C. Program Kokurikuler';
      headers = [
        { label: 'No', center: true },
        { label: 'Program Kerja' },
        { label: 'Catatan' }
      ];
      rows = kokTable.map((r, i) => [i + 1, resolveProkerName(r.id_program_kerja), r.catatan || '-']);
      break;
    }
    default:
      showToast('Section tidak mendukung export gambar.', 'error');
      return;
  }

  if (rows.length === 0) {
    showToast('Tidak ada data untuk di-export.', 'error');
    return;
  }

  showToast('⏳ Memproses gambar...', 'info');

  const overlay = document.createElement('div');
  overlay.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,0.4);display:flex;align-items:center;justify-content:center;';
  const inner = document.createElement('div');
  inner.style.cssText = 'background:#fff;border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,0.3);overflow:hidden;';
  inner.innerHTML = buildExportTableHtml(title, headers, rows);
  overlay.appendChild(inner);
  document.body.appendChild(overlay);

  // Wait one frame for DOM to render, then capture
  requestAnimationFrame(() => {
    htmlToImage.toPng(inner, { pixelRatio: 2, backgroundColor: '#ffffff', cacheBust: true }).then(dataUrl => {
      const link = document.createElement('a');
      link.download = `${title.replace(/[^a-zA-Z0-9]/g, '_')}_${currentUnit}.png`;
      link.href = dataUrl;
      link.click();
      document.body.removeChild(overlay);
      showToast('✅ Gambar berhasil di-download!');
    }).catch(err => {
      console.error(err);
      document.body.removeChild(overlay);
      showToast('❌ Gagal membuat gambar.', 'error');
    });
  });
}

function renderSection() {
  if (window.activeEditors) {
    window.activeEditors.forEach(editor => {
      if (editor && typeof editor.remove === 'function') {
        editor.remove();
      }
    });
  }
  window.activeEditors = [];

  const fn = sectionRenderers[activeSection];
  let contentHtml = '';
  let titleCardHtml = '';

  if (activeSection && !activeSection.startsWith('dynamic_')) {
    titleCardHtml = renderTitleEditor(activeSection);
  }

  let deleteHtml = '';
  if (activeSection && !activeSection.startsWith('dynamic_') && !(CONFIG.hiddenSections || []).includes(activeSection)) {
    const sec = SECTIONS.find(function(s) { return s.id === activeSection; });
    if (sec) {
      const cascadeNote = sec.isHeader ? '<br><small>(Semua sub-menu di bawahnya juga akan disembunyikan)</small>' : '';
      deleteHtml = '<div class="card mb-4 !pb-3 !pt-3 bg-red-50/30 border-red-200">' +
        '<div class="flex items-center justify-between">' +
          '<span class="text-xs text-red-700 font-semibold">🗑️ Sembunyikan menu ini dari dokumen' + cascadeNote + '</span>' +
          '<button onclick="hideSection(\'' + activeSection + '\')" class="btn btn-danger !py-1 !px-3 text-xs">Sembunyikan</button>' +
        '</div>' +
      '</div>';
    }
  }

  if (fn) {
    contentHtml = fn();
  } else {
    // Check if it is a dynamic section
    const ds = (CONFIG.dynamicSections || []).find(s => s.id === activeSection);
    if (ds) {
      contentHtml = `
        <div class="card">
          <div class="flex justify-between items-center card-title" style="padding-bottom:12px; border-bottom:1px solid #f3f4f6; margin-bottom:16px;">
            <span class="flex items-center gap-2" style="font-weight:700;">📄 Edit Menu Dinamis: ${escAttr(ds.title)}</span>
            <button type="button" onclick="deleteDynamicSection('${ds.id}')" class="btn btn-danger !py-1 !px-2 text-xs">🗑️ Hapus Menu</button>
          </div>
          
          <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
              <label class="field-label">Judul Menu</label>
              <input class="field-input" value="${escAttr(ds.title)}" oninput="updateDynamicSectionTitle('${ds.id}', this.value)">
            </div>
            <div>
              <label class="field-label">Parent Menu (Sub-Menu Dari)</label>
              <select class="field-input" onchange="updateDynamicSectionParent('${ds.id}', this.value)">
                <option value="none">-- Tanpa Parent (Menu Utama) --</option>
                ${SECTIONS.map(s => `<option value="${s.id}" ${ds.parentId === s.id ? 'selected' : ''}>${escAttr(s.label)}</option>`).join('')}
                ${(CONFIG.dynamicSections || []).filter(other => other.id !== ds.id && !isAncestorOf(other.id, ds.id)).map(other => `<option value="${other.id}" ${ds.parentId === other.id ? 'selected' : ''}>${escAttr(other.title)} (sub menu)</option>`).join('')}
              </select>
            </div>
          </div>
          
          <label class="field-label">Konten Halaman</label>
          <div class="rich-text-editor" data-dynamic-id="${ds.id}" style="min-height: 250px; background: white; margin-top: 8px;"></div>
        </div>
      `;
    } else {
      contentHtml = '<div class="card">Section belum dibuat</div>';
    }
  }

  document.getElementById('section-content').innerHTML = titleCardHtml + deleteHtml + contentHtml;

  const richEditors = document.querySelectorAll('.rich-text-editor');
  richEditors.forEach(el => {
    let initialValue = '';
    const dynamicId = el.dataset.dynamicId;
    const fieldKey = el.dataset.field;
    const isDynamic = !!dynamicId;

    if (isDynamic) {
      const ds = (CONFIG.dynamicSections || []).find(s => s.id === dynamicId);
      initialValue = ds ? (ds.content || '') : '';
    } else {
      initialValue = getPathValue(CONFIG, fieldKey) || '';

      if (Array.isArray(initialValue)) {
        initialValue = '<ul>' + initialValue.map(item => `<li>${item}</li>`).join('') + '</ul>';
      } else if (initialValue && !initialValue.includes('<p>') && !initialValue.includes('<br>') && !initialValue.includes('<li>')) {
        initialValue = initialValue.split('\n').map(p => p.trim() ? `<p>${p}</p>` : '').join('');
      }
    }

    el.innerHTML = initialValue;

    tinymce.init({
      target: el,
      base_url: 'https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2',
      suffix: '.min',
      height: 500,
      min_height: 400,
      max_height: 800,
      menubar: false,
      skin: document.documentElement.classList.contains('dark') ? 'oxide-dark' : 'oxide',
      content_css: document.documentElement.classList.contains('dark') ? 'dark' : 'default',
      plugins: 'table lists advlist image code link autoresize fontsize align fontfamily forecolor backcolor',
      toolbar: 'undo redo | blocks | fontfamily fontsize forecolor backcolor | bold italic underline | alignleft aligncenter alignright alignjustify | numlist bullist | table image | code',
      table_toolbar: 'tableprops tablerowprops tablecellprops | tableinsertrowbefore tableinsertrowafter tabledeleterow | tableinsertcolbefore tableinsertcolafter tabledeletecol | tablecellbackgroundcolor tablecellborderstyle tablecellbordercolor',
      font_family_formats: 'Arial=arial,helvetica,sans-serif;Calibri=calibri,sans-serif;Comic Sans MS=comic sans ms,sans-serif;Courier New=courier new,courier;Georgia=georgia,palatino;Helvetica=helvetica;Impact=impact,chicago;Inter=inter,sans-serif;Lucida Console=lucida console,monospace;Segoe UI=segoe ui,sans-serif;Tahoma=tahoma,arial;Times New Roman=times new roman,times;Trebuchet MS=trebuchet ms,geneva;Verdana=verdana,geneva',
      fontsize_formats: '8px 10px 12px 14px 16px 18px 20px 24px 28px 32px 36px 48px',
      advlist_number_styles: 'lower-alpha lower-roman upper-alpha upper-roman',
      paste_data_images: true,
      toolbar_sticky: true,
      toolbar_sticky_offset: 70,
      images_upload_handler: (blobInfo) => new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('file', blobInfo.blob(), blobInfo.filename());

        const csrfToken = document.querySelector('input[name="_token"]')?.value
          || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
          || (window.Livewire ? window.Livewire.components?.components()?.[0]?.csrfToken : null);

        fetch('/upload-panduan-image', {
          method: 'POST',
          body: formData,
          headers: {
            'X-CSRF-TOKEN': csrfToken || ''
          }
        })
          .then(response => {
            if (!response.ok) {
              throw new Error('HTTP error ' + response.status);
            }
            return response.json();
          })
          .then(result => {
            if (result && result.location) {
              resolve(result.location);
            } else {
              reject('Gagal mengunggah gambar');
            }
          })
          .catch(error => {
            console.error(error);
            reject('Upload failed: ' + error.message);
          });
      }),
      content_style: 'body { font-family: Inter,Helvetica,Arial,sans-serif; font-size: 15px; line-height: 1.6; padding: 16px; } img { max-width: 100%; height: auto; } table { border-collapse: collapse; width: 100%; } table th, table td { border: 1px solid #bfbfbf; padding: 8px 12px; }',
      setup: (editor) => {
        window.activeEditors.push(editor);
        editor.on('change keyup input', () => {
          const html = editor.getContent();
          if (isDynamic) {
            const ds = (CONFIG.dynamicSections || []).find(s => s.id === dynamicId);
            if (ds) ds.content = html;
          } else {
            setPathValue(CONFIG, fieldKey, html);
          }
        });
      }
    });
  });
}

function addDynamicSectionPrompt() {
  const title = prompt("Masukkan nama menu/sub-menu baru:");
  if (!title) return;

  if (!CONFIG.dynamicSections) {
    CONFIG.dynamicSections = [];
  }

  const id = 'dynamic_' + Math.random().toString(36).slice(2, 9);

  let defaultParent = 'none';
  if (activeSection && activeSection !== 'cover' && activeSection !== 'none') {
    if (SECTIONS.some(s => s.id === activeSection)) {
      defaultParent = activeSection;
    } else {
      const activeDynamic = (CONFIG.dynamicSections || []).find(ds => ds.id === activeSection);
      if (activeDynamic) {
        defaultParent = activeDynamic.id;
      }
    }
  }

  CONFIG.dynamicSections.push({
    id: id,
    title: title,
    label: title,
    parentId: defaultParent === 'none' ? null : defaultParent,
    content: '<p>Tulis konten di sini...</p>',
    icon: '📄'
  });

  activeSection = id;
  refresh();
}

function updateDynamicSectionTitle(id, newTitle) {
  const ds = (CONFIG.dynamicSections || []).find(s => s.id === id);
  if (ds) {
    ds.title = newTitle;
    ds.label = newTitle;
    renderNav();
  }
}

function updateDynamicSectionParent(id, parentId) {
  const ds = (CONFIG.dynamicSections || []).find(s => s.id === id);
  if (!ds) return;
  const targetId = parentId === 'none' ? null : parentId;
  if (targetId && isAncestorOf(id, targetId)) {
    alert('Tidak dapat memilih anak menu ini sebagai parent-nya.');
    renderSection();
    return;
  }
  ds.parentId = targetId;
  renderNav();
}

function deleteDynamicSection(id) {
  if (!confirm("Apakah Anda yakin ingin menghapus menu ini beserta seluruh isinya?")) return;

  CONFIG.dynamicSections = (CONFIG.dynamicSections || []).filter(ds => !toDelete.has(ds.id));
  
  renderNav();
  if (toDelete.has(activeSection)) {
    setSection('cover');
  } else {
    renderSection();
  }
}

// =================== CUSTOM CALENDAR MANAGEMENT ===================
function openImportProgramKerjaModal() {
  if (!DB_CALENDAR || !DB_CALENDAR.unitsData || !DB_CALENDAR.unitsData[currentUnit]) {
    showToast('Data master Program Kerja belum dimuat.', 'error');
    return;
  }
  const programKerja = DB_CALENDAR.unitsData[currentUnit].programKerjaOptions || [];
  if (programKerja.length === 0) {
    showToast('Tidak ada kegiatan Program Kerja di unit ini.', 'info');
    return;
  }

  let html = '<div class="space-y-4 max-h-[50vh] overflow-y-auto pr-2 pb-2">';
  programKerja.forEach(pk => {
    html += `
      <div class="border border-gray-200 rounded p-3">
        <div class="font-bold text-sm text-gray-800 mb-2">${escHtml(pk.nama_program_kerja)}</div>
        <div class="space-y-2 pl-2">
    `;
    (pk.tanggal_pelaksanaan_kegiatan || []).forEach(tgl => {
      const tglStr = tgl.tanggal_mulai_kegiatan ? tgl.tanggal_mulai_kegiatan.split(' ')[0] : '';
      const tglEndStr = tgl.tanggal_selesai_kegiatan ? tgl.tanggal_selesai_kegiatan.split(' ')[0] : tglStr;
      
      const freq = parseInt(tgl.frekuensi);
      let freqTag = '';
      if (!isNaN(freq) && freq > 0 && FREQ_MAP[freq]) {
        freqTag = ` <span class="font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded text-[10px] uppercase">${FREQ_MAP[freq]}</span>`;
      }
      
      html += `
        <label class="flex items-start gap-2 cursor-pointer hover:bg-gray-50 p-1 rounded">
          <input type="checkbox" class="import-pk-cb mt-0.5 rounded text-blue-600" 
            data-pk-id="${pk.id}" 
            data-tgl-id="${tgl.id}">
          <div class="text-sm text-gray-700 leading-tight">
            ${escHtml(tgl.nama_kegiatan || pk.nama_program_kerja)}${freqTag}<br>
            <span class="text-xs text-gray-500">${tglStr} ${tglStr !== tglEndStr ? 's/d ' + tglEndStr : ''}</span>
          </div>
        </label>
      `;
    });
    html += `</div></div>`;
  });
  html += `
    </div>
    <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-100 bg-white">
      <div class="text-xs text-gray-500 font-medium tracking-wide">Pilih kegiatan untuk ditambahkan</div>
      <div class="flex gap-2">
        <button class="btn border border-gray-300 text-gray-700 hover:bg-gray-50 px-4 py-2 rounded font-semibold text-sm" onclick="closeModal()">Batal</button>
        <button class="btn btn-primary" onclick="doImportProgramKerja()">Simpan Terpilih</button>
      </div>
    </div>
  `;
  showModal('Import Kegiatan dari Program Kerja', html);
}

function doImportProgramKerja() {
  const cbs = document.querySelectorAll('.import-pk-cb:checked');
  if (!cbs.length) {
    closeModal();
    return;
  }
  if (!CONFIG.customCalendarEvents) CONFIG.customCalendarEvents = [];
  
  const programKerja = DB_CALENDAR.unitsData[currentUnit].programKerjaOptions || [];
  let addedCount = 0;
  
  cbs.forEach(cb => {
    const pkId = cb.getAttribute('data-pk-id');
    const tglId = cb.getAttribute('data-tgl-id');
    
    const pk = programKerja.find(p => String(p.id) === pkId);
    if (!pk) return;
    
    const tgl = (pk.tanggal_pelaksanaan_kegiatan || []).find(t => String(t.id) === tglId);
    if (!tgl) return;
    
    const freq = parseInt(tgl.frekuensi);
    const isMulti = !isNaN(freq) && MULTI_FREQ.includes(freq);
    let baseDesc = tgl.nama_kegiatan || pk.nama_program_kerja;
    
    if (isMulti && tgl.tanggal_frekuensi_pelaksanaan_project && tgl.tanggal_frekuensi_pelaksanaan_project.length > 0) {
      tgl.tanggal_frekuensi_pelaksanaan_project.forEach(tf => {
        let desc = tf.nama_sub_kegiatan || baseDesc;
        if (freq > 0 && FREQ_MAP[freq]) desc += ` (${FREQ_MAP[freq]})`;
        CONFIG.customCalendarEvents.push({
          nama_kegiatan: desc,
          tanggal_mulai: tf.tanggal_mulai ? tf.tanggal_mulai.split(' ')[0] : '',
          tanggal_selesai: tf.tanggal_selesai ? tf.tanggal_selesai.split(' ')[0] : (tf.tanggal_mulai ? tf.tanggal_mulai.split(' ')[0] : '')
        });
        addedCount++;
      });
    } else {
      let desc = baseDesc;
      if (freq > 0 && FREQ_MAP[freq]) desc += ` (${FREQ_MAP[freq]})`;
      CONFIG.customCalendarEvents.push({
        nama_kegiatan: desc,
        tanggal_mulai: tgl.tanggal_mulai_kegiatan ? tgl.tanggal_mulai_kegiatan.split(' ')[0] : '',
        tanggal_selesai: tgl.tanggal_selesai_kegiatan ? tgl.tanggal_selesai_kegiatan.split(' ')[0] : (tgl.tanggal_mulai_kegiatan ? tgl.tanggal_mulai_kegiatan.split(' ')[0] : '')
      });
      addedCount++;
    }
  });
  
  closeModal();
  rebuildEvents();
  computeConflicts();
  renderSection();
  showToast('✅ Berhasil mengimpor ' + addedCount + ' kegiatan.');
}

async function importExcelCalendar(input) {
  if (!input.files || !input.files[0]) return;
  const file = input.files[0];
  if (file.size > 2 * 1024 * 1024) {
    showToast('Ukuran file maksimal 2MB', 'error');
    input.value = '';
    return;
  }

  showToast('⏳ Memproses file Excel...', 'info');
  const reader = new FileReader();
  reader.onload = async function(e) {
    const base64 = e.target.result;
    try {
      if (!window.dbActions || !window.dbActions.parseExcel) {
        showToast('Fungsi backend belum siap.', 'error');
        return;
      }
      const res = await window.dbActions.parseExcel(base64);
      if (res && res.success) {
        if (!CONFIG.customCalendarEvents) CONFIG.customCalendarEvents = [];
        res.events.forEach(ev => {
          CONFIG.customCalendarEvents.push({
            nama_kegiatan: ev.nama_kegiatan,
            tanggal_mulai: ev.tanggal_mulai,
            tanggal_selesai: ev.tanggal_selesai,
            kategori: ev.kategori
          });
        });
        input.value = '';
        rebuildEvents();
        computeConflicts();
        renderSection();
        showToast(res.message, 'success');
      } else {
        showToast('❌ ' + (res.message || 'Gagal memproses excel'), 'error');
        input.value = '';
      }
    } catch (err) {
      console.error(err);
      showToast('❌ Gagal mengunggah file excel', 'error');
      input.value = '';
    }
  };
  reader.readAsDataURL(file);
}

// ================== INIT ===================
window.addEventListener('beforeunload', () => {
  persistLocalDraft();
});

(function init() {
  loadUnitData();
  refresh();
  initializeSaveTracking();

  // Detect all nested CONFIG mutations, including rich-text and table editors.
  setInterval(() => {
    const serialized = serializeConfig();
    if (serialized && serialized !== lastObservedConfig) scheduleLocalSave();
  }, 1000);
})();
