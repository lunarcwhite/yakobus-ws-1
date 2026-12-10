<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_fee_bimbingan_khusus', function (Blueprint $table): void {
            if (! Schema::hasColumn('master_fee_bimbingan_khusus', 'binsus_id')) {
                $table->string('binsus_id')->nullable()->after('id_organization');
            }

            if (! Schema::hasColumn('master_fee_bimbingan_khusus', 'unit_id')) {
                $table->string('unit_id')->nullable()->after('binsus_id');
            }

            $table->unsignedBigInteger('id_organization')->nullable()->change();
        });

        Schema::table('master_fee_bimbingan_khusus', function (Blueprint $table): void {
            $table->unique(['binsus_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::table('master_fee_bimbingan_khusus', function (Blueprint $table): void {
            $table->dropUnique(['binsus_id', 'unit_id']);
            $table->dropColumn(['binsus_id', 'unit_id']);
        });
    }
};
