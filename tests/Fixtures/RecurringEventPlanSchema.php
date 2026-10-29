<?php

return function () {
    \Illuminate\Database\Eloquent\Model::unguard();

    if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_pelaksanaan_kegiatan')) {
        \Illuminate\Support\Facades\Schema::create('tanggal_pelaksanaan_kegiatan', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_program_kerja')->nullable();
            $table->string('nama_kegiatan')->nullable();
            $table->date('tanggal_mulai_kegiatan')->nullable();
            $table->date('tanggal_selesai_kegiatan')->nullable();
            $table->integer('frekuensi')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('tanggal_frekuensi_pelaksanaan_projects')) {
        \Illuminate\Support\Facades\Schema::create('tanggal_frekuensi_pelaksanaan_projects', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->integer('status_perencanaan')->nullable();
            $table->timestamp('lpj_submitted_at')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('bidang')) {
        \Illuminate\Support\Facades\Schema::create('bidang', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('bidang')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('program_kerja')) {
        \Illuminate\Support\Facades\Schema::create('program_kerja', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('program_kerja')->nullable();
            $table->string('kode_program_kerja')->nullable();
            $table->integer('status_input_project')->nullable();
            $table->unsignedBigInteger('id_bidang')->nullable();
            $table->unsignedBigInteger('id_tahun_pelajaran')->nullable();
            $table->unsignedBigInteger('id_organization')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('tahun_pelajaran')) {
        \Illuminate\Support\Facades\Schema::create('tahun_pelajaran', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->string('tahun_pelajaran')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('approval_proposal')) {
        \Illuminate\Support\Facades\Schema::create('approval_proposal', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->integer('status_approved')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('linimasa_program_kerjas')) {
        \Illuminate\Support\Facades\Schema::create('linimasa_program_kerjas', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_tanggal_pelaksanaan_kegiatan')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->text('kegiatan')->nullable();
            $table->text('output')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->string('url_file')->nullable();
            $table->boolean('status')->nullable();
            $table->string('input_phase')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    if (!\Illuminate\Support\Facades\Schema::hasTable('linimasa_event_frekuensis')) {
        \Illuminate\Support\Facades\Schema::create('linimasa_event_frekuensis', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_aktivitas_kunci')->nullable();
            $table->unsignedBigInteger('id_employee')->nullable();
            $table->unsignedBigInteger('id_tgl_frekuensi')->nullable();
            $table->date('rencana_mulai')->nullable();
            $table->date('rencana_selesai')->nullable();
            $table->text('kegiatan')->nullable();
            $table->text('output')->nullable();
            $table->date('aktual_selesai')->nullable();
            $table->string('url_file')->nullable();
            $table->boolean('status')->nullable();
            $table->string('input_phase')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });
    }

    foreach ([
        'daftar_materis' => ['id_tanggal_pelaksanaan_kegiatan', 'materi', 'deskripsi'],
        'daftar_materi_event_frekuensis' => ['id_tgl_frekuensi', 'materi', 'deskripsi'],
        'panitia_program_kerjas' => ['id_tanggal_pelaksanaan_kegiatan', 'id_peran_panitia', 'tugas'],
        'panitia_events' => ['id_tanggal_pelaksanaan_kegiatan', 'id_peran_panitia', 'tugas'],
        'panitia_event_frekuensis' => ['id_tgl_frekuensi', 'id_peran_panitia', 'tugas'],
        'aktor_panitia_program_kerjas' => ['id_panitia_event', 'id_employee'],
        'kebutuhan_events' => ['id_tanggal_pelaksanaan_kegiatan', 'penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
        'kebutuhan_event_frekuensis' => ['id_tgl_frekuensi', 'penyedia_kebutuhan', 'tanggal_mulai_dibutuhkan'],
        'rincian_kebutuhan_events' => ['id_kebutuhan_event', 'item_kebutuhan', 'jumlah', 'durasi'],
        'rundown_tanggals' => ['id_tanggal_pelaksanaan_kegiatan', 'tanggal', 'keterangan'],
        'rundown_tanggal_frekuensis' => ['id_tgl_frekuensi', 'tanggal', 'keterangan'],
        'rundown_events' => ['id_tanggal_rundown', 'jam_mulai', 'jam_selesai', 'aktivitas', 'id_daftar_materi', 'PIC', 'lokasi'],
        'daftar_sdm_bukan_panitias' => ['id_tanggal_pelaksanaan_kegiatan', 'id_tgl_event', 'peran', 'tugas', 'id_program_kerja'],
        'daftar_sdm_event_frekuensis' => ['id_tgl_frekuensi', 'peran', 'tugas', 'id_program_kerja'],
        'aktor_sdm_bukan_panitias' => ['id_daftar_sdm_bukan_panitia', 'nama'],
        'sasaran_peserta_event_frekuensis' => ['id_tgl_event_frekuensi', 'id_jenjang', 'id_satuan_peserta', 'jumlah'],
        'sasaran_peserta_program_kerjas' => ['id_tgl_event', 'id_jenjang', 'id_satuan_peserta', 'jumlah'],
    ] as $tableName => $cols) {
        if (!\Illuminate\Support\Facades\Schema::hasTable($tableName)) {
            \Illuminate\Support\Facades\Schema::create($tableName, function (\Illuminate\Database\Schema\Blueprint $table) use ($cols) {
                $table->id();
                foreach ($cols as $col) {
                    $table->string($col)->nullable();
                }
                $table->timestamps();
            });
        }
    }
};