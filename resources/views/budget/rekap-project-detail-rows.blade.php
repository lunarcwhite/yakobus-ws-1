{{-- Nine columns aligned with the parent recap table. --}}
@foreach($project['events'] as $event)
<tr class="recap-event" data-recap-level="event" data-project-id="{{ $project['id'] }}" data-event-id="{{ $event['id'] }}">
    <td colspan="2"></td>
    <td class="recap-child-label table-readable-text" style="padding-left:20px;">Event #{{ $event['id'] }} — {{ $event['name'] }}<br>Project #{{ $project['id'] }}</td>
    <td class="recap-amount" @if($forExcel ?? false) data-type="n" data-format="#,##0.##" @endif>{{ ($forExcel ?? false) ? $event['total'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($event['total']) }}</td>
    <td colspan="2"></td><td colspan="3">Subtotal event sesuai filter</td>
</tr>
@if($detailLevel === 'frequency' && !in_array($filterBudgetPhase,['design','planning'],true))
    @foreach($event['groups'] as $group)
    <tr class="recap-frequency" data-recap-level="frequency" data-project-id="{{ $project['id'] }}" data-event-id="{{ $event['id'] }}">
        <td colspan="2"></td>
        <td class="recap-child-label table-readable-text" style="padding-left:36px;">{{ $group['scope'] }}<br>Project #{{ $project['id'] }} / Event #{{ $event['id'] }}</td>
        <td class="recap-amount" @if($forExcel ?? false) data-type="n" data-format="#,##0.##" @endif>{{ ($forExcel ?? false) ? $group['total'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($group['total']) }}</td>
        <td colspan="2"></td><td colspan="3">Subtotal cakupan</td>
    </tr>
        @foreach($group['rows'] as $row)
        <tr data-recap-level="transaction" data-project-id="{{ $project['id'] }}" data-event-id="{{ $event['id'] }}">
            <td colspan="2"></td>
            <td class="recap-child-label table-readable-text" style="padding-left:52px;">{{ $row['kind'] }} — {{ $row['reference'] }}<br>Project #{{ $project['id'] }} / Event #{{ $event['id'] }} / {{ $group['scope'] }}</td>
            <td class="recap-amount" @if($forExcel ?? false) data-type="n" data-format="#,##0.##" @endif>{{ ($forExcel ?? false) ? $row['amount'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($row['amount']) }}</td>
            <td colspan="2"></td><td colspan="3">{{ $row['status'] }}</td>
        </tr>
        @endforeach
    @endforeach
@endif
@endforeach
@if($project['project_honor'] != 0)
<tr data-recap-level="project-honor" data-project-id="{{ $project['id'] }}">
    <td colspan="2"></td><td class="recap-child-label table-readable-text" style="padding-left:20px;">Project #{{ $project['id'] }} / Honor ekskur tingkat project — di luar frekuensi event</td>
    <td class="recap-amount" @if($forExcel ?? false) data-type="n" data-format="#,##0.##" @endif>{{ ($forExcel ?? false) ? $project['project_honor'] : \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($project['project_honor']) }}</td>
    <td colspan="2"></td><td colspan="3">Sesuai filter fase</td>
</tr>
@endif
