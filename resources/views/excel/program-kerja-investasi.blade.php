<table>
    <thead>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold; font-size: 14pt;">YAYASAN SANTO YAKOBUS</th>
        </tr>
        <tr>
            <th colspan="9" style="text-align: center; font-weight: bold; font-size: 12pt;">PROJECT INVESTASI</th>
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
            <th style="font-weight: bold; border: 1px solid #000000; background-color: #f2f2f2;">SPP (seluruh non-BOS)</th>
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
        $itemsAnggaran = (isset($filterBudgetPhase) && $filterBudgetPhase === 'design')
            ? $programKerja->updateAnggaranProgramKerja
            : $programKerja->anggaranProgramKerja;

        if (isset($programKerja->has_custom_budget) && $programKerja->has_custom_budget) {
            $subTotalBaris = $programKerja->custom_total_budget;
            $valSpp = $programKerja->custom_val_spp;
            $valBos = $programKerja->custom_val_bos;
        } else {
            $subTotalBaris = $itemsAnggaran->sum('total_budget_line');
            $valSpp = $itemsAnggaran->filter(fn($item) => $item->id_sumber_dana == $idSpp || is_null($item->id_sumber_dana))->sum('total_budget_line');
            $valBos = $itemsAnggaran->where('id_sumber_dana', $idBos)->sum('total_budget_line');
        }
        $totalBudget += $subTotalBaris;
        $totalSpp += $valSpp;
        $totalBos += $valBos;
        $hasBudget = $itemsAnggaran->isNotEmpty();
        @endphp
        <tr>
            <td style="border: 1px solid #000000; text-align: center; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $index + 1 }}</td>
            <td style="border: 1px solid #000000; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $programKerja->organization->nama_organization ?? '-' }}</td>
            <td style="border: 1px solid #000000; font-weight: bold; vertical-align: top; background-color: #e6f2ff;">{{ $programKerja->nama_program_kerja }}</td>
            <td style="border: 1px solid #000000; text-align: right; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $subTotalBaris }}</td>
            <td style="border: 1px solid #000000; text-align: right; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $valSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $valBos }}</td>
            <td style="border: 1px solid #000000; text-align: center; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
            <td style="border: 1px solid #000000; text-align: center; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
            <td style="border: 1px solid #000000; vertical-align: top; font-weight: bold; background-color: #e6f2ff;">{{ App\Utils\Formater\ProgramKerjaPicPicker::get($programKerja) }}</td>
        </tr>

        @if($hasBudget)
        <tr>
            <td></td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc;">BUDGET ITEM</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc;">RATE</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc;">SUMBER DANA</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc;">KETERANGAN</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc; text-align: center;">QTY</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc; text-align: center;">FREQ</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc; text-align: center;">VOL</td>
            <td style="font-weight: bold; background-color: #f9f9f9; border: 1px solid #dcdcdc; text-align: right;">TOTAL</td>
        </tr>
        @foreach($itemsAnggaran as $item)
        <tr>
            <td></td>
            <td style="border: 1px solid #dcdcdc;">{{ $item->itemAnggaran->nama_item_anggaran ?? 'Item' }}</td>
            <td style="border: 1px solid #dcdcdc;">{{ $item->harga_satuan }} / {{ $item->satuanKuantitas->satuan_kuantitas ?? 'satuan' }}</td>
            <td style="border: 1px solid #dcdcdc;">{{ $item->sumberDana->sumber_dana ?? '-' }}</td>
            <td style="border: 1px solid #dcdcdc;">{{ $item->keterangan ?? '-' }}</td>
            <td style="border: 1px solid #dcdcdc; text-align: center;">{{ $item->q1_kuantitas ?? 1 }} {{ $item->satuanKuantitas->satuan_kuantitas ?? '-' }}</td>
            <td style="border: 1px solid #dcdcdc; text-align: center;">{{ $item->q2_frekuensi ?? 1 }} {{ $item->satuanFrekuensi->satuan_frekuensi  ?? '-'}}</td>
            <td style="border: 1px solid #dcdcdc; text-align: center;">{{ $item->q3_volume ?? 1 }} {{ $item->satuanVolume->satuan_volume ?? '-'}}</td>
            <td style="border: 1px solid #dcdcdc; text-align: right; font-weight: bold;">{{ $item->total_budget_line }}</td>
        </tr>
        @endforeach
        <tr>
            <td colspan="9" style="height: 5px;"></td>
        </tr>
        @endif
        @endforeach
        <tr>
            <td colspan="3" style="border: 1px solid #000000; text-align: right; font-weight: bold;">TOTAL</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBudget }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalSpp }}</td>
            <td style="border: 1px solid #000000; text-align: right; font-weight: bold;">{{ $totalBos }}</td>
            <td colspan="3" style="border: 1px solid #000000;"></td>
        </tr>
        <tr></tr>
        <tr>
            <td colspan="9" style="font-weight: bold; font-size: 10pt;">Keterangan Sumber &amp; Pengecualian Anggaran:</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Fase Budget: {{ strtoupper($filterBudgetPhase ?? 'ALL / ACTIVE') }}</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt; font-style: italic; color: #555555;">
                @if(($filterBudgetPhase ?? 'all') === 'all')
                    * Anggaran diambil dari data aktif saat ini (tabel anggaran_program_kerja)
                @elseif($filterBudgetPhase === 'design')
                    * Anggaran diambil dari data backup awal fase desain (tabel update_anggaran_program_kerja) atau otomatis menggunakan data aktif jika backup kosong.
                @elseif($filterBudgetPhase === 'planning')
                    * Anggaran diambil dari perencanaan aktif (tabel anggaran_program_kerja).
                @elseif($filterBudgetPhase === 'execution')
                    * Anggaran dihitung berdasarkan pengeluaran/penggunaan dana (tabel penggunaan_anggaran).
                @elseif($filterBudgetPhase === 'realisasi')
                    * Anggaran dihitung berdasarkan laporan realisasi akhir (tabel realisasi_anggaran).
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- SPP: seluruh sumber non-BOS, termasuk donasi dan baris tanpa sumber dana. Investasi adalah kategori project; totalnya sudah mencakup kolom SPP dan BOS.</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Dana BOS: Menghitung baris anggaran bersumber dana dengan slug 'bos'.</td>
        </tr>
        <tr>
            <td colspan="9" style="font-size: 9pt;">- Pengecualian: Project yang telah dihapus (deleted) tidak dihitung. Hanya menampilkan project kategori investasi.</td>
        </tr>
    </tbody>
</table>
