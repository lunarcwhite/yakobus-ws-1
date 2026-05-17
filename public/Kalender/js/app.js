// =================== STATE ===================
const STORAGE_KEY = 'panduan-kaldik-mockup-v2';
let CONFIG = JSON.parse(JSON.stringify(PANDUAN_DATA));
let activeSection = 'kaldik';
let savedAt = null;

// =================== HELPERS ===================
function escAttr(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function showToast(text, type = 'success') {
  const el = document.createElement('div');
  el.className = 'toast';
  el.style.background = type === 'error' ? '#dc2626' : '#16a34a';
  el.textContent = text;
  document.getElementById('toast-container').appendChild(el);
  setTimeout(() => el.remove(), 2800);
}

function refresh() {
  renderNav();
  renderSection();
  document.getElementById('header-ay').textContent = CONFIG.schoolInfo.academic_year;
}

function setSavedAt(ts) {
  savedAt = ts;
  const el = document.getElementById('last-saved');
  if (!ts) el.textContent = 'Belum disimpan';
  else el.textContent = 'Tersimpan: ' + new Date(ts).toLocaleString('id-ID');
}

// =================== ACTIONS ===================
function saveDraft() {
  const ts = new Date().toISOString();
  localStorage.setItem(STORAGE_KEY, JSON.stringify({ config: CONFIG, savedAt: ts }));
  setSavedAt(ts);
  showToast('💾 Konfigurasi tersimpan di browser');
}

function resetConfig() {
  if (!confirm('Reset semua data ke default? Perubahan akan hilang.')) return;
  CONFIG = JSON.parse(JSON.stringify(PANDUAN_DATA));
  localStorage.removeItem(STORAGE_KEY);
  setSavedAt(null);
  refresh();
  showToast('↺ Direset ke default');
}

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

// =================== NAV ===================
function renderNav() {
  const nav = document.getElementById('section-nav');
  nav.innerHTML = SECTIONS.map((s) => `
    <div class="nav-item ${s.id === activeSection ? 'active' : ''}" onclick="setSection('${s.id}')">
      <span style="width:18px;text-align:center">${s.icon}</span>
      <span style="flex:1">${s.label}</span>
    </div>
  `).join('');
}

function setSection(id) {
  activeSection = id;
  renderNav();
  renderSection();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

// =================== XLSX EXPORT/IMPORT ===================
// Format: 1 sheet "Kalender Pendidikan", header: Bulan | Tanggal | Deskripsi | Kategori
// Plus sheet "Info" untuk meta sekolah & tahun ajaran, dan sheet "Kategori" sbg referensi.

function downloadXlsx() {
  const ws_data = [
    ['Bulan', 'Tanggal', 'Deskripsi', 'Kategori'],
    ...CONFIG.events.map((ev) => [ev.bulan, ev.tanggal, ev.deskripsi, ev.kategori || '']),
  ];
  const ws = XLSX.utils.aoa_to_sheet(ws_data);
  ws['!cols'] = [{ wch: 18 }, { wch: 18 }, { wch: 60 }, { wch: 16 }];

  // Sheet Info
  const info = XLSX.utils.aoa_to_sheet([
    ['Field', 'Nilai'],
    ['Nama Sekolah', CONFIG.schoolInfo.name],
    ['Yayasan', CONFIG.schoolInfo.yayasan],
    ['Tahun Ajaran', CONFIG.schoolInfo.academic_year],
  ]);
  info['!cols'] = [{ wch: 20 }, { wch: 40 }];

  // Sheet Kategori (referensi ID kategori valid)
  const kategoriRef = XLSX.utils.aoa_to_sheet([
    ['ID Kategori', 'Label', 'Aktif di Dokumen'],
    ...KATEGORI_MASTER.map((k) => [k.id, k.label, CONFIG.kategoriEnabled?.[k.id] ? 'YA' : 'TIDAK']),
  ]);
  kategoriRef['!cols'] = [{ wch: 18 }, { wch: 60 }, { wch: 18 }];

  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'Kalender Pendidikan');
  XLSX.utils.book_append_sheet(wb, info, 'Info Sekolah');
  XLSX.utils.book_append_sheet(wb, kategoriRef, 'Kategori');

  const filename = `kalender-pendidikan-${CONFIG.schoolInfo.academic_year.replace('/', '-')}.xlsx`;
  XLSX.writeFile(wb, filename);
  showToast('📥 Spreadsheet diunduh: ' + filename);
}

function uploadXlsx() {
  document.getElementById('xlsx-input').click();
}

document.getElementById('xlsx-input').addEventListener('change', (e) => {
  const f = e.target.files?.[0];
  if (!f) return;
  const fr = new FileReader();
  fr.onload = (ev) => {
    try {
      const data = new Uint8Array(ev.target.result);
      const wb = XLSX.read(data, { type: 'array' });

      // Cari sheet kalender (pakai nama dulu, fallback sheet 1)
      const sheetName = wb.SheetNames.find((n) => /kalender/i.test(n)) || wb.SheetNames[0];
      const sheet = wb.Sheets[sheetName];
      const rows = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });

      if (!rows.length) throw new Error('Sheet kosong');

      // Header detection (case-insensitive). Cari kolom Bulan/Tanggal/Deskripsi/Kategori.
      const header = rows[0].map((h) => String(h).toLowerCase().trim());
      const idxBulan = header.findIndex((h) => /^bulan$/.test(h));
      const idxTanggal = header.findIndex((h) => /^tanggal|tgl$/.test(h));
      const idxDesc = header.findIndex((h) => /deskripsi|kegiatan|event/.test(h));
      const idxKat = header.findIndex((h) => /^kategori$/.test(h));

      if (idxBulan < 0 || idxTanggal < 0 || idxDesc < 0) {
        throw new Error('Header tidak ditemukan. Wajib kolom: Bulan, Tanggal, Deskripsi (Kategori opsional).');
      }

      const validKategoriIds = new Set(KATEGORI_MASTER.map((k) => k.id));
      const newEvents = [];
      for (let i = 1; i < rows.length; i++) {
        const r = rows[i];
        const bulan = String(r[idxBulan] || '').trim();
        const tanggal = String(r[idxTanggal] || '').trim();
        const deskripsi = String(r[idxDesc] || '').trim();
        if (!bulan && !tanggal && !deskripsi) continue;
        if (!deskripsi) continue;
        let kategori = idxKat >= 0 ? String(r[idxKat] || '').trim().toLowerCase() : '';
        if (kategori && !validKategoriIds.has(kategori)) kategori = '';
        if (!kategori) kategori = inferKategori(deskripsi);
        newEvents.push({ bulan, tanggal, deskripsi, kategori });
      }

      if (!newEvents.length) throw new Error('Tidak ada event valid di file');

      // Sheet Info (opsional)
      const infoSheetName = wb.SheetNames.find((n) => /info/i.test(n));
      if (infoSheetName) {
        const infoRows = XLSX.utils.sheet_to_json(wb.Sheets[infoSheetName], { header: 1, defval: '' });
        for (const row of infoRows) {
          const k = String(row[0] || '').toLowerCase();
          const v = String(row[1] || '').trim();
          if (!v) continue;
          if (/nama sekolah/.test(k)) CONFIG.schoolInfo.name = v;
          else if (/yayasan/.test(k)) CONFIG.schoolInfo.yayasan = v;
          else if (/tahun ajaran/.test(k)) CONFIG.schoolInfo.academic_year = v;
        }
      }

      // Sheet Kategori (opsional) — update flag aktif
      const katSheetName = wb.SheetNames.find((n) => /kategori/i.test(n));
      if (katSheetName) {
        const katRows = XLSX.utils.sheet_to_json(wb.Sheets[katSheetName], { header: 1, defval: '' });
        for (let i = 1; i < katRows.length; i++) {
          const id = String(katRows[i][0] || '').trim().toLowerCase();
          const aktif = String(katRows[i][2] || '').trim().toLowerCase();
          if (validKategoriIds.has(id)) {
            CONFIG.kategoriEnabled[id] = /ya|yes|true|1|on|aktif/.test(aktif);
          }
        }
      }

      CONFIG.events = newEvents;
      refresh();
      showToast(`📤 ${newEvents.length} event di-load dari spreadsheet`);
    } catch (err) {
      console.error(err);
      showToast('❌ ' + err.message, 'error');
    }
  };
  fr.readAsArrayBuffer(f);
  e.target.value = '';
});

// =================== TABLE EDITOR ===================
function renderEventTable() {
  const buildOpts = (selected) => {
    const sel = selected || '';
    const blank = `<option value=""${sel === '' ? ' selected' : ''}>— pilih —</option>`;
    const rest = KATEGORI_MASTER.map((k) =>
      `<option value="${k.id}"${sel === k.id ? ' selected' : ''}>${escAttr(k.icon)} ${escAttr(k.label)}</option>`
    ).join('');
    return blank + rest;
  };

  const rowsHtml = CONFIG.events.map((ev, idx) => `
    <tr>
      <td><input value="${escAttr(ev.bulan)}" onchange="updEvent(${idx}, 'bulan', this.value)" placeholder="cth: Juli 2024"></td>
      <td><input value="${escAttr(ev.tanggal)}" onchange="updEvent(${idx}, 'tanggal', this.value)" placeholder="cth: 11-12"></td>
      <td><input value="${escAttr(ev.deskripsi)}" onchange="updEvent(${idx}, 'deskripsi', this.value)" placeholder="Deskripsi kegiatan"></td>
      <td>
        <select onchange="updEvent(${idx}, 'kategori', this.value)">
          ${buildOpts(ev.kategori)}
        </select>
      </td>
      <td class="c"><button onclick="rmEvent(${idx})" class="text-red-500 hover:text-red-700 text-base">✕</button></td>
    </tr>
  `).join('');

  return `
    <div class="overflow-x-auto rounded-lg border border-gray-200">
      <table class="editor-table">
        <thead>
          <tr>
            <th style="width:14%">Bulan</th>
            <th style="width:14%">Tanggal</th>
            <th>Deskripsi</th>
            <th style="width:24%">Kategori</th>
            <th style="width:36px"></th>
          </tr>
        </thead>
        <tbody>${rowsHtml}</tbody>
      </table>
    </div>
    <button onclick="addEvent()" class="btn btn-secondary mt-3 text-xs">+ Tambah Event</button>
  `;
}

function updEvent(idx, key, val) {
  CONFIG.events[idx][key] = val;
}

function rmEvent(idx) {
  CONFIG.events.splice(idx, 1);
  renderSection();
}

function addEvent() {
  CONFIG.events.push({ bulan: '', tanggal: '', deskripsi: '', kategori: '' });
  renderSection();
}

function toggleAllKategori(state) {
  KATEGORI_MASTER.forEach((k) => { CONFIG.kategoriEnabled[k.id] = state; });
  renderSection();
}

// =================== KALDIK SECTION ===================
function renderKaldik() {
  const c = CONFIG.schoolInfo;
  const events = CONFIG.events.filter((e) => CONFIG.kategoriEnabled?.[e.kategori] !== false);
  const enabledCount = KATEGORI_MASTER.filter((k) => CONFIG.kategoriEnabled?.[k.id]).length;
  const grouped = aggregateByKategori(CONFIG.events);

  const kategoriList = KATEGORI_MASTER.map((k) => {
    const bucket = grouped.get(k.id) || [];
    const enabled = !!CONFIG.kategoriEnabled?.[k.id];
    return `
      <label class="flex items-center gap-3 py-2.5 px-3 rounded-lg hover:bg-amber-50/50 cursor-pointer border-b border-gray-100 last:border-0 transition">
        <input type="checkbox" class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
          ${enabled ? 'checked' : ''}
          onchange="CONFIG.kategoriEnabled['${k.id}'] = this.checked; renderSection()">
        <span class="text-xl w-7 text-center">${k.icon}</span>
        <div class="flex-1 min-w-0">
          <div class="font-medium text-sm text-gray-900 truncate">${escAttr(k.label)}</div>
          <div class="text-xs text-gray-500 mt-0.5">${escAttr(rangeLabel(bucket) || '—')}</div>
        </div>
        <span class="text-xs font-mono text-gray-500 bg-gray-100 px-2 py-0.5 rounded shrink-0">${bucket.length} event</span>
      </label>
    `;
  }).join('');

  const conflicts = (CONFIG.conflicts || []).map((cf, idx) => `
    <div class="bg-red-50 border-l-4 border-red-400 px-3 py-2 rounded-r mb-2 text-sm flex gap-2">
      <div class="flex-1">
        <div class="font-bold text-red-900 text-xs">${escAttr(cf.periode)}</div>
        <ul class="text-red-800 text-xs mt-1 space-y-0.5 list-disc list-inside">
          ${cf.events.map((e) => `<li>${escAttr(e)}</li>`).join('')}
        </ul>
      </div>
      <button onclick="CONFIG.conflicts.splice(${idx},1); renderSection()" class="text-red-500 hover:text-red-700 text-base self-start">✕</button>
    </div>
  `).join('');

  return `
    <!-- Cover meta -->
    <div class="card">
      <div class="card-title">📕 Identitas Sekolah</div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="field-label">Nama Sekolah</label>
          <input class="field-input" value="${escAttr(c.name)}" oninput="CONFIG.schoolInfo.name = this.value">
        </div>
        <div>
          <label class="field-label">Yayasan</label>
          <input class="field-input" value="${escAttr(c.yayasan)}" oninput="CONFIG.schoolInfo.yayasan = this.value">
        </div>
        <div>
          <label class="field-label">Tahun Ajaran</label>
          <input class="field-input" value="${escAttr(c.academic_year)}" oninput="CONFIG.schoolInfo.academic_year = this.value; document.getElementById('header-ay').textContent = this.value">
        </div>
      </div>
    </div>

    <!-- Kategori toggle -->
    <div class="card">
      <div class="card-title">📅 II.F. Kalender Pendidikan — Kategori Tampil</div>
      <p class="text-xs text-gray-500 -mt-2 mb-4">Centang kategori yang ingin ditampilkan di dokumen final.</p>

      <div class="grid grid-cols-3 gap-3 mb-4">
        <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
          <div class="text-xs text-amber-700 font-semibold uppercase tracking-wider">Kategori Aktif</div>
          <div class="text-2xl font-bold text-amber-900 mt-1">${enabledCount} <span class="text-sm text-amber-700 font-normal">/ ${KATEGORI_MASTER.length}</span></div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
          <div class="text-xs text-amber-700 font-semibold uppercase tracking-wider">Total Event Tampil</div>
          <div class="text-2xl font-bold text-amber-900 mt-1">${events.length}</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
          <div class="text-xs text-amber-700 font-semibold uppercase tracking-wider">Total Event (Total)</div>
          <div class="text-2xl font-bold text-amber-900 mt-1">${CONFIG.events.length}</div>
        </div>
      </div>

      <div class="border border-gray-200 rounded-lg overflow-hidden bg-white">
        <div class="bg-gray-50 px-3 py-2 flex items-center gap-2 border-b border-gray-200">
          <span class="text-xs font-bold text-gray-600 uppercase tracking-wider flex-1">Kategori Event</span>
          <button onclick="toggleAllKategori(true)" class="text-xs text-amber-700 hover:text-amber-900 font-semibold">Pilih Semua</button>
          <span class="text-gray-300">·</span>
          <button onclick="toggleAllKategori(false)" class="text-xs text-gray-600 hover:text-gray-900 font-semibold">Kosongkan</button>
        </div>
        ${kategoriList}
      </div>
    </div>

    <!-- Event editor table -->
    <div class="card">
      <div class="card-title">📝 Daftar Event Kalender</div>
      <p class="text-xs text-gray-500 -mt-2 mb-4">
        Edit langsung di tabel, atau download spreadsheet → edit di Excel/Google Sheets → upload kembali untuk feed data dalam jumlah besar.
      </p>
      ${renderEventTable()}
    </div>

    <!-- Conflicts -->
    <div class="card">
      <div class="card-title">⚠️ Potensi Bentrok Jadwal</div>
      <label class="flex items-start gap-3 cursor-pointer mb-3">
        <input type="checkbox" class="w-4 h-4 mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
          ${CONFIG.showConflicts ? 'checked' : ''}
          onchange="CONFIG.showConflicts = this.checked; renderSection()">
        <div class="flex-1">
          <div class="font-semibold text-sm text-gray-900">Tampilkan bagian "Potensi Bentrok Jadwal" di dokumen</div>
          <div class="text-xs text-gray-600 mt-0.5">${(CONFIG.conflicts || []).length} periode tercatat</div>
        </div>
      </label>
      <div>${conflicts}</div>
    </div>
  `;
}

const sectionRenderers = {
  kaldik: renderKaldik,
};

function renderSection() {
  const fn = sectionRenderers[activeSection];
  document.getElementById('section-content').innerHTML = fn ? fn() : '<div class="card">Section belum dibuat</div>';
}

// =================== INIT ===================
(function init() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const { config, savedAt: ts } = JSON.parse(raw);
      CONFIG = { ...JSON.parse(JSON.stringify(PANDUAN_DATA)), ...config };
      // Pastikan kategoriEnabled lengkap (kalau ada kategori baru di master)
      KATEGORI_MASTER.forEach((k) => {
        if (CONFIG.kategoriEnabled?.[k.id] === undefined) {
          CONFIG.kategoriEnabled[k.id] = PANDUAN_DATA.kategoriEnabled[k.id];
        }
      });
      setSavedAt(ts);
    }
  } catch (e) {
    console.warn('Restore failed:', e);
  }
  refresh();
})();
