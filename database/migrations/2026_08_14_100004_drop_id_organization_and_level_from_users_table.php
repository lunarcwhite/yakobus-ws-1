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
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'id_organization')) {
                // Drop foreign key if exists
                try {
                    $table->dropForeign(['id_organization']);
                } catch (\Throwable $e) {
                    // ignore if no foreign key constraint
                }
                $table->dropColumn('id_organization');
            }

            if (Schema::hasColumn('users', 'level')) {
                $table->dropColumn('level');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'id_organization')) {
                $table->unsignedBigInteger('id_organization')->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'level')) {
                $table->string('level')->nullable()->after('id_organization');
            }
        });
    }
};
