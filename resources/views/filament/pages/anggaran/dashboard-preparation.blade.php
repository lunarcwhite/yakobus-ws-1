<x-filament-panels::page>
    @include('filament.pages.anggaran.preparation-theme')
    @php
        $reportError = null;
        try { $report = $this->preparationReport(); } catch (\DomainException $error) { $reportError = $error->getMessage(); }
    @endphp
    <div class="prep-dashboard" wire:loading.attr="aria-busy">
        {{ $this->filtersForm }}
        @if ($reportError !== null)
            <div class="prep-note" role="alert"><strong>Perhitungan dihentikan: data sumber perlu diperiksa.</strong><p>{{ $reportError }}</p><p>PDF dan Excel tidak dapat diterbitkan sampai data sumber valid.</p></div>
        @else
    @php
        $totals = $report['totals'];
        $rupiah = fn ($value) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($value);
        $cards = [
            ['Planning', 'planning', $report['filters']['strict_planning'] ? 'Anggaran aktif dari proposal disetujui.' : 'Seluruh anggaran aktif pada project/event yang masuk cakupan.'],
            ['Preparation / Total Diajukan', 'preparation', 'Operasional '.$rupiah($totals['operational']).' + honor '.$rupiah($totals['honor']).'. Seluruh status termasuk draft dan ditolak.'],
            ['Diterima / Dibayarkan', 'received', 'Cash diambil + transfer bertanggal pembayaran + pembayaran honor proporsional.'],
            ['Selisih Pengajuan − Penerimaan', 'difference', 'Bukan saldo kas dan bukan seluruhnya dana yang belum dipertanggungjawabkan. Nilai negatif menunjukkan penerimaan melebihi pengajuan.'],
            ['Disetujui, Belum Diterima / Dibayar', 'approved_unreceived', 'Sisa nominal pengajuan Approved Finance setelah penerimaan tercatat; terpisah dari draft, menunggu persetujuan dan ditolak.'],
            ['Cash Sudah Diambil', 'cash', 'Akumulasi nominal pada Pengambilan Dana; dapat diambil sebagian. Bruto sebelum pengembalian.'],
            ['Transfer Bertanggal Pembayaran', 'transfer', 'Nominal pengajuan Transfer PIC/Langsung yang Tanggal pembayaran-nya terisi; berdasarkan catatan Finance.'],
            ['Honor Sudah Dibayarkan', 'honor_paid', 'Dibayarkan pada rekap dengan Tanggal Dibayarkan terisi, dialokasikan proporsional ke pengajuan asal.'],
        ];
    @endphp
        <div class="prep-note">
            <strong>Planning → Preparation · {{ $report['year'] }}</strong>
            <p>Mencakup BOS/non-BOS dan seluruh jenis project, termasuk investasi. Penanda Investasi mengikuti project sumber. Honor Bina Prestasi dan Pendalaman Materi di luar project ditampilkan terpisah, mengikuti unit dan tahun pelajaran.</p>
            <p>Preparation adalah seluruh pengajuan, bukan seluruh dana telah dibayar. Dashboard Budget lama dapat berbeda jika filter BOS/investasinya berbeda. Pilih cakupan dan approval yang sama untuk membandingkan Planning.</p>
        </div>
        <div class="prep-cards">
            @foreach ($cards as [$label, $key, $description])
                <section class="prep-card"><h2>{{ $label }}</h2><div class="prep-value">{{ $rupiah($totals[$key]) }}</div><p>{{ $description }}</p></section>
            @endforeach
        </div>
        <div class="prep-note">
            <strong>Status pengajuan</strong>
            <p>Disetujui Finance: {{ $rupiah($totals['approved']) }} · Draft / menunggu persetujuan: {{ $rupiah($totals['waiting']) }} · Ditolak: {{ $rupiah($totals['rejected']) }}.</p>
            <p>Status approval dan status pembayaran adalah dua hal berbeda. Buka Rincian Sumber untuk memeriksa nominal pengajuan, penerimaan dan record pencatatannya. Pengembalian, defisit dan realisasi LPJ tidak dikurangkan di dashboard Preparation.</p>
        </div>
        {{ $this->table }}
        @endif
    </div>
</x-filament-panels::page>
