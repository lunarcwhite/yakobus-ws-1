<table>
    <tr><th colspan="8">Rincian {{ \App\Services\Budget\RekapBudgetDetails::LEVELS[$detailLevel] }} — {{ $filterBudgetPhase === 'realisasi' ? 'reporting' : $filterBudgetPhase }}</th></tr>
    <tr><td colspan="8">{{ $tahunAjaran }} / {{ $selectedOrganizationLabel }} / {{ $selectedBudgetSourceLabel }} / status project {{ $filterStatus }} / Approved Preparation {{ $approvedPreparation ? 'aktif' : 'nonaktif' }} / Approved Reporting {{ $approvedReporting ? 'aktif' : 'nonaktif' }} / Approved Planning {{ $strictPlanning ? 'aktif' : 'nonaktif' }} / hanya beranggaran {{ $filterOnlyBudgeted }} / selisih saja {{ $selisihBudget ? 'aktif' : 'nonaktif' }}</td></tr>
    <tr><td colspan="8">Baris nominal hanya transaksi/agregat terpilih; subtotal bertingkat tersedia pada tabel utama HTML/PDF dan sheet pertama Excel. Honor project/terpusat tidak dibagikan ke frekuensi event. Cash In dan Defisit terpisah.</td></tr>
    <tr><th>Unit</th><th>Project</th><th>Event</th><th>Cakupan / pelaksanaan</th><th>Jenis</th><th>Referensi</th><th>Status</th><th>Nominal</th></tr>
    @foreach($recapDetails['projects'] as $project)
        @foreach($project['events'] as $event)
            @if($detailLevel === 'frequency' && !in_array($filterBudgetPhase,['design','planning'],true))
                @foreach($event['groups'] as $group)
                    @foreach($group['rows'] as $row)
                        <tr><td>{{ $project['unit'] }}</td><td>#{{ $project['id'] }} {{ $project['name'] }}</td><td>#{{ $event['id'] }} {{ $event['name'] }}</td><td>{{ $group['scope'] }}</td><td>{{ $row['kind'] }}</td><td>{{ $row['reference'] }}</td><td>{{ $row['status'] }}</td><td data-type="n" data-format="#,##0.##">{{ $row['amount'] }}</td></tr>
                    @endforeach
                @endforeach
            @else
                <tr><td>{{ $project['unit'] }}</td><td>#{{ $project['id'] }} {{ $project['name'] }}</td><td>#{{ $event['id'] }} {{ $event['name'] }}</td><td>Tingkat event — tidak dibagi per frekuensi</td><td>Agregat {{ $filterBudgetPhase }}</td><td>Event #{{ $event['id'] }}</td><td>Sesuai filter fase</td><td data-type="n" data-format="#,##0.##">{{ $event['total'] }}</td></tr>
            @endif
        @endforeach
        @if($project['project_honor'] != 0)
            <tr><td>{{ $project['unit'] }}</td><td>#{{ $project['id'] }} {{ $project['name'] }}</td><td></td><td>Tingkat project — tidak terkait frekuensi event</td><td>Honor ekskur</td><td>Pengajuan honor ekskur project</td><td>Sesuai filter fase</td><td data-type="n" data-format="#,##0.##">{{ $project['project_honor'] }}</td></tr>
        @endif
    @endforeach
    @foreach($recapDetails['central'] as $row)
        <tr><td>{{ $selectedOrganizationLabel }}</td><td></td><td></td><td>{{ $row['scope'] }}</td><td>{{ $row['kind'] }}</td><td>{{ $row['reference'] }}</td><td>{{ $row['status'] }}</td><td data-type="n" data-format="#,##0.##">{{ $row['amount'] }}</td></tr>
    @endforeach
    <tr><th colspan="7">Grand total rincian</th><th data-type="n" data-format="#,##0.##">{{ $recapDetails['total'] }}</th></tr>
</table>
