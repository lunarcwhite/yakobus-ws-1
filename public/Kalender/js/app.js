// =================== STATE ===================
let CONFIG = JSON.parse(JSON.stringify(PANDUAN_DATA));
let activeSection = 'kaldik';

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

function formatShortDate(str) {
    if (!str) return '';
    const parts = str.split(' ')[0].split('-');
    if (parts.length === 3) {
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return `${parseInt(parts[2])} ${bulan[parseInt(parts[1])-1]} ${parts[0]}`;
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

    if (MULTI_FREQ.includes(freq) && d.tanggal_frekuensi_pelaksanaan_project && d.tanggal_frekuensi_pelaksanaan_project.length > 0) {
        let parts = d.tanggal_frekuensi_pelaksanaan_project.map(tf => {
            let ts = formatShortDate(tf.tanggal_mulai);
            let te = formatShortDate(tf.tanggal_selesai);
            if (te && te !== ts) ts += ' s/d ' + te;
            
            let subDesc = tf.nama_sub_kegiatan ? ` <span class="text-gray-400">(${tf.nama_sub_kegiatan})</span>` : '';
            return ts + subDesc;
        });
        return `${namaKegiatan}<div class="mb-1"><span class="font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded text-[10px] uppercase">${freqLabel}</span></div> <ul class="list-disc pl-4 mt-1 space-y-0.5 text-xs text-gray-500"><li>` + parts.join('</li><li>') + '</li></ul>';
    }

    return `${namaKegiatan}<div class="mb-1"><span class="font-semibold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded text-[10px] uppercase">${freqLabel}</span></div> <span class="text-xs text-gray-500">${s}</span>`;
}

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
                eventConfig: JSON.parse(el.dataset.eventConfig || '{}'),
                liburOptions: JSON.parse(el.dataset.libur || '[]'),
                pondasiOptions: JSON.parse(el.dataset.pondasi || '[]'),
            };

            CONFIG.schoolInfo = L_DATA.schoolInfo || { name: '', yayasan: '' };
            CONFIG.schoolInfo.academic_year = L_DATA.tahunPelajaranLabel || '';
            CONFIG.schoolInfo.academic_year_id = L_DATA.selectedTahunPelajaran || '';
            
            CONFIG.tahunPelajaranOptions = L_DATA.tahunPelajaranOptionsMap || {};
            
            CONFIG.kategoriEnabled = L_DATA.kategoriEnabled || {};
            CONFIG.selectedProgramKerja = L_DATA.selectedProgramKerja || [];
            CONFIG.programKerjaOptions = L_DATA.programKerjaOptions || [];
            CONFIG.eventConfig = L_DATA.eventConfig || {};
            CONFIG.showConflicts = L_DATA.showConflicts ?? true;
            CONFIG.liburOptions = L_DATA.liburOptions || [];
            CONFIG.pondasiOptions = L_DATA.pondasiOptions || [];
            
            KATEGORI_MASTER.length = 0; 
            (L_DATA.kategoriOptions || []).forEach(k => {
                KATEGORI_MASTER.push({
                    id: k.id.toString(),
                    label: k.kategori_program_kerja,
                    icon: '📅'
                });
            });
            KATEGORI_MASTER.push({
                id: 'none',
                label: 'Tanpa Kategori',
                icon: '📁'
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

  for (const pk of CONFIG.programKerjaOptions) {
    if (selected.has(String(pk.id))) {
      const dates = pk.tanggal_pelaksanaan_kegiatan || [];
      const katId = pk.id_kategori_program_kerja ? pk.id_kategori_program_kerja.toString() : 'none';
      const customName = CONFIG.eventConfig?.[pk.id]?.custom_name;
      const hiddenEvents = CONFIG.eventConfig?.[pk.id]?.hidden_events || [];
      const customChildNames = CONFIG.eventConfig?.[pk.id]?.custom_child_names || {};

      for (const tgl of dates) {
        if (hiddenEvents.includes(String(tgl.id))) continue;

        const freq = parseInt(tgl.frekuensi);
        const isMulti = !isNaN(freq) && MULTI_FREQ.includes(freq);
        let baseDesc = customName || pk.nama_program_kerja;
        let eventDesc = customChildNames[tgl.id] !== undefined ? customChildNames[tgl.id] : (tgl.nama_kegiatan || baseDesc);

        if (isMulti && tgl.tanggal_frekuensi_pelaksanaan_project && tgl.tanggal_frekuensi_pelaksanaan_project.length > 0) {
            for (const tf of tgl.tanggal_frekuensi_pelaksanaan_project) {
                let desc = (tf.nama_sub_kegiatan || eventDesc);
                pushEvent(CONFIG.events, tf.tanggal_mulai, tf.tanggal_selesai, desc + ` (${FREQ_MAP[freq]})`, katId);
            }
        } else {
            let desc = eventDesc;
            if (freq > 0 && FREQ_MAP[freq]) desc += ` (${FREQ_MAP[freq]})`;
            pushEvent(CONFIG.events, tgl.tanggal_mulai_kegiatan, tgl.tanggal_selesai_kegiatan, desc, katId);
        }

        const hasFreqDates = !isNaN(freq) && freq > 0 && tgl.tanggal_frekuensi_pelaksanaan_project && tgl.tanggal_frekuensi_pelaksanaan_project.length > 0;
        if (hasFreqDates) {
            const byMonth = {};
            for (const tf of tgl.tanggal_frekuensi_pelaksanaan_project) {
                const dObj = new Date(tf.tanggal_mulai);
                if (isNaN(dObj.getTime())) continue;
                const blnStr = dObj.getFullYear() + '-' + dObj.getMonth();
                if (!byMonth[blnStr]) byMonth[blnStr] = [];
                byMonth[blnStr].push(tf);
            }
            
            for (const key in byMonth) {
                const tfs = byMonth[key];
                tfs.sort((a,b) => new Date(a.tanggal_mulai).getTime() - new Date(b.tanggal_mulai).getTime());
                
                const firstTf = tfs[0];
                let lastTf = tfs[tfs.length - 1];
                let maxEndTf = tfs.reduce((max, cur) => {
                    const maxEnd = new Date(max.tanggal_selesai || max.tanggal_mulai).getTime();
                    const curEnd = new Date(cur.tanggal_selesai || cur.tanggal_mulai).getTime();
                    return curEnd > maxEnd ? cur : max;
                }, firstTf);
                
                let desc = (firstTf.nama_sub_kegiatan || eventDesc);
                const endDateToUse = maxEndTf.tanggal_selesai || maxEndTf.tanggal_mulai;
                
                pushEvent(CONFIG.detailEvents, firstTf.tanggal_mulai, endDateToUse, desc, katId);
            }
        } else {
            let desc = eventDesc;
            pushEvent(CONFIG.detailEvents, tgl.tanggal_mulai_kegiatan, tgl.tanggal_selesai_kegiatan, desc, katId);
        }
      }
    }
  }

  for (const lb of CONFIG.liburOptions || []) {
      pushEvent(CONFIG.events, lb.start_date, lb.end_date, lb.name, 'libur');
      pushEvent(CONFIG.detailEvents, lb.start_date, lb.end_date, lb.name, 'libur');
  }

  for (const pd of CONFIG.pondasiOptions || []) {
      pushEvent(CONFIG.events, pd.start_date, pd.end_date, pd.name, 'pondasi');
      pushEvent(CONFIG.detailEvents, pd.start_date, pd.end_date, pd.name, 'pondasi');
  }
}

function refresh() {
  rebuildEvents();
  computeConflicts();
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

function computeConflicts() {
    const activeEvents = CONFIG.events.filter(e => CONFIG.kategoriEnabled?.[e.kategori] !== false);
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

function openPreview() {
  rebuildEvents();
  computeConflicts();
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

function renderConflictsTable() {
    if (!CONFIG.showConflicts) return '';
    
    if (!CONFIG.conflicts || CONFIG.conflicts.length === 0) {
        return `<div class="mt-4 p-4 text-center text-sm text-gray-500 bg-gray-50 border border-gray-200 rounded-lg">Tidak ada jadwal yang berimpit.</div>`;
    }

    const rows = CONFIG.conflicts.map(cf => {
        const eventsHtml = cf.events.map(e => `<li class="text-xs text-gray-700 mb-1">${escAttr(e)}</li>`).join('');
        return `
            <tr>
                <td class="font-medium text-sm text-gray-900 align-top">
                    ${escAttr(cf.periode)}
                </td>
                <td class="align-top">
                    <ul class="list-disc pl-4 m-0">${eventsHtml}</ul>
                </td>
            </tr>
        `;
    }).join('');

    return `
        <div class="mt-4 overflow-x-auto rounded-lg border border-gray-200">
            <table class="editor-table w-full">
                <thead>
                    <tr>
                        <th style="width:30%">Periode Berimpit</th>
                        <th>Daftar Kegiatan</th>
                    </tr>
                </thead>
                <tbody>
                    ${rows}
                </tbody>
            </table>
        </div>
    `;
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
    const search = document.getElementById('pk-search')?.value || '';
    const visiblePkIds = CONFIG.programKerjaOptions
        .filter(pk => {
            const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
            if (CONFIG.kategoriEnabled && CONFIG.kategoriEnabled[katId] === false) {
                return false;
            }
            return pk.nama_program_kerja.toLowerCase().includes(search.toLowerCase());
        })
        .map(pk => String(pk.id));

    const set = new Set(CONFIG.selectedProgramKerja.map(String));
    visiblePkIds.forEach(id => set.add(id));
    
    CONFIG.selectedProgramKerja = Array.from(set);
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
  if (search === undefined) {
      search = document.getElementById('pk-search')?.value || '';
  }
  
  const hasAnyEnabled = KATEGORI_MASTER.some(k => CONFIG.kategoriEnabled?.[k.id] !== false);
  if (!hasAnyEnabled) {
      const list = document.getElementById('pk-list');
      if (list) {
          list.innerHTML = `<div class="p-4 text-center text-xs text-gray-500">Tidak ada kategori yang dipilih</div>`;
      }
      return;
  }

  const selectedSet = new Set(CONFIG.selectedProgramKerja.map(String));
  const optionsHtml = CONFIG.programKerjaOptions
    .filter(pk => !selectedSet.has(String(pk.id)))
    .filter(pk => {
        const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
        if (CONFIG.kategoriEnabled && CONFIG.kategoriEnabled[katId] === false) {
            return false;
        }
        return pk.nama_program_kerja.toLowerCase().includes(search.toLowerCase());
    })
    .map(pk => {
        const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
        const kat = KATEGORI_MASTER.find(k => k.id === katId);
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

  const hasAnyEnabled = KATEGORI_MASTER.some(k => CONFIG.kategoriEnabled?.[k.id] !== false);
  let initialListHtml = '';

  if (!hasAnyEnabled) {
      initialListHtml = `<div class="p-4 text-center text-xs text-gray-500">Tidak ada kategori yang dipilih</div>`;
  } else {
      const availableHtml = CONFIG.programKerjaOptions
        .filter(pk => !selectedSet.has(String(pk.id)))
        .filter(pk => {
            const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
            if (CONFIG.kategoriEnabled && CONFIG.kategoriEnabled[katId] === false) {
                return false;
            }
            return true;
        })
        .map(pk => {
            const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
            const kat = KATEGORI_MASTER.find(k => k.id === katId);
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
        
      initialListHtml = availableHtml || `<div class="p-4 text-center text-xs text-gray-500">Tidak ada program kerja yang tersedia / cocok</div>`;
  }

  // Selected table rows
  const selectedList = CONFIG.programKerjaOptions.filter(pk => selectedSet.has(String(pk.id)));
  
  const rowsHtml = selectedList.length === 0 
    ? `<tr><td colspan="4" class="text-center text-gray-500 py-4">Belum ada Program Kerja yang dipilih.</td></tr>`
    : selectedList.map((pk) => {
        const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
        const kat = KATEGORI_MASTER.find(k => k.id === katId);
        const katLabel = kat ? `${kat.icon} ${kat.label}` : '—';
        
        let eventConfig = CONFIG.eventConfig?.[pk.id] || {};
        let displayName = (eventConfig.custom_name != null && eventConfig.custom_name !== '') ? eventConfig.custom_name : pk.nama_program_kerja;
        let hiddenEvents = eventConfig.hidden_events || [];
        let customChildNames = eventConfig.custom_child_names || {};

        const nameHtml = `
            <div class="font-medium text-sm text-gray-900 cursor-pointer hover:bg-amber-100 rounded px-1 -ml-1 transition-colors" 
                 title="Double-click untuk ubah nama program kerja"
                 ondblclick="editInline(this, '${pk.id}', 'project')" 
                 data-value="${escAttr(displayName)}">
                 ${escAttr(displayName)}
                 ${(eventConfig.custom_name != null && eventConfig.custom_name !== '') ? `<div class="text-[10px] text-gray-400 font-normal mt-0.5">Asli: ${escAttr(pk.nama_program_kerja)}</div>` : ''}
            </div>
        `;

        let tglLabel = '-';
        if (pk.tanggal_pelaksanaan_kegiatan && pk.tanggal_pelaksanaan_kegiatan.length > 0) {
            const dates = pk.tanggal_pelaksanaan_kegiatan.map(d => {
                const isHidden = hiddenEvents.includes(String(d.id));
                const hasChildCustomName = customChildNames[d.id] != null && customChildNames[d.id] !== '';
                const childDisplayName = hasChildCustomName ? customChildNames[d.id] : (d.nama_kegiatan || '');
                // We pass the customized name to formatEventDate so it renders correctly
                const formatted = formatEventDate({...d, nama_kegiatan: childDisplayName});
                
                const formattedHtml = `
                    <div class="cursor-pointer hover:bg-amber-100 rounded px-1 -ml-1 transition-colors"
                         title="Double-click untuk ubah nama kegiatan"
                         ondblclick="editInline(this, '${pk.id}', 'child', '${d.id}')"
                         data-value="${escAttr(childDisplayName)}">
                         ${formatted}
                         ${hasChildCustomName && d.nama_kegiatan ? `<div class="text-[10px] text-gray-400 font-normal mt-0.5">Asli: ${escAttr(d.nama_kegiatan)}</div>` : ''}
                    </div>
                `;

                if (isHidden) {
                    return `<div class="flex items-start justify-between py-1 opacity-50 bg-gray-50 px-2 rounded">
                                <div class="line-through">${formattedHtml}</div>
                                <button onclick="toggleEventChild('${pk.id}', '${d.id}')" title="Tampilkan event ini" class="text-green-600 ml-2 border border-green-200 p-1 rounded hover:bg-green-100 shrink-0 bg-white mt-1 transition-colors">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                            </div>`;
                } else {
                    return `<div class="flex items-start justify-between py-1 px-2">
                                <div>${formattedHtml}</div>
                                <button onclick="toggleEventChild('${pk.id}', '${d.id}')" title="Sembunyikan event ini" class="text-red-500 ml-2 border border-transparent p-1 rounded hover:bg-red-50 hover:border-red-200 shrink-0 bg-transparent transition-all mt-1">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>`;
                }
            }).filter(Boolean);
            tglLabel = dates.join('<div class="my-1 border-t border-gray-100"></div>');
        }

        return `
        <tr>
          <td class="align-top" style="vertical-align: top;">${nameHtml}</td>
          <td class="text-xs text-gray-700 align-top" style="vertical-align: top;">${tglLabel}</td>
          <td class="text-xs text-gray-500 align-top pt-2" style="vertical-align: top;">${katLabel}</td>
          <td class="text-center align-top pt-2" style="vertical-align: top;">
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

function editInline(el, pkId, type, tglId = null) {
    if (el.querySelector('input')) return; // already editing
    
    // Stop event propagation to avoid triggering multiple times
    window.event && window.event.stopPropagation();
    
    const currentVal = el.getAttribute('data-value');
    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'field-input !py-1 !px-2 !text-sm w-full font-medium';
    input.value = currentVal;
    input.placeholder = "Ketik nama custom...";
    
    input.onblur = function() {
        saveInlineEdit(pkId, type, tglId, this.value);
    };
    input.onkeydown = function(e) {
        if (e.key === 'Enter') this.blur();
        if (e.key === 'Escape') {
            this.value = currentVal;
            this.blur();
        }
    };
    
    // Clear content and append input
    el.innerHTML = '';
    el.appendChild(input);
    input.focus();
    // Select all text
    input.select();
}

function saveInlineEdit(pkId, type, tglId, val) {
    if (type === 'project') {
        updateEventCustomName(pkId, val);
    } else if (type === 'child') {
        updateChildCustomName(pkId, tglId, val);
    }
}

function updateEventCustomName(pkId, val) {
    if (!CONFIG.eventConfig) CONFIG.eventConfig = {};
    if (!CONFIG.eventConfig[pkId]) CONFIG.eventConfig[pkId] = {};
    
    // If empty string, consider it resetting to original name
    if (val.trim() === '') {
        delete CONFIG.eventConfig[pkId].custom_name;
    } else {
        CONFIG.eventConfig[pkId].custom_name = val;
    }
    
    markAsUnsaved();
    refresh();
}

function toggleEventChild(pkId, tglId) {
    if (!CONFIG.eventConfig) CONFIG.eventConfig = {};
    if (!CONFIG.eventConfig[pkId]) CONFIG.eventConfig[pkId] = {};
    if (!CONFIG.eventConfig[pkId].hidden_events) CONFIG.eventConfig[pkId].hidden_events = [];
    
    const arr = CONFIG.eventConfig[pkId].hidden_events;
    const idx = arr.indexOf(String(tglId));
    if (idx > -1) {
        arr.splice(idx, 1);
    } else {
        arr.push(String(tglId));
    }
    markAsUnsaved();
    refresh();
}

function updateChildCustomName(pkId, tglId, val) {
    if (!CONFIG.eventConfig) CONFIG.eventConfig = {};
    if (!CONFIG.eventConfig[pkId]) CONFIG.eventConfig[pkId] = {};
    if (!CONFIG.eventConfig[pkId].custom_child_names) CONFIG.eventConfig[pkId].custom_child_names = {};
    
    if (val.trim() === '') {
        delete CONFIG.eventConfig[pkId].custom_child_names[tglId];
    } else {
        CONFIG.eventConfig[pkId].custom_child_names[tglId] = val;
    }
    
    markAsUnsaved();
    refresh();
}

// =================== KALDIK SECTION ===================
function renderKaldik() {
  const c = CONFIG.schoolInfo;
  const events = CONFIG.events.filter((e) => CONFIG.kategoriEnabled?.[e.kategori] !== false);
  const enabledCount = KATEGORI_MASTER.filter((k) => CONFIG.kategoriEnabled?.[k.id]).length;
  const grouped = aggregateByKategori(CONFIG.events);

  // Calculate project count per category for badges
  const categoryProjectCounts = {};
  CONFIG.programKerjaOptions.forEach(pk => {
      const katId = pk.id_kategori_program_kerja ? String(pk.id_kategori_program_kerja) : 'none';
      categoryProjectCounts[katId] = (categoryProjectCounts[katId] || 0) + 1;
  });

  const kategoriList = KATEGORI_MASTER.map((k) => {
    const bucket = grouped.get(k.id) || [];
    const enabled = !!CONFIG.kategoriEnabled?.[k.id];
    const totalProjects = categoryProjectCounts[k.id] || 0;
    return `
      <label class="flex items-center gap-3 py-2.5 px-3 rounded-lg hover:bg-amber-50/50 cursor-pointer border-b border-gray-100 last:border-0 transition">
        <input type="checkbox" class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
          ${enabled ? 'checked' : ''}
          onchange="CONFIG.kategoriEnabled['${k.id}'] = this.checked; markAsUnsaved(); renderSection()">
        <span class="text-xl w-7 text-center">${k.icon}</span>
        <div class="flex-1 min-w-0">
          <div class="font-medium text-sm text-gray-900 truncate">
             ${escAttr(k.label)}
             <span class="badge ml-2">${totalProjects} Project</span>
          </div>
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
      <p class="text-xs text-gray-500 -mt-2 mb-3">
        Pilih program kerja yang akan ditampilkan di dalam kalender akademik.
      </p>
      
      <div class="bg-blue-50 text-blue-800 text-xs p-3 rounded-lg border border-blue-200 mb-4">
        <strong class="block mb-1">💡 Panduan Kustomisasi:</strong>
        <ul class="list-disc pl-4 space-y-1">
          <li><strong>Ubah Nama:</strong> Klik ganda (double-click) pada teks nama Program Kerja atau teks nama Tanggal Kegiatan untuk mengubah namanya (hanya berlaku pada kalender ini). Tekan <em>Enter</em> untuk menyimpan.</li>
          <li><strong>Sembunyikan:</strong> Klik ikon mata dicoret (<svg class="inline w-3.5 h-3.5 align-text-bottom" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>) untuk menyembunyikan jadwal anak (child) tertentu agar tidak dicetak. Klik ulang untuk menampilkannya kembali.</li>
        </ul>
      </div>

      ${renderProgramKerjaSelector()}
    </div>

    <!-- Conflicts -->
    <div class="card">
      <div class="card-title">⚠️ Potensi Jadwal Beririsan</div>
      <label class="flex items-start gap-3 cursor-pointer mb-3">
        <input type="checkbox" class="w-4 h-4 mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
          ${CONFIG.showConflicts ? 'checked' : ''}
          onchange="CONFIG.showConflicts = this.checked; markAsUnsaved(); renderSection()">
        <div class="flex-1">
          <div class="font-semibold text-sm text-gray-900">Tampilkan tabel jadwal beririsan di dokumen hasil print</div>
          <div class="text-xs text-gray-600 mt-0.5">Analisa jadwal beririsan di bawah ini akan dihitung dan ditampilkan secara otomatis.</div>
        </div>
      </label>
      ${renderConflictsTable()}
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

// =================== EXCEL EXPORT/IMPORT ===================

function formatEventDatePlain(d) {
    if (!d.tanggal_mulai_kegiatan) return '';
    
    const dStart = formatShortDate(d.tanggal_mulai_kegiatan);
    const dEnd = formatShortDate(d.tanggal_selesai_kegiatan);
    
    let s = dStart;
    if (dEnd && dEnd !== dStart) s += ' s/d ' + dEnd;

    const namaKegiatan = d.nama_kegiatan ? `${d.nama_kegiatan}\n` : '';

    const freq = parseInt(d.frekuensi);
    if (isNaN(freq) || freq === 0) {
        return `${namaKegiatan}${s}`;
    }

    const freqLabel = FREQ_MAP[freq] || 'Rutinitas';

    if (MULTI_FREQ.includes(freq) && d.tanggal_frekuensi_pelaksanaan_project && d.tanggal_frekuensi_pelaksanaan_project.length > 0) {
        let parts = d.tanggal_frekuensi_pelaksanaan_project.map(tf => {
            let ts = formatShortDate(tf.tanggal_mulai);
            let te = formatShortDate(tf.tanggal_selesai);
            if (te && te !== ts) ts += ' s/d ' + te;
            
            let subDesc = tf.nama_sub_kegiatan ? ` (${tf.nama_sub_kegiatan})` : '';
            return '• ' + ts + subDesc;
        });
        return `${namaKegiatan}[${freqLabel}]\n` + parts.join('\n');
    }

    return `${namaKegiatan}[${freqLabel}]\n${s}`;
}

function downloadXlsx() {
    if (typeof XLSX === 'undefined') {
        showToast('Library Excel belum dimuat', 'error');
        return;
    }

    const selectedList = CONFIG.selectedProgramKerja
        .map(id => CONFIG.programKerjaOptions.find(p => String(p.id) === String(id)))
        .filter(Boolean);

    if (selectedList.length === 0) {
        showToast('Tidak ada Program Kerja yang dipilih untuk diunduh', 'error');
        return;
    }

    const data = selectedList.map(pk => {
        const kat = KATEGORI_MASTER.find(k => k.id === String(pk.id_kategori_program_kerja));
        const katLabel = kat ? kat.label : '—';
        
        let tglText = '-';
        if (pk.tanggal_pelaksanaan_kegiatan && pk.tanggal_pelaksanaan_kegiatan.length > 0) {
            const datesText = pk.tanggal_pelaksanaan_kegiatan.map(d => formatEventDatePlain(d)).filter(Boolean);
            tglText = datesText.join('\n\n');
        }

        return {
            'Program Kerja': pk.nama_program_kerja,
            'Tanggal Pelaksanaan': tglText,
            'Kategori': katLabel
        };
    });

    const ws = XLSX.utils.json_to_sheet(data);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Kalender_Akademik");

    // Adjust column widths
    const wscols = [
        {wch: 40}, // Program Kerja
        {wch: 60}, // Tanggal
        {wch: 25}  // Kategori
    ];
    ws['!cols'] = wscols;

    const selectEl = document.getElementById('academic_year');
    let tahunAjaran = 'Belum_Dipilih';
    if (selectEl && selectEl.options && selectEl.options[selectEl.selectedIndex] && selectEl.value !== '') {
        tahunAjaran = selectEl.options[selectEl.selectedIndex].text.replace(/[^a-zA-Z0-9]/g, '-');
    }
    
    const now = new Date().toISOString().split('T')[0];
    const filename = `kalender-pendidikan-${tahunAjaran}-${now}.xlsx`;

    XLSX.writeFile(wb, filename);
    showToast('Spreadsheet berhasil diunduh');
}

function uploadXlsx() {
    const fileInput = document.getElementById('upload-excel');
    if (fileInput) {
        fileInput.click();
    }
}

function handleExcelUpload(event) {
    const file = event.target.files[0];
    if (!file) return;

    if (typeof XLSX === 'undefined') {
        showToast('Library Excel belum dimuat', 'error');
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        try {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, {type: 'array'});
            const firstSheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[firstSheetName];
            
            const json = XLSX.utils.sheet_to_json(worksheet, { defval: "" });
            
            let matchedCount = 0;
            const currentSelected = new Set((CONFIG.selectedProgramKerja || []).map(String));

            json.forEach(row => {
                // Find "Program Kerja" column (case-insensitive key match)
                const keys = Object.keys(row);
                const pkKey = keys.find(k => k.toLowerCase().includes('program kerja'));
                if (pkKey && row[pkKey]) {
                    const rowName = String(row[pkKey]).trim().toLowerCase();
                    
                    // Match against options
                    const match = CONFIG.programKerjaOptions.find(opt => 
                        String(opt.nama_program_kerja).trim().toLowerCase() === rowName
                    );

                    if (match && !currentSelected.has(String(match.id))) {
                        currentSelected.add(String(match.id));
                        matchedCount++;
                    }
                }
            });

            if (matchedCount > 0) {
                CONFIG.selectedProgramKerja = Array.from(currentSelected);
                markAsUnsaved();
                refresh();
                showToast(`Berhasil menambahkan ${matchedCount} program kerja dari spreadsheet`);
            } else {
                showToast('Tidak ada Program Kerja baru yang cocok dengan database', 'info');
            }
        } catch (error) {
            console.error(error);
            showToast('Gagal memproses file Excel', 'error');
        } finally {
            // Reset input so the same file can be uploaded again
            event.target.value = '';
        }
    };
    reader.readAsArrayBuffer(file);
}

// =================== INIT ===================
(function init() {
  refresh();
})();
