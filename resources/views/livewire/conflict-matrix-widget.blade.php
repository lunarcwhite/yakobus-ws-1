<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            {{ __('Matriks Konflik Jadwal Unit / Divisi') }}
        </x-slot>

        <x-slot name="description">
            {{ __('Visualisasi sebaran total konflik jadwal antar unit/division kerja') }}
        </x-slot>
        @php
        $data = $this->getMatrixData();
        $colUnits = $data['colUnits'];
        $rowUnits = $data['rowUnits'];
        $matrix = $data['matrix'];
        @endphp

        <style>
            .conflict-legend-container {
                margin-bottom: 24px;
                padding: 16px;
                border: 1px solid #d1d5db;
                border-radius: 12px;
                background-color: #f9fafb;
                font-family: Arial, Helvetica, sans-serif;
            }
            .conflict-legend-title {
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 14px;
                font-weight: bold;
                color: #374151;
                margin-top: 0;
                margin-bottom: 12px;
            }
            .conflict-legend-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
                gap: 12px;
            }
            .conflict-legend-item {
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 8px;
                border: 1px solid #e5e7eb;
                border-radius: 8px;
                background-color: #ffffff;
                box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            }
            .conflict-legend-color {
                width: 24px;
                height: 24px;
                border-radius: 4px;
                border: 1px solid #d1d5db;
                flex-shrink: 0;
            }
            .conflict-legend-info {
                display: flex;
                flex-direction: column;
                line-height: 1.25;
            }
            .conflict-legend-label {
                font-size: 12px;
                font-weight: bold;
                color: #1f2937;
            }
            .conflict-legend-desc {
                font-size: 11px;
                color: #6b7280;
            }
            .conflict-legend-note {
                font-size: 10px;
                color: #6b7280;
                margin-top: 8px;
                font-style: italic;
            }
            
            /* Dark Mode Support (if parent has class 'dark') */
            .dark .conflict-legend-container {
                border-color: #4b5563;
                background-color: #1f2937;
            }
            .dark .conflict-legend-title {
                color: #f3f4f6;
            }
            .dark .conflict-legend-item {
                background-color: #111827;
                border-color: #374151;
            }
            .dark .conflict-legend-label {
                color: #f9fafb;
            }
            .dark .conflict-legend-desc,
            .dark .conflict-legend-note {
                color: #9ca3af;
            }
        </style>

        <!-- Legend & Penjelasan Skala Konflik -->
        <div class="conflict-legend-container">
            <h4 class="conflict-legend-title">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" style="color: #0f555d;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Legend Skala Frekuensi Konflik Jadwal
            </h4>
            <div class="conflict-legend-grid">
                <div class="conflict-legend-item">
                    <span class="conflict-legend-color" style="background-color: #f9fafb; border-color: #d1d5db;"></span>
                    <div class="conflict-legend-info">
                        <span class="conflict-legend-label">0 Konflik</span>
                        <span class="conflict-legend-desc">Aman / Tidak ada irisan jadwal</span>
                    </div>
                </div>
                
                <div class="conflict-legend-item">
                    <span class="conflict-legend-color" style="background-color: #fef3c7; border-color: #f59e0b;"></span>
                    <div class="conflict-legend-info">
                        <span class="conflict-legend-label" style="color: #92400e;">1 - 2 Konflik</span>
                        <span class="conflict-legend-desc">Rendah / Penyesuaian ringan</span>
                    </div>
                </div>
                
                <div class="conflict-legend-item">
                    <span class="conflict-legend-color" style="background-color: #fed7aa; border-color: #ea580c;"></span>
                    <div class="conflict-legend-info">
                        <span class="conflict-legend-label" style="color: #9a3412;">3 - 5 Konflik</span>
                        <span class="conflict-legend-desc">Sedang / Perlu koordinasi</span>
                    </div>
                </div>
                
                <div class="conflict-legend-item">
                    <span class="conflict-legend-color" style="background-color: #fecaca; border-color: #dc2626;"></span>
                    <div class="conflict-legend-info">
                        <span class="conflict-legend-label" style="color: #7f1d1d;">&gt; 5 Konflik</span>
                        <span class="conflict-legend-desc">Tinggi / Perlu penataan ulang</span>
                    </div>
                </div>

                <div class="conflict-legend-item">
                    <span class="conflict-legend-color" style="background-color: #000000; border-color: #374151;"></span>
                    <div class="conflict-legend-info">
                        <span class="conflict-legend-label">Diagonal</span>
                        <span class="conflict-legend-desc">Unit / Divisi yang sama</span>
                    </div>
                </div>
            </div>
            <p class="conflict-legend-note">
                *Catatan: Warna mencerminkan <strong>jumlah frekuensi konflik jadwal</strong>, bukan berarti sistem rusak atau bermasalah total. Angka di dalam sel menunjukkan jumlah konflik yang bisa diklik untuk detailnya.
            </p>
        </div>

        <div style="
overflow-x:auto;
width:100%;
border:1px solid #d1d5db;
border-radius:8px;
">

            <table style="
width:100%;
border-collapse:collapse;
font-size:12px;
font-family:Arial, Helvetica, sans-serif;
">

                <thead>

                    <tr style="background:#0f555d;color:white;">

                        <th style="
border:1px solid #d1d5db;
padding:8px;
text-transform:uppercase;
font-weight:700;
position:sticky;
left:0;
z-index:10;
background:#0f555d;
text-align:center;
">
                            Unit / Divisi
                        </th>

                        @foreach($colUnits as $col)

                        <th style="
border:1px solid #d1d5db;
padding:8px;
text-transform:uppercase;
font-weight:700;
min-width:80px;
text-align:center;
">
                            {{ $col->nama_organization }}
                        </th>

                        @endforeach

                    </tr>

                </thead>

                <tbody>

                    @foreach($rowUnits as $row)

                    <tr style="background:#ffffff;">

                        <td style="
background:#0f555d;
color:white;
border:1px solid #d1d5db;
padding:8px;
text-align:center;
font-weight:700;
text-transform:uppercase;
position:sticky;
left:0;
z-index:10;
">
                            {{ $row->nama_organization }}
                        </td>

                        @foreach($colUnits as $col)

                        @php
                        $val = $matrix[$row->id][$col->id] ?? 0;

                        $bg = '#ffffff';
                        $text = '#6b7280';

                        if ($val === 'diagonal') {
                        $bg = '#000000';
                        $text = '#ffffff';
                        } elseif ($val == 0) {
                        $bg = '#f9fafb';
                        $text = '#9ca3af';
                        } elseif ($val <= 2) {
                            $bg='#fef3c7' ;
                            $text='#92400e' ;
                            } elseif ($val <=5) {
                            $bg='#fed7aa' ;
                            $text='#9a3412' ;
                            } else {
                            $bg='#fecaca' ;
                            $text='#7f1d1d' ;
                            }
                            @endphp

                            <td
                            title="Total konflik: {{ $val }}"
                            style="
border:1px solid #d1d5db;
padding:8px;
text-align:center;
font-weight:600;
background:{{ $bg }};
color:{{ $text }};
">

                            @if($matrix[$row->id][$col->id] !== 'diagonal')

                            <a
                                href="{{ url('/admin/conflict-detail/'.$row->id.'/'.$col->id) }}"
                                class="text-primary-600 font-bold hover:underline">

                                {{ $matrix[$row->id][$col->id] }}

                            </a>

                            @endif

                            </td>

                            @endforeach

                    </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    </x-filament::section>
</x-filament-widgets::widget>