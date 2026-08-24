<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'id_organization') && Schema::hasTable('user_organization')) {
            $usersWithOrg = DB::table('users')
                ->whereNotNull('id_organization')
                ->select('id', 'id_organization')
                ->get();

            foreach ($usersWithOrg as $user) {
                // Check if already exists in pivot
                $exists = DB::table('user_organization')
                    ->where('id_user', $user->id)
                    ->where('id_organization', $user->id_organization)
                    ->exists();

                if (!$exists) {
                    DB::table('user_organization')->insert([
                        'id_user' => $user->id,
                        'id_organization' => $user->id_organization,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive reverse needed for backfill data
    }
};
