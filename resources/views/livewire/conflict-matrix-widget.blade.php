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