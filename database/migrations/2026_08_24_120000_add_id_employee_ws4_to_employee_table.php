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
        if (Schema::hasTable('employee') && !Schema::hasColumn('employee', 'id_employee_ws4')) {
            Schema::table('employee', function (Blueprint $table) {
                $table->unsignedBigInteger('id_employee_ws4')->nullable()->index()->after('employee_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('employee') && Schema::hasColumn('employee', 'id_employee_ws4')) {
            Schema::table('employee', function (Blueprint $table) {
                $table->dropIndex(['id_employee_ws4']);
                $table->dropColumn('id_employee_ws4');
            });
        }
    }
};
