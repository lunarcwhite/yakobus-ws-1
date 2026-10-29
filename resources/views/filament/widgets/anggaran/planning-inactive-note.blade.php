@if(isset($summary['planning_excluded']))
    <div class="planning-inactive-note">
        <div class="planning-inactive-note-main">
            <strong>Planning berjalan tidak menghitung event Non Active.</strong>
            <p class="planning-inactive-note-caption">Samakan tahun, unit, status approval project, sumber dana/investasi dan Approved Planning saat membandingkan angka antarhalaman.</p>
            @if(!($printMode ?? false) && $summary['planning_excluded']['event_count'] > 0)
                <p>Rincian riwayat tersedia pada tabel Event Nonaktif di bagian bawah Dashboard Anggaran.</p>
            @endif
        </div>
        @if($summary['planning_excluded']['event_count'] > 0)
            <div class="planning-inactive-note-metric">
                <span>{{ $summary['planning_excluded']['event_count'] }} event nonaktif · di luar Planning</span>
                <strong>{{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($summary['planning_excluded']['total']) }}</strong>
                <span>Total sebelum pengecualian: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($summary['planning']['total'] + $summary['planning_excluded']['total']) }}</span>
            </div>
        @endif
    </div>
    @if(($printMode ?? false) && $summary['planning_excluded']['event_count'] > 0)
        @foreach($summary['planning_excluded']['events'] as $event)
            <p>Event #{{ $event['event_id'] }} - {{ $event['name'] }}: {{ \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($event['amount']) }}. Baris anggaran: {{ implode(', ', $event['budget_line_ids']) }}.</p>
        @endforeach
    @endif
@endif
