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
        if (Schema::hasColumn('users', 'id_organization')) {
            $foreignKeys = collect(Schema::getForeignKeys('users'));
            $fk = $foreignKeys->first(fn ($key) => in_array('id_organization', $key['columns'] ?? []));

            if ($fk) {
                Schema::table('users', function (Blueprint $table) use ($fk) {
                    $table->dropForeign($fk['name']);
                });
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('id_organization');
            });
        }

        if (Schema::hasColumn('users', 'level')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('level');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'id_organization')) {
                $table->unsignedBigInteger('id_organization')->nullable();
            }
            if (!Schema::hasColumn('users', 'level')) {
                $table->string('level')->nullable();
            }
        });
    }
};
