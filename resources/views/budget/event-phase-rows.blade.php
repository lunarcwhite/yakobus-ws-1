@php
    $excel = $excel ?? false;
    $isBudget = in_array($data['phase'], ['design', 'planning'], true);
    $columnCount = $isBudget ? 8 : 7;
@endphp
@if(!$isBudget)
    <h3>Komponen total sesuai filter</h3>
    <div class="budget-phase-table-scroll"><table class="table-readable-headings">
        <thead><tr><th>Komponen</th><th>Nominal dihitung</th></tr></thead>
        <tbody>@foreach($data['components'] as $kind => $amount)
            <tr><td>{{ $kind }}{{ str_starts_with($kind, 'Transfer') ? ' — rincian pengajuan, belum tentu sudah dibayar' : '' }}</td>
                <td class="budget-phase-money" @if($excel) data-type="n" data-format="#,##0.00" @endif>{{ $excel ? $amount : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($amount) }}</td></tr>
        @endforeach</tbody>
    </table></div>
@endif
@forelse ($data['groups'] as $group)
    <h3>{{ $group['label'] }}</h3>
    <div class="budget-phase-table-scroll">
        <table class="table-readable-headings">
            <thead><tr>
                <th>Jenis / Referensi</th><th>Item / Penerima</th><th>Sumber dana</th>
                @if ($isBudget)
                    <th>Kuantitas</th><th>Frekuensi</th><th>Volume</th><th>Harga satuan</th>
                @else
                    <th>Status approval</th><th>Keterangan</th><th>Cakupan</th>
                @endif
                <th>Nominal dihitung</th>
            </tr></thead>
            <tbody>
                @foreach ($group['rows'] as $row)
                    <tr>
                        <td class="table-readable-text">{{ $row['kind'] }}<br>{{ $row['reference'] }}</td>
                        <td class="table-readable-text">{{ $row['item'] }}@if($isBudget && filled($row['note']))<br>{{ $row['note'] }}@endif</td>
                        <td>{{ $row['source'] ?? 'Mengikuti filter sumber dana aktif' }}</td>
                        @if ($isBudget)
                            @foreach ($row['quantities'] as $index => $quantity)
                                <td @if($excel) data-type="n" data-format="#,##0.00" @endif>{{ !$excel && $index === 3 && $quantity !== null ? \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($quantity) : $quantity }}</td>
                            @endforeach
                        @else
                            <td>{{ $row['status'] }}</td><td class="table-readable-text">{{ $row['note'] }}
                                @if(filled($row['evidence_url'] ?? null))<br><a href="{{ $row['evidence_url'] }}" target="_blank" rel="noopener">Lampiran nota</a>@endif
                            </td><td>{{ ucfirst($data['phase']) }}</td>
                        @endif
                        <td class="budget-phase-money" @if($excel) data-type="n" data-format="#,##0.00" @endif>{{ $excel ? $row['amount'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($row['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="{{ $columnCount - 1 }}">Subtotal {{ $group['label'] }}</th><td class="budget-phase-money" @if($excel) data-type="n" data-format="#,##0.00" @endif>{{ $excel ? $group['total'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($group['total']) }}</td></tr></tfoot>
        </table>
    </div>
@empty
    <p>Tidak ada nominal {{ ucfirst($data['phase']) }} yang memenuhi filter aktif.</p>
@endforelse
<table class="budget-phase-total"><tbody><tr><th>Total {{ ucfirst($data['phase']) }} sesuai filter</th><td class="budget-phase-money" @if($excel) data-type="n" data-format="#,##0.00" @endif>{{ $excel ? $data['total'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($data['total']) }}</td></tr></tbody></table>
