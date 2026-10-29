<x-filament-panels::page>
    <div style="margin-bottom:16px;">
        <button
            onclick="history.back()"
            style="
                    background-color:#2563eb;
                    color:white;
                    border:none;
                    padding:8px 14px;
                    border-radius:6px;
                    cursor:pointer;
                    font-size:14px;
                ">
            ← Kembali
        </button>
    </div>
    <h2 style="font-size:20px; font-weight:bold; margin-bottom:16px;">
        Konflik {{ $this->unitA->nama_organization }}
        vs
        {{ $this->unitB->nama_organization }}
    </h2>

    <div style="overflow-x:auto;">

        <table class="table-readable-headings" style="min-width:100%; font-size:14px; border-collapse:collapse; border:1px solid #d1d5db;">

            <thead style="background-color:#e5e7eb;">
                <tr>
                    <th style="padding:8px; border:1px solid #d1d5db; width:40px;">No</th>
                    <th style="padding:8px; border:1px solid #d1d5db;">Periode / Waktu</th>
                    <th style="padding:8px; border:1px solid #d1d5db;">Proyek Unit/Divisi</th>
                    <th style="padding:8px; border:1px solid #d1d5db;">Proyek Unit/Divisi Lain</th>
                    <th style="padding:8px; border:1px solid #d1d5db;">Peserta</th>
                </tr>
            </thead>

            <tbody>

                @foreach($this->getConflicts() as $i => $row)

                <tr>
                    <td style="border:1px solid #d1d5db; padding:8px; text-align:center;">
                        {{ $i+1 }}
                    </td>

                    <td style="border:1px solid #d1d5db; padding:8px;">
                        {{ $row['tanggal'] }}
                    </td>

                    <td class="table-readable-text" style="border:1px solid #d1d5db; padding:8px;">
                        <strong>
                            <a href="{{ route('filament.admin.resources.program-kerjas.view', $row['id_program_kerja_a']) }}"
                                style="color:#2563eb; text-decoration:none;">
                                {{ $row['event_a'] }}
                            </a>
                        </strong><br>
                        {{ $row['unit_a'] }}
                    </td>

                    <td class="table-readable-text" style="border:1px solid #d1d5db; padding:8px;">
                        <strong>
                            <a href="{{ route('filament.admin.resources.program-kerjas.view', $row['id_program_kerja_b']) }}"
                                style="color:#2563eb; text-decoration:none;">
                                {{ $row['event_b'] }}
                            </a>
                        </strong><br>
                        {{ $row['unit_b'] }}
                    </td>

                    <td class="table-readable-text" style="border:1px solid #d1d5db; padding:8px;">
                        {{ $row['peserta'] }}
                    </td>

                </tr>

                @endforeach

            </tbody>

        </table>

    </div>

</x-filament-panels::page>