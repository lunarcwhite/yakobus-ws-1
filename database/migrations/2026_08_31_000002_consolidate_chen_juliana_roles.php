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

        // 1. Pastikan roles esensial (PLH, YAYASAN, MANAJEMEN) sudah terdaftar
        $roles = ['PLH', 'YAYASAN', 'MANAJEMEN'];
        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 2. Konsolidasikan peran ke akun utama CHEN JULIANA (executive_director@mail.com)
        $mainUser = User::where('email', 'executive_director@mail.com')->first();
        if ($mainUser) {
            foreach ($roles as $roleName) {
                if (!$mainUser->hasRole($roleName)) {
                    $mainUser->assignRole($roleName);
                }
            }
        }

        // 3. Beri juga akses peran ke akun sekunder CHEN JULIANA tanpa menghapus akunnya
        $secondaryEmails = [
            'foundation_board@mail.com',
            'manajemen_yayasan@mail.com',
        ];

        foreach ($secondaryEmails as $email) {
            $user = User::where('email', $email)->first();
            if ($user) {
                foreach ($roles as $roleName) {
                    if (!$user->hasRole($roleName)) {
                        $user->assignRole($roleName);
                    }
                }
            }
        }

        // 4. Pastikan user_organization terhubung ke YAYASAN
        if (Schema::hasTable('organization') && Schema::hasTable('user_organization')) {
            $yayasanOrg = Organization::where('nama_organization', 'YAYASAN')->first();
            if ($yayasanOrg && $mainUser) {
                if (!DB::table('user_organization')->where('id_user', $mainUser->id)->where('id_organization', $yayasanOrg->id)->exists()) {
                    DB::table('user_organization')->insert([
                        'id_user' => $mainUser->id,
                        'id_organization' => $yayasanOrg->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // 5. Hubungkan profil kepegawaian Employee CHEN JULIANA ke akun utama (User ID 22)
        if (Schema::hasTable('employee') && $mainUser) {
            DB::table('employee')
                ->where('nama', 'CHEN JULIANA')
                ->update(['user_id' => $mainUser->id]);
        }

        // 6. Hubungkan profil kepegawaian Employee THERESIA EMIYATI ke akun finance_operation@mail.com
        if (Schema::hasTable('employee')) {
            $uFinance = User::where('email', 'finance_operation@mail.com')->first();
            if ($uFinance) {
                DB::table('employee')
                    ->where('nama', 'THERESIA EMIYATI')
                    ->update(['user_id' => $uFinance->id]);
            }
        }

        // 7. Hubungkan akun Purchasing ke profil kepegawaian Employee LISA WIBOWO
        if (Schema::hasTable('employee')) {
            $uPurchasing = User::where('email', 'purchasing@mail.com')->first();
            if ($uPurchasing) {
                // Update nama akun menjadi LISA WIBOWO
                $uPurchasing->update(['name' => 'LISA WIBOWO']);

                // Tautkan record Employee
                DB::table('employee')
                    ->where('nama', 'LISA WIBOWO')
                    ->update(['user_id' => $uPurchasing->id]);

                // Tautkan user_organization ke YAYASAN
                if (Schema::hasTable('organization') && Schema::hasTable('user_organization')) {
                    $yayasanOrg = Organization::where('nama_organization', 'YAYASAN')->first();
                    if ($yayasanOrg && !DB::table('user_organization')->where('id_user', $uPurchasing->id)->where('id_organization', $yayasanOrg->id)->exists()) {
                        DB::table('user_organization')->insert([
                            'id_user' => $uPurchasing->id,
                            'id_organization' => $yayasanOrg->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Pastikan role PURCHASING terpasang pada akun
                $purchasingRole = Role::firstOrCreate(['name' => 'PURCHASING', 'guard_name' => 'web']);
                if (!$uPurchasing->hasRole('PURCHASING')) {
                    $uPurchasing->assignRole('PURCHASING');
                }

                // Pastikan permissions esensial untuk PURCHASING terdaftar dan terpasang
                if (Schema::hasTable('permissions')) {
                    $essentialPermissions = ['View:PurchasingProject', 'View:ProgramKerja', 'View:AnggaranProgramKerja'];
                    foreach ($essentialPermissions as $permName) {
                        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
                        if (!$purchasingRole->hasPermissionTo($perm)) {
                            $purchasingRole->givePermissionTo($perm);
                        }
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive
    }
};
