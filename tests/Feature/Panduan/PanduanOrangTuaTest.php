<?php

use App\Filament\Pages\Panduan\PanduanOrangTua;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('loads the calendar label for the selected school year instead of the newest record', function () {
    $calendarTables = [
        'tahun_pelajaran' => ['tahun_pelajaran', 'is_active'],
        'kategori_program_kerjas' => ['kategori_program_kerja'],
        'pj_holidays' => [],
        'pj_foundation_days' => [],
        'kalender_akademik' => ['id_organization', 'id_tahun_pelajaran'],
        'program_kerja' => ['id_organization', 'id_tahun_pelajaran', 'deleted_at'],
        'mpp_teacher_assignments' => ['id_organization', 'employee_name'],
        'kelas' => ['id_organization'],
        'branch_kelas' => ['id_kelas'],
        'penjadwalan_kelas' => ['id_kelas'],
        'ekstrakurikuler_ws4' => ['id_organization', 'extracurricular_name', 'employee_name', 'position'],
        'employee' => ['nama'],
        'panduan_orang_tua' => ['id_organization', 'id_tahun_pelajaran', 'nama_versi', 'konten_json', 'is_active'],
    ];

    foreach ($calendarTables as $tableName => $columns) {
        Schema::create($tableName, function (Blueprint $table) use ($columns) {
            $table->id();
            foreach ($columns as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
    }

    DB::table('tahun_pelajaran')->insert([
        ['id' => 1, 'tahun_pelajaran' => '2025/2026', 'is_active' => false],
        ['id' => 2, 'tahun_pelajaran' => '2026/2027', 'is_active' => true],
    ]);
    session(['tahun_pelajaran_aktif' => 1]);

    $page = new PanduanOrangTua;
    $page->mount();

    expect($page->calendarData['tahunPelajaranLabel'])->toBe('2025/2026');
});
