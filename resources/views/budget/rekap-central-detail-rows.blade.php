@if(isset($recapDetails))
@foreach($recapDetails['central'] as $row)
<tr data-recap-level="central-honor">
    <td colspan="2"></td><td class="recap-child-label table-readable-text" style="padding-left:20px;">Honor terpusat — {{ $row['scope'] }}<br>Di luar project/event</td>
    <td class="recap-amount" @if($forExcel ?? false) data-type="n" data-format="#,##0.##" @endif>{{ ($forExcel ?? false) ? $row['amount'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($row['amount']) }}</td>
    <td colspan="2"></td><td colspan="3">{{ $row['status'] }}</td>
</tr>
@endforeach
@endif
