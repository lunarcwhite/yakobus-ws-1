// =================== STATE ===================
const STORAGE_KEY = 'panduan-guru-mockup-v1';
let CONFIG = JSON.parse(JSON.stringify(PANDUAN_DATA));
let activeSection = 'cover';
let savedAt = null;

// =================== HELPERS ===================
function escAttr(s) {
  return String(s ?? '').replace(/"/g, '&quot;').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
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
  if (!ts) {
    el.textContent = 'Belum disimpan';
  } else {
    el.textContent = 'Tersimpan: ' + new Date(ts).toLocaleString('id-ID');
  }
}

// =================== ACTIONS ===================
function saveDraft() {
  const ts = new Date().toISOString();
  localStorage.setItem(STORAGE_KEY, JSON.stringify({ config: CONFIG, savedAt: ts }));
  setSavedAt(ts);
  showToast('💾 Konfigurasi tersimpan di browser');
}

function resetConfig() {
  if (!confirm('Reset semua konfigurasi ke default? Perubahan akan hilang.')) return;
  CONFIG = JSON.parse(JSON.stringify(PANDUAN_DATA));
  localStorage.removeItem(STORAGE_KEY);
  setSavedAt(null);
  refresh();
  showToast('↺ Direset ke default');
}

function exportJson() {
  const blob = new Blob([JSON.stringify(CONFIG, null, 2)], { type: 'application/json' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `panduan-guru-${CONFIG.schoolInfo.academic_year.replace('/', '-')}.json`;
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
      CONFIG = { ...JSON.parse(JSON.stringify(PANDUAN_DATA)), ...JSON.parse(ev.target.result) };
      refresh();
      showToast('📤 Konfigurasi dimuat');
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

// =================== TABLE EDITOR ===================
function tableEditor(rows, cols, onChange, opts = {}) {
  const tableId = 'tbl_' + Math.random().toString(36).slice(2, 8);
  window['_t_' + tableId] = { rows, cols, onChange };
  const headerCells = cols.map((c) => `<th>${c.label}</th>`).join('') + '<th style="width:36px"></th>';
  const rowsHtml = rows.map((row, idx) => {
    const cells = cols.map((c) => {
      const val = row[c.key] ?? '';
      const inputType = c.type === 'number' ? 'number' : 'text';
      return `<td><input type="${inputType}" value="${escAttr(val)}" onchange="updCell('${tableId}', ${idx}, '${c.key}', this.value, '${c.type || 'text'}')" /></td>`;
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
          <div class="col-span-2">
            <label class="field-label">Kepala Sekolah</label>
            <input class="field-input" value="${escAttr(c.kepala_sekolah)}" ${upd('kepala_sekolah')}>
          </div>
        </div>
      </div>

      <div class="card bg-amber-50 border-amber-200">
        <div class="text-sm font-semibold text-amber-900 mb-2">📋 Preview Cover</div>
        <div class="bg-gradient-to-br from-amber-700 to-amber-500 rounded-lg p-8 text-white text-center">
          <div class="inline-block px-4 py-1 border-2 border-white/40 rounded-full text-xs font-bold tracking-widest mb-4" id="prev-brand">${escAttr(c.brand)}</div>
          <div class="text-3xl font-extrabold tracking-widest mb-1">PANDUAN GURU</div>
          <div class="text-lg font-semibold mb-1" id="prev-name">${escAttr(c.name)}</div>
          <div class="text-sm opacity-90">TAHUN AJARAN <span id="prev-ay">${escAttr(c.academic_year)}</span></div>
        </div>
      </div>
    `;
  },

  pengantar: () => `
    <div class="card">
      <div class="card-title">✍️ A. Pengantar Kepala Sekolah</div>
      <label class="field-label">Isi Pengantar</label>
      <textarea class="field-input" rows="20" oninput="CONFIG.pengantar = this.value">${escAttr(CONFIG.pengantar)}</textarea>
      <p class="text-xs text-gray-500 mt-2">💡 Tip: Pisahkan paragraf dengan baris kosong. Akan dirender sebagai prose justified di dokumen final.</p>
    </div>
  `,

  visi_misi: () => `
    <div class="card">
      <div class="card-title">🎯 BAB I: Visi, Misi & GREAT Yakobian</div>

      <label class="field-label">I.A. Visi Sekolah</label>
      <textarea class="field-input" rows="3" oninput="CONFIG.visiMisi.visi = this.value">${escAttr(CONFIG.visiMisi.visi)}</textarea>

      <label class="field-label mt-4">I.B. Misi Sekolah <span class="text-gray-400 font-normal">(satu misi per baris)</span></label>
      <textarea class="field-input" rows="6" oninput="CONFIG.visiMisi.misi = this.value.split('\\n').filter(Boolean)">${escAttr(CONFIG.visiMisi.misi.join('\n'))}</textarea>

      <div class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900">
        <b>📌 GREAT Yakobian</b> tetap konstan: God Loving · Responsible · Excellent · Adaptive & Agile · Trustworthy.
        Deskripsi tiap nilai mengikuti standar PDF acuan dan tidak diedit dari mockup ini.
      </div>
    </div>
  `,

  wali_kelas: () => `
    <div class="card">
      <div class="card-title">👥 II.A. Formasi Wali Kelas</div>
      <p class="text-xs text-gray-500 mb-3">Daftar kelas, jumlah siswa L/P, dan wali kelas yang ditugaskan.</p>
      ${tableEditor(CONFIG.waliKelas, [
        { key: 'kelas', label: 'Kelas' },
        { key: 'l', label: 'L', type: 'number' },
        { key: 'p', label: 'P', type: 'number' },
        { key: 'jml', label: 'Jumlah', type: 'number' },
        { key: 'wali', label: 'Wali Kelas' },
      ], (rows) => CONFIG.waliKelas = rows, { addLabel: 'Tambah Kelas' })}
    </div>
  `,

  tugas_mengajar: () => `
    <div class="card">
      <div class="card-title">📚 II.B. Pembagian Tugas Mengajar</div>
      <p class="text-xs text-gray-500 mb-3">JP per level (X/XI/XII), tugas lintas unit, dan total JP per guru.</p>
      ${tableEditor(CONFIG.tugasMengajar, [
        { key: 'nama', label: 'Nama Guru' },
        { key: 'tugas', label: 'Tugas Utama' },
        { key: 'jp_x', label: 'X', type: 'number' },
        { key: 'jp_xi', label: 'XI', type: 'number' },
        { key: 'jp_xii', label: 'XII', type: 'number' },
        { key: 'lintas', label: 'Lintas', type: 'number' },
        { key: 'jml', label: 'Total', type: 'number' },
      ], (rows) => CONFIG.tugasMengajar = rows, { addLabel: 'Tambah Guru' })}
    </div>
  `,

  struktural: () => `
    <div class="card">
      <div class="card-title">🏛️ II.C. Penugasan Struktural & Khusus</div>
      ${tableEditor(CONFIG.struktural, [
        { key: 'nama', label: 'Nama Guru' },
        { key: 'tugas', label: 'Penugasan' },
      ], (rows) => CONFIG.struktural = rows, { addLabel: 'Tambah Penugasan' })}
    </div>
  `,

  target: () => {
    const items = CONFIG.target.map((t, idx) => `
      <div class="card !mb-3 bg-amber-50/40 !border-amber-200">
        <div class="flex items-center justify-between mb-3">
          <div class="font-bold text-amber-900">Target #${idx + 1}</div>
          <button onclick="CONFIG.target.splice(${idx}, 1); renderSection()" class="text-red-500 hover:text-red-700 text-sm">🗑 Hapus</button>
        </div>
        <label class="field-label">Capaian</label>
        <input class="field-input" value="${escAttr(t.capaian)}" oninput="CONFIG.target[${idx}].capaian = this.value">
        <label class="field-label mt-3">Strategi (1 per baris)</label>
        <textarea class="field-input" rows="4" oninput="CONFIG.target[${idx}].strategi = this.value.split('\\n').filter(Boolean)">${escAttr(t.strategi.join('\n'))}</textarea>
        <label class="field-label mt-3">Indikator Keberhasilan (1 per baris)</label>
        <textarea class="field-input" rows="4" oninput="CONFIG.target[${idx}].indikator = this.value.split('\\n').filter(Boolean)">${escAttr(t.indikator.join('\n'))}</textarea>
      </div>
    `).join('');
    return `
      <div class="card">
        <div class="card-title">🎖️ II.E. Target Pencapaian Tahun Ajaran</div>
        ${items}
        <button onclick="CONFIG.target.push({capaian:'',strategi:[],indikator:[]}); renderSection()" class="btn btn-secondary text-xs mt-3">+ Tambah Target</button>
      </div>
    `;
  },

  kaldik: () => {
    const cats = CONFIG.eventCategories || [];
    const enabledCount = cats.filter((c) => c.enabled).length;
    const totalEvents = cats.filter((c) => c.enabled).reduce((a, c) => a + (c.count || 0), 0);

    const rows = cats.map((c, idx) => `
      <label class="flex items-center gap-3 py-2.5 px-3 rounded-lg hover:bg-amber-50/50 cursor-pointer border-b border-gray-100 last:border-0 transition">
        <input type="checkbox" class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
          ${c.enabled ? 'checked' : ''}
          onchange="CONFIG.eventCategories[${idx}].enabled = this.checked; renderSection(); updateKaldikSummary()">
        <span class="text-xl w-7 text-center">${c.icon || '📌'}</span>
        <div class="flex-1 min-w-0">
          <div class="font-medium text-sm text-gray-900 truncate">${escAttr(c.label)}</div>
          <div class="text-xs text-gray-500 mt-0.5">${escAttr(c.range || '')}</div>
        </div>
        <span class="text-xs font-mono text-gray-500 bg-gray-100 px-2 py-0.5 rounded shrink-0">${c.count || 0} event</span>
      </label>
    `).join('');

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
        <div class="card-title">📅 II.F. Kalender Pendidikan (Tentatif)</div>
        <p class="text-xs text-gray-500 -mt-2 mb-4">Pilih kategori event yang ingin ditampilkan di dokumen. Bukan tanggal-per-tanggal, hanya ringkasan besarannya.</p>

        <div class="grid grid-cols-3 gap-3 mb-4">
          <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
            <div class="text-xs text-amber-700 font-semibold uppercase tracking-wider">Kategori Aktif</div>
            <div class="text-2xl font-bold text-amber-900 mt-1" id="stat-cats">${enabledCount} <span class="text-sm text-amber-700 font-normal">/ ${cats.length}</span></div>
          </div>
          <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
            <div class="text-xs text-amber-700 font-semibold uppercase tracking-wider">Total Event</div>
            <div class="text-2xl font-bold text-amber-900 mt-1" id="stat-events">${totalEvents}</div>
          </div>
          <div class="bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
            <div class="text-xs text-amber-700 font-semibold uppercase tracking-wider">Periode</div>
            <div class="text-sm font-bold text-amber-900 mt-2">Juli 2024 — Juni 2025</div>
          </div>
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden bg-white">
          <div class="bg-gray-50 px-3 py-2 flex items-center gap-2 border-b border-gray-200">
            <span class="text-xs font-bold text-gray-600 uppercase tracking-wider flex-1">Kategori Event</span>
            <button onclick="toggleAllKaldik(true)" class="text-xs text-amber-700 hover:text-amber-900 font-semibold">Pilih Semua</button>
            <span class="text-gray-300">·</span>
            <button onclick="toggleAllKaldik(false)" class="text-xs text-gray-600 hover:text-gray-900 font-semibold">Kosongkan</button>
          </div>
          ${rows}
        </div>

        <div class="card !mb-0 !mt-5 !p-4 bg-gradient-to-br from-red-50 to-amber-50 !border-red-200">
          <label class="flex items-start gap-3 cursor-pointer">
            <input type="checkbox" class="w-4 h-4 mt-1 rounded border-gray-300 text-amber-600 focus:ring-amber-500"
              ${CONFIG.showConflicts ? 'checked' : ''}
              onchange="CONFIG.showConflicts = this.checked; renderSection()">
            <div class="flex-1">
              <div class="font-semibold text-sm text-gray-900 flex items-center gap-2">⚠️ Tampilkan Bagian "Potensi Bentrok Jadwal"</div>
              <div class="text-xs text-gray-600 mt-0.5">Menampilkan ${(CONFIG.conflicts || []).length} periode dengan event yang berimpit di dokumen final.</div>
            </div>
          </label>
          ${CONFIG.showConflicts ? `<div class="mt-3 pt-3 border-t border-red-200">${conflicts}</div>` : ''}
        </div>
      </div>
    `;
  },

  program: () => {
    const groups = CONFIG.programKegiatan.map((g, gIdx) => `
      <div class="card !mb-3 bg-amber-50/40 !border-amber-200">
        <div class="flex items-center gap-2 mb-3">
          <input class="field-input font-bold flex-1" value="${escAttr(g.bidang)}" oninput="CONFIG.programKegiatan[${gIdx}].bidang = this.value">
          <button onclick="CONFIG.programKegiatan.splice(${gIdx}, 1); renderSection()" class="btn btn-danger">🗑</button>
        </div>
        ${tableEditor(g.items, [
          { key: 'kode', label: 'Kode' },
          { key: 'program', label: 'Program/Kegiatan' },
          { key: 'pic', label: 'PIC' },
          { key: 'waktu', label: 'Waktu Pelaksanaan' },
        ], (rows) => CONFIG.programKegiatan[gIdx].items = rows, { addLabel: 'Tambah Kegiatan' })}
      </div>
    `).join('');
    return `
      <div class="card">
        <div class="card-title">🎉 II.H. Daftar Program Kegiatan & PIC</div>
        ${groups}
        <button onclick="CONFIG.programKegiatan.push({bidang:'BIDANG BARU',items:[]}); renderSection()" class="btn btn-secondary text-xs mt-3">+ Tambah Bidang</button>
      </div>
    `;
  },

  tata_tertib: () => {
    const tt = CONFIG.tataTertib;
    return `
      <div class="card">
        <div class="card-title">📋 BAB IV: Tata Tertib & Standar Prosedur Layanan</div>
        <label class="field-label">IV.A. Kewajiban (1 per baris)</label>
        <textarea class="field-input" rows="6" oninput="CONFIG.tataTertib.kewajiban = this.value.split('\\n').filter(Boolean)">${escAttr(tt.kewajiban.join('\n'))}</textarea>
        <label class="field-label mt-4">IV.B. Hak (1 per baris)</label>
        <textarea class="field-input" rows="4" oninput="CONFIG.tataTertib.hak = this.value.split('\\n').filter(Boolean)">${escAttr(tt.hak.join('\n'))}</textarea>
        <label class="field-label mt-4">IV.C. Larangan (1 per baris)</label>
        <textarea class="field-input" rows="5" oninput="CONFIG.tataTertib.larangan = this.value.split('\\n').filter(Boolean)">${escAttr(tt.larangan.join('\n'))}</textarea>
        <label class="field-label mt-4">IV.D. Sanksi (1 per baris)</label>
        <textarea class="field-input" rows="4" oninput="CONFIG.tataTertib.sanksi = this.value.split('\\n').filter(Boolean)">${escAttr(tt.sanksi.join('\n'))}</textarea>
      </div>
    `;
  },

  kurikulum: () => `
    <div class="card">
      <div class="card-title">📖 BAB III: Program Kurikulum</div>

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-2 mb-2">III.A. Alokasi Waktu — Semester Gasal</div>
      ${tableEditor(CONFIG.alokasiWaktu.gasal, [
        { key: 'bulan', label: 'Bulan' },
        { key: 'minggu', label: 'Minggu', type: 'number' },
        { key: 'te', label: 'TE', type: 'number' },
        { key: 'efektif', label: 'Efektif', type: 'number' },
        { key: 'kegiatan', label: 'Kegiatan' },
        { key: 'waktu', label: 'Waktu' },
      ], (rows) => CONFIG.alokasiWaktu.gasal = rows)}

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">III.A. Alokasi Waktu — Semester Genap</div>
      ${tableEditor(CONFIG.alokasiWaktu.genap, [
        { key: 'bulan', label: 'Bulan' },
        { key: 'minggu', label: 'Minggu', type: 'number' },
        { key: 'te', label: 'TE', type: 'number' },
        { key: 'efektif', label: 'Efektif', type: 'number' },
        { key: 'kegiatan', label: 'Kegiatan' },
        { key: 'waktu', label: 'Waktu' },
      ], (rows) => CONFIG.alokasiWaktu.genap = rows)}

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">III.B. Struktur Kurikulum — Fase E (Kelas X)</div>
      ${tableEditor(CONFIG.strukturKurikulum.fase_e, [
        { key: 'mapel', label: 'Mata Pelajaran' },
        { key: 'jp', label: 'JP/Minggu', type: 'number' },
      ], (rows) => CONFIG.strukturKurikulum.fase_e = rows)}

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">III.B. Struktur Kurikulum — Fase F (Kelas XI & XII)</div>
      ${tableEditor(CONFIG.strukturKurikulum.fase_f, [
        { key: 'mapel', label: 'Mata Pelajaran' },
        { key: 'jp_xi', label: 'JP XI', type: 'number' },
        { key: 'jp_xii', label: 'JP XII', type: 'number' },
      ], (rows) => CONFIG.strukturKurikulum.fase_f = rows)}
    </div>
  `,

  jam_belajar: () => `
    <div class="card">
      <div class="card-title">⏰ III.C. Jam Masuk-Pulang & Jam Belajar</div>
      ${tableEditor(CONFIG.jamBelajar.rows, [
        { key: 'hari', label: 'Hari' },
        { key: 'masuk', label: 'Jam Masuk' },
        { key: 'pulang', label: 'Jam Pulang' },
        { key: 'ekskul', label: 'Ekstrakurikuler' },
      ], (rows) => CONFIG.jamBelajar.rows = rows, { addLabel: 'Tambah Hari' })}
      <label class="field-label mt-4">Catatan Tambahan</label>
      <textarea class="field-input" rows="3" oninput="CONFIG.jamBelajar.catatan = this.value">${escAttr(CONFIG.jamBelajar.catatan)}</textarea>
    </div>
  `,

  p5: () => `
    <div class="card">
      <div class="card-title">🛠️ III.G. Projek Penguatan Profil Pelajar Pancasila (P5)</div>

      <label class="field-label">1. Konsep Dasar (1 per baris)</label>
      <textarea class="field-input" rows="5" oninput="CONFIG.p5.konsep = this.value.split('\\n').filter(Boolean)">${escAttr(CONFIG.p5.konsep.join('\n'))}</textarea>

      <label class="field-label mt-4">2. Dimensi Profil Pelajar Pancasila (1 per baris)</label>
      <textarea class="field-input" rows="6" oninput="CONFIG.p5.dimensi = this.value.split('\\n').filter(Boolean)">${escAttr(CONFIG.p5.dimensi.join('\n'))}</textarea>

      <label class="field-label mt-4">3. Tema Utama P5 (1 per baris)</label>
      <textarea class="field-input" rows="7" oninput="CONFIG.p5.tema_utama = this.value.split('\\n').filter(Boolean)">${escAttr(CONFIG.p5.tema_utama.join('\n'))}</textarea>

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">4. Kelompok Mata Pelajaran P5</div>
      ${tableEditor(CONFIG.p5.kelompok_mapel, [
        { key: 'kelas', label: 'Kelas' },
        { key: 'proyek1', label: 'Proyek 1' },
        { key: 'proyek2', label: 'Proyek 2' },
        { key: 'proyek3', label: 'Proyek 3' },
      ], (rows) => CONFIG.p5.kelompok_mapel = rows)}

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">5. Koordinator P5</div>
      ${tableEditor(CONFIG.p5.koordinator, [
        { key: 'kelas', label: 'Kelas' },
        { key: 'proyek1', label: 'Koord Proyek 1' },
        { key: 'proyek2', label: 'Koord Proyek 2' },
        { key: 'proyek3', label: 'Koord Proyek 3' },
      ], (rows) => CONFIG.p5.koordinator = rows)}

      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mt-6 mb-2">6. Kriteria Ketuntasan P5</div>
      ${tableEditor(CONFIG.p5.ketuntasan, [
        { key: 'interval', label: 'Interval' },
        { key: 'kriteria', label: 'Kriteria' },
        { key: 'tindak', label: 'Tindak Lanjut' },
      ], (rows) => CONFIG.p5.ketuntasan = rows)}
    </div>
  `,

  kesiswaan: () => `
    <div class="card">
      <div class="card-title">🎒 BAB IV: Program Kesiswaan</div>
      <div class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Daftar Ekstrakurikuler</div>
      ${tableEditor(CONFIG.ekstrakurikuler, [
        { key: 'nama', label: 'Nama Ekstrakurikuler' },
        { key: 'pembina', label: 'Pembina' },
        { key: 'jadwal', label: 'Jadwal' },
      ], (rows) => CONFIG.ekstrakurikuler = rows, { addLabel: 'Tambah Ekstrakurikuler' })}
    </div>
  `,

  budaya: () => `
    <div class="card">
      <div class="card-title">🌱 IV.C. Budaya Sekolah</div>
      ${tableEditor(CONFIG.budayaSekolah, [
        { key: 'nama', label: 'Nama Budaya' },
        { key: 'full', label: 'Kepanjangan' },
        { key: 'desc', label: 'Deskripsi' },
      ], (rows) => CONFIG.budayaSekolah = rows, { addLabel: 'Tambah Budaya' })}
    </div>
  `,
};

function toggleAllKaldik(enabled) {
  (CONFIG.eventCategories || []).forEach((c) => { c.enabled = !!enabled; });
  renderSection();
}

function updateKaldikSummary() {
  const cats = CONFIG.eventCategories || [];
  const enabledCount = cats.filter((c) => c.enabled).length;
  const totalEvents = cats.filter((c) => c.enabled).reduce((a, c) => a + (c.count || 0), 0);
  const elCats = document.getElementById('stat-cats');
  const elEvents = document.getElementById('stat-events');
  if (elCats) elCats.innerHTML = `${enabledCount} <span class="text-sm text-amber-700 font-normal">/ ${cats.length}</span>`;
  if (elEvents) elEvents.textContent = totalEvents;
}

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
      setSavedAt(ts);
    }
  } catch (e) {
    console.warn('Restore failed:', e);
  }
  refresh();
})();
