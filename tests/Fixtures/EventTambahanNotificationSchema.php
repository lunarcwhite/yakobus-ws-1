<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return function (): void {
    if (! Schema::hasTable('pengajuan_event_tambahan')) {
        Schema::create('pengajuan_event_tambahan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja');
            $table->unsignedBigInteger('created_by');
            $table->string('status');
            $table->json('data_event');
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
