<?php

use Illuminate\Database\Migrations\Migration;

// Migration ini tidak lagi diperlukan karena kolom bulan dan kegiatan
// telah digabungkan langsung ke tabel rincian_honor.
return new class extends Migration {
    public function up(): void
    {
    }
    public function down(): void
    {
    }
};
