<table>
    <thead>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold; font-size: 12pt;">REKAPITULASI PROJECT</th>
        </tr>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold;">TAHUN AJARAN: {{ $tahunAjaran }}</th>
        </tr>
        @if(isset($filterBudgetPhase) && $filterBudgetPhase !== 'all')
        <tr>
            <th colspan="9" style="text-align: center; font-style: italic;">FASE BUDGET: {{ strtoupper($filterBudgetPhase) }}</th>
        </tr>
        @endif
        <tr></tr>
        <tr>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">No</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Unit / Divisi</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Project</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Budget Project</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">SPP / Uang Kegiatan</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Dana Bos</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Mulai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">Selesai</th>
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">PIC Project</th>
        </tr>
    </thead>
    <tbody>
        @php
        $totalBudget = 0;
        $totalSpp = 0;
        $totalBos = 0;
        $idSpp = \App\Models\SumberDana::where('slug', 'spp')->value('id');
        $idBos = \App\Models\SumberDana::where('slug', 'bos')->value('id');
        @endphp

        @foreach($programKerjas as $index => $programKerja)
        @php
        if (isset($programKerja->has_custom_budget) && $programKerja->has_custom_budget) {
            $subTotalBaris = $programKerja->custom_total_budget;
            $valSpp = $programKerja->custom_val_spp;
            $valBos = $programKerja->custom_val_bos;
        } else {
            $itemsAnggaran = $programKerja->anggaranProgramKerja;
            $subTotalBaris = $itemsAnggaran->sum('total_budget_line');
            $valSpp = $itemsAnggaran->where('id_sumber_dana', $idSpp)->sum('total_budget_line');
            $valBos = $itemsAnggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line');
        }
        $totalBudget += $subTotalBaris;
        $totalSpp += $valSpp;
        $totalBos += $valBos;
        @endphp
        <tr>
            <td style="border: 1px solid #000000; text-align: center;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #000000;">{{ $programKerja->organization->nama_organization ?? '-' }}</td>
            <td style="border: 1px solid #000000;">{{ $programKerja->nama_program_kerja }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ $subTotalBaris }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ $valSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right;">{{ $valBos }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
            <td style="border: 1px solid #000000; text-align: center;">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
            <td style="border: 1px solid #000000;">{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
        </tr>
        @endforeach
        <tr>
            <td colspan="3" style="border: 1px solid #000000; text-align: right; font-weight: bold;">TOTAL</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBudget }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBos }}</td>
            <td colspan="3" style="border: 1px solid #000000;"></td>
        </tr>
    </tbody>
</table>
