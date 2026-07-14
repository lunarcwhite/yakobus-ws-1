<?php

namespace App\Services;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Html;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\Style\Table as TableStyle;

class PanduanOrangTuaWordExporter
{
    public static function export($config, $unitCode = 'SMA')
    {
        \PhpOffice\PhpWord\Settings::setOutputEscapingEnabled(true);
        $config = self::deepClean($config);
        $phpWord = new PhpWord();
        
        $pageNumberPosition = $config['pageNumberPosition'] ?? 'bottom-right';
        $addSection = function ($args = []) use ($phpWord, $pageNumberPosition) {
            $sec = $phpWord->addSection($args);
            if ($pageNumberPosition !== 'none') {
                $isTop = str_starts_with($pageNumberPosition, 'top');
                $align = 'right';
                if (str_ends_with($pageNumberPosition, 'center')) {
                    $align = 'center';
                } elseif (str_ends_with($pageNumberPosition, 'left')) {
                    $align = 'left';
                }
                
                $jc = \PhpOffice\PhpWord\SimpleType\Jc::RIGHT;
                if ($align === 'center') {
                    $jc = \PhpOffice\PhpWord\SimpleType\Jc::CENTER;
                } elseif ($align === 'left') {
                    $jc = \PhpOffice\PhpWord\SimpleType\Jc::LEFT;
                }
                
                if ($isTop) {
                    $header = $sec->addHeader();
                    $header->addPreserveText('{PAGE}', null, ['alignment' => $jc]);
                } else {
                    $footer = $sec->addFooter();
                    $footer->addPreserveText('{PAGE}', null, ['alignment' => $jc]);
                }
            }
            return $sec;
        };

        // Define premium styles
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);

        // Styles
        $primaryColor = '050F54'; // Dark Blue
        $accentColor = 'C10800';  // Red
        $mutedColor = '555555';
        $lightGray = 'F3F4F6';

        // Title Style
        $phpWord->addTitleStyle(1, ['size' => 18, 'bold' => true, 'color' => $primaryColor], ['spaceBefore' => 240, 'spaceAfter' => 120]);
        $phpWord->addTitleStyle(2, ['size' => 14, 'bold' => true, 'color' => $accentColor], ['spaceBefore' => 180, 'spaceAfter' => 60]);
        $phpWord->addTitleStyle(3, ['size' => 12, 'bold' => true, 'color' => $primaryColor], ['spaceBefore' => 120, 'spaceAfter' => 60]);

        // Paragraph styles
        $phpWord->addParagraphStyle('Justified', [
            'alignment' => Jc::JUSTIFY,
            'spaceAfter' => 120,
            'lineHeight' => 1.25,
        ]);
        $phpWord->addParagraphStyle('Center', [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 120,
        ]);

        // Table formatting styles
        $tableStyle = [
            'borderColor' => 'D1D5DB',
            'borderSize' => 6,
            'cellMargin' => 80,
            'alignment' => JcTable::CENTER,
        ];
        $headerStyle = [
            'bgColor' => $primaryColor,
        ];
        $headerTextStyle = [
            'color' => 'FFFFFF',
            'bold' => true,
            'size' => 10,
        ];
        $cellTextStyle = [
            'size' => 10,
        ];
        $boldCellTextStyle = [
            'size' => 10,
            'bold' => true,
        ];

        // 1. COVER PAGE
        $section = $phpWord->addSection([
            'marginTop' => 1440,
            'marginBottom' => 1440,
            'marginLeft' => 1440,
            'marginRight' => 1440,
        ]);

        $schoolInfo = $config['schoolInfo'] ?? [];
        $schoolName = $schoolInfo['name'] ?? "SMA Santo Yakobus";
        $brand = $schoolInfo['brand'] ?? "GREAT Yakobian";
        $academicYear = $schoolInfo['academic_year'] ?? "2024/2025";
        $motto = $schoolInfo['motto'] ?? "";
        $yayasan = $schoolInfo['yayasan'] ?? "Yayasan Santo Yakobus";
        $kepalaSekolah = $schoolInfo['kepala_sekolah'] ?? "";

        // Cover styling container
        $section->addText(strtoupper($brand), ['size' => 12, 'bold' => true, 'color' => $accentColor], 'Center');
        $section->addTextBreak(3);
        $section->addText('PANDUAN PERSEKOLAHAN', ['size' => 28, 'bold' => true, 'color' => $primaryColor], 'Center');
        $section->addText('UNTUK ORANG TUA SISWA', ['size' => 16, 'bold' => true, 'color' => $accentColor], 'Center');
        $section->addTextBreak(2);
        $section->addText($schoolName, ['size' => 18, 'bold' => true, 'color' => $primaryColor], 'Center');
        $section->addText("TAHUN AJARAN $academicYear", ['size' => 14, 'color' => $mutedColor], 'Center');
        $section->addTextBreak(3);

        if ($motto) {
            $section->addText($motto, ['size' => 10, 'italic' => true, 'color' => $mutedColor], 'Center');
        }

        $section->addTextBreak(5);
        $section->addText($yayasan, ['size' => 11, 'bold' => true, 'color' => $primaryColor], 'Center');
        if ($kepalaSekolah) {
            $section->addText("Kepala Sekolah: $kepalaSekolah", ['size' => 11, 'color' => $mutedColor], 'Center');
        }

        // 1.B. DAFTAR ISI
        if (($config['showToc'] ?? true) !== false) {
            $section = $addSection();
            $section->addTitle('DAFTAR ISI', 1);
            $section->addTOC(['size' => 11, 'tabLeader' => \PhpOffice\PhpWord\Style\TOC::TAB_LEADER_DOT]);
        }
 
        // 2. PENGANTAR KEPALA SEKOLAH
        if (!self::isSectionHidden('pengantar', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('pengantar', $config, 'A. Pengantar Kepala Sekolah'), 1);
            $pengantar = $config['pengantar'] ?? '';
            $paragraphs = explode("\n", $pengantar);
            foreach ($paragraphs as $para) {
                if (trim($para)) {
                    $section->addText(trim($para), null, 'Justified');
                } else {
                    $section->addTextBreak(1);
                }
            }
        }

        // 3. BAB I. Visi Misi & Spiritualitas
        if (!self::isSectionHidden('visi_misi', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('visi_misi', $config, 'BAB I: Visi Misi dan Spiritualitas Sekolah'), 1);

            $section->addTitle('I.A. Visi Sekolah', 2);
            $visi = $config['visiMisi']['visi'] ?? '';
            $section->addText($visi, ['italic' => true, 'size' => 12], 'Justified');

            $section->addTitle('I.B. Misi Sekolah', 2);
            $misi = $config['visiMisi']['misi'] ?? [];
            if (is_array($misi)) {
                foreach ($misi as $idx => $m) {
                    $section->addListItem($m, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                }
            } else {
                $section->addText($misi, null, 'Justified');
            }

            $section->addTitle('I.C. Spiritualitas Sekolah', 2);
            $spiritualitas = $config['spiritualitas'] ?? '';
            $section->addText($spiritualitas, null, 'Justified');
        }

        // 4. BAB II. Kalender Akademik & Formasi Staff
        if (!self::isSectionHidden('bab_ii_header', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('bab_ii_header', $config, 'BAB II: Kalender Akademik dan Tim Pengajar'), 1);

            if (!self::isSectionHidden('kaldik', $config)) {
                $section->addTitle(self::getSectionTitle('kaldik', $config, 'II.A. Kalender Akademik (Tentatif)'), 2);
                $section->addText('Berikut adalah ringkasan kategori kegiatan tahun pelajaran ' . $academicYear . ':', null, 'Justified');

                // Render summary table for categories
                $events = $config['events'] ?? [];
                $kategoriEnabled = $config['kategoriEnabled'] ?? [];
                $enabledCats = [];

                // Simple mock of categories master mapping (using "dan" instead of raw ampersand)
                $categoriesMaster = [
                    ['id' => 'mpls', 'label' => 'MPLS dan Awal Tahun Pelajaran'],
                    ['id' => 'ph', 'label' => 'Pekan Penilaian Harian (PH)'],
                    ['id' => 'pas', 'label' => 'Penilaian Akhir Semester (PAS)'],
                    ['id' => 'us', 'label' => 'Ujian Sekolah Kelas XII (US)'],
                    ['id' => 'p5', 'label' => 'Pekan Projek Penguatan Profil Pelajar Pancasila (P5)'],
                    ['id' => 'retret_guru', 'label' => 'Retret Guru'],
                    ['id' => 'retret_siswa', 'label' => 'Retret dan Rekoleksi Peserta Didik'],
                    ['id' => 'humaniora', 'label' => 'Live-In, Camping Character dan Ekskursi'],
                    ['id' => 'ppdb', 'label' => 'Tes PPDB'],
                    ['id' => 'libur', 'label' => 'Libur Nasional dan Keagamaan'],
                    ['id' => 'religi', 'label' => 'Perayaan dan Ibadah Religi'],
                    ['id' => 'nasional', 'label' => 'Peringatan Hari Nasional'],
                    ['id' => 'class_meeting', 'label' => 'Class Meeting dan SENDRATASIK'],
                    ['id' => 'raport', 'label' => 'Penerimaan Raport'],
                    ['id' => 'ekskul', 'label' => 'Ekstrakurikuler'],
                    ['id' => 'osis', 'label' => 'OSIS (Seleksi, LDK, Pemilihan Ketua)'],
                    ['id' => 'parenting', 'label' => 'Parenting dan Sosialisasi Orang Tua'],
                    ['id' => 'rapat_guru', 'label' => 'Rapat Guru dan Temu Refleksi'],
                ];

                $table = $section->addTable($tableStyle);
                $table->addRow();
                $table->addCell(1000, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $table->addCell(5000, $headerStyle)->addText('Kategori Kegiatan', $headerTextStyle);
                $table->addCell(3000, $headerStyle)->addText('Status', $headerTextStyle, 'Center');

                $no = 1;
                foreach ($categoriesMaster as $cat) {
                    $catId = $cat['id'];
                    $isEnabled = $kategoriEnabled[$catId] ?? true;
                    $statusStr = $isEnabled ? 'Aktif' : 'Nonaktif';

                    $table->addRow();
                    $table->addCell(1000)->addText($no++, $cellTextStyle, 'Center');
                    $table->addCell(5000)->addText($cat['label'], $cellTextStyle);
                    $table->addCell(3000)->addText($statusStr, $cellTextStyle, 'Center');
                }
            }

            // II.B. Formasi Tim Pengajar
            if (!self::isSectionHidden('tim_pengajar', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('tim_pengajar', $config, 'II.B. Formasi Tim Pengajar'), 2);

                $emps = $config['employeeList'] ?? [];
                $empTable = $section->addTable($tableStyle);
                $empTable->addRow();
                $empTable->addCell(800, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $empTable->addCell(4000, $headerStyle)->addText('Employee Name', $headerTextStyle);
                $empTable->addCell(2500, $headerStyle)->addText('Job Position', $headerTextStyle);
                $empTable->addCell(2500, $headerStyle)->addText('Structural Jobs', $headerTextStyle);

                if (empty($emps)) {
                    $empTable->addRow();
                    $empTable->addCell(9800, ['gridSpan' => 4])->addText('Tidak ada data guru untuk unit ini.', $cellTextStyle, 'Center');
                } else {
                    $eNo = 1;
                    foreach ($emps as $emp) {
                        $empTable->addRow();
                        $empTable->addCell(800)->addText($eNo++, $cellTextStyle, 'Center');
                        $empTable->addCell(4000)->addText($emp['nama'] ?? '-', $boldCellTextStyle);
                        $empTable->addCell(2500)->addText($emp['job_position'] ?? '-', $cellTextStyle);
                        $empTable->addCell(2500)->addText($emp['job_level'] ?? '-', $cellTextStyle);
                    }
                }

                if (!empty($config['timPengajarExtra'])) {
                    $section->addTextBreak(1);
                    self::addHtmlSafe($section, $config['timPengajarExtra']);
                }
            }

            // II.C. Formasi Wali Kelas
            if (!self::isSectionHidden('wali_kelas', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('wali_kelas', $config, 'II.C. Formasi Wali Kelas'), 2);

                $wali = $config['waliKelas'] ?? [];
                $waliTable = $section->addTable($tableStyle);
                $waliTable->addRow();
                $waliTable->addCell(800, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $waliTable->addCell(1500, $headerStyle)->addText('Kelas', $headerTextStyle, 'Center');
                $waliTable->addCell(800, $headerStyle)->addText('L', $headerTextStyle, 'Center');
                $waliTable->addCell(800, $headerStyle)->addText('P', $headerTextStyle, 'Center');
                $waliTable->addCell(1000, $headerStyle)->addText('Jml', $headerTextStyle, 'Center');
                $waliTable->addCell(4500, $headerStyle)->addText('Wali Kelas', $headerTextStyle);

                if (empty($wali)) {
                    $waliTable->addRow();
                    $waliTable->addCell(9400, ['gridSpan' => 6])->addText('Tidak ada data wali kelas.', $cellTextStyle, 'Center');
                } else {
                    $wNo = 1;
                    foreach ($wali as $row) {
                        $waliTable->addRow();
                        $waliTable->addCell(800)->addText($wNo++, $cellTextStyle, 'Center');
                        $waliTable->addCell(1500)->addText($row['kelas'] ?? '-', $boldCellTextStyle, 'Center');
                        $waliTable->addCell(800)->addText($row['l'] ?? 0, $cellTextStyle, 'Center');
                        $waliTable->addCell(800)->addText($row['p'] ?? 0, $cellTextStyle, 'Center');
                        $waliTable->addCell(1000)->addText($row['jml'] ?? 0, $boldCellTextStyle, 'Center');
                        $waliTable->addCell(4500)->addText($row['wali'] ?? '-', $cellTextStyle);
                    }
                }

                if (!empty($config['waliKelasExtra'])) {
                    $section->addTextBreak(1);
                    self::addHtmlSafe($section, $config['waliKelasExtra']);
                }
            }
        }

        // 5. BAB III. Program Kurikulum
        if (!self::isSectionHidden('bab_iii_header', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('bab_iii_header', $config, 'BAB III: Program Kurikulum'), 1);

            if (!self::isSectionHidden('kurikulum_struktur', $config)) {
                $alokasi = $config['alokasiWaktu'] ?? [];
                if (!empty($alokasi)) {
                    $section->addTitle(self::getSectionTitle('kurikulum_struktur', $config, 'III.A. Struktur Pembelajaran') . ' — Semester Gasal', 2);
                    $gasalTable = $section->addTable($tableStyle);
                    $gasalTable->addRow();
                    $gasalTable->addCell(1500, $headerStyle)->addText('Bulan', $headerTextStyle);
                    $gasalTable->addCell(1000, $headerStyle)->addText('Minggu', $headerTextStyle, 'Center');
                    $gasalTable->addCell(1000, $headerStyle)->addText('TE', $headerTextStyle, 'Center');
                    $gasalTable->addCell(1000, $headerStyle)->addText('Efektif', $headerTextStyle, 'Center');
                    $gasalTable->addCell(2500, $headerStyle)->addText('Kegiatan', $headerTextStyle);
                    $gasalTable->addCell(2500, $headerStyle)->addText('Waktu', $headerTextStyle);

                    foreach (($alokasi['gasal'] ?? []) as $r) {
                        $gasalTable->addRow();
                        $gasalTable->addCell(1500)->addText($r['bulan'] ?? '', $boldCellTextStyle);
                        $gasalTable->addCell(1000)->addText($r['minggu'] ?? '', $cellTextStyle, 'Center');
                        $gasalTable->addCell(1000)->addText($r['te'] ?? '', $cellTextStyle, 'Center');
                        $gasalTable->addCell(1000)->addText($r['efektif'] ?? '', $boldCellTextStyle, 'Center');
                        $gasalTable->addCell(2500)->addText($r['kegiatan'] ?? '', $cellTextStyle);
                        $gasalTable->addCell(2500)->addText($r['waktu'] ?? '', $cellTextStyle);
                    }

                    $section->addTextBreak(1);
                    $section->addTitle(self::getSectionTitle('kurikulum_struktur', $config, 'III.A. Struktur Pembelajaran') . ' — Semester Genap', 2);
                    $genapTable = $section->addTable($tableStyle);
                    $genapTable->addRow();
                    $genapTable->addCell(1500, $headerStyle)->addText('Bulan', $headerTextStyle);
                    $genapTable->addCell(1000, $headerStyle)->addText('Minggu', $headerTextStyle, 'Center');
                    $genapTable->addCell(1000, $headerStyle)->addText('TE', $headerTextStyle, 'Center');
                    $genapTable->addCell(1000, $headerStyle)->addText('Efektif', $headerTextStyle, 'Center');
                    $genapTable->addCell(2500, $headerStyle)->addText('Kegiatan', $headerTextStyle);
                    $genapTable->addCell(2500, $headerStyle)->addText('Waktu', $headerTextStyle);

                    foreach (($alokasi['genap'] ?? []) as $r) {
                        $genapTable->addRow();
                        $genapTable->addCell(1500)->addText($r['bulan'] ?? '', $boldCellTextStyle);
                        $genapTable->addCell(1000)->addText($r['minggu'] ?? '', $cellTextStyle, 'Center');
                        $genapTable->addCell(1000)->addText($r['te'] ?? '', $cellTextStyle, 'Center');
                        $genapTable->addCell(1000)->addText($r['efektif'] ?? '', $boldCellTextStyle, 'Center');
                        $genapTable->addCell(2500)->addText($r['kegiatan'] ?? '', $cellTextStyle);
                        $genapTable->addCell(2500)->addText($r['waktu'] ?? '', $cellTextStyle);
                    }
                }

                // Struktur Kurikulum
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('kurikulum_struktur', $config, 'III.A. Struktur Pembelajaran') . ' — Struktur Kurikulum', 2);

                $classes = $config['classes'] ?? [];
                $kurikulumRows = $config['strukturKurikulum'] ?? [];

                if (is_array($kurikulumRows)) {
                    $stTable = $section->addTable($tableStyle);
                    $stTable->addRow();
                    $stTable->addCell(800, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                    $stTable->addCell(4000, $headerStyle)->addText('Mata Pelajaran', $headerTextStyle);
                    foreach ($classes as $c) {
                        $stTable->addCell(1200, $headerStyle)->addText($c['nama_kelas'] ?? '', $headerTextStyle, 'Center');
                    }

                    $stNo = 1;
                    foreach ($kurikulumRows as $row) {
                        $stTable->addRow();
                        $stTable->addCell(800)->addText($stNo++, $cellTextStyle, 'Center');
                        $stTable->addCell(4000)->addText($row['mapel'] ?? '', $boldCellTextStyle);
                        foreach ($classes as $c) {
                            $checked = in_array($c['id'], ($row['classes'] ?? [])) ? '✔' : '—';
                            $stTable->addCell(1200)->addText($checked, $cellTextStyle, 'Center');
                        }
                    }
                }

                if (!empty($config['kurikulumStrukturExtra'])) {
                    $section->addTextBreak(1);
                    self::addHtmlSafe($section, $config['kurikulumStrukturExtra']);
                }
            }

            // III.B. Jam Pembelajaran Sekolah
            if (!self::isSectionHidden('jam_belajar', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('jam_belajar', $config, 'III.B. Jam Pembelajaran Sekolah'), 2);

                $jamBelajarRows = $config['jamBelajar']['rows'] ?? [];
                $catatanJam = $config['jamBelajar']['catatan'] ?? '';

                $groupedJam = [];
                foreach ($jamBelajarRows as $r) {
                    $cls = $r['kelas'] ?? 'Umum';
                    $groupedJam[$cls][] = $r;
                }

                foreach ($groupedJam as $cls => $rows) {
                    $section->addTitle("Jadwal Kelas: $cls", 3);
                    $jamTable = $section->addTable($tableStyle);
                    $jamTable->addRow();
                    $jamTable->addCell(1500, $headerStyle)->addText('Hari', $headerTextStyle);
                    $jamTable->addCell(1500, $headerStyle)->addText('Jam Masuk', $headerTextStyle, 'Center');
                    $jamTable->addCell(1500, $headerStyle)->addText('Jam Pulang', $headerTextStyle, 'Center');
                    $jamTable->addCell(3000, $headerStyle)->addText('Efektif Pembelajaran', $headerTextStyle, 'Center');
                    $jamTable->addCell(2000, $headerStyle)->addText('Jam Istirahat', $headerTextStyle);

                    foreach ($rows as $r) {
                        $jamTable->addRow();
                        $jamTable->addCell(1500)->addText($r['hari'] ?? '', $boldCellTextStyle);
                        $jamTable->addCell(1500)->addText($r['masuk'] ?? '-', $cellTextStyle, 'Center');
                        $jamTable->addCell(1500)->addText($r['pulang'] ?? '-', $cellTextStyle, 'Center');
                        $jamTable->addCell(3000)->addText(($r['efektif_mulai'] ?? '-') . ' - ' . ($r['efektif_selesai'] ?? '-'), $cellTextStyle, 'Center');
                        $jamTable->addCell(2000)->addText($r['istirahat'] ?? '-', $cellTextStyle);
                    }
                }

                if ($catatanJam) {
                    $section->addTextBreak(1);
                    $section->addText('Catatan: ' . $catatanJam, ['italic' => true, 'color' => $mutedColor]);
                }
            }

            // III.C, D, E Prose sections
            if (!self::isSectionHidden('kurikulum_fase', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('kurikulum_fase', $config, 'III.C. Fase Pembelajaran dan Syarat Kelanjutan Fase'), 2);
                $section->addText($config['kurikulumFase'] ?? '', null, 'Justified');
            }

            if (!self::isSectionHidden('sistem_penilaian', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('sistem_penilaian', $config, 'III.D. Sistem Penilaian'), 2);
                $section->addText($config['sistemPenilaian'] ?? '', null, 'Justified');
            }

            if (!self::isSectionHidden('kurikulum_lain', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('kurikulum_lain', $config, 'III.E. Lain-lain'), 2);
                $section->addText($config['kurikulumLain'] ?? '', null, 'Justified');
            }
        }

        // 6. BAB IV. Program Kesiswaan
        if (!self::isSectionHidden('bab_iv_header', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('bab_iv_header', $config, 'BAB IV: Program Kesiswaan'), 1);

            if (!self::isSectionHidden('kesiswaan_sipp', $config)) {
                $section->addTitle(self::getSectionTitle('kesiswaan_sipp', $config, 'IV.A. PROGRAM PENGEMBANGAN KARAKTER'), 2);
                $section->addText($config['kesiswaanSipp'] ?? '', null, 'Justified');

                // Kesiswaan SIPP Table (if program kerja mapping is configured)
                $sippTable = $config['kesiswaanSippTable'] ?? [];
                if (!empty($sippTable)) {
                    $section->addTextBreak(1);
                    $sTable = $section->addTable($tableStyle);
                    $sTable->addRow();
                    $sTable->addCell(1000, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                    $sTable->addCell(5000, $headerStyle)->addText('Program Kerja', $headerTextStyle);
                    $sTable->addCell(3500, $headerStyle)->addText('Catatan', $headerTextStyle);

                    $sNo = 1;
                    foreach ($sippTable as $row) {
                        $pkName = self::getProgramKerjaName($row['id_program_kerja'] ?? null, $config);
                        $sTable->addRow();
                        $sTable->addCell(1000)->addText($sNo++, $cellTextStyle, 'Center');
                        $sTable->addCell(5000)->addText($pkName, $boldCellTextStyle);
                        $sTable->addCell(3500)->addText($row['catatan'] ?? '-', $cellTextStyle);
                    }
                }
            }

            // IV.B. Program Ekstrakurikuler
            if (!self::isSectionHidden('ekstrakurikuler', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('ekstrakurikuler', $config, 'IV.B. PROGRAM EKSTRAKURIKULER'), 2);

                $ekskul = $config['ekstrakurikuler'] ?? [];
                $ekskulTable = $section->addTable($tableStyle);
                $ekskulTable->addRow();
                $ekskulTable->addCell(800, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $ekskulTable->addCell(4000, $headerStyle)->addText('Ekstrakurikuler', $headerTextStyle);
                $ekskulTable->addCell(2500, $headerStyle)->addText('Pembina / Pelatih', $headerTextStyle);
                $ekskulTable->addCell(2500, $headerStyle)->addText('Jabatan / Peran', $headerTextStyle);

                $ekNo = 1;
                foreach ($ekskul as $e) {
                    $name = $e['extracurricular_name'] ?? $e['nama_ekskul'] ?? $e['nama'] ?? '-';
                    $tutor = $e['employee_name'] ?? '-';
                    $pos = $e['position'] ?? '-';

                    $ekskulTable->addRow();
                    $ekskulTable->addCell(800)->addText($ekNo++, $cellTextStyle, 'Center');
                    $ekskulTable->addCell(4000)->addText($name, $boldCellTextStyle);
                    $ekskulTable->addCell(2500)->addText($tutor, $cellTextStyle);
                    $ekskulTable->addCell(2500)->addText($pos, $cellTextStyle);
                }

                if (!empty($config['ekstrakurikulerExtra'])) {
                    $section->addTextBreak(1);
                    self::addHtmlSafe($section, $config['ekstrakurikulerExtra']);
                }
            }

            // IV.C. Program Kokurikuler
            if (!self::isSectionHidden('kokurikuler', $config)) {
                $kokurikulerTable = $config['kokurikulerTable'] ?? [];
                if (!empty($kokurikulerTable)) {
                    $section->addTextBreak(1);
                    $section->addTitle(self::getSectionTitle('kokurikuler', $config, 'IV.C. PROGRAM KOKURIKULER'), 2);

                    $kTable = $section->addTable($tableStyle);
                    $kTable->addRow();
                    $kTable->addCell(1000, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                    $kTable->addCell(5000, $headerStyle)->addText('Program Kerja', $headerTextStyle);
                    $kTable->addCell(3500, $headerStyle)->addText('Catatan', $headerTextStyle);

                    $kNo = 1;
                    foreach ($kokurikulerTable as $row) {
                        $pkName = self::getProgramKerjaName($row['id_program_kerja'] ?? null, $config);
                        $kTable->addRow();
                        $kTable->addCell(1000)->addText($kNo++, $cellTextStyle, 'Center');
                        $kTable->addCell(5000)->addText($pkName, $boldCellTextStyle);
                        $kTable->addCell(3500)->addText($row['catatan'] ?? '-', $cellTextStyle);
                    }
                }

                if (!empty($config['kokurikulerExtra'])) {
                    $section->addTextBreak(1);
                    self::addHtmlSafe($section, $config['kokurikulerExtra']);
                }
            }
        }

        // 7. BAB V. Budaya Sekolah
        if (!self::isSectionHidden('budaya_sekolah', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('budaya_sekolah', $config, 'BAB V: Budaya Sekolah: GREAT YAKOBIAN'), 1);

            $great = $config['greatYakobian'] ?? [];
            foreach ($great as $g) {
                $section->addTitle(($g['key'] ?? '') . ': ' . ($g['title'] ?? ''), 2);
                $section->addText($g['desc'] ?? '', null, 'Justified');
            }

            $section->addTextBreak(1);
            $section->addTitle('Pembiasaan Budaya Sekolah', 2);
            $budaya = $config['budayaSekolah'] ?? [];
            foreach ($budaya as $b) {
                $section->addTitle(($b['nama'] ?? '') . ' - ' . ($b['full'] ?? ''), 3);
                $section->addText($b['desc'] ?? '', null, 'Justified');
            }
        }

        // 8. BAB VI. Peraturan Sekolah
        if (!self::isSectionHidden('bab_vi_header', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('bab_vi_header', $config, 'BAB VI: Peraturan Sekolah'), 1);

            if (!self::isSectionHidden('peraturan_umum', $config)) {
                $section->addTitle(self::getSectionTitle('peraturan_umum', $config, 'VI.A. Peraturan dan Tata Tertib Sekolah'), 2);

                $section->addTitle('Kewajiban Orang Tua dan Siswa', 3);
                $kewajiban = $config['tataTertib']['kewajiban'] ?? [];
                if (is_array($kewajiban)) {
                    foreach ($kewajiban as $item) {
                        $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                    }
                } else {
                    $section->addText($kewajiban, null, 'Justified');
                }

                $section->addTitle('Hak Orang Tua dan Siswa', 3);
                $hak = $config['tataTertib']['hak'] ?? [];
                if (is_array($hak)) {
                    foreach ($hak as $item) {
                        $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                    }
                } else {
                    $section->addText($hak, null, 'Justified');
                }

                $section->addTitle('Larangan', 3);
                $larangan = $config['tataTertib']['larangan'] ?? [];
                if (is_array($larangan)) {
                    foreach ($larangan as $item) {
                        $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                    }
                } else {
                    $section->addText($larangan, null, 'Justified');
                }
            }

            if (!self::isSectionHidden('pelanggaran_sanksi', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('pelanggaran_sanksi', $config, 'VI.B. Pelanggaran dan Sanksi'), 2);
                $section->addText($config['pelanggaranSanksi'] ?? '', null, 'Justified');

                $sanksi = $config['tataTertib']['sanksi'] ?? [];
                if (!empty($sanksi)) {
                    $section->addTitle('Sanksi Kategori', 3);
                    if (is_array($sanksi)) {
                        foreach ($sanksi as $item) {
                            $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                        }
                    } else {
                        $section->addText($sanksi, null, 'Justified');
                    }
                }
            }

            if (!self::isSectionHidden('poin_prestasi', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('poin_prestasi', $config, 'VI.C. Poin Prestasi'), 2);
                $section->addText($config['poinPrestasi'] ?? '', null, 'Justified');
            }

            if (!self::isSectionHidden('apresiasi_lomba', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('apresiasi_lomba', $config, 'VI.D. Peraturan Sistem Apresiasi Lomba dan Seminar'), 2);
                $section->addText($config['apresiasiLomba'] ?? '', null, 'Justified');
            }
        }

        // 9. BAB VII. Penghargaan Siswa (Parsing HTML)
        if (!self::isSectionHidden('penghargaan_siswa', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('penghargaan_siswa', $config, 'BAB VII: Penetapan Penghargaan Siswa Berprestasi'), 1);
            $penghargaan = $config['penghargaanSiswa'] ?? '';
            if ($penghargaan) {
                self::addHtmlSafe($section, $penghargaan);
            }
        }

        // 10. BAB VIII. Perpustakaan (Parsing HTML)
        if (!self::isSectionHidden('perpustakaan', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('perpustakaan', $config, 'BAB VIII: Perpustakaan'), 1);
            $perpus = $config['perpustakaan'] ?? '';
            if ($perpus) {
                self::addHtmlSafe($section, $perpus);
            }
        }
 
        return $phpWord;
    }
 
    private static function getSectionTitle($id, $config, $default)
    {
        if (isset($config['customSectionTitles']) && isset($config['customSectionTitles'][$id])) {
            return $config['customSectionTitles'][$id];
        }
        return $default;
    }

    private static function isSectionHidden($id, $config)
    {
        $hiddenSections = $config['hiddenSections'] ?? [];
        if (in_array($id, $hiddenSections)) {
            return true;
        }
        $parentMap = [
            'kaldik' => 'bab_ii_header', 'tim_pengajar' => 'bab_ii_header', 'wali_kelas' => 'bab_ii_header',
            'kurikulum_struktur' => 'bab_iii_header', 'jam_belajar' => 'bab_iii_header',
            'kurikulum_fase' => 'bab_iii_header', 'sistem_penilaian' => 'bab_iii_header', 'kurikulum_lain' => 'bab_iii_header',
            'kesiswaan_sipp' => 'bab_iv_header', 'ekstrakurikuler' => 'bab_iv_header', 'kokurikuler' => 'bab_iv_header',
            'peraturan_umum' => 'bab_vi_header', 'pelanggaran_sanksi' => 'bab_vi_header',
            'poin_prestasi' => 'bab_vi_header', 'apresiasi_lomba' => 'bab_vi_header',
        ];
        if (isset($parentMap[$id]) && in_array($parentMap[$id], $hiddenSections)) {
            return true;
        }
        return false;
    }
 
    private static function addHtmlSafe($section, $html)
    {
        if (!$html) {
            return;
        }
 
        // Strip images to avoid local/remote file loading issues in PHPWord
        $html = preg_replace('/<img[^>]*>/i', '', $html);
        $html = str_replace(["\r", "\n"], '', $html);
 
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
 
        if ($loaded && $dom->documentElement) {
            self::parseNode($section, $dom->documentElement);
        }
    }
 
    private static function parseNode($context, $node, $style = [])
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text = trim($child->textContent);
                if ($text !== '') {
                    $context->addText($text, $style);
                }
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                $tagName = strtolower($child->nodeName);
                $newStyle = $style;
 
                switch ($tagName) {
                    case 'strong':
                    case 'b':
                        $newStyle['bold'] = true;
                        self::parseNode($context, $child, $newStyle);
                        break;
                    case 'em':
                    case 'i':
                        $newStyle['italic'] = true;
                        self::parseNode($context, $child, $newStyle);
                        break;
                    case 'p':
                        // If current context is a Section, create a TextRun, otherwise parse inline
                        if (method_exists($context, 'addTextRun')) {
                            $textRun = $context->addTextRun(['spaceAfter' => 120]);
                            self::parseNode($textRun, $child, $style);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'h1':
                        if (method_exists($context, 'addTitle')) {
                            $context->addTitle($child->textContent, 1);
                        } else {
                            $context->addText($child->textContent, array_merge($style, ['size' => 18, 'bold' => true]));
                        }
                        break;
                    case 'h2':
                        if (method_exists($context, 'addTitle')) {
                            $context->addTitle($child->textContent, 2);
                        } else {
                            $context->addText($child->textContent, array_merge($style, ['size' => 14, 'bold' => true]));
                        }
                        break;
                    case 'h3':
                        if (method_exists($context, 'addTitle')) {
                            $context->addTitle($child->textContent, 3);
                        } else {
                            $context->addText($child->textContent, array_merge($style, ['size' => 12, 'bold' => true]));
                        }
                        break;
                    case 'ul':
                        if (method_exists($context, 'addListItemRun')) {
                            self::parseList($context, $child, \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'ol':
                        if (method_exists($context, 'addListItemRun')) {
                            self::parseList($context, $child, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'br':
                        if (method_exists($context, 'addTextBreak')) {
                            $context->addTextBreak(1);
                        }
                        break;
                    default:
                        self::parseNode($context, $child, $style);
                        break;
                }
            }
        }
    }
 
    private static function parseList($section, $listNode, $type)
    {
        foreach ($listNode->childNodes as $li) {
            if ($li->nodeType === XML_ELEMENT_NODE && strtolower($li->nodeName) === 'li') {
                $textRun = $section->addListItemRun(0, $type);
                self::parseNode($textRun, $li);
            }
        }
    }
 
    private static function deepClean($data)
    {
        if (is_string($data)) {
            return self::cleanText($data);
        }
        if (is_array($data)) {
            foreach ($data as $key => $val) {
                $data[$key] = self::deepClean($val);
            }
        }
        return $data;
    }
 
    private static function cleanText($text)
    {
        if (!is_string($text)) {
            return $text;
        }
        
        // Decode HTML entities (e.g. &middot; or &nbsp; to real UTF-8 characters)
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Replace ampersands with 'dan' to ensure XML compliance
        return str_replace('&', 'dan', $text);
    }
 
    private static function getProgramKerjaName($id, $config)
    {
        if (!$id) return '-';
        $options = $config['programKerjaOptions'] ?? [];
        foreach ($options as $opt) {
            $dates = $opt['tanggal_pelaksanaan_kegiatan'] ?? [];
            foreach ($dates as $tgl) {
                if (strval($tgl['id'] ?? '') === strval($id)) {
                    $tglName = $tgl['nama_kegiatan'] ?? 'Kegiatan Utama';
                    return ($opt['nama_program_kerja'] ?? '') . ' - ' . $tglName;
                }
            }
            if (strval($opt['id'] ?? '') === strval($id)) {
                return $opt['nama_program_kerja'] ?? '-';
            }
        }
        return '-';
    }
}
