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
        Schema::create('branch_kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_branch')->nullable();
            
            // Relational fields, both nullable
            $table->foreignId('id_employee')->nullable()->constrained('employee')->nullOnDelete();
            $table->foreignId('id_kelas')->nullable()->constrained('kelas')->nullOnDelete();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('branch_kelas');
    }
};
