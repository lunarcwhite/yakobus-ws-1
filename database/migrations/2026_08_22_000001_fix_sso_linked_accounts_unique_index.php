<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Memperbaiki unique index tabel sso_linked_accounts.
 *
 * Index lama: (application_code, local_user_id, linked_account_id)
 *   -> linked_account_id nullable sehingga NULL tidak dilindungi constraint,
 *      dua proses balapan dapat membuat 2 baris untuk user yang sama.
 *
 * Index baru: (application_code, local_user_id)
 *   -> sesuai kunci yang dipakai seluruh updateOrCreate di kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Bersihkan duplikat yang mungkin sudah terlanjur terbentuk akibat race
        // condition di atas index lama — pertahankan baris TERBARU per pasangan.
        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                DELETE s1 FROM sso_linked_accounts s1
                INNER JOIN sso_linked_accounts s2
                    ON s1.application_code = s2.application_code
                    AND s1.local_user_id = s2.local_user_id
                    AND s1.id < s2.id
            SQL);
        }

        Schema::table('sso_linked_accounts', function (Blueprint $table) {
            $table->dropUnique('sso_user_app_link_unique');
            $table->unique(['application_code', 'local_user_id'], 'sso_user_app_unique');
        });
    }

    public function down(): void
    {
        Schema::table('sso_linked_accounts', function (Blueprint $table) {
            $table->dropUnique('sso_user_app_unique');
            $table->unique(['application_code', 'local_user_id', 'linked_account_id'], 'sso_user_app_link_unique');
        });

        // Catatan: duplikat yang dihapus pada up() tidak dapat dikembalikan.
    }
};
