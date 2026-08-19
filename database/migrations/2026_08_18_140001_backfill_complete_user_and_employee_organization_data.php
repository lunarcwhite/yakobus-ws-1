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
        if (!Schema::hasTable('organization') || !Schema::hasTable('users') || !Schema::hasTable('user_organization')) {
            return;
        }

        $orgs = DB::table('organization')->get()->keyBy('nama_organization');

        // 1. Backfill employee_organization
        if (Schema::hasTable('employee') && Schema::hasTable('employee_organization')) {
            $employees = DB::table('employee')->whereNotNull('unit')->get();
            foreach ($employees as $emp) {
                $unitName = trim($emp->unit);
                if (isset($orgs[$unitName])) {
                    $orgId = $orgs[$unitName]->id;
                    $exists = DB::table('employee_organization')
                        ->where('id_employee', $emp->id)
                        ->where('id_organization', $orgId)
                        ->exists();

                    if (!$exists) {
                        DB::table('employee_organization')->insert([
                            'id_employee' => $emp->id,
                            'id_organization' => $orgId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }

        // 2. Backfill user_organization
        $emailPrefixToOrg = [
            'tk@' => 'TK',
            'hd_tk@' => 'TK',
            'sd@' => 'SD',
            'hd_sd@' => 'SD',
            'smp@' => 'SMP',
            'hd_smp@' => 'SMP',
            'sma@' => 'SMA',
            'hd_sma@' => 'SMA',
            'dc@' => 'DC',
            'hd_dc@' => 'DC',
            'lii@' => 'LII',
            'hd_lii@' => 'LII',
            'ccd@' => 'CCD',
            'hd_ccd@' => 'CCD',
            'mmp@' => 'MMP',
            'hd_mmp@' => 'MMP',
            'hr@' => 'HR',
            'hd_hr@' => 'HR',
            'ga1@' => 'GA1',
            'ga2@' => 'GA2',
            'finance_operation@' => 'FO',
            'foundation_board@' => 'YAYASAN',
            'manajemen_yayasan@' => 'YAYASAN',
        ];

        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $orgIdsToAttach = [];

            // A. Relasi via employee
            if (Schema::hasTable('employee')) {
                $emp = DB::table('employee')->where('user_id', $user->id)->first();
                if ($emp && !empty($emp->unit)) {
                    $unitName = trim($emp->unit);
                    if (isset($orgs[$unitName])) {
                        $orgIdsToAttach[] = $orgs[$unitName]->id;
                    }
                }

                // Cek dari tabel kepala_unit jika ada
                if ($emp && Schema::hasTable('kepala_unit')) {
                    $ku = DB::table('kepala_unit')->where('id_employee', $emp->id)->first();
                    if ($ku) {
                        $orgIdsToAttach[] = $ku->id_organization;
                    }
                }
            }

            // B. Pola prefix email untuk akun unit / kepala unit
            foreach ($emailPrefixToOrg as $prefix => $orgName) {
                if (str_starts_with($user->email, $prefix)) {
                    if (isset($orgs[$orgName])) {
                        $orgIdsToAttach[] = $orgs[$orgName]->id;
                    }
                    break;
                }
            }

            $orgIdsToAttach = array_unique($orgIdsToAttach);

            foreach ($orgIdsToAttach as $oid) {
                $exists = DB::table('user_organization')
                    ->where('id_user', $user->id)
                    ->where('id_organization', $oid)
                    ->exists();

                if (!$exists) {
                    DB::table('user_organization')->insert([
                        'id_user' => $user->id,
                        'id_organization' => $oid,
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
        // Data backfill migration — non destructive reverse
    }
};
