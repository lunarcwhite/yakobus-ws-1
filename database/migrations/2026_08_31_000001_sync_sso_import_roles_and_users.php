<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasTable('roles')) {
            return;
        }

        // 1. Update nama akun eksekutif & yayasan untuk SSO
        DB::table('users')->where('email', 'executive_director@mail.com')->update(['name' => 'CHEN JULIANA']);
        DB::table('users')->where('email', 'manajemen_yayasan@mail.com')->update(['name' => 'CHEN JULIANA']);
        DB::table('users')->where('email', 'foundation_board@mail.com')->update(['name' => 'CHEN JULIANA']);
        DB::table('users')->where('email', 'finance_operation@mail.com')->update(['name' => 'THERESIA EMIYATI']);

        // 2. Pastikan relasi organisasi untuk Executive Director / PLH ke YAYASAN
        if (Schema::hasTable('organization') && Schema::hasTable('user_organization')) {
            $u22 = User::where('email', 'executive_director@mail.com')->first();
            $yayasanOrg = Organization::where('nama_organization', 'YAYASAN')->first();

            if ($u22 && $yayasanOrg) {
                if (!DB::table('user_organization')->where('id_user', $u22->id)->where('id_organization', $yayasanOrg->id)->exists()) {
                    DB::table('user_organization')->insert([
                        'id_user' => $u22->id,
                        'id_organization' => $yayasanOrg->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // 3. Pastikan role Spatie esensial sudah ada
        $essentialRoles = [
            'SUPER_ADMIN', 'PLH', 'MANAJEMEN', 'KEUANGAN', 'YAYASAN',
            'KEPALA_UNIT', 'UNIT', 'PURCHASING', 'PIC', 'PIC_EVENT', 'PIC_LINIMASA',
        ];

        foreach ($essentialRoles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 4. Assign role KEPALA_UNIT ke seluruh user pegawai Kepala Unit
        if (Schema::hasTable('kepala_unit') && Schema::hasTable('employee')) {
            $kuUserIds = DB::table('kepala_unit')
                ->join('employee', 'kepala_unit.id_employee', '=', 'employee.id')
                ->whereNotNull('employee.user_id')
                ->pluck('employee.user_id')
                ->all();

            foreach ($kuUserIds as $userId) {
                $user = User::find($userId);
                if ($user && !$user->hasRole('KEPALA_UNIT')) {
                    $user->assignRole('KEPALA_UNIT');
                }
            }
        }

        // 5. Assign role UNIT ke seluruh user pegawai level WAKASEK
        if (Schema::hasTable('employee')) {
            $wakasekUserIds = DB::table('employee')
                ->where(function ($q) {
                    $q->where('job_level', 'WAKASEK')
                      ->orWhere('job_position', 'WAKASEK');
                })
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->all();

            foreach ($wakasekUserIds as $userId) {
                $user = User::find($userId);
                if ($user && !$user->hasRole('UNIT')) {
                    $user->assignRole('UNIT');
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No destructive reverse needed
    }
};
