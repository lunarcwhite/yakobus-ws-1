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
        $pageMargins = $config['pageMargins'] ?? [];
        // Convert mm to twips (1 mm ≈ 56.7 twips), default 20mm ≈ 1134 twips
        $mt = (int) round(($pageMargins['top'] ?? 20) * 56.7);
        $mb = (int) round(($pageMargins['bottom'] ?? 20) * 56.7);
        $ml = (int) round(($pageMargins['left'] ?? 20) * 56.7);
        $mr = (int) round(($pageMargins['right'] ?? 20) * 56.7);
        $addSection = function ($args = []) use ($phpWord, $pageNumberPosition, $mt, $mb, $ml, $mr) {
            $defaultArgs = [
                'marginTop' => $mt,
                'marginBottom' => $mb,
                'marginLeft' => $ml,
                'marginRight' => $mr,
            ];
            $sec = $phpWord->addSection(array_merge($defaultArgs, $args));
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

        // Keep headings with the first content block and prevent split heading lines.
        $titleParagraphStyle = [
            'keepNext' => true,
            'keepLines' => true,
            'widowControl' => true,
        ];
        $phpWord->addTitleStyle(1, ['size' => 18, 'bold' => true, 'color' => $primaryColor], array_merge($titleParagraphStyle, ['spaceBefore' => 240, 'spaceAfter' => 120]));
        $phpWord->addTitleStyle(2, ['size' => 14, 'bold' => true, 'color' => $accentColor], array_merge($titleParagraphStyle, ['spaceBefore' => 180, 'spaceAfter' => 60]));
        $phpWord->addTitleStyle(3, ['size' => 12, 'bold' => true, 'color' => $primaryColor], array_merge($titleParagraphStyle, ['spaceBefore' => 120, 'spaceAfter' => 60]));

        // Paragraph styles
        $phpWord->addParagraphStyle('BodyText', [
            'alignment' => Jc::START,
            'spaceAfter' => 120,
            'lineHeight' => 1.25,
            'widowControl' => true,
        ]);
        $phpWord->addParagraphStyle('Center', [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 120,
        ]);

        // Table formatting styles
        // A4 usable width ≈ 9360 twips (210mm - 2 × 25.4mm margins = 159.2mm, 1mm ≈ 56.7 twips)
        // We use ~9500 as max table width to leave breathing room
        $tableStyle = [
            'borderColor' => 'D1D5DB',
            'borderSize' => 6,
            'cellMargin' => 100,
            'alignment' => JcTable::CENTER,
            'spaceBefore' => 120,
            'spaceAfter' => 120,
        ];

        // Paragraph style to keep headings with their following content
        $phpWord->addParagraphStyle('KeepWithNext', [
            'keepNext' => true,
            'spaceBefore' => 120,
            'spaceAfter' => 60,
        ]);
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
        $schoolInfo = $config['schoolInfo'] ?? [];
        $schoolName = $schoolInfo['name'] ?? "SMA Santo Yakobus";
        $brand = $schoolInfo['brand'] ?? "GREAT Yakobian";
        $academicYear = $schoolInfo['academic_year'] ?? "2024/2025";
        $motto = $schoolInfo['motto'] ?? "";
        $yayasan = $schoolInfo['yayasan'] ?? "Yayasan Santo Yakobus";
        $kepalaSekolah = $schoolInfo['kepala_sekolah'] ?? "";
        $coverImageUrl = $schoolInfo['coverImage'] ?? '';

        // Resolve cover image path from URL if present
        $coverImagePath = '';
        if ($coverImageUrl) {
            // Convert asset URL to filesystem path: /storage/uploads/xxx -> storage/app/public/uploads/xxx
            $relativePath = preg_replace('#^' . preg_quote(asset(''), '#') . '#', '', $coverImageUrl);
            if (str_starts_with($relativePath, 'storage/')) {
                $coverImagePath = storage_path('app/public/' . substr($relativePath, 8));
            } elseif (str_starts_with($relativePath, 'Panduan/')) {
                $coverImagePath = public_path($relativePath);
            } else {
                $coverImagePath = public_path(ltrim($relativePath, '/'));
            }
        }

        if ($coverImagePath && file_exists($coverImagePath)) {
            // Custom cover image — full page
            $section = $phpWord->addSection([
                'marginTop' => 0,
                'marginBottom' => 0,
                'marginLeft' => 0,
                'marginRight' => 0,
            ]);
            $section->addImage($coverImagePath, [
                'width' => 595,   // A4 width in points (~21cm)
                'height' => 842,  // A4 height in points (~29.7cm)
            ]);
        } else {
            // Default text-based cover — use user margins for consistency
            $section = $phpWord->addSection([
                'marginTop' => $mt,
                'marginBottom' => $mb,
                'marginLeft' => $ml,
                'marginRight' => $mr,
            ]);

        // Cover — Logo top-right
        $logoPath = public_path('Panduan/Logo-St-Yakobus.png');
        if (file_exists($logoPath)) {
            $section->addImage($logoPath, [
                'width' => 80,
                'alignment' => Jc::END,
                'wrappingStyle' => 'inline',
            ]);
        }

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
        } // end else (default cover)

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
            self::addRichText($section, $config['pengantar'] ?? '');
        }

        // 3. BAB I. Visi Misi & Spiritualitas
        if (!self::isSectionHidden('visi_misi', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('visi_misi', $config, 'BAB I: Visi Misi dan Spiritualitas Sekolah'), 1);

            $section->addTitle('I.A. Visi Sekolah', 2);
            $visi = $config['visiMisi']['visi'] ?? '';
            self::addRichText($section, $visi, ['italic' => true, 'size' => 12]);

            $section->addTitle('I.B. Misi Sekolah', 2);
            $misi = $config['visiMisi']['misi'] ?? [];
            if (is_array($misi)) {
                foreach ($misi as $idx => $m) {
                    $section->addListItem($m, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                }
            } else {
                self::addRichText($section, $misi);
            }

            $section->addTitle('I.C. Spiritualitas Sekolah', 2);
            $spiritualitas = $config['spiritualitas'] ?? '';
            self::addRichText($section, $spiritualitas);
        }

        // 4. BAB II. Kalender Akademik & Formasi Staff
        if (!self::isSectionHidden('bab_ii_header', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('bab_ii_header', $config, 'BAB II: Kalender Akademik dan Tim Pengajar'), 1);

            if (!self::isSectionHidden('kaldik', $config)) {
                $section->addTitle(self::getSectionTitle('kaldik', $config, 'II.A. Kalender Akademik'), 2);

                $detailEvents = $config['detailEvents'] ?? [];
                
                if (!empty($detailEvents)) {
                    $byBulan = [];
                    foreach ($detailEvents as $ev) {
                        $kategori = $ev['kategori'] ?? 'none';
                        if ($kategori !== 'libur' && $kategori !== 'pondasi') {
                            $bulan = $ev['bulan'] ?? 'Unknown';
                            $byBulan[$bulan][] = $ev;
                        }
                    }

                    $bulanOrder = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    
                    uksort($byBulan, function($a, $b) use ($bulanOrder) {
                        $partsA = explode(' ', $a);
                        $partsB = explode(' ', $b);
                        $mA = array_search($partsA[0], $bulanOrder);
                        $mB = array_search($partsB[0], $bulanOrder);
                        $yA = intval($partsA[1] ?? 0);
                        $yB = intval($partsB[1] ?? 0);

                        if ($yA === $yB) {
                            return $mA <=> $mB;
                        }
                        return $yA <=> $yB;
                    });

                    foreach ($byBulan as $bulanName => $events) {
                        $section->addTitle($bulanName, 3);
                        $kaldikTable = $section->addTable($tableStyle);
                        $kaldikTable->addRow();
                        $kaldikTable->addCell(2000, $headerStyle)->addText('Tanggal', $headerTextStyle, 'Center');
                        $kaldikTable->addCell(7500, $headerStyle)->addText('Kegiatan', $headerTextStyle);

                        foreach ($events as $ev) {
                            $kaldikTable->addRow();
                            $kaldikTable->addCell(2000)->addText(html_entity_decode(strip_tags($ev['tanggal'] ?? '')), $boldCellTextStyle, 'Center');
                            $kaldikTable->addCell(7500)->addText(html_entity_decode(strip_tags($ev['deskripsi'] ?? '')), $cellTextStyle);
                        }
                        $section->addTextBreak(1);
                    }
                } else {
                    $section->addText('Belum ada kegiatan akademik.', null, 'BodyText');
                    $section->addTextBreak(1);
                }
            }

            // II.B. Formasi Tim Pengajar
            if (!self::isSectionHidden('tim_pengajar', $config)) {
                $section->addPageBreak();
                $section->addTitle(self::getSectionTitle('tim_pengajar', $config, 'II.B. Formasi Tim Pengajar'), 2);

                $emps = $config['employeeList'] ?? [];
                $empTable = $section->addTable($tableStyle);
                $empTable->addRow();
                $empTable->addCell(700, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $empTable->addCell(4400, $headerStyle)->addText('Employee Name', $headerTextStyle);
                $empTable->addCell(2400, $headerStyle)->addText('Job Position', $headerTextStyle);
                $empTable->addCell(2400, $headerStyle)->addText('Structural Jobs', $headerTextStyle);

                if (empty($emps)) {
                    $empTable->addRow();
                    $empTable->addCell(9900, ['gridSpan' => 4])->addText('Tidak ada data guru untuk unit ini.', $cellTextStyle);
                } else {
                    $eNo = 1;
                    foreach ($emps as $emp) {
                        $empTable->addRow();
                        $empTable->addCell(700)->addText($eNo++, $cellTextStyle, 'Center');
                        $empTable->addCell(4400)->addText($emp['nama'] ?? '-', $boldCellTextStyle);
                        $empTable->addCell(2400)->addText($emp['job_position'] ?? '-', $cellTextStyle);
                        $empTable->addCell(2400)->addText($emp['job_level'] ?? '-', $cellTextStyle);
                    }
                }

                if (!empty($config['timPengajarExtra'])) {
                    $section->addTextBreak(1);
                    self::addHtmlSafe($section, $config['timPengajarExtra']);
                }
            }

            // II.C. Formasi Wali Kelas
            if (!self::isSectionHidden('wali_kelas', $config)) {
                $section->addPageBreak();
                $section->addTitle(self::getSectionTitle('wali_kelas', $config, 'II.C. Formasi Wali Kelas'), 2);

                $wali = $config['waliKelas'] ?? [];
                $waliTable = $section->addTable($tableStyle);
                $waliTable->addRow();
                $waliTable->addCell(700, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $waliTable->addCell(1600, $headerStyle)->addText('Kelas', $headerTextStyle, 'Center');
                $waliTable->addCell(800, $headerStyle)->addText('L', $headerTextStyle, 'Center');
                $waliTable->addCell(800, $headerStyle)->addText('P', $headerTextStyle, 'Center');
                $waliTable->addCell(1000, $headerStyle)->addText('Jml', $headerTextStyle, 'Center');
                $waliTable->addCell(4500, $headerStyle)->addText('Wali Kelas', $headerTextStyle);

                if (empty($wali)) {
                    $waliTable->addRow();
                    $waliTable->addCell(9400, ['gridSpan' => 6])->addText('Tidak ada data wali kelas.', $cellTextStyle);
                } else {
                    $wNo = 1;
                    foreach ($wali as $row) {
                        $waliTable->addRow();
                        $waliTable->addCell(700)->addText($wNo++, $cellTextStyle, 'Center');
                        $waliTable->addCell(1600)->addText($row['kelas'] ?? '-', $boldCellTextStyle, 'Center');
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
                    $stTable->addCell(700, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                    // Dynamic column widths: total available = 9500, fixed = 700 (No)
                    $numClasses = count($classes);
                    $mapelWidth = $numClasses > 0 ? 4500 : 8800;
                    $classColWidth = $numClasses > 0 ? max(900, (int)(4300 / $numClasses)) : 0;
                    $stTable->addCell($mapelWidth, $headerStyle)->addText('Mata Pelajaran', $headerTextStyle);
                    foreach ($classes as $c) {
                        $stTable->addCell($classColWidth, $headerStyle)->addText($c['nama_kelas'] ?? '', $headerTextStyle, 'Center');
                    }

                    $stNo = 1;
                    foreach ($kurikulumRows as $row) {
                        $stTable->addRow();
                        $stTable->addCell(700)->addText($stNo++, $cellTextStyle, 'Center');
                        $stTable->addCell($mapelWidth)->addText($row['mapel'] ?? '', $boldCellTextStyle);
                        foreach ($classes as $c) {
                            $checked = in_array($c['id'], ($row['classes'] ?? [])) ? '✔' : '—';
                            $stTable->addCell($classColWidth)->addText($checked, $cellTextStyle, 'Center');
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
                    $section->addText('Catatan:', ['italic' => true, 'bold' => true, 'color' => $mutedColor], 'BodyText');
                    self::addRichText($section, $catatanJam, ['italic' => true, 'color' => $mutedColor]);
                }
            }

            // III.C, D, E Prose sections
            if (!self::isSectionHidden('kurikulum_fase', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('kurikulum_fase', $config, 'III.C. Fase Pembelajaran dan Syarat Kelanjutan Fase'), 2);
                self::addRichText($section, $config['kurikulumFase'] ?? '');
            }

            if (!self::isSectionHidden('sistem_penilaian', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('sistem_penilaian', $config, 'III.D. Sistem Penilaian'), 2);
                self::addRichText($section, $config['sistemPenilaian'] ?? '');
            }

            if (!self::isSectionHidden('kurikulum_lain', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('kurikulum_lain', $config, 'III.E. Lain-lain'), 2);
                self::addRichText($section, $config['kurikulumLain'] ?? '');
            }
        }

        // 6. BAB IV. Program Kesiswaan
        if (!self::isSectionHidden('bab_iv_header', $config)) {
            $section = $addSection();
            $section->addTitle(self::getSectionTitle('bab_iv_header', $config, 'BAB IV: Program Kesiswaan'), 1);

            if (!self::isSectionHidden('kesiswaan_sipp', $config)) {
                $section->addTitle(self::getSectionTitle('kesiswaan_sipp', $config, 'IV.A. PROGRAM PENGEMBANGAN KARAKTER'), 2);
                self::addRichText($section, $config['kesiswaanSipp'] ?? '');

                // Kesiswaan SIPP Table (if program kerja mapping is configured)
                $sippTable = $config['kesiswaanSippTable'] ?? [];
                if (!empty($sippTable)) {
                    $section->addTextBreak(1);
                    $sTable = $section->addTable($tableStyle);
                    $sTable->addRow();
                    $sTable->addCell(700, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                    $sTable->addCell(5300, $headerStyle)->addText('Program Kerja', $headerTextStyle);
                    $sTable->addCell(3500, $headerStyle)->addText('Catatan', $headerTextStyle);

                    $sNo = 1;
                    foreach ($sippTable as $row) {
                        $pkName = self::getProgramKerjaName($row['id_program_kerja'] ?? null, $config);
                        $sTable->addRow();
                        $sTable->addCell(700)->addText($sNo++, $cellTextStyle, 'Center');
                        $sTable->addCell(5300)->addText($pkName, $boldCellTextStyle);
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
                $ekskulTable->addCell(700, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                $ekskulTable->addCell(4100, $headerStyle)->addText('Ekstrakurikuler', $headerTextStyle);
                $ekskulTable->addCell(2500, $headerStyle)->addText('Pembina / Pelatih', $headerTextStyle);
                $ekskulTable->addCell(2500, $headerStyle)->addText('Jabatan / Peran', $headerTextStyle);

                $ekNo = 1;
                foreach ($ekskul as $e) {
                    $name = $e['extracurricular_name'] ?? $e['nama_ekskul'] ?? $e['nama'] ?? '-';
                    $tutor = $e['employee_name'] ?? '-';
                    $pos = $e['position'] ?? '-';

                    $ekskulTable->addRow();
                    $ekskulTable->addCell(700)->addText($ekNo++, $cellTextStyle, 'Center');
                    $ekskulTable->addCell(4100)->addText($name, $boldCellTextStyle);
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
                    $kTable->addCell(700, $headerStyle)->addText('No', $headerTextStyle, 'Center');
                    $kTable->addCell(5300, $headerStyle)->addText('Program Kerja', $headerTextStyle);
                    $kTable->addCell(3500, $headerStyle)->addText('Catatan', $headerTextStyle);

                    $kNo = 1;
                    foreach ($kokurikulerTable as $row) {
                        $pkName = self::getProgramKerjaName($row['id_program_kerja'] ?? null, $config);
                        $kTable->addRow();
                        $kTable->addCell(700)->addText($kNo++, $cellTextStyle, 'Center');
                        $kTable->addCell(5300)->addText($pkName, $boldCellTextStyle);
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
                $section->addText($g['desc'] ?? '', null, 'BodyText');
            }

            $section->addTextBreak(1);
            $section->addTitle('Pembiasaan Budaya Sekolah', 2);
            $budaya = $config['budayaSekolah'] ?? [];
            foreach ($budaya as $b) {
                $section->addTitle(($b['nama'] ?? '') . ' - ' . ($b['full'] ?? ''), 3);
                $section->addText($b['desc'] ?? '', null, 'BodyText');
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
                    self::addRichText($section, $kewajiban);
                }

                $section->addTitle('Hak Orang Tua dan Siswa', 3);
                $hak = $config['tataTertib']['hak'] ?? [];
                if (is_array($hak)) {
                    foreach ($hak as $item) {
                        $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                    }
                } else {
                    self::addRichText($section, $hak);
                }

                $section->addTitle('Larangan', 3);
                $larangan = $config['tataTertib']['larangan'] ?? [];
                if (is_array($larangan)) {
                    foreach ($larangan as $item) {
                        $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                    }
                } else {
                    self::addRichText($section, $larangan);
                }
            }

            if (!self::isSectionHidden('pelanggaran_sanksi', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('pelanggaran_sanksi', $config, 'VI.B. Pelanggaran dan Sanksi'), 2);
                self::addRichText($section, $config['pelanggaranSanksi'] ?? '');

                $sanksi = $config['tataTertib']['sanksi'] ?? [];
                if (!empty($sanksi)) {
                    $section->addTitle('Sanksi Kategori', 3);
                    if (is_array($sanksi)) {
                        foreach ($sanksi as $item) {
                            $section->addListItem($item, 0, null, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                        }
                    } else {
                        self::addRichText($section, $sanksi);
                    }
                }
            }

            if (!self::isSectionHidden('poin_prestasi', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('poin_prestasi', $config, 'VI.C. Poin Prestasi'), 2);
                self::addRichText($section, $config['poinPrestasi'] ?? '');
            }

            if (!self::isSectionHidden('apresiasi_lomba', $config)) {
                $section->addTextBreak(1);
                $section->addTitle(self::getSectionTitle('apresiasi_lomba', $config, 'VI.D. Peraturan Sistem Apresiasi Lomba dan Seminar'), 2);
                self::addRichText($section, $config['apresiasiLomba'] ?? '');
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
 
    private static function addRichText($section, $content, array $fontStyle = []): void
    {
        if (!is_string($content) || trim($content) === '') {
            return;
        }

        if ($content !== strip_tags($content)) {
            self::addHtmlSafe($section, $content, $fontStyle);
            return;
        }

        foreach (preg_split('/\R/u', $content) as $paragraph) {
            if (trim($paragraph) === '') {
                $section->addTextBreak(1);
                continue;
            }

            $section->addText(trim($paragraph), $fontStyle ?: null, 'BodyText');
        }
    }

    private static function addHtmlSafe($section, $html, array $fontStyle = []): void
    {
        if (!is_string($html) || trim($html) === '') {
            return;
        }

        // Remote images and executable tags are intentionally excluded from Word output.
        $html = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', '', $html);
        $html = preg_replace('/<img[^>]*>/i', '', $html);
        $html = str_replace(["\r", "\n"], '', $html);

        $dom = new \DOMDocument();
        $previousLibxmlState = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);

        if ($loaded && $dom->documentElement) {
            self::parseNode($section, $dom->documentElement, $fontStyle);
        }
    }
 
    private static function parseNode($context, $node, $style = [])
    {
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                // Keep one whitespace around inline tags so "Halo <strong>Bapak</strong>"
                // does not become "HaloBapak" in the generated document.
                $text = preg_replace('/\s+/u', ' ', $child->textContent);
                if ($text !== '' && (trim($text) !== '' || !method_exists($context, 'addTextRun'))) {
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
                        if (self::supportsBlockElements($context)) {
                            $textRun = $context->addTextRun(['spaceAfter' => 120, 'alignment' => Jc::START]);
                            self::parseNode($textRun, $child, $style);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'h1':
                        self::addHtmlHeading($context, $child->textContent, 1, $style);
                        break;
                    case 'h2':
                        self::addHtmlHeading($context, $child->textContent, 2, $style);
                        break;
                    case 'h3':
                        self::addHtmlHeading($context, $child->textContent, 3, $style);
                        break;
                    case 'table':
                        if (self::supportsBlockElements($context)) {
                            self::parseTable($context, $child);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'ul':
                        if (self::supportsBlockElements($context)) {
                            self::parseList($context, $child, \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'ol':
                        if (self::supportsBlockElements($context)) {
                            self::parseList($context, $child, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER);
                        } else {
                            self::parseNode($context, $child, $style);
                        }
                        break;
                    case 'br':
                        $context->addTextBreak(1);
                        break;
                    default:
                        self::parseNode($context, $child, $style);
                        break;
                }
            }
        }
    }
 
    private static function supportsBlockElements($context): bool
    {
        return $context instanceof \PhpOffice\PhpWord\Element\Section
            || $context instanceof \PhpOffice\PhpWord\Element\Header
            || $context instanceof \PhpOffice\PhpWord\Element\Footer
            || $context instanceof \PhpOffice\PhpWord\Element\Cell
            || $context instanceof \PhpOffice\PhpWord\Element\TextBox;
    }

    private static function addHtmlHeading($context, string $text, int $depth, array $style): void
    {
        if (self::supportsBlockElements($context)) {
            $context->addTitle(trim($text), $depth);
            return;
        }

        $sizes = [1 => 18, 2 => 14, 3 => 12];
        $context->addText(trim($text), array_merge($style, [
            'size' => $sizes[$depth] ?? 12,
            'bold' => true,
        ]));
    }

    private static function parseTable($section, $tableNode): void
    {
        $rows = self::getTableRows($tableNode);
        if (empty($rows)) {
            return;
        }

        $columnCount = max(array_map(function ($row) {
            $count = 0;
            foreach ($row->childNodes as $cell) {
                if ($cell->nodeType === XML_ELEMENT_NODE && in_array(strtolower($cell->nodeName), ['td', 'th'], true)) {
                    $count += max(1, (int) $cell->getAttribute('colspan'));
                }
            }
            return $count;
        }, $rows));

        if ($columnCount < 1) {
            return;
        }

        $table = $section->addTable([
            'borderColor' => 'BFBFBF',
            'borderSize' => 6,
            'cellMargin' => 100,
            'alignment' => JcTable::CENTER,
        ]);
        $columnWidth = max(600, (int) floor(9500 / $columnCount));
        $activeRowSpans = [];

        foreach ($rows as $rowNode) {
            $isHeaderRow = strtolower($rowNode->parentNode?->nodeName ?? '') === 'thead';
            $row = $table->addRow(null, ['tblHeader' => $isHeaderRow, 'cantSplit' => true]);
            $cells = [];
            foreach ($rowNode->childNodes as $cellNode) {
                if ($cellNode->nodeType === XML_ELEMENT_NODE && in_array(strtolower($cellNode->nodeName), ['td', 'th'], true)) {
                    $cells[] = $cellNode;
                }
            }

            $column = 0;
            foreach ($cells as $cellNode) {
                while (isset($activeRowSpans[$column])) {
                    self::addContinuedMergeCell($row, $activeRowSpans, $column, $columnWidth);
                }

                $colspan = max(1, (int) $cellNode->getAttribute('colspan'));
                $rowspan = max(1, (int) $cellNode->getAttribute('rowspan'));
                $isHeaderCell = $isHeaderRow || strtolower($cellNode->nodeName) === 'th';
                $cellStyle = [
                    'valign' => 'center',
                    'bgColor' => $isHeaderCell ? '050F54' : 'FFFFFF',
                ];
                if ($colspan > 1) {
                    $cellStyle['gridSpan'] = $colspan;
                }
                if ($rowspan > 1) {
                    $cellStyle['vMerge'] = 'restart';
                    $activeRowSpans[$column] = ['remaining' => $rowspan - 1, 'colspan' => $colspan];
                }

                $cell = $row->addCell($columnWidth * $colspan, $cellStyle);
                $fontStyle = $isHeaderCell ? ['bold' => true, 'color' => 'FFFFFF', 'size' => 10] : ['size' => 10];
                self::parseNode($cell, $cellNode, $fontStyle);
                $column += $colspan;
            }

            while ($column < $columnCount) {
                if (isset($activeRowSpans[$column])) {
                    self::addContinuedMergeCell($row, $activeRowSpans, $column, $columnWidth);
                } else {
                    $row->addCell($columnWidth)->addText('');
                    $column++;
                }
            }
        }

        $section->addTextBreak(1);
    }

    private static function addContinuedMergeCell($row, array &$activeRowSpans, int &$column, int $columnWidth): void
    {
        $merge = $activeRowSpans[$column];
        $colspan = $merge['colspan'];
        $style = ['vMerge' => 'continue', 'valign' => 'center'];
        if ($colspan > 1) {
            $style['gridSpan'] = $colspan;
        }
        $row->addCell($columnWidth * $colspan, $style)->addText('');

        $activeRowSpans[$column]['remaining']--;
        if ($activeRowSpans[$column]['remaining'] <= 0) {
            unset($activeRowSpans[$column]);
        }
        $column += $colspan;
    }

    private static function getTableRows($tableNode): array
    {
        $rows = [];
        foreach ($tableNode->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $tagName = strtolower($child->nodeName);
            if ($tagName === 'tr') {
                $rows[] = $child;
            } elseif (in_array($tagName, ['thead', 'tbody', 'tfoot'], true)) {
                foreach ($child->childNodes as $row) {
                    if ($row->nodeType === XML_ELEMENT_NODE && strtolower($row->nodeName) === 'tr') {
                        $rows[] = $row;
                    }
                }
            }
        }
        return $rows;
    }

    private static function parseList($section, $listNode, $type, int $depth = 0): void
    {
        foreach ($listNode->childNodes as $li) {
            if ($li->nodeType !== XML_ELEMENT_NODE || strtolower($li->nodeName) !== 'li') {
                continue;
            }

            $textRun = $section->addListItemRun($depth, $type);
            foreach ($li->childNodes as $child) {
                $tagName = $child->nodeType === XML_ELEMENT_NODE ? strtolower($child->nodeName) : null;
                if (in_array($tagName, ['ul', 'ol'], true)) {
                    continue;
                }
                $wrapper = new \DOMDocument();
                $imported = $wrapper->importNode($child, true);
                $wrapper->appendChild($imported);
                self::parseNode($textRun, $wrapper);
            }

            foreach ($li->childNodes as $child) {
                if ($child->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }
                $tagName = strtolower($child->nodeName);
                if ($tagName === 'ul') {
                    self::parseList($section, $child, \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET_FILLED, $depth + 1);
                } elseif ($tagName === 'ol') {
                    self::parseList($section, $child, \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER, $depth + 1);
                }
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
