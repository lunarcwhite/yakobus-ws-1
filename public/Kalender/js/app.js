// =================== STATE ===================
let CONFIG = JSON.parse(JSON.stringify(PANDUAN_DATA));
let activeSection = 'kaldik';

function initApp() {
    const el = document.getElementById('livewire-data');
    if (el) {
        try {
            const L_DATA = {
                kategoriOptions: JSON.parse(el.dataset.kategori || '[]'),
                programKerjaOptions: JSON.parse(el.dataset.program || '[]'),
                schoolInfo: JSON.parse(el.dataset.school || '{}'),
                showConflicts: JSON.parse(el.dataset.conflicts || 'true'),
                kategoriEnabled: JSON.parse(el.dataset.enabled || '{}'),
                selectedProgramKerja: JSON.parse(el.dataset.selectedProgram || '[]'),
                tahunPelajaranOptionsMap: JSON.parse(el.dataset.tahunOptions || '{}'),
                selectedTahunPelajaran: JSON.parse(el.dataset.selectedTahun || 'null'),
                tahunPelajaranLabel: JSON.parse(el.dataset.tahunLabel || '""'),
            };

            CONFIG.schoolInfo = L_DATA.schoolInfo || { name: '', yayasan: '' };
            CONFIG.schoolInfo.academic_year = L_DATA.tahunPelajaranLabel || '';
            CONFIG.schoolInfo.academic_year_id = L_DATA.selectedTahunPelajaran || '';
            
            CONFIG.tahunPelajaranOptions = L_DATA.tahunPelajaranOptionsMap || {};
            
            CONFIG.kategoriEnabled = L_DATA.kategoriEnabled || {};
            CONFIG.selectedProgramKerja = L_DATA.selectedProgramKerja || [];
            CONFIG.programKerjaOptions = L_DATA.programKerjaOptions || [];
            CONFIG.showConflicts = L_DATA.showConflicts ?? true;
            
            KATEGORI_MASTER.length = 0; 
            (L_DATA.kategoriOptions || []).forEach(k => {
                KATEGORI_MASTER.push({
                    id: k.id.toString(),
                    label: k.kategori_program_kerja,
                    icon: '📅'
                });
            });
            
            refresh();
        } catch (e) {
            console.error("Failed to parse Livewire data", e);
        }
    }
}

// =================== HELPERS ===================
function escAttr(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function showToast(text, type = 'success') {
  const el = document.createElement('div');
  el.className = 'toast';
  el.style.background = type === 'error' ? '#dc2626' : (type === 'info' ? '#0ea5e9' : '#16a34a');
  el.textContent = text;
  document.getElementById('toast-container').appendChild(el);
  setTimeout(() => el.remove(), 2800);
}

// Rebuild events array from selectedProgramKerja
function rebuildEvents() {
  CONFIG.events = [];
  const selected = new Set((CONFIG.selectedProgramKerja || []).map(String));
  
  for (const pk of CONFIG.programKerjaOptions) {
    if (selected.has(String(pk.id))) {
      const dates = pk.tanggal_pelaksanaan_kegiatan || [];
      for (const tgl of dates) {
        if (!tgl.tanggal_mulai_kegiatan) continue;
        
        // simple formatter to mock the frontend look
        const dateObj = new Date(tgl.tanggal_mulai_kegiatan);
        const bulanOrder = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const bulanStr = bulanOrder[dateObj.getMonth()] + ' ' + dateObj.getFullYear();
        const d1 = dateObj.getDate();
        
        let tglStr = d1.toString();
        if (tgl.tanggal_selesai_kegiatan && tgl.tanggal_mulai_kegiatan !== tgl.tanggal_selesai_kegiatan) {
            const dateObj2 = new Date(tgl.tanggal_selesai_kegiatan);
            tglStr = d1 + '-' + dateObj2.getDate();
        }

        CONFIG.events.push({
          bulan: bulanStr,
          tanggal: tglStr,
          deskripsi: tgl.nama_kegiatan || pk.nama_program_kerja,
          kategori: pk.id_kategori_program_kerja ? pk.id_kategori_program_kerja.toString() : '',
          _dateObj: dateObj
        });
      }
    }
  }
}

function refresh() {
  rebuildEvents();
  renderNav();
  renderSection();
}

// =================== ACTIONS ===================
function markAsUnsaved() {
    const el = document.getElementById('last-saved');
    if (el) {
        el.textContent = 'Belum disimpan';
        el.style.background = '#fee2e2';
        el.style.color = '#991b1b';
    }
}

function markAsSaved() {
    const el = document.getElementById('last-saved');
    if (el) {
        el.textContent = 'Tersimpan';
        el.style.background = '#d1fae5';
        el.style.color = '#065f46';
    }
}

function resetConfig() {
  if (!confirm('Reset semua pengaturan dan kosongkan daftar event? Perubahan yang belum disimpan akan hilang.')) return;
  CONFIG.selectedProgramKerja = [];
  CONFIG.showConflicts = true;
  KATEGORI_MASTER.forEach(k => { CONFIG.kategoriEnabled[k.id] = true; });
  if (typeof changeTahunPelajaran === 'function') {
      changeTahunPelajaran('');
  }
  markAsUnsaved();
  refresh();
}

function openPreview() {
  rebuildEvents();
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

// =================== XLSX EXPORT / IMPORT ===================
function downloadXlsx() {
  rebuildEvents();
  const ws_data = [
    ['Bulan', 'Tanggal', 'Deskripsi', 'Kategori'],
    ...CONFIG.events.map((ev) => {
       const katLabel = KATEGORI_MASTER.find(k => k.id == ev.kategori)?.label || ev.kategori;
       return [ev.bulan, ev.tanggal, ev.deskripsi, katLabel];
    }),
  ];
  const ws = XLSX.utils.aoa_to_sheet(ws_data);
  ws['!cols'] = [{ wch: 18 }, { wch: 18 }, { wch: 60 }, { wch: 16 }];

  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'Kalender Pendidikan');

  const ay = CONFIG.schoolInfo.academic_year || 'draft';
  const filename = `kalender-pendidikan-${ay.replace(/\//g, '-')}.xlsx`;
  XLSX.writeFile(wb, filename);
  showToast('📥 Spreadsheet diunduh: ' + filename);
}

function uploadXlsx() {
  document.getElementById('xlsx-input').click();
}

if (document.getElementById('xlsx-input')) {
  document.getElementById('xlsx-input').addEventListener('change', (e) => {
    const f = e.target.files?.[0];
    if (!f) return;
    const fr = new FileReader();
    fr.onload = (ev) => {
      try {
        const data = new Uint8Array(ev.target.result);
        const wb = XLSX.read(data, { type: 'array' });

        const sheetName = wb.SheetNames.find((n) => /kalender/i.test(n)) || wb.SheetNames[0];
        const sheet = wb.Sheets[sheetName];
        const rows = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: '' });

        if (!rows.length) throw new Error('Sheet kosong');

        const header = rows[0].map((h) => String(h).toLowerCase().trim());
        const idxDesc = header.findIndex((h) => /deskripsi|kegiatan|event/.test(h));

        if (idxDesc < 0) {
          throw new Error('Header tidak ditemukan. Wajib kolom: Deskripsi.');
        }

        let matchCount = 0;
        const set = new Set(CONFIG.selectedProgramKerja.map(String));

        for (let i = 1; i < rows.length; i++) {
          const r = rows[i];
          const deskripsi = String(r[idxDesc] || '').trim().toLowerCase();
          if (!deskripsi) continue;
          
          // Cari Program Kerja yang namanya mirip
          const pk = CONFIG.programKerjaOptions.find(p => p.nama_program_kerja.toLowerCase() === deskripsi);
          if (pk) {
            set.add(String(pk.id));
            matchCount++;
          }
        }

        if (matchCount === 0) throw new Error('Tidak ada event yang cocok dengan daftar Program Kerja');

        CONFIG.selectedProgramKerja = Array.from(set);
        markAsUnsaved();
        refresh();
        showToast(`📤 ${matchCount} event berhasil di-load dari spreadsheet`);
      } catch (err) {
        console.error(err);
        showToast('❌ ' + err.message, 'error');
      }
    };
    fr.readAsArrayBuffer(f);
    e.target.value = '';
  });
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

// =================== PROGRAM KERJA SELECTOR ===================
function addAllProgramKerja() {
    CONFIG.selectedProgramKerja = CONFIG.programKerjaOptions.map(p => String(p.id));
    markAsUnsaved();
    refresh();
}

function removeProgramKerja(id) {
    const set = new Set(CONFIG.selectedProgramKerja.map(String));
    set.delete(String(id));
    CONFIG.selectedProgramKerja = Array.from(set);
    markAsUnsaved();
    refresh();
}

function filterProgramKerja(search) {
  const selectedSet = new Set(CONFIG.selectedProgramKerja.map(String));
  const optionsHtml = CONFIG.programKerjaOptions
    .filter(pk => !selectedSet.has(String(pk.id)))
    .filter(pk => pk.nama_program_kerja.toLowerCase().includes(search.toLowerCase()))
    .map(pk => {
        const kat = KATEGORI_MASTER.find(k => k.id === String(pk.id_kategori_program_kerja));
        const katLabel = kat ? `[${kat.label}]` : '';
        return `
          <div class="flex items-center justify-between p-2 hover:bg-gray-50 border-b border-gray-100 last:border-0 transition-colors">
            <div>
              <div class="text-sm font-medium text-gray-900">${escAttr(pk.nama_program_kerja)}</div>
              <div class="text-xs text-gray-500">${katLabel}</div>
            </div>
            <button onclick="addSpecificProgramKerja('${pk.id}')" class="btn btn-secondary !py-1.5 !px-3 text-xs shrink-0">Tambah</button>
          </div>
        `;
    }).join('');
    
  const list = document.getElementById('pk-list');
  if (list) {
      if (optionsHtml) {
          list.innerHTML = optionsHtml;
      } else {
          list.innerHTML = `<div class="p-4 text-center text-xs text-gray-500">Tidak ada program kerja yang cocok</div>`;
      }
  }
}

function addSpecificProgramKerja(id) {
    const set = new Set(CONFIG.selectedProgramKerja.map(String));
    set.add(String(id));
    CONFIG.selectedProgramKerja = Array.from(set);
    markAsUnsaved();
    refresh();
}

function renderProgramKerjaSelector() {
  const selectedSet = new Set(CONFIG.selectedProgramKerja.map(String));
  
  if (!CONFIG.programKerjaOptions || CONFIG.programKerjaOptions.length === 0) {
      return `<div class="text-gray-500 text-sm p-4 text-center border rounded-lg">Belum ada Program Kerja untuk organisasi ini. Silakan buat Program Kerja terlebih dahulu.</div>`;
  }

  // Available options as interactive list
  const availableHtml = CONFIG.programKerjaOptions
    .filter(pk => !selectedSet.has(String(pk.id)))
    .map(pk => {
        const kat = KATEGORI_MASTER.find(k => k.id === String(pk.id_kategori_program_kerja));
        const katLabel = kat ? `[${kat.label}]` : '';
        return `
          <div class="flex items-center justify-between p-2 hover:bg-gray-50 border-b border-gray-100 last:border-0 transition-colors">
            <div>
              <div class="text-sm font-medium text-gray-900">${escAttr(pk.nama_program_kerja)}</div>
              <div class="text-xs text-gray-500">${katLabel}</div>
            </div>
            <button onclick="addSpecificProgramKerja('${pk.id}')" class="btn btn-secondary !py-1.5 !px-3 text-xs shrink-0">Tambah</button>
          </div>
        `;
    }).join('');
    
  const initialListHtml = availableHtml || `<div class="p-4 text-center text-xs text-gray-500">Semua program kerja sudah ditambahkan</div>`;

  // Selected table rows
  const selectedList = CONFIG.programKerjaOptions.filter(pk => selectedSet.has(String(pk.id)));
  
  const rowsHtml = selectedList.length === 0 
    ? `<tr><td colspan="4" class="text-center text-gray-500 py-4">Belum ada Program Kerja yang dipilih.</td></tr>`
    : selectedList.map((pk) => {
        const kat = KATEGORI_MASTER.find(k => k.id === String(pk.id_kategori_program_kerja));
        const katLabel = kat ? `${kat.icon} ${kat.label}` : '—';
        
        let tglLabel = '-';
        if (pk.tanggal_pelaksanaan_kegiatan && pk.tanggal_pelaksanaan_kegiatan.length > 0) {
            const dates = pk.tanggal_pelaksanaan_kegiatan.map(d => {
                if (!d.tanggal_mulai_kegiatan) return '';
                let s = d.tanggal_mulai_kegiatan;
                if (d.tanggal_selesai_kegiatan && d.tanggal_selesai_kegiatan !== d.tanggal_mulai_kegiatan) {
                    s += ' s/d ' + d.tanggal_selesai_kegiatan;
                }
                return s;
            }).filter(Boolean);
            tglLabel = dates.join('<br>');
        }

        return `
        <tr>
          <td class="font-medium text-sm text-gray-900">${escAttr(pk.nama_program_kerja)}</td>
          <td class="text-xs text-gray-500">${tglLabel}</td>
          <td class="text-xs text-gray-500">${katLabel}</td>
          <td class="text-center">
             <button onclick="removeProgramKerja('${pk.id}')" class="text-red-500 hover:text-red-700 text-base">✕</button>
          </td>
        </tr>
        `;
    }).join('');

  return `
    <div class="mb-5 bg-gray-50 p-4 rounded-xl border border-gray-200">
      <div class="flex gap-2 mb-3">
        <div class="relative flex-1">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">🔍</span>
            <input type="text" id="pk-search" class="field-input w-full !pl-9" placeholder="Cari program kerja untuk ditambahkan..." oninput="filterProgramKerja(this.value)">
        </div>
        <button onclick="addAllProgramKerja()" class="btn btn-secondary text-xs shrink-0 bg-white">Tambah Semua</button>
        <button onclick="CONFIG.selectedProgramKerja = []; markAsUnsaved(); refresh();" class="btn btn-danger text-xs shrink-0 bg-white">Kosongkan</button>
      </div>
      <div id="pk-list" class="border border-gray-200 rounded-lg max-h-56 overflow-y-auto scrollbar-thin bg-white shadow-inner">
        ${initialListHtml}
      </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-gray-200">
      <table class="editor-table">
        <thead>
          <tr>
            <th>Nama Program Kerja</th>
            <th style="width:20%">Tanggal</th>
            <th style="width:24%">Kategori</th>
            <th style="width:36px"></th>
          </tr>
        </thead>
        <tbody>${rowsHtml}</tbody>
      </table>
    </div>
  `;
}

function toggleAllKategori(state) {
  KATEGORI_MASTER.forEach((k) => { CONFIG.kategoriEnabled[k.id] = state; });
  markAsUnsaved();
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
          onchange="CONFIG.kategoriEnabled['${k.id}'] = this.checked; markAsUnsaved(); renderSection()">
        <span class="text-xl w-7 text-center">${k.icon}</span>
        <div class="flex-1 min-w-0">
          <div class="font-medium text-sm text-gray-900 truncate">${escAttr(k.label)}</div>
          <div class="text-xs text-gray-500 mt-0.5">${escAttr(rangeLabel(bucket) || '—')}</div>
        </div>
        <span class="text-xs font-mono text-gray-500 bg-gray-100 px-2 py-0.5 rounded shrink-0">${bucket.length} event</span>
      </label>
    `;
  }).join('');

  return `
    <!-- Cover meta -->
    <div class="card">
      <div class="card-title">📕 Identitas Sekolah</div>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <label class="field-label">Nama Sekolah</label>
          <input class="field-input" value="${escAttr(c.name)}" oninput="CONFIG.schoolInfo.name = this.value; markAsUnsaved()">
        </div>
        <div>
          <label class="field-label">Yayasan</label>
          <input class="field-input" value="${escAttr(c.yayasan)}" oninput="CONFIG.schoolInfo.yayasan = this.value; markAsUnsaved()">
        </div>
        <div class="col-span-2">
          <label class="field-label">Tahun Ajaran</label>
          <select class="field-input" onchange="if(typeof changeTahunPelajaran === 'function') changeTahunPelajaran(this.value)">
            <option value="">-- Pilih Tahun Pelajaran --</option>
            ${Object.entries(CONFIG.tahunPelajaranOptions || {}).map(([id, label]) => `
              <option value="${id}" ${id == CONFIG.schoolInfo.academic_year_id ? 'selected' : ''}>${escAttr(label)}</option>
            `).join('')}
          </select>
          <p class="text-xs text-gray-500 mt-1">Mengubah Tahun Ajaran akan memuat ulang data kalender untuk tahun tersebut.</p>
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

    <!-- Event editor table -> Diganti dengan Program Kerja Selector -->
    <div class="card">
      <div class="card-title">📝 Pilih Daftar Event Kalender</div>
      <p class="text-xs text-gray-500 -mt-2 mb-4">
        Pilih program kerja yang akan ditampilkan di dalam kalender akademik.
      </p>
      ${renderProgramKerjaSelector()}
    </div>

    <!-- Conflicts -->
    <div class="card">
      <div class="card-title">⚠️ Potensi Bentrok Jadwal</div>
      <label class="flex items-start gap-3 cursor-pointer mb-3">
        <input type="checkbox" class="w-4 h-4 mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
          ${CONFIG.showConflicts ? 'checked' : ''}
          onchange="CONFIG.showConflicts = this.checked; markAsUnsaved(); renderSection()">
        <div class="flex-1">
          <div class="font-semibold text-sm text-gray-900">Tampilkan tabel bentrok jadwal di dokumen hasil print</div>
          <div class="text-xs text-gray-600 mt-0.5">Analisa bentrok jadwal akan dihitung secara otomatis saat print.</div>
        </div>
      </label>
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
  refresh();
})();
