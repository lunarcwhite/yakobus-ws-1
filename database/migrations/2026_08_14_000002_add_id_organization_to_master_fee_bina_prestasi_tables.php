<?php

use App\Models\MasterFeeBinaPrestasiAkademik;
use App\Models\MasterFeeBinaPrestasiNonAkademik;
use App\Models\Organization;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
            $table->foreignId('id_organization')
                ->nullable()
                ->after('id')
                ->constrained('organization', 'id')
                ->nullOnDelete();
        });

        Schema::table('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
            $table->foreignId('id_organization')
                ->nullable()
                ->after('id')
                ->constrained('organization', 'id')
                ->nullOnDelete();
        });

        // Backfill id_organization for existing records
        $this->backfillOrganizations();
    }

    public function down(): void
    {
        Schema::table('master_fee_bina_prestasi_akademik', function (Blueprint $table) {
            $table->dropForeign(['id_organization']);
            $table->dropColumn('id_organization');
        });

        Schema::table('master_fee_bina_prestasi_non_akademik', function (Blueprint $table) {
            $table->dropForeign(['id_organization']);
            $table->dropColumn('id_organization');
        });
    }

    private function backfillOrganizations(): void
    {
        try {
            $response = Http::timeout(10)->withHeaders([
                'Accept' => 'application/json',
                'X-API-Key' => config('app.ws2_api_key'),
            ])->get(rtrim(config('app.ws2_url'), '/') . '/ws1/units');

            $unitMap = [];
            if ($response->successful()) {
                foreach ($response->json('data') ?? [] as $unit) {
                    $id = $unit['id'] ?? null;
                    $name = $unit['name'] ?? $unit['nama'] ?? $unit['code'] ?? null;
                    if ($id && $name) {
                        $org = Organization::where('nama_organization', $name)->first();
                        if ($org) {
                            $unitMap[(string) $id] = $org->id;
                        }
                    }
                }
            }

            foreach (MasterFeeBinaPrestasiAkademik::all() as $item) {
                if (isset($unitMap[(string) $item->unit_id])) {
                    $item->update(['id_organization' => $unitMap[(string) $item->unit_id]]);
                }
            }

            foreach (MasterFeeBinaPrestasiNonAkademik::all() as $item) {
                if (isset($unitMap[(string) $item->unit_id])) {
                    $item->update(['id_organization' => $unitMap[(string) $item->unit_id]]);
                }
            }
        } catch (\Throwable) {
            // Ignore if WS-2 is unreachable during migration run
        }
    }
};
