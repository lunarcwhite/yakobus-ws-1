@if ($data['reconciliation']->isNotEmpty())
    <h3>Rekonsiliasi event — di luar total fase</h3>
    <p>Seluruh sumber dana dan status pergerakan kas pada event ini. Nilai berikut tidak ditambahkan atau dikurangkan pada total {{ ucfirst($data['phase']) }} sesuai filter di atas.</p>
    <div class="budget-phase-table-scroll"><table class="table-readable-headings">
        <thead><tr><th>Jenis</th><th>Referensi</th><th>Frekuensi</th><th>Nominal</th></tr></thead>
        <tbody>@foreach($data['reconciliation'] as $movement)
            <tr><td>{{ $movement['kind'] }}</td><td>{{ $movement['reference'] }}</td><td>{{ $movement['period'] }}</td>
                <td class="budget-phase-money" @if($excel ?? false) data-type="n" data-format="#,##0.00" @endif>{{ ($excel ?? false) ? $movement['amount'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($movement['amount']) }}</td></tr>
        @endforeach</tbody>
    </table></div>
@endif
