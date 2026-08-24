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
        if (Schema::hasTable('employee')) {
            Schema::table('employee', function (Blueprint $table) {
                if (!Schema::hasColumn('employee', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('unit');
                }
                if (!Schema::hasColumn('employee', 'employment_status')) {
                    $table->string('employment_status')->nullable()->after('is_active');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('employee')) {
            Schema::table('employee', function (Blueprint $table) {
                if (Schema::hasColumn('employee', 'employment_status')) {
                    $table->dropColumn('employment_status');
                }
                if (Schema::hasColumn('employee', 'is_active')) {
                    $table->dropColumn('is_active');
                }
            });
        }
    }
};
