// ============================================================
// PANDUAN GURU — KALENDER PENDIDIKAN
// Single section: II.F. Kalender Pendidikan
// Source of truth: array `events` (per baris kegiatan).
// Aggregat (count per kategori, rentang waktu) di-derive otomatis.
// ============================================================

const KATEGORI_MASTER = [
  { id: 'mpls',          label: 'MPLS & Awal Tahun Pelajaran',                                icon: '🎒'  },
  { id: 'ph',            label: 'Pekan Penilaian Harian (PH)',                                icon: '📝'  },
  { id: 'pas',           label: 'Penilaian Akhir Semester (PAS/SAS/SAT)',                     icon: '📑'  },
  { id: 'us',            label: 'Ujian Sekolah Kelas XII (US) & Asesmen Nasional',            icon: '📋'  },
  { id: 'p5',            label: 'Pekan Projek Penguatan Profil Pelajar Pancasila (P5)',       icon: '🛠️' },
  { id: 'retret_guru',   label: 'Retret Guru',                                                icon: '🙏'  },
  { id: 'retret_siswa',  label: 'Retret & Rekoleksi Peserta Didik',                           icon: '⛪'  },
  { id: 'humaniora',     label: 'Live-In, Camping Character & Ekskursi',                      icon: '⛺'  },
  { id: 'ppdb',          label: 'Tes PPDB & Psikotes',                                        icon: '🆕'  },
  { id: 'libur',         label: 'Libur Nasional, Keagamaan, & Akhir Semester',                icon: '🎌'  },
  { id: 'religi',        label: 'Perayaan & Ibadah Religi',                                   icon: '✝️'  },
  { id: 'nasional',      label: 'Peringatan Hari Nasional',                                   icon: '🇮🇩' },
  { id: 'class_meeting', label: 'Class Meeting, SENDRATASIK & EDUFAIR',                       icon: '🎭'  },
  { id: 'raport',        label: 'Penerimaan Raport',                                          icon: '📊'  },
  { id: 'ekskul',        label: 'Ekstrakurikuler',                                            icon: '⚽'  },
  { id: 'osis',          label: 'OSIS (Seleksi, LDK, Pemilihan Ketua)',                       icon: '👥'  },
  { id: 'parenting',     label: 'Parenting & Sosialisasi Orang Tua',                          icon: '👨\u200d👩\u200d👧' },
  { id: 'rapat_guru',    label: 'Rapat Guru, Refleksi & Pelatihan',                           icon: '👔'  },
];

// Heuristik klasifikasi berbasis keyword — dipakai saat seed awal & saat upload XLSX
// tanpa kolom kategori. User tetap bisa override manual di spreadsheet.
function inferKategori(desc) {
  const d = String(desc || '').toLowerCase();
  if (/mpls|masuk guru|^pot kelas|pesta nama/.test(d)) return /pesta nama/.test(d) ? 'religi' : 'mpls';
  if (/pekan ph\b|^ph\b|\bph\s*\d|pekan penilaian harian|penilaian harian/.test(d)) return 'ph';
  if (/\bpas\b|\bsas\b|\bsat\b|\bpat\b/.test(d)) return 'pas';
  if (/\bus\b|pra us|us tulis|us praktik|asesmen nasional|prakiraan sas/.test(d)) return 'us';
  if (/\bp5\b|projek p5|profil pelajar/.test(d)) return 'p5';
  if (/retret guru/.test(d)) return 'retret_guru';
  if (/retret|rekoleksi/.test(d)) return 'retret_siswa';
  if (/live.?in|camping|ekskursi(?! pancasila)|field trip|kunjungan ptn/.test(d)) return 'humaniora';
  if (/ppdb|psikotest|psikotes/.test(d)) return 'ppdb';
  if (/libur/.test(d)) return 'libur';
  if (/natal|paskah|misa|rosario|jalan salib|aksi natal|imlek|maulid|isra miraj|waisak|idul|kenaikan isa|rabu abu|aksi panggilan|pra paskah|natalan/.test(d)) return 'religi';
  if (/pramuka|hut kemerdekaan|sumpah pemuda|hardiknas|hari guru|hps|hari buruh|hari pangan|cny|perayaan natal|ekskursi pancasila/.test(d)) return /perayaan natal/.test(d) ? 'religi' : 'nasional';
  if (/class meeting|sendratasik|edufair|appreciation/.test(d)) return 'class_meeting';
  if (/raport|rapor/.test(d)) return 'raport';
  if (/osis|ldk/.test(d)) return 'osis';
  if (/parenting|sosialisasi(?! us)|orang tua|sex edu|sharing alumni/.test(d)) return 'parenting';
  if (/rapat|refleksi|pelatihan|temu refleksi|personal development/.test(d)) return 'rapat_guru';
  if (/ekskur|ekstrakurikuler/.test(d)) return 'ekskul';
  return '';
}

// Detail kalender T.A. 2024/2025 — diturunkan dari PDF acuan.
// Tiap baris = satu event. Kolom: bulan, tanggal, deskripsi, kategori.
const _RAW_DETAIL = [
  ['Juli 2024',      '8',           'Awal masuk guru'],
  ['Juli 2024',      '11-12',       'MPLS'],
  ['Juli 2024',      '20',          'POT kelas X'],
  ['Juli 2024',      '25',          'Perayaan Pesta Nama'],
  ['Juli 2024',      '27',          'POT kelas XI-XII'],

  ['Agustus 2024',   '5',           'Kegiatan Ekskur dimulai'],
  ['Agustus 2024',   '10',          'Tes PPDB 1'],
  ['Agustus 2024',   '14',          'Upacara Hari Pramuka'],
  ['Agustus 2024',   '16',          'Perayaan HUT Kemerdekaan'],
  ['Agustus 2024',   '17',          'Upacara HUT Kemerdekaan'],
  ['Agustus 2024',   '19',          'Psikotest Kelas 12'],
  ['Agustus 2024',   '22-24',       'Retret Guru Gel.1'],
  ['Agustus 2024',   '28-31',       'Asesmen Nasional'],
  ['Agustus 2024',   '29-31',       'Retret Guru Gel.2'],
  ['Agustus 2024',   '31',          'Tes PPDB 2'],

  ['September 2024', '2-13',        'Pekan PH'],
  ['September 2024', '5',           'Misa Bersama Paus (Belajar di Rumah)'],
  ['September 2024', '14',          'PM Kelas 12 dimulai, Tes PPDB 3'],
  ['September 2024', '16',          'Libur Maulid Nabi'],
  ['September 2024', '21',          'SENDRATASIK'],
  ['September 2024', '23-27',       'Pekan P5'],
  ['September 2024', '27',          'EDUFAIR + Appreciation Day'],
  ['September 2024', '28',          'Tes PPDB 4'],
  ['September 2024', '30',          'Ekskursi Luar Sekolah (Field Trip)'],

  ['Oktober 2024',   '2',           'Psikotest kelas 10'],
  ['Oktober 2024',   '5',           'Tes PPDB 5'],
  ['Oktober 2024',   '10-12',       'Retret Guru Gel.3'],
  ['Oktober 2024',   '16',          'HPS Guru Karyawan'],
  ['Oktober 2024',   '18',          'Perayaan HPS, Penerimaan Raport Midsemester'],
  ['Oktober 2024',   '21-23',       'Libur Tengah Semester'],
  ['Oktober 2024',   '21-22',       'Pelatihan Kunjungan PTN (Guru)'],
  ['Oktober 2024',   '24',          'Peringatan Sumpah Pemuda'],
  ['Oktober 2024',   '25-31',       'Live-In Sosial (Kelas XI)'],
  ['Oktober 2024',   '28-31',       'Camping Character (Kelas X)'],
  ['Oktober 2024',   '28-30',       'Ekskursi Pancasila (Kelas XII)'],

  ['November 2024',  '1',           'Hari Refleksi Kegiatan Humaniora'],
  ['November 2024',  '4',           'Pengumpulan dokumen refleksi kegiatan'],
  ['November 2024',  '6-8',         'Retret Guru Gel.4'],
  ['November 2024',  '18-22',       'Masa Seleksi Calon Pengurus OSIS'],
  ['November 2024',  '25',          'Perayaan Hari Guru'],
  ['November 2024',  '26-29',       'PAS'],

  ['Desember 2024',  '2-6',         'PAS'],
  ['Desember 2024',  '9',           'Masa Aksi Natal, Sharing Alumni, Sex Edu Kelas 10'],
  ['Desember 2024',  '10',          'Rapat Guru'],
  ['Desember 2024',  '11-13',       'Retret Guru Gel.5, LDK Calon Pengurus OSIS'],
  ['Desember 2024',  '12-13',       'Class Meeting'],
  ['Desember 2024',  '14',          'Penerimaan Raport Semester 1'],
  ['Desember 2024',  '16-17',       'Temu Refleksi Guru'],
  ['Desember 2024',  '18',          'Guru mulai libur'],
  ['Desember 2024',  '16 Des - 6 Jan', 'Libur Siswa'],
  ['Desember 2024',  '18 Des - 2 Jan', 'Libur Guru'],

  ['Januari 2025',   '1-2',         'Libur Guru'],
  ['Januari 2025',   '3',           'Guru Masuk'],
  ['Januari 2025',   '4',           'Natalan Guru'],
  ['Januari 2025',   '7',           'Peserta Didik Masuk, Masa Aksi Natal'],
  ['Januari 2025',   '7-9',         'Kampanye & Pemungutan Suara Ketua OSIS'],
  ['Januari 2025',   '10',          'Perayaan Natal Peserta Didik'],
  ['Januari 2025',   '11',          'Pertemuan Orang Tua Kelas XII (Sosialisasi US)'],
  ['Januari 2025',   '13-14',       'Rekoleksi Kelas X'],
  ['Januari 2025',   '13-15',       'Retret Kelas XII Gel.1'],
  ['Januari 2025',   '14-15',       'Rekoleksi Kelas XI'],
  ['Januari 2025',   '15-17',       'Retret Kelas XII Gel.2'],
  ['Januari 2025',   '20-24',       'Pra US kelas XII'],
  ['Januari 2025',   '27-29',       'Libur Isra Miraj + Imlek'],
  ['Januari 2025',   '30-31',       'Pra US Kelas XII'],

  ['Februari 2025',  '3-4',         'Pra US Kelas XII'],
  ['Februari 2025',  '3-7',         'Pekan P5 Kelas X-XI'],
  ['Februari 2025',  '7',           'Perayaan CNY + Misa Jumat Pertama'],
  ['Februari 2025',  '17-28',       'Pekan US Praktik Kelas XII'],
  ['Februari 2025',  '22',          'Parenting SMA'],

  ['Maret 2025',     '5',           'Misa Rabu Abu'],
  ['Maret 2025',     '10-21',       'Perkiraan US Tulis Kelas XII'],
  ['Maret 2025',     '26',          'Penerimaan Raport Tengah Semester'],
  ['Maret 2025',     '27-31',       'Libur Idul Fitri'],

  ['April 2025',     '1-4',         'Libur Idul Fitri'],
  ['April 2025',     '17-21',       'Libur Paskah'],
  ['April 2025',     '22-30',       'Pekan PH 3'],

  ['Mei 2025',       '1',           'Libur Hari Buruh'],
  ['Mei 2025',       '2',           'Upacara Hardiknas'],
  ['Mei 2025',       '10',          'Pelepasan SMA'],
  ['Mei 2025',       '12',          'Libur Waisak'],
  ['Mei 2025',       '14',          'Aksi Panggilan'],
  ['Mei 2025',       '19-28',       'PAT'],
  ['Mei 2025',       '29',          'Libur Kenaikan Isa Almasih'],

  ['Juni 2025',      '2',           'Pelatihan Personal Development'],
  ['Juni 2025',      '3',           'Class Meeting'],
  ['Juni 2025',      '6',           'Libur Idul Adha'],
  ['Juni 2025',      '9',           'Rapat Akhir Semester 2'],
  ['Juni 2025',      '10-13',       'Kegiatan Kesiswaan'],
  ['Juni 2025',      '14',          'Penerimaan Raport, Pameran Karya, Student Led Conference'],
  ['Juni 2025',      '16-30',       'Libur Akhir Tahun Peserta Didik'],
  ['Juni 2025',      '18-30',       'Libur Akhir Tahun Guru'],
];

const PANDUAN_DATA = {
  schoolInfo: {
    name: 'SMA Santo Yakobus',
    yayasan: 'Yayasan Santo Yakobus',
    academic_year: '2024/2025',
  },

  // Toggle visibility per kategori (ditampilkan di dokumen final atau tidak)
  kategoriEnabled: Object.fromEntries(KATEGORI_MASTER.map((k) => [k.id, k.id !== 'ekskul' && k.id !== 'parenting' && k.id !== 'rapat_guru'])),

  // Source of truth — tiap row = 1 event
  events: _RAW_DETAIL.map(([bulan, tanggal, deskripsi]) => ({
    bulan,
    tanggal,
    deskripsi,
    kategori: inferKategori(deskripsi),
  })),

  // Toggle bagian "Potensi Bentrok Jadwal"
  showConflicts: true,
  conflicts: [
    { periode: '29-31 Agustus 2024', events: ['Asesmen Nasional (28-31)', 'Retret Guru Gel.2 (29-31)', 'Tes PPDB 2 (31)'] },
    { periode: '21-22 Oktober 2024', events: ['Libur Tengah Semester (21-23)', 'Pelatihan Kunjungan PTN Guru (21-22)'] },
    { periode: '28-30 Oktober 2024', events: ['Live-In Sosial Kelas XI (25-31)', 'Camping Character Kelas X (28-31)', 'Ekskursi Pancasila Kelas XII (28-30)'] },
    { periode: '13-14 Januari 2025', events: ['Retret Kelas XII Gel.1 (13-15)', 'Rekoleksi Kelas X (13-14)'] },
    { periode: '14-15 Januari 2025', events: ['Retret Kelas XII Gel.2 (15-17)', 'Rekoleksi Kelas XI (14-15)'] },
  ],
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
  // "Juli 2024" -> { idx, year }
  const parts = String(bulan || '').trim().split(/\s+/);
  const name = parts[0] || '';
  const year = parseInt(parts[1] || '0', 10);
  const idx = BULAN_ORDER.indexOf(name);
  return year * 100 + (idx >= 0 ? idx : 99);
}

function shortBulan(bulan) {
  // "Agustus 2024" -> "Agu 2024"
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
  // Sort each bucket by bulan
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
