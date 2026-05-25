// ============================================================
// PANDUAN GURU — KALENDER PENDIDIKAN
// ============================================================

const L_DATA = window.LIVEWIRE_DATA || {};

// Build KATEGORI_MASTER from Livewire
// Provide a fallback icon if missing
const KATEGORI_MASTER = (L_DATA.kategoriOptions || []).map(k => ({
  id: k.id.toString(),
  label: k.kategori_program_kerja,
  icon: '📅'
}));

// Provide defaults
const PANDUAN_DATA = {
  schoolInfo: L_DATA.schoolInfo || {
    name: '',
    yayasan: '',
    academic_year: L_DATA.tahunPelajaranLabel || '',
  },

  kategoriEnabled: L_DATA.kategoriEnabled || {},
  
  // Convert selectedProgramKerja to the events structure expected by the viewer
  events: [],

  selectedProgramKerja: L_DATA.selectedProgramKerja || [],
  programKerjaOptions: L_DATA.programKerjaOptions || [],

  showConflicts: L_DATA.showConflicts ?? true,
  conflicts: [], // We might not have conflicts locally, but they are computed on the backend for printing. 
};

// Hanya satu section
const SECTIONS = [
  { id: 'kaldik', label: 'II.F. Kalender Pendidikan', icon: '📅' },
];

// ===== Helpers untuk derive aggregate =====
const BULAN_ORDER = [
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
];

function bulanSortKey(bulan) {
  const parts = String(bulan || '').trim().split(/\s+/);
  const name = parts[0] || '';
  const year = parseInt(parts[1] || '0', 10);
  const idx = BULAN_ORDER.indexOf(name);
  return year * 100 + (idx >= 0 ? idx : 99);
}

function shortBulan(bulan) {
  const parts = String(bulan || '').trim().split(/\s+/);
  const map = { Januari: 'Jan', Februari: 'Feb', Maret: 'Mar', April: 'Apr', Mei: 'Mei', Juni: 'Jun', Juli: 'Jul', Agustus: 'Agu', September: 'Sep', Oktober: 'Okt', November: 'Nov', Desember: 'Des' };
  return (map[parts[0]] || parts[0]) + (parts[1] ? ' ' + parts[1] : '');
}

function aggregateByKategori(events) {
  const map = new Map();
  for (const ev of events) {
    if (!ev.kategori) continue;
    if (!map.has(ev.kategori)) map.set(ev.kategori, []);
    map.get(ev.kategori).push(ev);
  }
  for (const arr of map.values()) {
    arr.sort((a, b) => bulanSortKey(a.bulan) - bulanSortKey(b.bulan));
  }
  return map;
}

function rangeLabel(events) {
  if (!events.length) return '';
  const sorted = [...events].sort((a, b) => bulanSortKey(a.bulan) - bulanSortKey(b.bulan));
  const first = shortBulan(sorted[0].bulan);
  const last = shortBulan(sorted[sorted.length - 1].bulan);
  return first === last ? first : first + ' - ' + last;
}
