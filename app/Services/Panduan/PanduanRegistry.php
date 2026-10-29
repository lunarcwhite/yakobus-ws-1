<?php

namespace App\Services\Panduan;

use App\Filament\Pages\Panduan\PanduanSistem;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class PanduanRegistry
{
    /**
     * Daftar Kategori Panduan
     */
    public static function getCategories(): array
    {
        return [
            'panduan-halaman' => [
                'key' => 'panduan-halaman',
                'label' => 'Panduan Halaman',
                'icon' => 'heroicon-o-question-mark-circle',
                'description' => 'Langkah kerja Perencanaan, pencairan, LPJ, Cash In, Defisit dan Honor sesuai halaman/peran.',
            ],
            'all' => [
                'key' => 'all',
                'label' => 'Semua Topik',
                'icon' => 'heroicon-o-squares-2x2',
                'description' => 'Seluruh modul dan dokumentasi alur sistem.',
            ],
            'siklus-fase' => [
                'key' => 'siklus-fase',
                'label' => 'Siklus 5 Fase Kegiatan',
                'icon' => 'heroicon-o-arrow-path',
                'description' => 'Tahapan Desain, Perencanaan, Persiapan, Pelaksanaan, dan LPJ.',
            ],
            'anggaran' => [
                'key' => 'anggaran',
                'label' => 'Anggaran & Keuangan',
                'icon' => 'heroicon-o-banknotes',
                'description' => 'Pencairan, Anggaran Tambahan, Defisit, Cash In, dan Honor.',
            ],
            'operasional' => [
                'key' => 'operasional',
                'label' => 'Operasional & Logistik',
                'icon' => 'heroicon-o-calendar-days',
                'description' => 'Jadwal Frekuensi, Tahun Pelajaran, Filter, dan Notifikasi.',
            ],
            'keamanan-role' => [
                'key' => 'keamanan-role',
                'label' => 'Hak Akses & Tata Kelola',
                'icon' => 'heroicon-o-shield-check',
                'description' => 'Role Switcher, Wewenang Peran, dan Log Audit Aktivitas.',
            ],
        ];
    }

    /**
     * Master Registry Seluruh Topik Panduan
     */
    public static function getTopics(): array
    {
        return [
            ...PageGuideRegistry::topics(),
            // --- SIKLUS 5 FASE ---
            'fase-desain' => [
                'key' => 'fase-desain',
                'title' => 'Fase 1: Desain Program Kerja (Desain Fase)',
                'category' => 'siklus-fase',
                'badge' => 'Fase 1',
                'icon' => 'heroicon-o-pencil-square',
                'file' => '1.desain/alur_fase_desain.md',
                'summary' => 'Inisiasi dan perancangan awal program kerja unit, penetapan indikator output/outcome, target sasaran, dan estimasi pagu awal.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'DIREKTUR', 'YAYASAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Titik awal setiap program kerja tahunan unit.',
                    'Penetapan baseline target output dan outcome kegiatan.',
                    'Memerlukan persetujuan bertingkat: Kepala Unit -> Direktur Eksekutif -> Yayasan.',
                    'Setelah disetujui penuh, program dapat dilanjutkan ke Fase Perencanaan (Proposal).',
                ],
            ],
            'fase-perencanaan' => [
                'key' => 'fase-perencanaan',
                'title' => 'Fase 2: Perencanaan & Pengajuan Proposal',
                'category' => 'siklus-fase',
                'badge' => 'Fase 2',
                'icon' => 'heroicon-o-document-text',
                'file' => '2.perencanaan/alur_fase_perencanaan.md',
                'summary' => 'Penyusunan rincian proposal kegiatan, jadwal pelaksanaan, alokasi anggaran detail, dan submit gate alokasi 100%.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'DIREKTUR', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'PIC wajib melengkapi tanggal pelaksanaan, alokasi budget, dan susunan panitia.',
                    'Submit Gate: Seluruh alokasi anggaran harus terdistribusi tepat 100% dari pagu yang disetujui di Fase Desain.',
                    'Alur approval: Kepala Unit -> Finance -> Direktur Eksekutif.',
                    'Status APPROVED pada fase ini adalah kunci pembuka (*gate masuk*) menuju Fase Persiapan & Pencairan.',
                ],
            ],
            'fase-persiapan' => [
                'key' => 'fase-persiapan',
                'title' => 'Fase 3: Persiapan & Pencairan Anggaran',
                'category' => 'siklus-fase',
                'badge' => 'Fase 3',
                'icon' => 'heroicon-o-clipboard-document-check',
                'file' => '3.persiapan/alur_fase_persiapan.md',
                'summary' => 'Penyelesaian checklist linimasa tugas persiapan, pengajuan pencairan dana (Cash / Transfer), dan rekonsiliasi.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Tidak memiliki tombol submit fase; progres persiapan dihitung dinamis dari penyelesaian tugas linimasa.',
                    'Pengajuan Pencairan Anggaran dilakukan per termin (Cash atau Transfer Langsung/PIC).',
                    'Keuangan memverifikasi kuitansi dan bukti transfer sebelum dana dapat diambil/diteruskan.',
                    'Jika membutuhkan dana darurat tambahan di luar pagu awal, gunakan mekanisme Pengajuan Anggaran Tambahan.',
                ],
            ],
            'fase-pelaksanaan' => [
                'key' => 'fase-pelaksanaan',
                'title' => 'Fase 4: Pelaksanaan & Monitoring Kegiatan',
                'category' => 'siklus-fase',
                'badge' => 'Fase 4',
                'icon' => 'heroicon-o-play-circle',
                'file' => '4.pelaksanaan/alur_fase_pelaksanaan.md',
                'summary' => 'Pelaksanaan riil di lapangan, pemantauan linimasa harian/mingguan, dan pencatatan presensi kehadiran panitia/peserta.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Pemantauan tanggal mulai s/d tanggal selesai kegiatan.',
                    'Pencatatan real-time kehadiran panitia internal dan eksternal.',
                    'Deteksi konflik jadwal jika ada pemakaian ruangan atau jadwal guru yang bertabrakan.',
                ],
            ],
            'fase-pelaporan' => [
                'key' => 'fase-pelaporan',
                'title' => 'Fase 5: Pelaporan & Pertanggungjawaban (LPJ)',
                'category' => 'siklus-fase',
                'badge' => 'Fase 5',
                'icon' => 'heroicon-o-check-badge',
                'file' => '5.pelaporan/alur_fase_pelaporan.md',
                'summary' => 'Penyusunan Laporan Pertanggungjawaban (LPJ), upload bukti nota fisik, rekonsiliasi pengeluaran riil, dan penutupan kegiatan.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'DIREKTUR', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Wajib disubmit maksimal sesuai SLA yayasan setelah kegiatan berakhir.',
                    'Seluruh nota pengeluaran riil wajib diunggah dan diverifikasi kesesuaian nominalnya.',
                    'Jika terdapat sisa dana lebih, PIC wajib mengembalikan via mekanisme Cash In.',
                    'Jika pengeluaran riil melampaui dana yang dicairkan dan disetujui, dicatat melalui mekanisme Defisit.',
                ],
            ],

            // --- ANGGARAN & KEUANGAN ---
            'anggaran-tambahan' => [
                'key' => 'anggaran-tambahan',
                'title' => 'Pengajuan Anggaran Tambahan',
                'category' => 'anggaran',
                'badge' => 'Keuangan',
                'icon' => 'heroicon-o-plus-circle',
                'file' => '3.persiapan/alur_pengajuan_anggaran_tambahan.md',
                'summary' => 'Prosedur pengajuan penambahan anggaran darurat di luar pagu proposal awal yang membutuhkan persetujuan berjenjang.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'DIREKTUR', 'KEUANGAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Diajukan saat ada lonjakan kebutuhan operasional yang tak terduga pada fase persiapan.',
                    'Memerlukan justifikasi rasional dan rincian alokasi item belanja tambahan.',
                    'Alur approval: Kepala Unit -> Direktur Eksekutif -> Keuangan.',
                    'Secara otomatis menyinkronkan plafon dan alokasi LPJ saat disetujui.',
                ],
            ],
            'defisit' => [
                'key' => 'defisit',
                'title' => 'Alur & Pengelolaan Defisit Anggaran',
                'category' => 'anggaran',
                'badge' => 'Keuangan',
                'icon' => 'heroicon-o-exclamation-triangle',
                'file' => '5.pelaporan/alur_defisit.md',
                'summary' => 'Mekanisme pencatatan dan penggantian biaya ketika pengeluaran riil LPJ melampaui dana pencairan yang diterima.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Terjadi bila Realisasi Nota > Dana Dicairkan pada LPJ.',
                    'Wajib menyertakan bukti pembayaran talangan oleh PIC/Unit.',
                    'Keuangan memverifikasi transfer penggantian defisit ke rekening PIC.',
                ],
            ],
            'cash-in' => [
                'key' => 'cash-in',
                'title' => 'Alur Penerimaan Kas Masuk (Cash In)',
                'category' => 'anggaran',
                'badge' => 'Keuangan',
                'icon' => 'heroicon-o-arrow-down-tray',
                'file' => '5.pelaporan/alur_cash_in.md',
                'summary' => 'Tata cara pengembalian sisa dana pencairan atau penerimaan uang kas masuk kembali ke rekening yayasan.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Terjadi bila Dana Dicairkan > Realisasi Nota (ada sisa uang tunai).',
                    'PIC wajib menyetor kembali sisa dana ke rekening yayasan dan mengunggah slip transfer.',
                    'Keuangan mengonfirmasi penerimaan transfer agar status LPJ dapat ditutup sempurna.',
                ],
            ],
            'laporan-honor' => [
                'key' => 'laporan-honor',
                'title' => 'Pengajuan & Approval Laporan Honor',
                'category' => 'anggaran',
                'badge' => 'Keuangan',
                'icon' => 'heroicon-o-currency-dollar',
                'file' => '5.pelaporan/alur_laporan_honor.md',
                'summary' => 'Pencatatan dan verifikasi pembayaran honor panitia, pelatih ekskur, guru bina prestasi, dan pendalaman materi.',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Terintegrasi langsung dengan modul sinkronisasi absensi kehadiran pertemuan WS-2.',
                    'Penghitungan otomatis tarif PPh 21 dan nominal bersih yang diterima pegawai/pelatih.',
                    'Verifikasi bertingkat: PIC Pengusul -> Kepala Unit -> Staf Keuangan.',
                ],
            ],
            'siklus-budget' => [
                'key' => 'siklus-budget',
                'title' => 'Siklus Anggaran Lengkap & Plafon Unit',
                'category' => 'anggaran',
                'badge' => 'Plafon & Audit',
                'icon' => 'heroicon-o-calculator',
                'file' => 'budget_phase.md',
                'summary' => 'Arsitektur perhitungan anggaran dari alokasi awal, pencairan termin, serapan scorecard, hingga rekonsiliasi sisa dana.',
                'roles' => ['KEPALA_UNIT', 'KEUANGAN', 'YAYASAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Formula Serapan Budget = Dana Dicairkan (Persiapan) / Total Pagu (Perencanaan).',
                    'Fase Pelaksanaan (Execution) telah di-deprecate untuk mencegah duplikasi alokasi.',
                    'Plafon Guard memastikan pengajuan anggaran tidak melampaui baseline anggaran unit.',
                ],
            ],

            // --- OPERASIONAL & LOGISTIK ---
            'frekuensi-jadwal' => [
                'key' => 'frekuensi-jadwal',
                'title' => 'Format Jadwal: Single-Tanggal vs Multi-Tanggal',
                'category' => 'operasional',
                'badge' => 'Logistik',
                'icon' => 'heroicon-o-calendar',
                'file' => 'event_transition.md',
                'summary' => 'Aturan penting perbedaan penanganan Single-Tanggal (Sekali, Harian, Mingguan, BiWeekly) vs Multi-Tanggal (Bulanan, Kuartalan).',
                'roles' => ['PIC', 'KEPALA_UNIT', 'KEUANGAN', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Single-Tanggal: Satu kesatuan event berkelanjutan (satu proposal & satu LPJ untuk 40 pertemuan).',
                    'Multi-Tanggal: Setiap baris periode (bulan/kuartal) adalah entitas mandiri dengan alur LPJ terpisah.',
                    'Dropdown picker: Single-Tanggal dikelompokkan (LIMIT 1) untuk mencegah puluhan baris kembar.',
                    'Pewarnaan badge jadwal: Danger (Hari Ini), Warning (H-7 s/d H-1), Success (>7 hari), Gray (lewat).',
                ],
            ],
            'tahun-pelajaran' => [
                'key' => 'tahun-pelajaran',
                'title' => 'Tahun Pelajaran Aktif & Akses Switcher',
                'category' => 'operasional',
                'badge' => 'Sistem',
                'icon' => 'heroicon-o-clock',
                'file' => 'tahun_pelajaran_aktif_flow.md',
                'summary' => 'Mekanisme isolasi data berbasis Tahun Pelajaran aktif dan hak akses switcher tahun pelajaran bagi manajemen.',
                'roles' => ['KEPALA_UNIT', 'DIREKTUR', 'SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Hanya satu Tahun Pelajaran yang berstatus AKTIF pada satu waktu.',
                    'Pengguna dapat melihat arsip data tahun sebelumnya via dropdown Topbar jika memiliki wewenang manajerial.',
                ],
            ],
            'alur-filter-terpusat' => [
                'key' => 'alur-filter-terpusat',
                'title' => 'Panduan Filter Terpusat & Pencarian Data',
                'category' => 'operasional',
                'badge' => 'Fitur',
                'icon' => 'heroicon-o-funnel',
                'file' => 'alur_filter_terpusat.md',
                'summary' => 'Pemanfaatan filter terpusat untuk memfilter program berdasarkan unit, jenis kegiatan, status approval, dan rentang tanggal.',
                'roles' => ['Semua Role'],
                'quick_takeaways' => [
                    'Filter interaktif langsung terhubung dengan tabel dan metrik scorecard.',
                    'Mendukung kombinasi multi-kriteria untuk analisis data yang cepat.',
                ],
            ],
            'pusat-notifikasi' => [
                'key' => 'pusat-notifikasi',
                'title' => 'Pusat Notifikasi & Approval Terpadu',
                'category' => 'operasional',
                'badge' => 'Komunikasi',
                'icon' => 'heroicon-o-bell',
                'file' => 'alur_unified_notification_center.md',
                'summary' => 'Pusat pemberitahuan otomatis saat proposal butuh approval, deadline mendekati batas SLA, atau LPJ direvisi.',
                'roles' => ['Semua Role'],
                'quick_takeaways' => [
                    'Ikon lonceng di Topbar menampilkan daftar tindakan yang memerlukan perhatian (*action required*).',
                    'Mengurangi keterlambatan respon antar unit dan manajemen.',
                ],
            ],

            // --- HAK AKSES & TATA KELOLA ---
            'role-switcher' => [
                'key' => 'role-switcher',
                'title' => 'Panduan Role Switcher & Multi-Peran',
                'category' => 'keamanan-role',
                'badge' => 'Keamanan',
                'icon' => 'heroicon-o-user-group',
                'file' => 'alur_role_switcher.md',
                'summary' => 'Cara beralih konteks peran aktif bagi pengguna yang memiliki lebih dari satu tugas (misal: Guru sekaligus PIC atau Kepala Unit).',
                'roles' => ['Semua Role'],
                'quick_takeaways' => [
                    'Dropdown di Topbar kanan atas menampilkan daftar peran yang dimiliki pengguna.',
                    'Mode "Semua Peran (Gabungan)" menggabungkan seluruh hak akses database.',
                    'Memilih satu peran spesifik menyaring tampilan menu dan tombol aksi agar fokus.',
                    'Super Admin memiliki kemampuan simulasi peran & unit organisasi untuk pengujian.',
                ],
            ],
            'role-manajemen' => [
                'key' => 'role-manajemen',
                'title' => 'Matriks Wewenang & Hak Akses Peran',
                'category' => 'keamanan-role',
                'badge' => 'Keamanan',
                'icon' => 'heroicon-o-key',
                'file' => 'alur_role_manajemen.md',
                'summary' => 'Daftar matriks wewenang setiap peran dari SUPER_ADMIN, PLH, KEPALA_UNIT, KEUANGAN, YAYASAN hingga PIC.',
                'roles' => ['SUPER_ADMIN', 'KEPALA_UNIT', 'DIREKTUR', 'YAYASAN'],
                'quick_takeaways' => [
                    'Isolasi data ketat: PIC dan Kepala Unit hanya dapat mengakses data milik unit organisasinya.',
                    'Role lintas organisasi (SUPER_ADMIN, PLH, KEUANGAN, YAYASAN) memiliki visibilitas menyeluruh.',
                ],
            ],
            'audit-log' => [
                'key' => 'audit-log',
                'title' => 'Log Aktivitas Pengguna (Audit Trail)',
                'category' => 'keamanan-role',
                'badge' => 'Audit',
                'icon' => 'heroicon-o-finger-print',
                'file' => 'alur_logging_aktivitas_pengguna.md',
                'summary' => 'Pencatatan menyeluruh setiap pembuatan, modifikasi data, penghapusan, dan riwayat login demi transparansi tata kelola.',
                'roles' => ['SUPER_ADMIN'],
                'quick_takeaways' => [
                    'Setiap perubahan data mencatat user, IP address, waktu, nilai lama vs nilai baru.',
                    'Format moneter otomatis diterjemahkan ke Rupiah untuk mempermudah audit.',
                ],
            ],
            'panduan-sistem' => [
                'key' => 'panduan-sistem',
                'title' => 'Arsitektur Pusat Panduan & Bantuan Sistem',
                'category' => 'operasional',
                'badge' => 'Sistem',
                'icon' => 'heroicon-o-book-open',
                'file' => 'alur_pusat_panduan_sistem.md',
                'summary' => 'Dokumentasi struktur, registry markdown dinamis, dan helper bantuan kontekstual di dalam aplikasi.',
                'roles' => ['Semua Role'],
                'quick_takeaways' => [
                    'Membaca aset markdown docs/alur-phase/ secara dinamis dengan CommonMark.',
                    'Pencarian instan berbasis kata kunci dan filter kategori/peran.',
                    'Helper ContextualHelpAction menyediakan modal slide-over bantuan langsung di header modul.',
                ],
            ],
        ];
    }

    /**
     * Ambil metadata topik spesifik
     */
    public static function getTopic(string $key): ?array
    {
        $topics = self::getTopics();

        return $topics[$key] ?? null;
    }

    /**
     * Ambil konten artikel lengkap + TOC + Navigasi prev/next
     */
    public static function getArticle(string $key): ?array
    {
        $topic = self::getTopic($key);
        if (! $topic) {
            return null;
        }

        $fullPath = base_path('docs/alur-phase/'.$topic['file']);
        if (! File::exists($fullPath)) {
            throw new RuntimeException("Dokumen panduan tidak ditemukan: {$topic['file']}");
        }
        $rawContent = File::get($fullPath);

        // Hitung estimasi waktu membaca
        $wordCount = str_word_count(strip_tags($rawContent));
        $readingTime = max(1, (int) ceil($wordCount / 180)).' menit';

        $parsed = self::parseMarkdown($rawContent, $topic['file']);
        $toc = $parsed['toc'];
        $html = $parsed['html'];

        // Cari Prev dan Next Topic
        $allKeys = array_keys(self::getTopics());
        $currentIndex = array_search($key, $allKeys);
        $prevKey = $currentIndex > 0 ? $allKeys[$currentIndex - 1] : null;
        $nextKey = ($currentIndex !== false && $currentIndex < count($allKeys) - 1) ? $allKeys[$currentIndex + 1] : null;

        return [
            ...$topic,
            'reading_time' => $readingTime,
            'word_count' => $wordCount,
            'toc' => $toc,
            'html' => $html,
            'prev' => $prevKey ? self::getTopic($prevKey) : null,
            'next' => $nextKey ? self::getTopic($nextKey) : null,
        ];
    }

    public static function extractToc(string $markdown): array
    {
        return self::parseMarkdown($markdown, convertLinks: false)['toc'];
    }

    public static function renderMarkdown(string $markdown): string
    {
        return self::parseMarkdown($markdown)['html'];
    }

    /** Build TOC and unique anchors together, excluding fenced code headings. */
    private static function parseMarkdown(string $markdown, ?string $sourceFile = null, bool $convertLinks = true): array
    {
        $html = Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        $toc = [];
        $used = [];
        $html = preg_replace_callback('/<h([2-3])>(.*?)<\/h\1>/is', function ($matches) use (&$toc, &$used) {
            $title = html_entity_decode(strip_tags($matches[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $base = 'section-'.Str::slug($title);
            $used[$base] = ($used[$base] ?? 0) + 1; // Counter for unique heading IDs.
            $slug = $base.'-'.$used[$base];
            $toc[] = ['level' => (int) $matches[1], 'title' => $title, 'slug' => $slug];

            return '<h'.$matches[1].' id="'.$slug.'" class="panduan-heading">'
                .$matches[2].'</h'.$matches[1].'>';
        }, $html);

        if (! $convertLinks) {
            return ['html' => $html, 'toc' => $toc];
        }

        // Real links support refresh, new tabs and keyboard navigation.
        $paths = [];
        foreach (self::getTopics() as $key => $topic) {
            $path = realpath(base_path('docs/alur-phase/'.$topic['file']));
            if ($path !== false) {
                $paths[$path] = $key;
            }
        }
        $baseDir = $sourceFile === null
            ? base_path('docs/alur-phase')
            : dirname(base_path('docs/alur-phase/'.$sourceFile));
        $html = preg_replace_callback('/href="([^"]+)"/i', function ($matches) use ($paths, $baseDir) {
            $href = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $url = parse_url($href);
            if ($url === false || isset($url['scheme']) || isset($url['host'])
                || ! isset($url['path']) || ! str_ends_with($url['path'], '.md')
                || str_starts_with($url['path'], '/')) {
                return $matches[0];
            }

            $target = realpath($baseDir.'/'.rawurldecode($url['path']));
            if ($target === false || ! isset($paths[$target])) {
                return $matches[0];
            }

            $link = PanduanSistem::getUrl(['topic' => $paths[$target]], panel: 'admin');
            if (isset($url['fragment'])) {
                $fragment = $url['fragment'];
                $targetToc = self::extractToc(File::get($target));
                foreach ($targetToc as $heading) {
                    if (Str::slug($heading['title']) === $url['fragment'] || $heading['slug'] === $url['fragment']) {
                        $fragment = $heading['slug'];
                        break;
                    }
                }
                $link .= '#'.$fragment;
            }

            return 'href="'.e($link).'"';
        }, $html);

        return ['html' => $html, 'toc' => $toc];
    }

    /** Educational relevance only: these notes never grant record permissions. */
    public static function roleGuidance(string $key, ?User $user): array
    {
        $topic = self::getTopic($key);
        if ($topic === null) {
            throw new \InvalidArgumentException("Topik panduan tidak terdaftar: {$key}");
        }
        if ($user === null) {
            return [];
        }

        $notes = [];
        foreach ($topic['role_guidance'] ?? [] as $role => $note) {
            if ($user->hasRole($role)) {
                $notes[$role] = $note;
            }
        }

        return $notes;
    }

    /**
     * Cari topik berdasarkan keyword, kategori, dan peran
     */
    public static function searchTopics(string $query = '', string $category = 'all', string $role = 'all'): array
    {
        $topics = self::getTopics();
        $query = strtolower(trim($query));

        return array_filter($topics, function ($item) use ($query, $category, $role) {
            // Filter kategori
            if ($category !== 'all' && $item['category'] !== $category) {
                return false;
            }

            // Filter peran
            if ($role !== 'all') {
                $hasRole = in_array('Semua Role', $item['roles']) || in_array($role, $item['roles']);
                if (! $hasRole) {
                    return false;
                }
            }

            // Filter kata kunci pencarian
            if ($query !== '') {
                $inTitle = str_contains(strtolower($item['title']), $query);
                $inSummary = str_contains(strtolower($item['summary']), $query);
                $inCategory = str_contains(strtolower($item['category']), $query);
                $inRoles = false;
                foreach ($item['roles'] as $r) {
                    if (str_contains(strtolower($r), $query)) {
                        $inRoles = true;
                        break;
                    }
                }

                $path = base_path('docs/alur-phase/'.$item['file']);
                if (! File::exists($path)) {
                    throw new RuntimeException("Dokumen panduan tidak ditemukan: {$item['file']}");
                }
                $inContent = str_contains(Str::lower(File::get($path)), $query);
                $inGuidance = str_contains(Str::lower(implode(' ', $item['role_guidance'] ?? [])), $query);

                return $inTitle || $inSummary || $inCategory || $inRoles || $inContent || $inGuidance;
            }

            return true;
        });
    }
}
