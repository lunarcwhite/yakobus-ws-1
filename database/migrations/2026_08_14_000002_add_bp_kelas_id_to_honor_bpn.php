<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('honor_bina_prestasi_non_akademik', function (Blueprint $t) { $t->string('bp_kelas_id')->nullable()->after('bpn_id'); }); }
    public function down(): void { Schema::table('honor_bina_prestasi_non_akademik', function (Blueprint $t) { $t->dropColumn('bp_kelas_id'); }); }
};
