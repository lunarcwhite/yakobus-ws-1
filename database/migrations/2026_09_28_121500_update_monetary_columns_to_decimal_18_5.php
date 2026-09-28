<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. anggaran_program_kerja
        if (Schema::hasTable('anggaran_program_kerja')) {
            Schema::table('anggaran_program_kerja', function (Blueprint $table) {
                if (Schema::hasColumn('anggaran_program_kerja', 'harga_satuan')) {
                    $table->decimal('harga_satuan', 18, 5)->nullable()->change();
                }
                if (Schema::hasColumn('anggaran_program_kerja', 'total_budget_line')) {
                    $table->decimal('total_budget_line', 18, 5)->nullable()->change();
                }
            });
        }

        // 2. update_anggaran_program_kerja
        if (Schema::hasTable('update_anggaran_program_kerja')) {
            Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
                if (Schema::hasColumn('update_anggaran_program_kerja', 'harga_satuan')) {
                    $table->decimal('harga_satuan', 18, 5)->nullable()->change();
                }
                if (Schema::hasColumn('update_anggaran_program_kerja', 'total_budget_line')) {
                    $table->decimal('total_budget_line', 18, 5)->nullable()->change();
                }
            });
        }

        // 3. realisasi_anggarans
        if (Schema::hasTable('realisasi_anggarans')) {
            Schema::table('realisasi_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('realisasi_anggarans', 'harga_satuan')) {
                    $table->decimal('harga_satuan', 18, 5)->nullable()->change();
                }
                if (Schema::hasColumn('realisasi_anggarans', 'total')) {
                    $table->decimal('total', 18, 5)->nullable()->change();
                }
            });
        }

        // 4. penggunaan_anggarans
        if (Schema::hasTable('penggunaan_anggarans')) {
            Schema::table('penggunaan_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('penggunaan_anggarans', 'harga_satuan')) {
                    $table->decimal('harga_satuan', 18, 5)->nullable()->change();
                }
                if (Schema::hasColumn('penggunaan_anggarans', 'jumlah')) {
                    $table->decimal('jumlah', 18, 5)->nullable()->change();
                }
            });
        }

        // 5. rincian_item_pencairan_anggarans
        if (Schema::hasTable('rincian_item_pencairan_anggarans')) {
            Schema::table('rincian_item_pencairan_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('rincian_item_pencairan_anggarans', 'jumlah_pengajuan')) {
                    $table->decimal('jumlah_pengajuan', 18, 5)->nullable()->change();
                }
            });
        }

        // 6. pengajuan_pencairan_anggarans
        if (Schema::hasTable('pengajuan_pencairan_anggarans')) {
            Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_pencairan_anggarans', 'jumlah_pengajuan_pencairan_anggaran')) {
                    $table->decimal('jumlah_pengajuan_pencairan_anggaran', 18, 5)->default(0)->change();
                }
            });
        }

        // 7. pengajuan_anggaran_diambils
        if (Schema::hasTable('pengajuan_anggaran_diambils')) {
            Schema::table('pengajuan_anggaran_diambils', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_anggaran_diambils', 'jumlah_anggaran_yang_diambil')) {
                    $table->decimal('jumlah_anggaran_yang_diambil', 18, 5)->nullable()->change();
                }
            });
        }

        // 8. master_fee_bina_prestasi_akademik
        if (Schema::hasTable('master_fee_bina_prestasi_akademik')) {
            Schema::table('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
                if (Schema::hasColumn('master_fee_bina_prestasi_akademik', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 18, 5)->change();
                }
            });
        }

        // 9. bina_prestasi_academics
        if (Schema::hasTable('bina_prestasi_academics')) {
            Schema::table('bina_prestasi_academics', function (Blueprint $table) {
                if (Schema::hasColumn('bina_prestasi_academics', 'fee')) {
                    $table->decimal('fee', 18, 5)->change();
                }
            });
        }

        // 10. master_fee_bina_prestasi_non_akademik
        if (Schema::hasTable('master_fee_bina_prestasi_non_akademik')) {
            Schema::table('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
                if (Schema::hasColumn('master_fee_bina_prestasi_non_akademik', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 18, 5)->change();
                }
            });
        }

        // 11. bina_prestasi_non_akademik
        if (Schema::hasTable('bina_prestasi_non_akademik')) {
            Schema::table('bina_prestasi_non_akademik', function (Blueprint $table) {
                if (Schema::hasColumn('bina_prestasi_non_akademik', 'fee')) {
                    $table->decimal('fee', 18, 5)->change();
                }
            });
        }

        // 12. master_fee_pendalaman_materi
        if (Schema::hasTable('master_fee_pendalaman_materi')) {
            Schema::table('master_fee_pendalaman_materi', function (Blueprint $table) {
                if (Schema::hasColumn('master_fee_pendalaman_materi', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 18, 5)->default(0)->change();
                }
            });
        }

        // 13. honor_pendalaman_materi
        if (Schema::hasTable('honor_pendalaman_materi')) {
            Schema::table('honor_pendalaman_materi', function (Blueprint $table) {
                if (Schema::hasColumn('honor_pendalaman_materi', 'fee')) {
                    $table->decimal('fee', 18, 5)->default(0)->change();
                }
            });
        }

        // 14. rekap_honor_per_orangs
        if (Schema::hasTable('rekap_honor_per_orangs')) {
            Schema::table('rekap_honor_per_orangs', function (Blueprint $table) {
                if (Schema::hasColumn('rekap_honor_per_orangs', 'total_honor')) {
                    $table->decimal('total_honor', 18, 5)->default(0)->change();
                }
                if (Schema::hasColumn('rekap_honor_per_orangs', 'dibayarkan')) {
                    $table->decimal('dibayarkan', 18, 5)->nullable()->change();
                }
            });
        }

        // 15. pengajuan_honors
        if (Schema::hasTable('pengajuan_honors')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_honors', 'fee')) {
                    $table->decimal('fee', 18, 5)->default(0)->change();
                }
                if (Schema::hasColumn('pengajuan_honors', 'total_amount')) {
                    $table->decimal('total_amount', 18, 5)->default(0)->change();
                }
            });
        }

        // 16. ekstrakurikulers
        if (Schema::hasTable('ekstrakurikulers')) {
            Schema::table('ekstrakurikulers', function (Blueprint $table) {
                if (Schema::hasColumn('ekstrakurikulers', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 18, 5)->nullable()->change();
                }
            });
        }

        // 17. honor
        if (Schema::hasTable('honor')) {
            Schema::table('honor', function (Blueprint $table) {
                if (Schema::hasColumn('honor', 'fee')) {
                    $table->decimal('fee', 18, 5)->nullable()->change();
                }
            });
        }

        // 18. rincian_honor
        if (Schema::hasTable('rincian_honor')) {
            Schema::table('rincian_honor', function (Blueprint $table) {
                if (Schema::hasColumn('rincian_honor', 'jumlah_honor')) {
                    $table->decimal('jumlah_honor', 18, 5)->nullable()->change();
                }
                if (Schema::hasColumn('rincian_honor', 'anggaran_per_pertemuan')) {
                    $table->decimal('anggaran_per_pertemuan', 18, 5)->nullable()->change();
                }
            });
        }

        // 19. fee_transports
        if (Schema::hasTable('fee_transports')) {
            Schema::table('fee_transports', function (Blueprint $table) {
                if (Schema::hasColumn('fee_transports', 'jumlah')) {
                    $table->decimal('jumlah', 18, 5)->default(60000)->change();
                }
            });
        }

        // 20. organization
        if (Schema::hasTable('organization')) {
            Schema::table('organization', function (Blueprint $table) {
                if (Schema::hasColumn('organization', 'anggaran_awal')) {
                    $table->decimal('anggaran_awal', 18, 5)->nullable()->change();
                }
            });
        }

        // 21. defisits
        if (Schema::hasTable('defisits')) {
            Schema::table('defisits', function (Blueprint $table) {
                if (Schema::hasColumn('defisits', 'jumlah_defisit')) {
                    $table->decimal('jumlah_defisit', 18, 5)->nullable()->change();
                }
            });
        }

        // 22. cash_ins
        if (Schema::hasTable('cash_ins')) {
            Schema::table('cash_ins', function (Blueprint $table) {
                if (Schema::hasColumn('cash_ins', 'jumlah_yang_dikembalikan')) {
                    $table->decimal('jumlah_yang_dikembalikan', 18, 5)->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('anggaran_program_kerja')) {
            Schema::table('anggaran_program_kerja', function (Blueprint $table) {
                if (Schema::hasColumn('anggaran_program_kerja', 'harga_satuan')) {
                    $table->float('harga_satuan')->nullable()->change();
                }
                if (Schema::hasColumn('anggaran_program_kerja', 'total_budget_line')) {
                    $table->float('total_budget_line')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('update_anggaran_program_kerja')) {
            Schema::table('update_anggaran_program_kerja', function (Blueprint $table) {
                if (Schema::hasColumn('update_anggaran_program_kerja', 'harga_satuan')) {
                    $table->float('harga_satuan')->nullable()->change();
                }
                if (Schema::hasColumn('update_anggaran_program_kerja', 'total_budget_line')) {
                    $table->float('total_budget_line')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('realisasi_anggarans')) {
            Schema::table('realisasi_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('realisasi_anggarans', 'harga_satuan')) {
                    $table->float('harga_satuan')->nullable()->change();
                }
                if (Schema::hasColumn('realisasi_anggarans', 'total')) {
                    $table->float('total')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('penggunaan_anggarans')) {
            Schema::table('penggunaan_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('penggunaan_anggarans', 'harga_satuan')) {
                    $table->double('harga_satuan')->nullable()->change();
                }
                if (Schema::hasColumn('penggunaan_anggarans', 'jumlah')) {
                    $table->double('jumlah')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('rincian_item_pencairan_anggarans')) {
            Schema::table('rincian_item_pencairan_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('rincian_item_pencairan_anggarans', 'jumlah_pengajuan')) {
                    $table->double('jumlah_pengajuan')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('pengajuan_pencairan_anggarans')) {
            Schema::table('pengajuan_pencairan_anggarans', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_pencairan_anggarans', 'jumlah_pengajuan_pencairan_anggaran')) {
                    $table->decimal('jumlah_pengajuan_pencairan_anggaran', 15, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('pengajuan_anggaran_diambils')) {
            Schema::table('pengajuan_anggaran_diambils', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_anggaran_diambils', 'jumlah_anggaran_yang_diambil')) {
                    $table->decimal('jumlah_anggaran_yang_diambil', 15, 2)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('master_fee_bina_prestasi_akademik')) {
            Schema::table('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
                if (Schema::hasColumn('master_fee_bina_prestasi_akademik', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 15, 2)->change();
                }
            });
        }

        if (Schema::hasTable('bina_prestasi_academics')) {
            Schema::table('bina_prestasi_academics', function (Blueprint $table) {
                if (Schema::hasColumn('bina_prestasi_academics', 'fee')) {
                    $table->decimal('fee', 15, 2)->change();
                }
            });
        }

        if (Schema::hasTable('master_fee_bina_prestasi_non_akademik')) {
            Schema::table('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
                if (Schema::hasColumn('master_fee_bina_prestasi_non_akademik', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 15, 2)->change();
                }
            });
        }

        if (Schema::hasTable('bina_prestasi_non_akademik')) {
            Schema::table('bina_prestasi_non_akademik', function (Blueprint $table) {
                if (Schema::hasColumn('bina_prestasi_non_akademik', 'fee')) {
                    $table->decimal('fee', 15, 2)->change();
                }
            });
        }

        if (Schema::hasTable('master_fee_pendalaman_materi')) {
            Schema::table('master_fee_pendalaman_materi', function (Blueprint $table) {
                if (Schema::hasColumn('master_fee_pendalaman_materi', 'fee_pertemuan')) {
                    $table->decimal('fee_pertemuan', 15, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('honor_pendalaman_materi')) {
            Schema::table('honor_pendalaman_materi', function (Blueprint $table) {
                if (Schema::hasColumn('honor_pendalaman_materi', 'fee')) {
                    $table->decimal('fee', 15, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('rekap_honor_per_orangs')) {
            Schema::table('rekap_honor_per_orangs', function (Blueprint $table) {
                if (Schema::hasColumn('rekap_honor_per_orangs', 'total_honor')) {
                    $table->double('total_honor', 15, 2)->default(0)->change();
                }
                if (Schema::hasColumn('rekap_honor_per_orangs', 'dibayarkan')) {
                    $table->double('dibayarkan', 15, 2)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('pengajuan_honors')) {
            Schema::table('pengajuan_honors', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan_honors', 'fee')) {
                    $table->double('fee', 15, 2)->default(0)->change();
                }
                if (Schema::hasColumn('pengajuan_honors', 'total_amount')) {
                    $table->double('total_amount', 15, 2)->default(0)->change();
                }
            });
        }

        if (Schema::hasTable('ekstrakurikulers')) {
            Schema::table('ekstrakurikulers', function (Blueprint $table) {
                if (Schema::hasColumn('ekstrakurikulers', 'fee_pertemuan')) {
                    $table->float('fee_pertemuan')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('honor')) {
            Schema::table('honor', function (Blueprint $table) {
                if (Schema::hasColumn('honor', 'fee')) {
                    $table->float('fee')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('rincian_honor')) {
            Schema::table('rincian_honor', function (Blueprint $table) {
                if (Schema::hasColumn('rincian_honor', 'jumlah_honor')) {
                    $table->float('jumlah_honor')->nullable()->change();
                }
                if (Schema::hasColumn('rincian_honor', 'anggaran_per_pertemuan')) {
                    $table->float('anggaran_per_pertemuan')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('fee_transports')) {
            Schema::table('fee_transports', function (Blueprint $table) {
                if (Schema::hasColumn('fee_transports', 'jumlah')) {
                    $table->decimal('jumlah', 15, 2)->default(60000)->change();
                }
            });
        }

        if (Schema::hasTable('organization')) {
            Schema::table('organization', function (Blueprint $table) {
                if (Schema::hasColumn('organization', 'anggaran_awal')) {
                    $table->decimal('anggaran_awal', 15, 2)->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('defisits')) {
            Schema::table('defisits', function (Blueprint $table) {
                if (Schema::hasColumn('defisits', 'jumlah_defisit')) {
                    $table->double('jumlah_defisit')->nullable()->change();
                }
            });
        }

        if (Schema::hasTable('cash_ins')) {
            Schema::table('cash_ins', function (Blueprint $table) {
                if (Schema::hasColumn('cash_ins', 'jumlah_yang_dikembalikan')) {
                    $table->double('jumlah_yang_dikembalikan')->nullable()->change();
                }
            });
        }
    }
};
