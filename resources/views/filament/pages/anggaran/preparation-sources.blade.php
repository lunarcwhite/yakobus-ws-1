@include('filament.pages.anggaran.preparation-theme')
@php($rupiah = fn ($value) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($value))
<div class="prep-sources">
    <h3>{{ $group['name'] }} @if($group['investment']) · Investasi @endif</h3>
    <p>{{ $group['unit'] }} · Preparation {{ $rupiah($group['preparation']) }} · Diterima {{ $rupiah($group['received']) }}</p>
    <h3>Pengajuan operasional dan honor</h3>
    <div class="prep-scroll"><table class="table-readable-headings">
        <thead><tr><th>Sumber / Event / Penerima</th><th>Jenis / Approval</th><th>Diajukan</th><th>Diterima / Dibayarkan</th></tr></thead>
        <tbody>
        @forelse($sources as $source)
            <tr><td class="table-readable-text"><strong>{{ $source['description'] }}</strong><br>{{ $source['event'] }}<br><span class="prep-source-ref">{{ $source['source'] }}</span>
                <details><summary>Telusuri rincian dan pencatatan pembayaran</summary><p class="prep-source-ref">{{ $source['item_refs'] }}</p><p class="prep-source-ref">{{ $source['payment_refs'] ?: 'Belum ada pencatatan penerimaan dana.' }}</p></details>
            </td><td>{{ $source['kind'] }}<br>{{ $source['status'] }}</td><td class="prep-number">{{ $rupiah($source['amount']) }}</td><td class="prep-number">{{ $rupiah($source['received']) }}</td></tr>
        @empty
            <tr><td colspan="4">Belum ada pengajuan pada cakupan ini.</td></tr>
        @endforelse
        </tbody>
        <tfoot><tr><th colspan="2">Total</th><th class="prep-number">{{ $rupiah($group['preparation']) }}</th><th class="prep-number">{{ $rupiah($group['received']) }}</th></tr></tfoot>
    </table></div>
    <h3>Sumber Planning</h3>
    <div class="prep-scroll"><table class="table-readable-headings">
        <thead><tr><th>Record Anggaran / Event</th><th>Nominal Tersimpan</th><th>Dihitung dalam Planning</th></tr></thead>
        <tbody>@forelse($planning as $line)<tr><td class="table-readable-text"><span class="prep-source-ref">{{ $line['source'] }}</span><br>{{ $line['event'] }}<br>{{ $line['description'] }}</td><td class="prep-number">{{ $rupiah($line['amount']) }}</td><td>{{ $line['included'] ? 'Ya' : 'Tidak: proposal belum disetujui' }}</td></tr>
        @empty<tr><td colspan="3">Tidak ada baris Planning. Honor di luar project tidak memiliki Planning project pada tabel ini.</td></tr>@endforelse</tbody>
        <tfoot><tr><th>Total Planning yang dihitung</th><th class="prep-number">{{ $rupiah($group['planning']) }}</th><th></th></tr></tfoot>
    </table></div>
</div>
