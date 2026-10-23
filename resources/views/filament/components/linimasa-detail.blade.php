@php
    $linimasa = $record->linimasaProgramKerja()->orderByRaw("
        FIELD(input_phase, 
            'Design', 
            'Planning', 
            'Preparation', 
            'Implementation and Monitoring', 
            'Reporting and Evaluation'
        )
    ")->get();

    $isStatic = $linimasa->isEmpty();

    if ($isStatic) {
        $dbPhase = match ($fase) {
            'Desain' => 'Design',
            'Perencanaan' => 'Planning',
            'Persiapan' => 'Preparation',
            'Pelaksanaan' => 'Implementation and Monitoring',
            'Evaluasi' => 'Reporting and Evaluation',
            default => null,
        };

        // Get static tasks
        $staticTasks = [];
        $programKerjaId = $record->tanggalPelaksanaanKegiatan?->id_program_kerja;
        $tanggalId = $record->id;

        if ($dbPhase === 'Planning') {
            $staticTasks = [
                'Melengkapi data event (lokasi, output kunci, dll)',
                'Sinkronisasi budget event',
                'Membuat tujuan event',
                'Membuat daftar materi event',
                'Membuat daftar panitia',
                'Membuat daftar kebutuhan',
                'Membuat daftar rundown',
                'Membuat daftar SDM non panitia',
            ];
        } elseif ($dbPhase === 'Preparation') {
            $staticTasks = [
                'Membuat rincian daftar peserta',
                'Validasi daftar panitia',
                'Validasi daftar materi event',
                'Validasi daftar SDM non panitia',
                'Validasi daftar kebutuhan',
                'Validasi daftar rundown',
            ];
        }

        if ($programKerjaId && $dbPhase) {
            $keyActivities = \App\Models\AktivitasKunci::query()
                ->join('fase_program_kerja', 'aktivitas_kunci.id_fase_program_kerja', '=', 'fase_program_kerja.id')
                ->join('fase_aktifitas', 'fase_program_kerja.id_fase_aktifitas', '=', 'fase_aktifitas.id')
                ->where('fase_program_kerja.id_program_kerja', $programKerjaId)
                ->where('fase_aktifitas.fase', $dbPhase)
                ->pluck('aktivitas_kunci')
                ->toArray();
            $staticTasks = array_merge($staticTasks, $keyActivities);
        }
        $staticTasks = array_values(array_unique($staticTasks));

        $linimasa = collect();
        foreach ($staticTasks as $task) {
            $linimasa->push((object)[
                'input_phase' => $dbPhase ?? $fase,
                'kegiatan' => $task,
                'output' => '-',
                'rencana_mulai' => null,
                'rencana_selesai' => null,
                'employee' => null,
                'aktual_selesai' => null,
                'status' => 0,
                'url_file' => null,
            ]);
        }
    }
@endphp

<div class="linimasa-modal-container">
    <style>
        .linimasa-modal-container {
            color: #1f2937;
        }
        .dark .linimasa-modal-container {
            color: #f3f4f6;
        }
        .linimasa-alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-info {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
        }
        .dark .alert-info {
            background-color: rgba(30, 58, 138, 0.3);
            border-color: rgba(30, 58, 138, 0.5);
            color: #bfdbfe;
        }
        .linimasa-table-wrapper {
            overflow-x: auto;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }
        .dark .linimasa-table-wrapper {
            border-color: #374151;
        }
        .linimasa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            text-align: left;
        }
        .linimasa-table th {
            padding: 10px 12px;
            font-weight: 600;
            background-color: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
            color: #374151;
        }
        .dark .linimasa-table th {
            background-color: #111827;
            border-bottom-color: #374151;
            color: #d1d5db;
        }
        .linimasa-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f3f4f6;
            color: #4b5563;
        }
        .dark .linimasa-table td {
            border-bottom-color: #374151;
            color: #9ca3af;
        }
        .linimasa-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-fase {
            background-color: #f3f4f6;
            color: #374151;
        }
        .dark .badge-fase {
            background-color: #374151;
            color: #f3f4f6;
        }
        .badge-status-selesai {
            background-color: #dcfce7;
            color: #166534;
        }
        .dark .badge-status-selesai {
            background-color: rgba(22, 101, 52, 0.3);
            color: #4ade80;
        }
        .badge-status-belum {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .dark .badge-status-belum {
            background-color: rgba(153, 27, 27, 0.3);
            color: #fca5a5;
        }
    </style>

    @if($isStatic)
        <div class="linimasa-alert alert-info">
            <svg style="width: 20px; height: 20px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span><strong>Info:</strong> Belum ada data linimasa event yang dibuat. Menampilkan data kegiatan statis/default berdasarkan fase berjalan saat ini (<strong>{{ $fase }}</strong>).</span>
        </div>
    @endif

    <div class="linimasa-table-wrapper">
        <table class="linimasa-table table-readable-headings">
            <thead>
                <tr>
                    <th>Fase</th>
                    <th>Kegiatan</th>
                    <th>Output</th>
                    <th>Rencana</th>
                    <th>PIC</th>
                    <th>Aktual Selesai</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center;">Attachment</th>
                </tr>
            </thead>
            <tbody>
                @foreach($linimasa as $item)
                    <tr>
                        <td>
                            <span class="linimasa-badge badge-fase">
                                {{ match($item->input_phase) {
                                    'Design' => 'Design',
                                    'Planning' => 'Planning',
                                    'Preparation' => 'Preparation',
                                    'Implementation and Monitoring' => 'Implementation',
                                    'Reporting and Evaluation' => 'Evaluasi',
                                    default => $item->input_phase
                                } }}
                            </span>
                        </td>
                        <td style="font-weight: 500;" class="table-readable-text">{{ $item->kegiatan }}</td>
                        <td class="table-readable-text">{{ $item->output }}</td>
                        <td>
                            @if($item->rencana_mulai && $item->rencana_selesai)
                                {{ \Carbon\Carbon::parse($item->rencana_mulai)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($item->rencana_selesai)->translatedFormat('d M Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td class="table-readable-text">{{ $item->employee?->nama ?? '-' }}</td>
                        <td>
                            @if($item->aktual_selesai)
                                {{ \Carbon\Carbon::parse($item->aktual_selesai)->translatedFormat('d M Y') }}
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: center;">
                            @if((int)$item->status === 1 || !empty($item->aktual_selesai))
                                <span class="linimasa-badge badge-status-selesai">Selesai</span>
                            @else
                                <span class="linimasa-badge badge-status-belum">Belum Selesai</span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            @if(!empty($item->url_file))
                                <a href="{{ \Illuminate\Support\Facades\Storage::url($item->url_file) }}" target="_blank" class="linimasa-badge" style="background-color: #dbeafe; color: #1e40af; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                    <svg style="width: 14px; height: 14px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    Lihat File
                                </a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
