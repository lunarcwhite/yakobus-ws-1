<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'master_fee_pendalaman_materi',
        'master_fee_bina_prestasi_akademik',
        'master_fee_bina_prestasi_non_akademik',
        'ekstrakurikulers',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->decimal('fee_alternate', 18, 5)->default(0);
            });

            $minimums = DB::table($table)->whereNotNull('id_organization')
                ->where('fee_pertemuan', '>', 0)
                ->selectRaw('id_organization, MIN(fee_pertemuan) as minimum_fee')
                ->groupBy('id_organization')->get();

            foreach ($minimums as $minimum) {
                DB::table($table)->where('id_organization', $minimum->id_organization)
                    ->update(['fee_alternate' => $minimum->minimum_fee]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn('fee_alternate'));
        }
    }
};
