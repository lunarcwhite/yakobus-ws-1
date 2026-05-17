// ============================================================
// PANDUAN GURU — DATA DEFAULT
// Semua data di-extract dari PDF acuan (PANDUAN GURU SMA T.A.2024-2025.pdf)
// ============================================================

const PANDUAN_DATA = {
  schoolInfo: {
    name: 'SMA Santo Yakobus',
    yayasan: 'Yayasan Santo Yakobus',
    motto: 'God Loving | Responsibility | Excellent | Adaptive & Agile | Trustworthy',
    brand: 'Yakobian',
    academic_year: '2024/2025',
    kepala_sekolah: 'Ign. Eko Hadi Purnomo, S.S.',
  },

  pengantar: `SALAM GREAT YAKOBIAN!

SELAMAT DATANG DI TAHUN AJARAN 2024-2025!

Bapak Ibu yang terkasih, pertama-tama, saya ucapkan terima kasih dan apresiasi besar atas kesetiaan dan konsistensi Bapak Ibu dalam menjalankan komitmen yang besar sebagai seorang guru di SMA Santo Yakobus.

Menjadi seorang guru bukanlah hal yang mudah. Ada begitu banyak kerikil dan batu besar yang menjadi tantangan seorang guru dalam menjalankan tugasnya. Bukanlah "benda mati" yang ditangani oleh seorang guru, melainkan sosok pribadi manusia, yang akan menemukan dan mencipta benda-benda mati itu sendiri.

Panduan ini dibuat sebagai pegangan bagi kita untuk senantiasa terus bergerak mendampingi para peserta didik dalam visi dan frekuensi yang sama.

Akhirnya, saya mengajak kita semua untuk melihat dan membatinkan adagium klasik: Non Scholae sed vitae discimus — proses belajar tidak hanya dilakukan untuk mencari nilai di sekolah, tapi untuk "modal bernafas hidup". Karenanya, sebagai seorang guru, sudah selayaknyalah kita harus terus mau "mengupgrade diri" untuk memperluas wawasan kita. "Keguruan" seorang guru akan mati saat ia berhenti belajar.

Marilah kita melayani bersama, berpikir bersama, bertuturkata bersama, dan bersikap bersama dalam satu gelombang yang sama, yaitu Kemuliaan Nama Tuhan yang lebih besar. Sebab, iman tanpa perbuatan adalah mati.

Salam hangat,

Ign. Eko Hadi Purnomo
Kepala Sekolah`,

  visiMisi: {
    visi: 'Membangun komunitas pembelajar yang bertumbuh dalam iman, berkembang dalam moral, berbuah dalam ilmu dan karya, yang berlandaskan nilai-nilai Katolik dan Pancasila.',
    misi: [
      'Menyelenggarakan pendidikan yang berkualitas, relevan, kontekstual dan berkesinambungan berdasarkan nilai-nilai Katolik dan spiritualitas Santo Yakobus',
      'Menyelenggarakan pendidikan yang seimbang dalam dimensi humanitas, intelektualitas, sosialitas, dan religiositas',
      'Membangun profesionalisme para pendidik dan potensi peserta didik sesuai dengan kompetensi, adil dan bertangggung jawab',
      'Memberi kesempatan yang sama kepada mereka yang berkekurangan dan terpinggirkan untuk mendapatkan pelayanan pendidikan',
      'Meningkatkan kepedulian terhadap lingkungan hidup',
    ],
  },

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
    { nama: 'Emyliana Heny S, S.Pd', tugas: 'Bahasa Indonesia X dan XI, Lintas Unit SMP kelas 8', jp_x: 10, jp_xi: 8, jp_xii: 0, lintas: 8, jml: 26 },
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

  struktural: [
    { nama: 'Eko Hadi Purnomo, S.S.', tugas: 'Kepala Sekolah' },
    { nama: 'Dede Supriadi, S.Pd.', tugas: 'Wakil Kepala Sekolah Bidang Kurikulum' },
    { nama: 'Laurentius Ferry Dwi Prasetyo, S.Pd.', tugas: 'Wakil Kepala Sekolah Bidang Kesiswaan' },
    { nama: 'Ira Verawati S, S.Pd.', tugas: 'Wakil Kepala Sekolah Bidang Sarana Prasarana' },
    { nama: 'Roely Bernaroelisti, S.Pd.', tugas: 'STAF Wakil Kepala Sekolah Bidang Kesiswaan' },
    { nama: 'Valentinus Bayu Kurniawan, S.Fil', tugas: 'STAF Wakil Kepala Sekolah Bidang Kesiswaan' },
    { nama: 'Sr. Winanda, HK', tugas: 'STAF Wakasis (Penanggung Jawab Kerohanian Unit)' },
    { nama: 'Sri Supatmi, M.Pd.', tugas: 'STAF Wakil Kepala Sekolah Bidang Kurikulum' },
    { nama: 'Rosaria Crisma Serina, S.Pd.', tugas: 'STAF Wakil Kepala Sekolah Bidang Kurikulum' },
    { nama: 'Paskalis Tri Pujianto, Amd', tugas: 'STAF Wakil Kepala Sekolah Bidang Sarana Prasarana' },
  ],

  target: [
    {
      capaian: 'Menjadi Sekolah yang BERKARAKTER GREAT Yakobian.',
      strategi: [
        'Penguatan konsistensi internalisasi nilai-nilai GREAT dalam dinamika keseharian dan pembelajaran di kelas.',
        'Guru dan karyawan memiliki etos kerja dan soliditas yang mantap.',
        'Penerapan sistem poin positif.',
        'Penerapan refleksi harian bagi seluruh siswa dan para guru.',
      ],
      indikator: [
        '0% kasus mencontek',
        '100% guru mengikuti SOP',
        '100% guru disiplin dalam waktu',
        'Perlakuan sama dalam penerapan sistem poin positif',
        'Tingkat pelanggaran menurun setiap bulannya',
        '100% siswa dan guru menulis refleksi harian',
        '100% guru memberikan feedback atas refleksi siswa',
      ],
    },
    {
      capaian: 'Menjadi sekolah yang ramah dan bersahabat.',
      strategi: [
        'Peningkatan layanan kepada para siswa dan orang tua.',
        'Setiap guru terbuka untuk menyapa dan mendengarkan pergulatan siswa.',
        'Bersikap obyektif dan berfokus pada akar masalah.',
        'Bersikap Anti Bullying, baik fisik maupun non fisik.',
      ],
      indikator: [
        'Guru merespon cepat dan tepat setiap pertanyaan dan keluhan',
        'Program "Keluarga KUDUS" 100% berjalan',
        'Tidak "bergibah" tentang keburukan siswa, orang tua atau rekan',
        '100% guru dan siswa berkata dan bersikap santun, baik, dan benar',
      ],
    },
    {
      capaian: 'Menjadi sekolah yang eksploratif dan inovatif.',
      strategi: [
        'Menyuburkan nilai kreativitas dan inovasi dalam pembelajaran serta terbuka pada hal-hal baru.',
        'Membuka diri pada kemitraan eksternal.',
        'Revitalisasi Akun Medsos Sekolah.',
      ],
      indikator: [
        'Setiap guru/rumpun MGMP menciptakan 1 inovasi pembelajaran tiap semester',
        'Terjalinnya MOU dengan Universitas dan SMP-SMP calon feeder',
        'Medsos (Instagram + Youtube) hidup',
      ],
    },
  ],

  // Kalender Pendidikan ditampilkan sebagai ringkasan kategori (bukan tanggal per tanggal).
  // `enabled` = tampil di dokumen final, `count` = jumlah event di kategori, `range` = rentang waktu agregat.
  eventCategories: [
    { id: 'mpls',         label: 'MPLS & Awal Tahun Pelajaran', icon: '🎒', count: 2,  range: 'Juli 2024',                enabled: true },
    { id: 'ph',           label: 'Pekan Penilaian Harian (PH)', icon: '📝', count: 3,  range: 'Sep 2024, Apr–Mei 2025',   enabled: true },
    { id: 'pas',          label: 'Penilaian Akhir Semester (PAS)', icon: '📑', count: 2, range: 'Nov–Des 2024, Mei–Jun 2025', enabled: true },
    { id: 'us',           label: 'Ujian Sekolah Kelas XII (US)',  icon: '📋', count: 3,  range: 'Jan–Mar 2025',             enabled: true },
    { id: 'p5',           label: 'Pekan Projek Penguatan Profil Pelajar Pancasila (P5)', icon: '🛠️', count: 2, range: 'Sep 2024, Feb 2025', enabled: true },
    { id: 'retret_guru',  label: 'Retret Guru',                  icon: '🙏', count: 5,  range: 'Agu–Des 2024',             enabled: true },
    { id: 'retret_siswa', label: 'Retret & Rekoleksi Peserta Didik', icon: '⛪', count: 4, range: 'Januari 2025',            enabled: true },
    { id: 'humaniora',    label: 'Live-In, Camping Character & Ekskursi', icon: '⛺', count: 3, range: 'Okt 2024',         enabled: true },
    { id: 'ppdb',         label: 'Tes PPDB',                     icon: '🆕', count: 5,  range: 'Agu–Okt 2024',             enabled: true },
    { id: 'libur',        label: 'Libur Nasional & Keagamaan',   icon: '🎌', count: 8,  range: 'Sepanjang tahun',          enabled: true },
    { id: 'religi',       label: 'Perayaan & Ibadah Religi',     icon: '✝️',  count: 6,  range: 'Sepanjang tahun',          enabled: true },
    { id: 'nasional',     label: 'Peringatan Hari Nasional',     icon: '🇮🇩', count: 4,  range: 'Agu–Nov 2024',             enabled: true },
    { id: 'class_meeting',label: 'Class Meeting & SENDRATASIK',  icon: '🎭', count: 2,  range: 'Sep, Des 2024',            enabled: true },
    { id: 'raport',       label: 'Penerimaan Raport',            icon: '📊', count: 4,  range: 'Okt, Des, Mar, Jun',       enabled: true },
    { id: 'ekskul',       label: 'Ekstrakurikuler',              icon: '⚽', count: 1,  range: 'Mulai Agu 2024',           enabled: false },
    { id: 'osis',         label: 'OSIS (Seleksi, LDK, Pemilihan Ketua)', icon: '👥', count: 3, range: 'Nov 2024 – Jan 2025', enabled: true },
    { id: 'parenting',    label: 'Parenting & Sosialisasi Orang Tua', icon: '👨\u200d👩\u200d👧', count: 2, range: 'Jan, Feb 2025', enabled: false },
    { id: 'rapat_guru',   label: 'Rapat Guru & Temu Refleksi',   icon: '👔', count: 4,  range: 'Sepanjang tahun',          enabled: false },
  ],

  // Toggle tampilkan bagian "Potensi Bentrok Jadwal" di dokumen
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

  // (legacy) detail per bulan masih dipertahankan untuk kebutuhan download PDF master,
  // tapi tidak dirender lagi di editor/preview.
  _kaldikDetail: [
    { bulan: 'Juli 2024', notes: [
      { tgl: '8', desc: 'Awal masuk guru' },
      { tgl: '11-12', desc: 'MPLS' },
      { tgl: '25', desc: 'Perayaan Pesta Nama' },
      { tgl: '20', desc: 'POT kelas X' },
      { tgl: '27', desc: 'POT kelas XI-XII' },
    ]},
    { bulan: 'Agustus 2024', notes: [
      { tgl: '5', desc: 'Kegiatan Ekskur dimulai' },
      { tgl: '10', desc: 'Tes PPDB 1' },
      { tgl: '14', desc: 'Upacara Hari Pramuka' },
      { tgl: '16', desc: 'Perayaan HUT Kemerdekaan' },
      { tgl: '17', desc: 'Upacara HUT Kemerdekaan' },
      { tgl: '19', desc: 'Psikotest Kelas 12' },
      { tgl: '22-24', desc: 'Retret Guru Gel.1' },
      { tgl: '28-31', desc: 'Assesmen Nasional' },
      { tgl: '29-31', desc: 'Retret Guru Gel.2' },
      { tgl: '31', desc: 'Tes PPDB 2' },
    ]},
    { bulan: 'September 2024', notes: [
      { tgl: '2-13', desc: 'Pekan PH' },
      { tgl: '5', desc: 'Misa Bersama Paus (Belajar di Rumah)' },
      { tgl: '14', desc: 'PM Kelas 12 dimulai, Tes PPDB 3' },
      { tgl: '16', desc: 'Libur Maulid Nabi' },
      { tgl: '21', desc: 'SENDRATASIK' },
      { tgl: '23-27', desc: 'Pekan P5' },
      { tgl: '27', desc: 'EDUFAIR + Appreciation Day' },
      { tgl: '28', desc: 'Tes PPDB 4' },
      { tgl: '30', desc: 'Ekskursi Luar Sekolah (Field Trip)' },
    ]},
    { bulan: 'Oktober 2024', notes: [
      { tgl: '2', desc: 'Psikotest kelas 10' },
      { tgl: '5', desc: 'Tes PPDB 5' },
      { tgl: '10-12', desc: 'Retret Guru Gel.3' },
      { tgl: '16', desc: 'HPS GURU KARYAWAN' },
      { tgl: '18', desc: 'Perayaan HPS, Penerimaan Raport Midsemester' },
      { tgl: '21-23', desc: 'Libur Tengah Semester' },
      { tgl: '21-22', desc: 'Pelatihan Kunjungan PTN (Guru)' },
      { tgl: '24', desc: 'Peringatan Sumpah Pemuda' },
      { tgl: '25-31', desc: 'Live-In Sosial (Kelas XI)' },
      { tgl: '28-31', desc: 'Camping Character (Kelas X)' },
      { tgl: '28-30', desc: 'Ekskursi Pancasila (Kelas XII)' },
    ]},
    { bulan: 'November 2024', notes: [
      { tgl: '1', desc: 'Hari Refleksi Kegiatan Humaniora' },
      { tgl: '4', desc: 'Pengumpulan dokumen refleksi kegiatan' },
      { tgl: '6-8', desc: 'Retret Guru Gel.4' },
      { tgl: '18-22', desc: 'Masa Seleksi Calon Pengurus OSIS' },
      { tgl: '25', desc: 'Perayaan Hari Guru' },
      { tgl: '26-29', desc: 'PAS' },
    ]},
    { bulan: 'Desember 2024', notes: [
      { tgl: '2-6', desc: 'PAS' },
      { tgl: '9', desc: 'Masa Aksi Natal, Sharing Alumni, Sex Edu Kelas 10' },
      { tgl: '10', desc: 'Rapat Guru' },
      { tgl: '11-13', desc: 'Retret Guru Gel.5, LDK Calon Pengurus OSIS' },
      { tgl: '12-13', desc: 'Class Meeting' },
      { tgl: '14', desc: 'Penerimaan Raport Semester 1' },
      { tgl: '16-17', desc: 'Temu Refleksi Guru' },
      { tgl: '18', desc: 'Guru mulai libur' },
      { tgl: '16 Des - 6 Jan', desc: 'Libur Siswa' },
      { tgl: '18 Des - 2 Jan', desc: 'Libur Guru' },
    ]},
    { bulan: 'Januari 2025', notes: [
      { tgl: '1-2', desc: 'Libur Guru' },
      { tgl: '3', desc: 'Guru Masuk' },
      { tgl: '4', desc: 'NATALAN GURU' },
      { tgl: '7', desc: 'PESERTA DIDIK MASUK, Masa Aksi Natal' },
      { tgl: '7-9', desc: 'Kampanye & Pemungutan Suara Ketua OSIS' },
      { tgl: '10', desc: 'Perayaan Natal Peserta Didik' },
      { tgl: '11', desc: 'Pertemuan Orang Tua Kelas XII (Sosialisasi US)' },
      { tgl: '13-15', desc: 'Retret Kelas XII Gel.1' },
      { tgl: '15-17', desc: 'Retret Kelas XII Gel.2' },
      { tgl: '13-14', desc: 'Rekoleksi Kelas X' },
      { tgl: '14-15', desc: 'Rekoleksi Kelas XI' },
      { tgl: '20-24', desc: 'Pra US kelas XII' },
      { tgl: '27-29', desc: 'Libur Isra Miraj + Imlek' },
      { tgl: '30-31', desc: 'Pra US Kelas XII' },
    ]},
    { bulan: 'Februari 2025', notes: [
      { tgl: '3-4', desc: 'Pra US Kelas XII' },
      { tgl: '3-7', desc: 'Pekan P5 Kelas X-XI' },
      { tgl: '7', desc: 'Perayaan CNY + Misa Jumat Pertama' },
      { tgl: '17-28', desc: 'Pekan US Praktik Kelas XII' },
      { tgl: '22', desc: 'Parenting SMA' },
    ]},
    { bulan: 'Maret 2025', notes: [
      { tgl: '5', desc: 'Misa Rabu Abu' },
      { tgl: '10-21', desc: 'Perkiraan US Tulis Kelas XII' },
      { tgl: '26', desc: 'Penerimaan Raport Tengah Semester' },
      { tgl: '27-31', desc: 'Libur Idul Fitri' },
    ]},
    { bulan: 'April 2025', notes: [
      { tgl: '1-4', desc: 'Libur Idul Fitri' },
      { tgl: '17-21', desc: 'Libur Paskah' },
      { tgl: '22-30', desc: 'Pekan PH 3' },
    ]},
    { bulan: 'Mei 2025', notes: [
      { tgl: '1', desc: 'Libur Hari Buruh' },
      { tgl: '2', desc: 'Upacara Hardiknas' },
      { tgl: '10', desc: 'Pelepasan SMA' },
      { tgl: '12', desc: 'Libur Waisak' },
      { tgl: '14', desc: 'Aksi Panggilan' },
      { tgl: '19-28', desc: 'PAT' },
      { tgl: '29', desc: 'Libur Kenaikan Isa Almasih' },
    ]},
    { bulan: 'Juni 2025', notes: [
      { tgl: '2', desc: 'Pelatihan Personal Development' },
      { tgl: '3', desc: 'Class Meeting' },
      { tgl: '6', desc: 'Libur Idul Adha' },
      { tgl: '9', desc: 'Rapat Akhir Semester 2' },
      { tgl: '10-13', desc: 'Kegiatan Kesiswaan' },
      { tgl: '14', desc: 'Penerimaan Raport, Pameran Karya, Student Led Conference' },
      { tgl: '16-30', desc: 'Libur Akhir Tahun Peserta Didik' },
      { tgl: '18-30', desc: 'Libur Akhir Tahun Guru' },
    ]},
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

  p5: {
    konsep: [
      'Projek Penguatan Profil Pelajar Pancasila adalah pembelajaran lintas disiplin ilmu untuk mengamati dan memikirkan solusi terhadap permasalahan di lingkungan sekitar.',
      'Menggunakan pendekatan pembelajaran berbasis proyek (project-based learning).',
      'Serangkaian kegiatan untuk mencapai tujuan tertentu dengan menelaah sebuah tema.',
      'Didesain agar peserta didik dapat melakukan investigasi, memecahkan masalah dan mengambil keputusan.',
    ],
    dimensi: [
      'Beriman, bertakwa kepada Tuhan YME dan berakhlak mulia',
      'Mandiri',
      'Bergotong Royong',
      'Berkebhinekaan Global',
      'Bernalar Kritis',
      'Kreatif',
    ],
    tema_utama: [
      'Gaya Hidup Berkelanjutan',
      'Kearifan Lokal',
      'Bhineka Tunggal Ika',
      'Bangunlah Jiwa dan Raganya',
      'Suara Demokrasi',
      'Rekayasa dan Teknologi',
      'Kewirausahaan',
    ],
    kelompok_mapel: [
      { kelas: 'X', proyek1: 'PABP, Bahasa Inggris, Geografi, BK, Informatika', proyek2: 'Pendidikan Pancasila, PJOK, Bahasa Mandarin, Kimia, Ekonomi', proyek3: 'Bahasa Indonesia, SBD, Matematika, Biologi, Sejarah' },
      { kelas: 'XI', proyek1: 'Bahasa Indonesia, PJOK, KWU, Kimia, Sejarah', proyek2: 'Bahasa Inggris, Fisika, Sosiologi, BK, Informatika', proyek3: 'Pendidikan Pancasila, Matematika Wajib, Biologi, Ekonomi, Matematika Lanjut' },
      { kelas: 'XII', proyek1: 'Bahasa Indonesia, Kimia, Fisika, Bahasa Inggris, BK, Sosiologi', proyek2: '', proyek3: '' },
    ],
    koordinator: [
      { kelas: 'X', proyek1: 'Lusia Krisbiastuti', proyek2: 'Eko Dwi Purnomo', proyek3: 'Antonius Yonathan' },
      { kelas: 'XI', proyek1: 'Ester Linawati Waruwu', proyek2: 'Laurentia Dwi Kristanti', proyek3: 'Lorenta Tobing' },
      { kelas: 'XII', proyek1: 'Daniel Ari', proyek2: '', proyek3: '' },
    ],
    ketuntasan: [
      { interval: '0 - 40', kriteria: 'Mulai Berkembang', tindak: 'Siswa masih membutuhkan bimbingan dalam mengembangkan kemampuan' },
      { interval: '41 - 69', kriteria: 'Sedang Berkembang', tindak: 'Siswa mulai mengembangkan kemampuan namun belum konsisten' },
      { interval: '70 - 85', kriteria: 'Berkembang Sesuai Harapan', tindak: 'Siswa telah mengembangkan kemampuan secara konsisten' },
      { interval: '86 - 100', kriteria: 'Sangat Berkembang', tindak: 'Siswa mengembangkan kemampuannya melampaui harapan' },
    ],
  },

  programKegiatan: [
    {
      bidang: 'KARAKTER DAN KEROHANIAN',
      items: [
        { kode: 'A1-1-01', program: 'Habituasi Doa, Renungan & Meditasi 5 menit jam pertama', pic: 'Tim Kerohanian', waktu: 'Sepanjang Tahun Ajaran' },
        { kode: 'A1-1-02', program: 'Doa Angelus / Ratu Surga (Masa Paskah)', pic: 'Tim Kerohanian', waktu: 'Sepanjang Tahun Ajaran' },
        { kode: 'A1-1-03', program: 'Doa Rosario', pic: 'Tim Kerohanian', waktu: 'Bulan Oktober dan Mei' },
        { kode: 'A1-1-04', program: 'Doa Jalan Salib', pic: 'Sr. Winanda, HK / Veronika Rena, S.Ag / Ariston Arofasa, S.S.', waktu: 'Setiap Jumat masa Pra Paskah pukul 12.00' },
        { kode: 'A1-1-13', program: 'Perayaan Natal', pic: 'Laurentia Dwi Kristanti, S.Sos', waktu: '10 Januari 2025' },
        { kode: 'A1-1-14', program: 'Retret Kelas XII', pic: 'RB. Yoga Kuswandono, S.Psi', waktu: '13-17 Januari 2025' },
        { kode: 'A1-1-20', program: 'Perayaan PASKAH', pic: 'Lusia Krisbiastuti, S.Pd', waktu: '25 April 2025' },
        { kode: 'A1-1-24', program: 'TEMU REFLEKSI GURU', pic: 'A. Eminentia Elvi W. S.Pd., M.Ak.', waktu: '16-17 Desember 2024' },
      ],
    },
    {
      bidang: 'KURIKULUM & ASESMEN',
      items: [
        { kode: 'A1-2-01', program: 'Pembentukan Komite Pembelajaran', pic: 'Eko Hadi Purnomo, S.S.', waktu: '10 Juli 2024' },
        { kode: 'A1-2-02', program: 'Penyusunan Perangkat Pembelajaran Kreatif', pic: 'Eko Hadi & Dede Supriadi', waktu: 'Sepanjang Tahun Ajaran' },
        { kode: 'A1-2-03', program: 'Penyusunan Kurikulum Operasional Satuan Pendidikan', pic: 'Eko Hadi & Dede Supriadi', waktu: 'Juli 2024' },
      ],
    },
    {
      bidang: 'KESISWAAN',
      items: [
        { kode: 'A1-3-01', program: 'MPLS (Masa Pengenalan Lingkungan Sekolah)', pic: 'Tim Kesiswaan', waktu: '11-12 Juli 2024' },
        { kode: 'A1-3-02', program: 'Camping Character Kelas X', pic: 'Wakasis & Tim', waktu: '28-31 Oktober 2024' },
        { kode: 'A1-3-03', program: 'Live-In Sosial Kelas XI', pic: 'Wakasis & Tim', waktu: '25-31 Oktober 2024' },
        { kode: 'A1-3-04', program: 'Ekskursi Pancasila Kelas XII', pic: 'Wakasis & Tim', waktu: '28-30 Oktober 2024' },
        { kode: 'A1-3-05', program: 'Perayaan Hari Guru', pic: 'OSIS', waktu: '25 November 2024' },
        { kode: 'A1-3-06', program: 'Pelepasan SMA', pic: 'Wakasis', waktu: '10 Mei 2025' },
      ],
    },
  ],

  tataTertib: {
    kewajiban: [
      'Wajib hadir 5 hari kerja seminggu sesuai jam kerja minimum dan di hari Sabtu bila ada kegiatan.',
      'Jam kerja guru: 06.30 - 15.30 WIB.',
      'Wajib hadir tepat waktu dan mengikuti briefing pagi, doa pagi, dan evaluasi sore.',
      'Guru/Karyawan yang terlambat wajib memberitahu pimpinan sekolah.',
      'Wajib memberikan penugasan jika tidak hadir.',
      'Perizinan ketidakhadiran: sakit/kedukaan diberitahukan via telepon/pesan singkat pagi hari; izin acara keluarga diajukan paling lambat 5 hari sebelumnya.',
      'Presensi harian dilakukan saat datang dan pulang melalui aplikasi Talenta.',
      'Wajib mengikuti briefing siang dan doa penutup pada hari kerja.',
      'Wajib menggunakan seragam dan ID card.',
      'Wajib menjaga ketenangan, ketertiban, keindahan dan kebersihan lingkungan.',
      'Wajib mengikuti rapat, seminar, pelatihan/workshop yang diadakan sekolah/yayasan.',
    ],
    hak: [
      'Mendapat imbalan/kompensasi sesuai Peraturan/Ketetapan Yayasan.',
      'Mendapatkan suasana kerja yang aman dan nyaman.',
      'Mendapatkan pembinaan profesi dari pimpinan sekolah.',
      'Mendapatkan penghargaan/reward dari pimpinan sekolah dan yayasan.',
      'Mendapatkan sarapan setiap hari.',
    ],
    larangan: [
      'Merokok di lingkungan sekolah.',
      'Makan di ruang kelas selama pelajaran berlangsung.',
      'Tindakan apapun yang mengganggu ketenangan belajar di kelas.',
      'Meninggalkan sekolah tanpa izin pimpinan sebelum jam kerja usai.',
      'Meninggalkan kelas sebelum pergantian jam pelajaran.',
      'Menggunakan HP saat KBM untuk hal di luar kepentingan KBM.',
      'Tindakan kekerasan, bullying secara fisik ataupun verbal kepada siswa.',
    ],
    sanksi: [
      'Teguran lisan (Kepala Sekolah)',
      'Surat peringatan I (HRD)',
      'Surat peringatan II (HRD)',
      'Surat peringatan III (HRD)',
      'Dikeluarkan dengan tidak hormat (PHK)',
    ],
  },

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
};

const SECTIONS = [
  { id: 'cover',          label: 'Halaman Cover',                  icon: '📕' },
  { id: 'pengantar',      label: 'A. Pengantar Kepala Sekolah',     icon: '✍️' },
  { id: 'visi_misi',      label: 'BAB I: Visi, Misi & GREAT',       icon: '🎯' },
  { id: 'wali_kelas',     label: 'II.A. Formasi Wali Kelas',         icon: '👥' },
  { id: 'tugas_mengajar', label: 'II.B. Pembagian Tugas Mengajar',   icon: '📚' },
  { id: 'struktural',     label: 'II.C. Penugasan Struktural',       icon: '🏛️' },
  { id: 'target',         label: 'II.E. Target Pencapaian',          icon: '🎖️' },
  { id: 'kaldik',         label: 'II.F. Kalender Pendidikan',        icon: '📅' },
  { id: 'program',        label: 'II.H. Daftar Program Kegiatan',    icon: '🎉' },
  { id: 'tata_tertib',    label: 'BAB IV: Tata Tertib & SPL',        icon: '📋' },
  { id: 'kurikulum',      label: 'BAB III: Program Kurikulum',       icon: '📖' },
  { id: 'jam_belajar',    label: 'III.C. Jam Masuk-Pulang',          icon: '⏰' },
  { id: 'p5',             label: 'III.G. Projek P5',                 icon: '🛠️' },
  { id: 'kesiswaan',      label: 'BAB IV: Program Kesiswaan',        icon: '🎒' },
  { id: 'budaya',         label: 'IV.C. Budaya Sekolah',             icon: '🌱' },
];
