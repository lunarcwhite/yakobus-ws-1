<?php

namespace Tests\Unit\Cetak;

use Tests\TestCase;

class CetakDokumenHitamPutihTest extends TestCase
{
    public function test_anggaran_program_templates_use_black_and_white_styling(): void
    {
        $files = [
            resource_path('views/pdf/anggaran-program.blade.php'),
            resource_path('views/pdf/anggaran-program-preview.blade.php'),
        ];

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $content = file_get_contents($file);

            // Pastikan tidak ada lagi warna biru/navy lama
            $this->assertStringNotContainsString('#0284c7', $content, "File {$file} masih memuat warna biru #0284c7");
            $this->assertStringNotContainsString('#1e293b', $content, "File {$file} masih memuat warna navy #1e293b");
            $this->assertStringNotContainsString('#0f172a', $content, "File {$file} masih memuat warna navy #0f172a");

            // Pastikan menggunakan border dan warna teks hitam
            $this->assertStringContainsString('color: #000', $content);
            $this->assertStringContainsString('1px solid #000', $content);
        }
    }

    public function test_lpj_and_project_report_surplus_defisit_is_black_and_white(): void
    {
        $lpjFile = resource_path('views/pdf/lpj.blade.php');
        $this->assertFileExists($lpjFile);
        $lpjContent = file_get_contents($lpjFile);

        // Pastikan tidak menggunakan merah #dc2626 atau hijau #16a34a pada surplus/defisit
        $this->assertStringNotContainsString('#dc2626', $lpjContent, 'LPJ masih menggunakan warna merah #dc2626');
        $this->assertStringNotContainsString('#16a34a', $lpjContent, 'LPJ masih menggunakan warna hijau #16a34a');
        $this->assertStringNotContainsString('#666', $lpjContent, 'LPJ footer note masih menggunakan warna abu-abu #666');

        $reportFile = resource_path('views/pdf/project-report.blade.php');
        $this->assertFileExists($reportFile);
        $reportContent = file_get_contents($reportFile);

        $this->assertStringNotContainsString('#dc2626', $reportContent, 'Project Report masih menggunakan warna merah #dc2626');
        $this->assertStringNotContainsString('#16a34a', $reportContent, 'Project Report masih menggunakan warna hijau #16a34a');
    }

    public function test_honor_purchasing_and_investasi_use_monochrome_logo(): void
    {
        $files = [
            resource_path('views/pdf/rekap-honor.blade.php'),
            resource_path('views/pdf/purchasing-project-satu.blade.php'),
            resource_path('views/pdf/purchasing-project-semua.blade.php'),
            resource_path('views/pdf/program-kerja-investasi.blade.php'),
        ];

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $content = file_get_contents($file);

            $this->assertStringContainsString('logoyakobus-bw.png', $content, "File {$file} harus menggunakan logo monokrom logoyakobus-bw.png");
            $this->assertStringNotContainsString("public_path('ico/logoyakobus.png')", $content, "File {$file} tidak boleh menggunakan logo berwarna");
        }
    }

    public function test_kwitansi_family_templates_use_monochrome_logo_and_preserve_page_number_label(): void
    {
        $files = [
            resource_path('views/pdf/kwitansi.blade.php'),
            resource_path('views/pdf/kwitansi-preview.blade.php'),
            resource_path('views/pdf/kwitansi-pengambilan-dana.blade.php'),
            resource_path('views/cetak/cash-in-receipt.blade.php'),
            resource_path('views/cetak/defisit-receipt.blade.php'),
        ];

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $content = file_get_contents($file);

            $this->assertStringContainsString('santoyakobuskwitansilogo-bw.png', $content, "File {$file} harus menggunakan logo santoyakobuskwitansilogo-bw.png");
        }

        // Pastikan warna rangkap label hal-1/hal-2/hal-3 tetap dipertahankan
        $pagedFiles = [
            resource_path('views/pdf/kwitansi-pengambilan-dana.blade.php'),
            resource_path('views/cetak/cash-in-receipt.blade.php'),
            resource_path('views/cetak/defisit-receipt.blade.php'),
        ];

        foreach ($pagedFiles as $file) {
            $content = file_get_contents($file);
            $this->assertStringContainsString('.rangkap-label', $content);
            $this->assertStringContainsString("['hal-1', 'hal-2', 'hal-3']", $content);
        }
    }

    public function test_lpj_table_margins_have_no_gaps(): void
    {
        $lpjFile = resource_path('views/pdf/lpj.blade.php');
        $this->assertFileExists($lpjFile);
        $lpjContent = file_get_contents($lpjFile);

        // Pastikan margin-bottom tidak menggunakan margin 15px pada tabel informasi dan realisasi budget agar menyatu tanpa celah
        $this->assertMatchesRegularExpression('/\.info-table\s*\{[^}]*margin-bottom:\s*-1px;/', $lpjContent);
        $this->assertMatchesRegularExpression('/\.budget-table\s*\{[^}]*margin-bottom:\s*-1px;/', $lpjContent);

        // Pastikan stamp 'Dicetak pada' dipindahkan ke header-right dan tidak menyebabkan halaman kedua terpisah
        $this->assertStringContainsString('Dicetak pada:', $lpjContent);
        $this->assertStringNotContainsString('class="footer-note"', $lpjContent);
    }
}


