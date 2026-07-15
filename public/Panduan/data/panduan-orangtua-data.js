// ============================================================
// PANDUAN ORANG TUA — DATA DEFAULT
// ============================================================

const PANDUAN_DATA = {
  schoolInfo: {
    name: 'SMA Santo Yakobus',
    yayasan: 'Yayasan Santo Yakobus',
    motto: 'God Loving | Responsibility | Excellent | Adaptive & Agile | Trustworthy',
    brand: 'GREAT Yakobian',
    academic_year: '2024/2025',
    kepala_sekolah: 'Ign. Eko Hadi Purnomo, S.S.',
    coverImage: '',
    pageMargins: { top: 20, bottom: 20, left: 20, right: 20 },
  },

  pengantar: `SALAM GREAT YAKOBIAN!

SELAMAT DATANG DI TAHUN AJARAN 2024-2025!

Bapak Ibu Orang Tua yang terkasih, pertama-tama, saya ucapkan terima kasih dan apresiasi besar atas kesetiaan dan konsistensi Bapak Ibu dalam mendampingi putra-putri kita di SMA Santo Yakobus.

Panduan ini dibuat sebagai pegangan bagi kita untuk senantiasa terus bersinergi dalam visi dan frekuensi yang sama antara sekolah dan orang tua.

Akhirnya, saya mengajak kita semua untuk melihat dan membatinkan adagium klasik: Non Scholae sed vitae discimus — proses belajar tidak hanya dilakukan untuk mencari nilai di sekolah, tapi untuk "modal bernafas hidup".

Marilah kita melayani bersama, berpikir bersama, bertuturkata bersama, dan bersikap bersama dalam satu gelombang yang sama, yaitu Kemuliaan Nama Tuhan yang lebih besar. Sebab, iman tanpa perbuatan adalah mati.

Salam hangat,

Ign. Eko Hadi Purnomo
Kepala Sekolah`,

  visiMisi: {
    visi: 'Membangun komunitas pembelajar yang bertumbuh dalam iman, berkembang dalam moral, berbuah dalam ilmu dan karya, yang berlandaskan nilai-nilai Katolik dan Pancasila.',
    misi: [
      'Menyelenggarakan pendidikan yang berkualitas, relevan, kontekstual dan berkesinambungan berdasarkan nilai-nilai Katolik dan spiritualitas Santo Yakobus',
      'Menyelenggarakan pendidikan yang seimbang dalam dimensi humanitas, intelektualitas, sosialitas, dan religiositas',
      'Membangun profesionalisme para pendidik dan potensi peserta didik sesuai dengan kompetensi, adil dan bertanggung jawab',
      'Memberi kesempatan yang sama kepada mereka yang berkekurangan dan terpinggirkan untuk mendapatkan pelayanan pendidikan',
      'Meningkatkan kepedulian terhadap lingkungan hidup',
    ],
  },

  spiritualitas: `Spiritualitas Santo Yakobus menekankan pada kesederhanaan, ketangguhan iman yang diwujudkan dalam perbuatan nyata (Iman tanpa perbuatan adalah mati), serta semangat pelayanan yang tulus kepada sesama. Seluruh komunitas sekolah diundang untuk meneladani langkah hidup Santo Yakobus dalam membagikan kasih Tuhan melalui karya pendidikan sehari-hari.`,

  greatYakobian: [
    { key: 'G', title: 'GOD LOVING', desc: 'Seorang Yakobian pertama-tama digerakkan oleh nilai religius. Mencintai Tuhan mengandung makna kedekatan relasi personal dengan Tuhan, diwujudkan melalui habitus doa, refleksi harian, kegiatan bina iman serta konseling rohani.' },
    { key: 'R', title: 'RESPONSIBLE', desc: 'Totalitas dan kesungguhan untuk melakukan setiap hal dengan baik dan menyelesaikannya hingga tuntas. Tanggung jawab pada sesama, lingkungan hidup, serta bangsa dan negara.' },
    { key: 'E', title: 'EXCELLENT', desc: 'Unggul, cerdas dalam membaca tanda zaman, melakukan analisis kritis, dan mampu menelurkan ide-ide solutif. Cerdas bernalar, berbudi matang, dan memperkaya diri dengan wawasan global.' },
    { key: 'A', title: 'ADAPTIVE & AGILE', desc: 'Aktif menanggapi perubahan zaman, fleksibel/lincah, dan tangguh. Melihat perubahan sebagai peluang berinovasi.' },
    { key: 'T', title: 'TRUSTWORTHY', desc: 'Pribadi yang dapat dipercaya, jujur, dan berintegritas. Konsisten antara kata dan tindakan, mewujud dalam tindakan-tindakan produktif yang membawa kebaikan komunitas.' },
  ],

  waliKelas: [
    { kelas: 'X-1', l: 16, p: 14, jml: 30, wali: 'Anita Vera Tambun, S.Pd.' },
    { kelas: 'X-2', l: 16, p: 14, jml: 30, wali: 'Daniel Ari, S.Pd.' },
    { kelas: 'X-3', l: 15, p: 16, jml: 30, wali: 'Iqra Kharismarini, S.Pd.' },
    { kelas: 'X-4', l: 15, p: 15, jml: 30, wali: 'Sri Rejeki, S.Pd.' },
    { kelas: 'X-5', l: 15, p: 15, jml: 31, wali: 'Veronika Rena, S.Ag (Koordinator)' },
    { kelas: 'XI-1', l: 15, p: 12, jml: 27, wali: 'Emyliana Henny, S.Pd.' },
    { kelas: 'XI-2', l: 15, p: 12, jml: 27, wali: 'Reinerr Maruhum Pasaribu, S.Pd.' },
    { kelas: 'XI-3', l: 17, p: 11, jml: 28, wali: 'Sri Utami, S.Pd. (Koordinator)' },
    { kelas: 'XI-4', l: 15, p: 13, jml: 28, wali: 'Yulinar Simamora, S.Ikom' },
    { kelas: 'XII-1', l: 13, p: 15, jml: 28, wali: 'Dwi Syerra Tarigan, S.Pd.' },
    { kelas: 'XII-2', l: 13, p: 15, jml: 28, wali: 'Lienny, S.Hum. (Koordinator)' },
    { kelas: 'XII-3', l: 13, p: 15, jml: 28, wali: 'Lorenta Tobing, S.Pd' },
    { kelas: 'XII-4', l: 13, p: 15, jml: 28, wali: 'RB. Yoga Kuswandono, S.Psi' },
  ],

  tugasMengajar: [
    { nama: 'Dede Supriadi, S.Pd', tugas: 'Fisika XII', jp_x: 0, jp_xi: 0, jp_xii: 10, lintas: 0, jml: 10 },
    { nama: 'Laurentius Ferry Dwi Prasetyo, S.Pd', tugas: 'Bahasa Indonesia X', jp_x: 10, jp_xi: 0, jp_xii: 0, lintas: 0, jml: 10 },
    { nama: 'Ira Verawati S, S.Pd', tugas: 'Bahasa Indonesia X dan XII', jp_x: 5, jp_xi: 0, jp_xii: 8, lintas: 0, jml: 13 },
    { nama: 'A. Eminentia Elvi W., S.Pd, M.Ak', tugas: 'Akuntansi XI, XII', jp_x: 0, jp_xi: 9, jp_xii: 6, lintas: 0, jml: 15 },
    { nama: 'Sri Utami, S.Pd', tugas: 'Kimia XI dan XII', jp_x: 0, jp_xi: 6, jp_xii: 9, lintas: 0, jml: 15 },
    { nama: 'Emyliana Heny S, S.Pd', tugas: 'Bahasa Indonesia X and XI, Lintas Unit SMP kelas 8', jp_x: 10, jp_xi: 8, jp_xii: 0, lintas: 8, jml: 26 },
    { nama: 'Roely Bernaroelisti, S.Pd', tugas: 'Biologi X dan XI', jp_x: 10, jp_xi: 9, jp_xii: 0, lintas: 0, jml: 19 },
    { nama: 'Jhonson P. Malau, S.Pd', tugas: 'Sejarah XI dan XII', jp_x: 0, jp_xi: 8, jp_xii: 8, lintas: 0, jml: 16 },
    { nama: 'Sutriyani, S.Pd', tugas: 'Fisika X dan XI', jp_x: 10, jp_xi: 10, jp_xii: 0, lintas: 0, jml: 20 },
    { nama: 'Sri Supatmi, S.Si., M.Pd', tugas: 'Kimia X / Sciencepreneur X,XI,XII', jp_x: 10, jp_xi: 13, jp_xii: 0, lintas: 0, jml: 23 },
    { nama: 'Sri Sumardiyanto, S.T', tugas: 'Matematika Minat XI dan XII', jp_x: 0, jp_xi: 15, jp_xii: 15, lintas: 0, jml: 30 },
    { nama: 'Iqra Kharismarini, S.Pd', tugas: 'Ekonomi X, XI dan XII', jp_x: 10, jp_xi: 6, jp_xii: 9, lintas: 0, jml: 25 },
    { nama: 'Yulius Noferi Hadi, S.Pd', tugas: 'PKWU / Sciencepreneur X, XI dan XII', jp_x: 5, jp_xi: 8, jp_xii: 8, lintas: 0, jml: 21 },
    { nama: 'Anita Vera Tambun, S.Pd', tugas: 'Matematika X', jp_x: 25, jp_xi: 0, jp_xii: 0, lintas: 0, jml: 25 },
    { nama: 'RB Yoga Kuswandono, S.Psi', tugas: 'Seni Musik X, XI, XII', jp_x: 5, jp_xi: 4, jp_xii: 8, lintas: 0, jml: 17 },
    { nama: 'Sri Rejeki S.Pd', tugas: 'Bahasa Inggris X, XI / Lintas SMP', jp_x: 5, jp_xi: 4, jp_xii: 0, lintas: 10, jml: 19 },
    { nama: 'Daniel Ari Purwanto, S.Pd', tugas: 'Bahasa Inggris X dan XII', jp_x: 10, jp_xi: 0, jp_xii: 4, lintas: 0, jml: 14 },
    { nama: 'Lusia Krisbiastuti, S.Pd', tugas: 'Geografi X, XI dan XII', jp_x: 10, jp_xi: 10, jp_xii: 10, lintas: 0, jml: 30 },
    { nama: 'Amy Diaz Abitria', tugas: 'Bahasa Inggris X, XI, XII & VIII', jp_x: 5, jp_xi: 4, jp_xii: 4, lintas: 8, jml: 21 },
    { nama: 'Eko Dwi Purnomo, S.Pd', tugas: 'PJOK X dan SMP Kelas VIII', jp_x: 10, jp_xi: 0, jp_xii: 0, lintas: 8, jml: 18 },
    { nama: 'Reinner Maruhum, S.Pd', tugas: 'PJOK XI dan XII', jp_x: 0, jp_xi: 8, jp_xii: 8, lintas: 0, jml: 16 },
    { nama: 'A. Novalina, M.Pd', tugas: 'BK Kelas X', jp_x: 5, jp_xi: 0, jp_xii: 0, lintas: 0, jml: 5 },
    { nama: 'Rosaria Crisma Serina, S.Pd', tugas: 'Matematika Wajib XI dan XII', jp_x: 0, jp_xi: 8, jp_xii: 8, lintas: 0, jml: 16 },
    { nama: 'Lienny, S.Hum', tugas: 'Bahasa Mandarin X, XI dan XII', jp_x: 10, jp_xi: 8, jp_xii: 8, lintas: 0, jml: 26 },
    { nama: 'Priscilia Dianny, S.Psi', tugas: 'BK Kelas XII', jp_x: 0, jp_xi: 0, jp_xii: 4, lintas: 0, jml: 4 },
    { nama: 'Ariston Arofosa Gea, S.S', tugas: 'PABP XI; Pend. Pancasila X; PABP VII', jp_x: 10, jp_xi: 8, jp_xii: 0, lintas: 10, jml: 28 },
    { nama: 'Veronica Rena Suparanti, S.Ag', tugas: 'PABP X dan XII', jp_x: 10, jp_xi: 0, jp_xii: 8, lintas: 0, jml: 18 },
    { nama: 'Sr Winanda, HK', tugas: 'Yakobian Class', jp_x: 0, jp_xi: 0, jp_xii: 0, lintas: 0, jml: 0 },
    { nama: 'Ester Elinawati Waruwu, S.Pd', tugas: 'Kimia XI dan XII', jp_x: 0, jp_xi: 9, jp_xii: 6, lintas: 0, jml: 15 },
    { nama: 'Antonius Yonathan, S.Pd', tugas: 'Sejarah X', jp_x: 10, jp_xi: 0, jp_xii: 0, lintas: 0, jml: 10 },
    { nama: 'Lorenta Nurmauli MRT, S.Pd', tugas: 'Biologi XI dan XII', jp_x: 0, jp_xi: 6, jp_xii: 15, lintas: 0, jml: 21 },
    { nama: 'Valentinus F. Bayu K. S.Fil', tugas: 'Sosiologi XII', jp_x: 0, jp_xi: 0, jp_xii: 15, lintas: 0, jml: 15 },
    { nama: 'Dwi Syerra Tarigan, S.Pd', tugas: 'Pendidikan Pancasila XI dan XII', jp_x: 0, jp_xi: 8, jp_xii: 8, lintas: 0, jml: 16 },
    { nama: 'Yulinar Simammora, S.Kom', tugas: 'Informatika XI dan XII', jp_x: 0, jp_xi: 9, jp_xii: 15, lintas: 0, jml: 24 },
    { nama: 'Citra Kezia Estherra, S.Pd', tugas: 'BK Kelas XI', jp_x: 0, jp_xi: 4, jp_xii: 0, lintas: 0, jml: 4 },
    { nama: 'Chef Irwan & Chef Andre', tugas: 'Culinary XI, XII', jp_x: 0, jp_xi: 4, jp_xii: 4, lintas: 0, jml: 8 },
    { nama: 'Dimitri', tugas: 'Seni Tari X, XI', jp_x: 5, jp_xi: 4, jp_xii: 0, lintas: 0, jml: 9 },
  ],

  eventCategories: [
    { id: 'mpls', label: 'MPLS & Awal Tahun Pelajaran', icon: '🎒', count: 2, range: 'Juli 2024', enabled: true },
    { id: 'ph', label: 'Pekan Penilaian Harian (PH)', icon: '📝', count: 3, range: 'Sep 2024, Apr–Mei 2025', enabled: true },
    { id: 'pas', label: 'Penilaian Akhir Semester (PAS)', icon: '📑', count: 2, range: 'Nov–Des 2024, Mei–Jun 2025', enabled: true },
    { id: 'us', label: 'Ujian Sekolah Kelas XII (US)', icon: '📋', count: 3, range: 'Jan–Mar 2025', enabled: true },
    { id: 'p5', label: 'Pekan Projek Penguatan Profil Pelajar Pancasila (P5)', icon: '🛠️', count: 2, range: 'Sep 2024, Feb 2025', enabled: true },
    { id: 'retret_guru', label: 'Retret Guru', icon: '🙏', count: 5, range: 'Agu–Des 2024', enabled: true },
    { id: 'retret_siswa', label: 'Retret & Rekoleksi Peserta Didik', icon: '⛪', count: 4, range: 'Januari 2025', enabled: true },
    { id: 'humaniora', label: 'Live-In, Camping Character & Ekskursi', icon: '⛺', count: 3, range: 'Okt 2024', enabled: true },
    { id: 'ppdb', label: 'Tes PPDB', icon: '🆕', count: 5, range: 'Agu–Okt 2024', enabled: true },
    { id: 'libur', label: 'Libur Nasional & Keagamaan', icon: '🎌', count: 8, range: 'Sepanjang tahun', enabled: true },
    { id: 'religi', label: 'Perayaan & Ibadah Religi', icon: '✝️', count: 6, range: 'Sepanjang tahun', enabled: true },
    { id: 'nasional', label: 'Peringatan Hari Nasional', icon: '🇮🇩', count: 4, range: 'Agu–Nov 2024', enabled: true },
    { id: 'class_meeting', label: 'Class Meeting & SENDRATASIK', icon: '🎭', count: 2, range: 'Sep, Des 2024', enabled: true },
    { id: 'raport', label: 'Penerimaan Raport', icon: '📊', count: 4, range: 'Okt, Des, Mar, Jun', enabled: true },
    { id: 'ekskul', label: 'Ekstrakurikuler', icon: '⚽', count: 1, range: 'Mulai Agu 2024', enabled: false },
    { id: 'osis', label: 'OSIS (Seleksi, LDK, Pemilihan Ketua)', icon: '👥', count: 3, range: 'Nov 2024 – Jan 2025', enabled: true },
    { id: 'parenting', label: 'Parenting & Sosialisasi Orang Tua', icon: '👨‍👩‍👧', count: 2, range: 'Jan, Feb 2025', enabled: false },
    { id: 'rapat_guru', label: 'Rapat Guru & Temu Refleksi', icon: '👔', count: 4, range: 'Sepanjang tahun', enabled: false },
  ],

  showConflicts: true,
  conflicts: [
    {
      periode: '29–31 Agustus 2024',
      events: ['Asesmen Nasional (28–31)', 'Retret Guru Gel.2 (29–31)', 'Tes PPDB 2 (31)'],
    },
    {
      periode: '21–22 Oktober 2024',
      events: ['Libur Tengah Semester (21–23)', 'Pelatihan Kunjungan PTN Guru (21–22)'],
    },
    {
      periode: '28–30 Oktober 2024',
      events: ['Live-In Sosial Kelas XI (25–31)', 'Camping Character Kelas X (28–31)', 'Ekskursi Pancasila Kelas XII (28–30)'],
    },
    {
      periode: '13–14 Januari 2025',
      events: ['Retret Kelas XII Gel.1 (13–15)', 'Rekoleksi Kelas X (13–14)'],
    },
    {
      periode: '14–15 Januari 2025',
      events: ['Retret Kelas XII Gel.2 (15–17)', 'Rekoleksi Kelas XI (14–15)'],
    },
  ],

  jamBelajar: {
    rows: [
      { hari: 'Senin', masuk: '06.30', pulang: '15.30', ekskul: '15.30 - 17.00' },
      { hari: 'Selasa', masuk: '06.30', pulang: '15.30', ekskul: '15.30 - 17.00' },
      { hari: 'Rabu', masuk: '06.30', pulang: '15.30', ekskul: '15.30 - 17.00' },
      { hari: 'Kamis', masuk: '06.30', pulang: '15.30', ekskul: '15.30 - 17.00' },
      { hari: 'Jumat', masuk: '06.30', pulang: '14.45', ekskul: '14.45 - 16.30' },
    ],
    catatan: 'Hari Sabtu hanya digunakan jika ada kegiatan tertentu. Briefing pagi mulai pukul 06.30 dan briefing siang/doa penutup di akhir KBM.',
  },

  alokasiWaktu: {
    gasal: [
      { bulan: 'Juli', minggu: 5, te: 2, efektif: 3, kegiatan: 'Libur ATA', waktu: '' },
      { bulan: 'Agustus', minggu: 4, te: 0, efektif: 4, kegiatan: '', waktu: '' },
      { bulan: 'September', minggu: 4, te: 2, efektif: 2, kegiatan: 'PH 1 dan P5', waktu: 'minggu ke 1 dan 4' },
      { bulan: 'Oktober', minggu: 5, te: 2, efektif: 3, kegiatan: 'Libur Mid + 3 Kegiatan', waktu: 'minggu ke 4 dan 5' },
      { bulan: 'November', minggu: 4, te: 2, efektif: 2, kegiatan: 'PH 2 dan SAS', waktu: 'minggu ke 1 dan 4' },
      { bulan: 'Desember', minggu: 4, te: 4, efektif: 0, kegiatan: 'SAS, Proses Rapor & Libur', waktu: '14 Des bagi rapor' },
    ],
    genap: [
      { bulan: 'Januari', minggu: 5, te: 1, efektif: 4, kegiatan: 'libur awal tahun', waktu: 'minggu 1' },
      { bulan: 'Februari (X, XI)', minggu: 4, te: 2, efektif: 2, kegiatan: 'P5 dan PH 3', waktu: 'minggu ke 2 dan 4' },
      { bulan: 'Februari (XII)', minggu: 4, te: 1, efektif: 3, kegiatan: 'PH 3/Pra SAS', waktu: 'minggu ke 4' },
      { bulan: 'Maret (X, XI)', minggu: 4, te: 2, efektif: 2, kegiatan: 'Prakiraan SAS (US)', waktu: 'minggu ke 2 dan 3' },
      { bulan: 'Maret (XII)', minggu: 4, te: 2, efektif: 2, kegiatan: 'Prakiraan SAS (US)', waktu: 'minggu ke 2 dan 3' },
      { bulan: 'April (X, XI)', minggu: 5, te: 2, efektif: 3, kegiatan: 'Lebaran + Libur Paskah', waktu: 'minggu ke 1 dan 4' },
      { bulan: 'April (XII)', minggu: 3, te: 3, efektif: 0, kegiatan: 'UP + Lebaran + Libur Paskah', waktu: 'minggu ke 1, 2 dan 3' },
      { bulan: 'Mei (X, XI)', minggu: 4, te: 2, efektif: 2, kegiatan: 'PH 4 dan SAT', waktu: 'minggu ke 2 dan 4' },
      { bulan: 'Juni (X, XI)', minggu: 4, te: 4, efektif: 0, kegiatan: 'SAT dan persiapan Nilai', waktu: 'Kenaikan Kelas 14 Juni' },
    ],
  },

  strukturKurikulum: {
    fase_e: [
      { mapel: 'Pendidikan Agama dan Budi Pekerti', jp: 2 },
      { mapel: 'Pendidikan Pancasila dan Kewarganegaraan', jp: 2 },
      { mapel: 'Bahasa Indonesia', jp: 5 },
      { mapel: 'Matematika', jp: 5 },
      { mapel: 'IPA Terpadu (Fisika, Kimia, Biologi)', jp: 6 },
      { mapel: 'IPS Terpadu (Sosiologi, Ekonomi, Sejarah)', jp: 6 },
      { mapel: 'Geografi', jp: 2 },
      { mapel: 'Bahasa Inggris', jp: 4 },
      { mapel: 'PJOK', jp: 2 },
      { mapel: 'Informatika', jp: 2 },
      { mapel: 'Seni Musik / PKWU', jp: 2 },
      { mapel: 'Mulok: Bahasa Mandarin', jp: 3 },
      { mapel: 'Bimbingan Konseling', jp: 1 },
    ],
    fase_f: [
      { mapel: 'Pendidikan Agama dan Budi Pekerti', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Pendidikan Pancasila dan Kewarganegaraan', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Bahasa Indonesia', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Matematika', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Sejarah', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Bahasa Inggris', jp_xi: 2, jp_xii: 2 },
      { mapel: 'PJOK', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Seni (Musik/Rupa/Tari/Teater)', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Mulok: Bahasa Mandarin', jp_xi: 3, jp_xii: 3 },
      { mapel: 'Fisika / Ekonomi (Pilihan)', jp_xi: 5, jp_xii: 5 },
      { mapel: 'Kimia / Geografi (Pilihan)', jp_xi: 5, jp_xii: 5 },
      { mapel: 'Biologi / Sosiologi (Pilihan)', jp_xi: 5, jp_xii: 5 },
      { mapel: 'Matematika Lanjut / Informatika (Pilihan)', jp_xi: 5, jp_xii: 5 },
      { mapel: 'KWU / Culinary', jp_xi: 2, jp_xii: 2 },
      { mapel: 'Bimbingan Konseling', jp_xi: 1, jp_xii: 1 },
    ],
  },

  kurikulumFase: `Kriteria kenaikan kelas/fase di SMA Santo Yakobus diatur berdasarkan ketuntasan seluruh tujuan pembelajaran pada semua mata pelajaran, kehadiran minimal 90% dari hari efektif belajar, serta predikat nilai sikap baik. Siswa yang belum memenuhi kriteria kelulusan mata pelajaran wajib mengikuti program remedial sebelum penetapan kenaikan fase.`,

  sistemPenilaian: `Sistem penilaian di SMA Santo Yakobus mengacu pada Kurikulum Merdeka yang terdiri atas Penilaian Formatif dan Sumatif. Penilaian Sumatif meliputi Sumatif Harian, Sumatif Akhir Tengah Semester, dan Sumatif Akhir Semester. Nilai Akhir dilaporkan dalam skala 0-100 dan dilengkapi deskripsi ketercapaian kompetensi.`,

  kurikulumLain: `Kegiatan kokurikuler dan program pendukung kurikulum lainnya seperti pembelajaran luar kelas (field trip), kunjungan studi, dan praktikum mandiri dijadwalkan secara berkala guna melengkapi pemahaman konseptual siswa secara kontekstual.`,

  kesiswaanSipp: `Program pengembangan karakter di Sekolah Santo Yakobus dilakukan terintegrasi baik dalam pembelajaran kelas maupun aktivitas ekstrakurikuler serta kehidupan sehari-hari siswa.`,

  tataTertib: {
    kewajiban: [
      'Wajib ikut serta mendampingi proses belajar putra-putri di rumah.',
      'Wajib menjaga komunikasi aktif dengan wali kelas.',
      'Mendukung program-program sekolah dan pembiasaan GREAT Yakobian.',
    ],
    hak: [
      'Mendapatkan informasi berkala mengenai perkembangan putra-putri.',
      'Mendapatkan suasana sekolah yang aman, nyaman, dan ramah anak bagi putra-putrinya.',
    ],
    larangan: [
      'Tindakan intimidasi atau intervensi negatif terhadap proses pendidikan di sekolah.',
    ],
    sanksi: [
      'Koordinasi dan pemanggilan orang tua untuk diskusi kekeluargaan.',
    ],
  },

  pelanggaranSanksi: `Tingkat pelanggaran tata tertib diklasifikasikan menjadi tiga kategori: ringan, sedang, dan berat. Setiap tindakan pelanggaran akan dikenakan akumulasi poin negatif. Sanksi yang diberikan berkisar dari teguran lisan, surat peringatan tertulis, pembinaan khusus bersama orang tua, hingga pengembalian kepada orang tua jika melewati ambang batas poin kumulatif maksimal.`,

  poinPrestasi: `Siswa yang berpartisipasi aktif dan menorehkan prestasi dalam bidang akademis maupun non-akademis (lomba, seminar, kepengurusan OSIS/MPK) berhak mendapatkan poin prestasi positif. Akumulasi poin prestasi positif ini dapat digunakan untuk mengapresiasi siswa saat pembagian laporan hasil belajar semesteran.`,

  apresiasiLomba: `Sekolah memberikan dukungan penuh bagi siswa yang mewakili sekolah dalam kompetensi eksternal, baik berupa dispensasi belajar, bimbingan khusus dari guru pembina, maupun apresiasi berupa piagam penghargaan sekolah dan pengakuan poin prestasi positif.`,

  penghargaanSiswa: `<p><strong>BAB VII: Penetapan Penghargaan Peserta didik Berprestasi</strong></p>
<p><strong>PASAL 1<br>LATAR BELAKANG &amp; TUJUAN</strong></p>
<p>Penetapan ini dibuat sebagai bentuk apresiasi terhadap para peserta didik Sekolah Santo Yakobus yang berprestasi, baik di bidang akademik ataupun non akademik.</p>
<p>Regulasi ini dibuat sebagai bentuk penajaman dari penetapan apresiasi peserta didik berprestasi yang sudah ada dalam program “Appreciation Day” dan program “bea peserta didik peserta didik rangking pararel” setiap unit.</p>
<p>Regulasi ini ditetapkan untuk menjadi pedoman bersama bagi seluruh unit Sekolah Santo Yakobus dalam menentukan para peserta didik yang berprestasi.</p>

<p><strong>PASAL 2<br>PENERIMA PENGHARGAAN PRESTASI</strong></p>
<p>Penerima penghargaan prestasi adalah peserta didik yang terdaftar resmi sebagai peserta didik di unit TK, SD, SMP, dan SMA Santo Yakobus.</p>
<p>Penghargaan diberikan kepada peserta didik yang memenuhi kriteria yang sudah ditetapkan, baik dalam hal akademis ataupun non akademis.</p>

<p><strong>PASAL 3<br>JENIS PENGHARGAAN PRESTASI</strong></p>
<p>Ada empat jenis penghargaan yang diberikan, yaitu:</p>
<ol>
  <li>Penghargaan Prestasi Tahunan<br>Penghargaan Prestasi Tahunan akan dijelaskan pada pasal 4.</li>
  <li>Penghargaan Prestasi Kelulusan<br>Penghargaan Prestasi Akhir Jenjang akan dijelaskan pada pasal 5.</li>
  <li>Penghargaan Khusus<br>Penghargaan khusus akan dijelaskan pada pasal 6.</li>
  <li>Penghargaan “Attitude” untuk Peserta Didik TK dan Kelas Kecil<br>Penghargaan ini akan dijelaskan pada pasal 7.</li>
</ol>

<p><strong>PASAL 4<br>PENGHARGAAN PRESTASI TAHUNAN</strong></p>
<p>Penghargaan prestasi tahunan adalah penghargaan yang diberikan pada setiap tahun pelajaran. Penghargaan prestasi tahunan ini diberikan dalam kategori akademis dan non akademis.</p>
<p>Penghargaan diberikan sebanyak 1 kali dalam setiap tahun ajaran dengan melihat raihan pencapaian pada semester gasal dan semester genap tahun ajaran sebelumnya.</p>
<p>Penghargaan diberikan dalam acara seremoni pemberian penghargaan yang diadakan pada bulan Juli (pada moment Misa Pesta Nama Santo Yakobus yang juga menjadi Misa Pembuka Tahun Ajaran dan Misa Ulang Tahun Sekolah).</p>
<p>Kriteria umum penghargaan prestasi tahunan:</p>
<ul>
  <li>Memiliki nilai sikap A dan tutur kata yang baik sesuai dengan semangat GREAT Yakobian.</li>
  <li>Tidak pernah mendapatkan teguran tertulis/surat peringatan/surat pemanggilan atas pelanggaran yang dilakukan.</li>
  <li>Persentase kehadiran minimal 90% dari jumlah hari efektif belajar. Sakit, Izin dan Alpa dianggap sebagai bagian dari ketidakhadiran.</li>
</ul>
<p>Kriteria khusus penghargaan prestasi tahunan bidang akademik (khusus diperuntukkan untuk Peserta Didik SD, SMP dan SMA):</p>
<p><strong>1. Cum Laude</strong><br>Kriteria :</p>
<ol>
  <li>Nilai raport pada setiap mata pelajaran di semester gasal dan semester genap adalah minimal 88</li>
  <li>Rerata raport pada semester gasal dan semester genap adalah minimal 88</li>
  <li>Capaian rerata raport di semester genap minimal sama atau lebih besar dari capaian rerata raport di semester ganjil (Pembulatan tanpa desimal)</li>
</ol>
<p><strong>2. Magna Cum Laude</strong><br>Kriteria :</p>
<ol>
  <li>Nilai raport pada setiap mata pelajaran di semester gasal dan semester genap adalah minimal 92</li>
  <li>Rerata raport pada semester gasal dan semester genap adalah minimal 92</li>
  <li>Capaian rerata raport di semester genap minimal sama atau lebih besar dari capaian rerata raport di semester ganjil (Pembulatan tanpa desimal)</li>
</ol>
<p><strong>3. Summa Cum Laude</strong><br>Kriteria :</p>
<ol>
  <li>Nilai raport pada setiap mata pelajaran di semester gasal dan semester genap adalah minimal 95</li>
  <li>Rerata raport pada semester gasal dan semester genap adalah minimal 95</li>
  <li>Capaian rerata raport di semester genap minimal sama atau lebih besar dari capaian rerata raport di semester ganjil (Pembulatan tanpa desimal)</li>
</ol>
<p>Penghargaan prestasi non akademik dapat diberikan jika peserta didik memenuhi salah satu kriteria khusus berikut ini:</p>
<ul>
  <li>Menjadi Ketua OSIS atau Ketua Dewan Pramuka yang bertanggungjawab, dapat memberikan teladan, serta mampu membuat gerakan positif yang berdampak (khusus untuk peserta didik SMP dan SMA)</li>
  <li>Meraih 1 kali juara (3 besar) dalam kompetisi resmi yang diselenggarakan pemerintah pada minimal tingkat Kotamadya.</li>
  <li>Meraih minimal 3 kali juara (3 besar) dalam kompetisi yang diselenggarakan oleh institusi lain selain pemerintah.</li>
  <li>Membuat gerakan/program positif yang bersifat massal (umum) yang memperdalam penghayatan nilai-nilai Yakobian.</li>
</ul>

<p><strong>PASAL 5<br>PENGHARGAAN PRESTASI AKHIR JENJANG</strong></p>
<p>Penghargaan prestasi akhir jenjang adalah penghargaan yang diberikan untuk setiap angkatan jenjang terakhir di setiap unitnya (Kelas TK B, Kelas 6, Kelas 9, dan Kelas 12).</p>
<p>Penghargaan diberikan sebanyak 1 kali, yaitu pada akhir jenjang unit dalam setiap tahun ajaran dengan melihat raihan pencapaian selama 6 semester terakhir kecuali jenjang TK.</p>
<p>Penghargaan diumumkan dan diberikan dalam Acara Pelepasan/Graduation.</p>
<p>Kriteria umum penghargaan prestasi akhir jenjang:</p>
<ul>
  <li>Memiliki nilai sikap A dan tutur kata yang baik sesuai dengan semangat GREAT Yakobian.</li>
  <li>Tidak pernah mendapatkan teguran tertulis/surat peringatan/surat pemanggilan atas pelanggaran yang dilakukan.</li>
  <li>Persentase kehadiran minimal 90% dari jumlah hari efektif belajar. Sakit, Izin dan Alpa dianggap sebagai bagian dari ketidakhadiran.</li>
  <li>Nilai rerata raport selama 6 semester konsisten dan atau mengalami pertumbuhan (Rerata pembulatan tanpa desimal).</li>
</ul>
<p>Kriteria khusus penghargaan akhir jenjang di bidang akademik:</p>
<p><strong>1. Cum Laude</strong><br>Kriteria :</p>
<ol>
  <li>Nilai rerata raport setiap mata pelajaran pada 6 semester adalah minimal 88</li>
  <li>Nilai US pada setiap mata pelajaran adalah minimal 88</li>
  <li>Nilai total rerata akhir yang didapat dari rerata total raport selama 6 semester ditambah dengan rerata US adalah minimal 88</li>
</ol>
<p><strong>2. Magna Cum Laude</strong><br>Kriteria :</p>
<ol>
  <li>Nilai rerata raport setiap mata pelajaran pada 6 semester adalah minimal 92</li>
  <li>Nilai US pada setiap mata pelajaran adalah minimal 92</li>
  <li>Nilai total rerata akhir yang didapat dari rerata total raport selama 6 semester ditambah dengan rerata US adalah minimal 92</li>
</ol>
<p><strong>3. Summa Cum Laude</strong><br>Kriteria :</p>
<ol>
  <li>Nilai rerata raport setiap mata pelajaran pada 6 semester adalah minimal 95</li>
  <li>Nilai US pada setiap mata pelajaran adalah minimal 95</li>
  <li>Nilai total rerata akhir yang didapat dari rerata total raport selama 6 semester ditambah dengan rerata US adalah minimal 95</li>
</ol>
<p><strong>4. Perseverancia Award</strong><br>Diberikan kepada 3 peserta didik yang memiliki nilai teratas dari penghitungan total rerata akhir yang didapat dari rerata raport selama 6 semester ditambah dengan rerata US dengan tetap memperhatikan kriteria umum penghargaan akhir jenjang.</p>

<p><strong>PASAL 6<br>PENGHARGAAN KHUSUS</strong></p>
<p>Penghargaan Khusus adalah penghargaan yang diberikan untuk peserta didik yang berada di jenjang terakhir pada setiap unitnya (Kelas 6, Kelas 9, dan Kelas 12).</p>
<p>Penghargaan diberikan sebanyak 1 kali, yaitu pada akhir jenjang unit dalam setiap tahun ajaran dengan melihat kriteria khusus yang telah ditetapkan.</p>
<p>Penghargaan diumumkan dan diberikan dalam acara pelepasan/graduation.</p>
<p>Kriteria umum penghargaan khusus:</p>
<ul>
  <li>Memiliki sikap dan tutur kata yang baik.</li>
  <li>Tidak pernah mendapatkan teguran lisan/teguran tertulis/surat peringatan atas pelanggaran yang dilakukan.</li>
  <li>Persentase kehadiran minimal 90% dari jumlah hari efektif belajar. Sakit, Izin dan Alpa dianggap sebagai bagian dari ketidakhadiran.</li>
</ul>
<p>Kriteria Khusus Penghargaan Khusus / Non Akademik:</p>
<p><strong>1. BOANERGES Award (Award Bidang Kepemimpinan)</strong><br>Maksimal 3 orang terbaik<br>Kriteria:</p>
<ol>
  <li>Bersikap dan Bertutur Kata yang Baik</li>
  <li>Unggul dalam Kepemimpinan</li>
  <li>Aktif dalam kepengurusan OSIS atau kepengurusan dewan kerja pramuka</li>
  <li>Nilai rerata raport 6 semester minimal 80</li>
</ol>
<p><strong>2. BELLEZA Award (Award Bidang Seni)</strong><br>1 orang dari setiap kelompok ekskur seni dan literasi.<br>Kriteria:</p>
<ol>
  <li>Bersikap dan Bertutur Kata yang Baik</li>
  <li>Unggul dalam Seni dan Literasi</li>
  <li>Nilai rerata raport 6 semester minimal 80</li>
  <li>Memiliki prestasi di luar sekolah</li>
</ol>
<p><strong>3. CAMINO Award (Award Bidang Olahraga)</strong><br>1 orang per kelompok ekskur bidang olahraga.<br>Kriteria:</p>
<ol>
  <li>Bersikap dan Bertutur Kata yang Baik</li>
  <li>Unggul dalam Olahraga</li>
  <li>Nilai rerata raport 6 semester minimal 80</li>
  <li>Memiliki prestasi di luar sekolah</li>
</ol>
<p><strong>4. VERITAS Award (Award Poin Kepesertadidikan dan Keaktifan Mengikuti Kegiatan Sekolah)</strong><br>Maksimal 3 orang<br>Kriteria:</p>
<ol>
  <li>Bersikap dan Bertutur Kata yang Baik</li>
  <li>Unggul dalam Poin Kepesertadidikan</li>
  <li>Nilai rerata raport 6 semester minimal 80</li>
</ol>
<p><strong>5. COMPOSTELLA Award</strong><br>1 orang<br>Kriteria:</p>
<ol>
  <li>Memiliki kepedulian dan empati yang besar kepada lingkungan sekitar atau teman-teman.</li>
  <li>Mampu menunjukkan rasa hormat yang tinggi terhadap guru dan para peserta didik lainnya.</li>
  <li>Bersikap dan bertutur kata yang baik.</li>
  <li>Memiliki daya juang yang kuat untuk membuat perubahan nyata terhadap dirinya secara konsisten atau dirasakan komunitas.</li>
  <li>Mampu menggerakkan komunitas untuk melakukan kebaikan-kebaikan bagi sesama.</li>
</ol>
<p><strong>6. YAKOBIAN Award (Penghargaan Tertinggi)</strong><br>1 orang<br>Kriteria:</p>
<ol>
  <li>Bersikap dan Bertutur Kata yang Baik</li>
  <li>Pernah meraih penghargaan Cum Laude / Magna Cum Laude / Summa Cum Laude selama berada di satu jenjang unit yang sama.</li>
  <li>Meraih minimal 1 kali juara (3 besar) pada lomba bidang akademis selama berada di satu jenjang unit yang sama ATAU meraih minimal 1 kali juara (3 besar) pada lomba bidang non akademis selama berada di satu jenjang unit yang sama.</li>
  <li>Aktif dalam kegiatan organisasi.</li>
  <li>Memiliki jiwa kepemimpinan yang besar.</li>
  <li>Memiliki kepedulian dan empati yang besar kepada lingkungan sekitar ataupun teman-temannya.</li>
</ol>`,

  budayaSekolah: [
    { nama: 'BERKAT', full: 'BErdoa, Restu, KAta positif, Teladan', desc: 'Berdoa menjadi budaya bagi semua warga sekolah. Guru dan orang tua memberi berkat tanda salib di kening (Katolik) atau tumpang tangan, disertai kata positif sebagai dukungan dan teladan.' },
    { nama: 'ANTRI', full: 'Budaya berbaris antri', desc: 'Membiasakan peserta didik berbaris antri di kantin, lift, masuk/keluar kelas, kasir/loket, dan tempat umum. Membentuk karakter sabar, tenang, peka, peduli, dan menghargai orang lain.' },
    { nama: 'REDI', full: 'REfleksi DIri', desc: 'Refleksi tertulis untuk menata perasaan dan pikiran. Manfaat: mengatur pikiran, memecahkan masalah, meningkatkan kreativitas, membantu pengembangan diri, meningkatkan memori, membuat pribadi lebih tenang.' },
    { nama: 'ETIKET', full: 'Etiket dan Perilaku', desc: 'Sopan ramah, perhatian, menjaga perasaan, kesadaran membantu, toleransi, menguasai diri, mengendalikan emosi. PER-TOMAT: Permisi, Tolong, Maaf, Terima kasih.' },
    { nama: 'KANTIN BERESS', full: 'BErsih, Rapi, Elok, Sopan dan Sehat', desc: 'Pembiasaan disiplin menjaga kebersihan, kerapihan, keindahan dan kesehatan lingkungan kantin, serta sopan santun dalam perilaku dan tata bicara.' },
    { nama: 'SIPP', full: 'Sopan, Integritas, Peka, Peduli', desc: 'Karakter peserta didik yang sopan, berintegritas, peka dan peduli sekitar — berkelanjutan tiap jenjang. Membutuhkan dukungan guru, tenaga kependidikan, orang tua, dan masyarakat.' },
  ],

  ekstrakurikuler: [
    { nama: 'Pramuka', pembina: 'Tim Kepramukaan', jadwal: 'Sabtu' },
    { nama: 'Paduan Suara', pembina: '-', jadwal: 'Selasa' },
    { nama: 'Basket', pembina: '-', jadwal: 'Senin & Rabu' },
    { nama: 'Futsal', pembina: '-', jadwal: 'Kamis' },
    { nama: 'Modern Dance', pembina: '-', jadwal: 'Jumat' },
    { nama: 'KIR (Karya Ilmiah Remaja)', pembina: '-', jadwal: 'Rabu' },
    { nama: 'Robotika', pembina: '-', jadwal: 'Selasa' },
    { nama: 'English Club', pembina: '-', jadwal: 'Kamis' },
  ],

  perpustakaan: `<h3>VIII.A. Cara Penggunaan Sistem E-Library</h3>
<p><strong>PANDUAN AKSES E-LIB</strong></p>
<p>Yakobus e-Lib dapat diakses dengan 2 cara, yaitu dengan menggunakan aplikasi Yakobus e-Lib yang dapat diunduh di Play Store ataupun App Store, atau dengan mengetikkan URL: <a href="http://yakobuslib.aimsis.com/" target="_blank" style="color: #050F54; text-decoration: underline;">http://yakobuslib.aimsis.com/</a></p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/Qjb0GdMn/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
  <img src="https://i.ibb.co/zhD5gwNb/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb; margin-left: 8px;" onerror="this.style.display='none'" />
</div>

<p>Setelah menginstall atau mengetikkan URL, layar akan menampilkan OPAC (Online Public Access Catalog) yang berisi bibliografi atau judul buku yang tersedia di e-Lib.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/PvRrqzrG/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Anda dapat mencari buku yang diinginkan berdasarkan kata kunci tertentu dengan mengetikkan judul buku, nama pengarang, atau penerbit. Untuk penelusuran lebih lanjut dapat menekan tombol ‘Advance Search’.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/ycBJ0kX5/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Ketika sudah menemukan buku yang ingin dipinjam, klik pada gambar buku tersebut. Setelah itu akan muncul tampilan layar seperti gambar yang berisi informasi buku, jika sudah yakin ingin meminjam buku tersebut klik booking. Jika anda belum log in maka akan keluar notifikasi peringatan login seperti gambar.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/kZJFNSJ/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Silahkan log in menggunakan NIS (untuk peserta didik) atau NIK (untuk guru dan karyawan) kemudian memasukkan password yang sama dengan akun di sistem akademik AIMSIS.</p>

<div style="background: #fffbeb; border-left: 4px solid #FFD100; padding: 10px 14px; border-radius: 6px; margin: 12px 0; font-size: 12.5px;">
  <strong>*Catatan</strong><br>
  Untuk log in peserta didik, gunakan kode jenjangnya masing-masing. (kode jenjang_NIS)<br>
  Contoh:<br>
  a. TK_2654<br>
  b. SD_4694<br>
  c. SMP_3756<br>
  d. SMA_3807
</div>

<p>Jika sudah selesai log in akan muncul tampilan seperti gambar di bawah. Apabila masih gagal log in dan lupa password, silakan melapor kepada petugas perpustakaan untuk dibantu reset password.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/VWqYP6wH/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Setelah berhasil log in, klik pada buku yang ingin dipinjam, maka akan keluar tampilan layar seperti di bawah dengan tombol booking di sebelah kiri bawah yang artinya buku bisa dibooking dan bisa diambil di perpustakaan sekolah.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/hRFJQ2VP/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Setelah sukses melakukan proses booking, maka buku yang dipinjam akan masuk ke booking list. Selanjutnya buku dapat diambil di perpustakaan dengan menunjukkan booking list dari aplikasi e-Lib.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/pvwzqCM9/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Setelah petugas perpustakaan menyetujui buku yang telah dibooking, maka buku tersebut statusnya akan pindah ke borrowing. Di bagian bawah ada tanggal pengembalian.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/9kYWzCRT/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<p>Jika buku sudah selesai dibaca, harap dikembalikan kepada petugas perpustakaan. Apabila petugas perpustakaan sudah selesai melakukan proses verifikasi pengembalian, maka status buku pada aplikasi eLib akan masuk ke History. Jika belum selesai dipinjam, harap diperpanjang dengan menghubungi petugas perpustakaan sebelum batas waktu buku tersebut harus dikembalikan.</p>

<div style="text-align: center; margin: 12px 0;">
  <img src="https://i.ibb.co/gFbhwrkf/image.png" style="max-width: 100%; max-height: 220px; border-radius: 6px; border: 1px solid #e5e7eb;" onerror="this.style.display='none'" />
</div>

<h3 style="margin-top: 24px;">VIII.B. Regulasi Peminjaman dan Pengembalian Buku</h3>
<p><strong>INFORMASI LAYANAN</strong></p>
<p><strong>Jam Pelayanan / Kunjungan</strong><br>Senin - Jumat : Pukul 07.30 - 15.00 WIB</p>

<p><strong>Keanggotaan</strong></p>
<ul>
  <li>Setiap peserta didik, guru, dan karyawan Yayasan Santo Yakobus otomatis menjadi anggota Perpustakaan Sekolah Santo Yakobus.</li>
  <li>Peminjaman hanya dilayani untuk anggota perpustakaan.</li>
  <li>Kartu pelajar dan tanda pengenal guru berfungsi sebagai kartu perpustakaan.</li>
  <li>Tidak diperkenankan meminjamkan kartu anggotanya kepada orang lain.</li>
  <li>Anggota Perpustakaan Sekolah Santo Yakobus juga akan diberikan username dan password untuk dapat login di aplikasi e-Lib Yakobus.</li>
  <li>Keanggotaan ini berlaku selama menjadi peserta didik, guru, dan karyawan di Yayasan Santo Yakobus.</li>
  <li>Keanggotaan berakhir jika keluar dari Yayasan Santo Yakobus (lulus, pindah sekolah, mengundurkan diri) dan wajib mengurus surat bukti bebas pustaka sebelum mendapatkan haknya.</li>
</ul>

<p><strong>Kewajiban Anggota</strong></p>
<ul>
  <li>Setiap anggota harus taat dan patuh terhadap peraturan dan tata tertib Perpustakaan Sekolah Santo Yakobus.</li>
  <li>Pelanggaran atau penyimpangan dari peraturan dan tata tertib ini dapat dikenakan sanksi sesuai dengan kebijakan Perpustakaan Sekolah Santo Yakobus.</li>
</ul>

<p><strong>Sanksi</strong></p>
<ul>
  <li>Apabila buku dikembalikan dalam keadaan rusak, atau buku hilang, maka peminjam wajib mengganti dengan buku yang sama, atau mengganti dengan buku yang telah disepakati (apabila buku tersebut merupakan koleksi langka yang sudah tidak diterbitkan lagi).</li>
  <li>Khusus untuk peserta didik, apabila tidak mengembalikan buku hingga akhir semester atau akhir tahun ajaran, maka akan ada konsekuensi berupa penundaan pemberian laporan hasil belajar ataupun ijazah (bagi peserta didik tingkat akhir di setiap jenjangnya).</li>
</ul>

<p><strong>TATA TERTIB PERPUSTAKAAN</strong></p>
<ul>
  <li>Setiap peserta didik yang memasuki perpustakaan, barang bawaan wajib diletakkan di rak yang telah disediakan.</li>
  <li>Setiap pengunjung wajib mengisi log visitor.</li>
  <li>Tidak diperkenankan membawa makanan, minuman dan ponsel ke dalam perpustakaan. Apabila membawa ponsel harap dititipkan kepada petugas perpustakaan.</li>
  <li>Pengunjung diminta untuk menjaga ketenangan, kesopanan, dan kebersihan ruangan, serta meletakkan buku yang sudah selesai dibaca pada tempat yang telah disediakan.</li>
  <li>Petugas berhak menegur atau meminta keluar pengunjung yang melanggar tata tertib perpustakaan.</li>
</ul>

<p><strong>KETENTUAN PEMINJAMAN</strong></p>
<ul>
  <li>Setiap peserta didik, guru dan karyawan yang ingin meminjam buku dapat mengakses melalui aplikasi Yakobus e-Lib yang tersedia di Play Store maupun App Store, atau bisa diakses melalui web dengan mengetikkan url: <a href="http://www.yakobuslib.aimsis.com" target="_blank" style="color: #050F54; text-decoration: underline;">http://www.yakobuslib.aimsis.com</a></li>
  <li>Setiap buku yang dipinjam tidak dikenakan biaya apapun.</li>
  <li>Setiap peserta didik dapat meminjam buku maksimal 2 eksemplar.</li>
  <li>Setiap peminjam harus memeriksa terlebih dahulu ketersediaan buku yang akan dipinjam.</li>
  <li>Jangka waktu peminjaman untuk peserta didik adalah selama 14 hari.</li>
  <li>Jangka waktu peminjaman buku dapat diperpanjang selama 7 hari.</li>
  <li>Koleksi VCD, DVD dan Buku Referensi (Ensiklopedi, Kamus) tidak boleh dipinjam untuk dibawa pulang, tetapi boleh dipinjam untuk diputar atau dibaca di ruang perpustakaan.</li>
</ul>`,
};

const SECTIONS = [
  { id: 'cover', label: 'Halaman Cover', icon: '📕' },
  { id: 'pengantar', label: 'Pengantar Kepala Sekolah', icon: '✍️' },
  { id: 'visi_misi', label: 'BAB I. Visi Misi dan Spiritualitas Sekolah', icon: '🎯' },
  
  // BAB II Header
  { id: 'bab_ii_header', label: 'BAB II. Kalender Akademik dan Tim Pengajar', icon: '📅', isHeader: true },
  { id: 'kaldik', label: 'II.A. Kalender Akademik', icon: '📅', parent: 'bab_ii_header' },
  { id: 'tim_pengajar', label: 'II.B. Formasi Tim Pengajar', icon: '📚', parent: 'bab_ii_header' },
  { id: 'wali_kelas', label: 'II.C. Formasi Wali Kelas', icon: '👥', parent: 'bab_ii_header' },
  
  // BAB III Header
  { id: 'bab_iii_header', label: 'BAB III. Program Kurikulum', icon: '📖', isHeader: true },
  { id: 'kurikulum_struktur', label: 'III.A. Struktur Pembelajaran', icon: '📖', parent: 'bab_iii_header' },
  { id: 'jam_belajar', label: 'III.B. Jam Pembelajaran Sekolah', icon: '⏰', parent: 'bab_iii_header' },
  { id: 'kurikulum_fase', label: 'III.C. Fase pembelajaran dan Syarat Kelanjutan Fase', icon: '📈', parent: 'bab_iii_header' },
  { id: 'sistem_penilaian', label: 'III.D. Sistem Penilaian', icon: '📝', parent: 'bab_iii_header' },
  { id: 'kurikulum_lain', label: 'III.E. Lain-lain', icon: '📎', parent: 'bab_iii_header' },
  
  // BAB IV Header
  { id: 'bab_iv_header', label: 'BAB IV. Program Kesiswaan', icon: '🌱', isHeader: true },
  { id: 'kesiswaan_sipp', label: 'IV.A. PROGRAM PENGEMBANGAN KARAKTER', icon: '🌱', parent: 'bab_iv_header' },
  { id: 'ekstrakurikuler', label: 'IV.B. PROGRAM EKSTRAKURIKULER', icon: '⚽', parent: 'bab_iv_header' },
  { id: 'kokurikuler', label: 'IV.C. PROGRAM KOKURIKULER', icon: '🎒', parent: 'bab_iv_header' },
  
  { id: 'budaya_sekolah', label: 'BAB V. Budaya Sekolah: GREAT YAKOBIAN', icon: '🏆' },
  
  // BAB VI Header
  { id: 'bab_vi_header', label: 'BAB VI. Peraturan Sekolah', icon: '📋', isHeader: true },
  { id: 'peraturan_umum', label: 'VI.A. Peraturan dan Tata Tertib Sekolah', icon: '📋', parent: 'bab_vi_header' },
  { id: 'pelanggaran_sanksi', label: 'VI.B. Pelanggaran dan Sanksi', icon: '⚠️', parent: 'bab_vi_header' },
  { id: 'poin_prestasi', label: 'VI.C. Poin Prestasi', icon: '⭐', parent: 'bab_vi_header' },
  { id: 'apresiasi_lomba', label: 'VI.D. Peraturan Sistem Apresiasi Lomba dan Seminar', icon: '🎓', parent: 'bab_vi_header' },
  
  { id: 'penghargaan_siswa', label: 'BAB VII. Penetapan Penghargaan Siswa Berprestasi', icon: '🏅' },
  { id: 'perpustakaan', label: 'BAB VIII. Perpustakaan', icon: '📚' }
];
