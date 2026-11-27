@php
    $event = $snapshot['data_event'];
    $frozenLabels = array_key_exists('labels', $snapshot);
    $names = $frozenLabels ? $snapshot['labels'] : null;
    $rupiah = fn ($value) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($value);
    $total = \Brick\Math\BigDecimal::zero();
    foreach ($snapshot['anggaran'] as $budgetRow) {
        $total = $total->plus((string) $budgetRow['total_budget_line']);
    }
@endphp
<div class="ea-snapshot">
    @if($frozenLabels)
        <p class="ea-note">Project saat keputusan: {{ $names['project'] }} · Unit: {{ $names['unit'] }}</p>
    @endif
    <div class="ea-block">
        <h3 class="ea-event-name">{{ $event['nama_kegiatan'] }}</h3>
        <div class="ea-muted">Alasan penambahan</div>
        <p class="ea-reason">{{ $event['alasan'] }}</p>
    </div>
    <div class="ea-block">
        <h4>Jadwal pelaksanaan</h4>
        <dl class="ea-grid">
            <div><dt>Tanggal mulai</dt><dd>{{ \Carbon\Carbon::parse($event['tanggal_mulai_kegiatan'])->translatedFormat('d F Y') }} · {{ $event['jam_mulai'] }}</dd></div>
            <div><dt>Tanggal selesai</dt><dd>{{ \Carbon\Carbon::parse($event['tanggal_selesai_kegiatan'])->translatedFormat('d F Y') }} · {{ $event['jam_selesai'] }}</dd></div>
            <div><dt>Frekuensi</dt><dd>{{ \App\Enums\StatusFrekuensi::from($event['frekuensi'])->getLabel() }}</dd></div>
            <div><dt>Termasuk akhir pekan</dt><dd>{{ $event['pelaksanaan_termasuk_hari_weekend'] ? 'Ya' : 'Tidak' }}</dd></div>
            @if ((int) $event['frekuensi'] === 4)
                <div><dt>Hari pertama</dt><dd>{{ $event['hari1'] }}</dd></div>
                <div><dt>Hari kedua</dt><dd>{{ $event['hari2'] }}</dd></div>
            @endif
            @if (isset($event['lokasi_kegiatan']))
                <div><dt>Lokasi</dt><dd>{{ $event['lokasi_kegiatan'] }}</dd></div>
            @endif
            @if (isset($event['id_employee']))
                <div><dt>PIC event (pengajuan lama)</dt><dd>{{ $frozenLabels ? $names['pic'] : \App\Models\Employee::find($event['id_employee'])?->nama }}</dd></div>
            @endif
            @if (isset($event['id_status_warna_kegiatan']))
                <div><dt>Klasifikasi kalender (pengajuan lama)</dt><dd>{{ $frozenLabels ? $names['classification'] : \App\Models\StatusWarnaKegiatan::find($event['id_status_warna_kegiatan'])?->status }}</dd></div>
            @endif
        </dl>
    </div>
    <div class="ea-block">
        <h4>Target peserta</h4>
        <ul class="ea-participants">
            @forelse($event['peserta'] ?? [] as $participant)
                <li>
                    <span>{{ $frozenLabels ? ($names['grades'][$participant['id_jenjang'] ?? null] ?? '') : \App\Models\Jenjang::find($participant['id_jenjang'] ?? null)?->jenjang }}@if (isset($participant['id_satuan_peserta'])) · {{ $frozenLabels ? $names['groups'][$participant['id_satuan_peserta']] : \App\Models\SatuanPeserta::find($participant['id_satuan_peserta'])?->satuan_peserta }}@endif</span>
                    <strong>{{ isset($participant['jumlah_peserta']) ? number_format($participant['jumlah_peserta'], 0, ',', '.').' peserta' : 'Jumlah belum diketahui' }}</strong>
                </li>
            @empty
                <li class="ea-muted">Target peserta belum ditentukan.</li>
            @endforelse
        </ul>
    </div>
    <div class="ea-block">
        <div class="ea-heading"><h4>Rincian budget</h4><span class="ea-badge">{{ $snapshot['tanpa_anggaran'] ? 'Tanpa budget' : 'Ada budget' }}</span></div>
        @if(count($snapshot['anggaran']) > 0)
            <div class="ea-scroll">
                <table class="table-readable-headings">
                    <thead><tr><th>Item / Keterangan</th><th>Perhitungan</th><th class="ea-money">Rate</th><th>Sumber dana</th><th class="ea-money">Total</th></tr></thead>
                    <tbody>
                    @foreach($snapshot['anggaran'] as $line)
                        @php($currentItem = $frozenLabels ? null : \App\Models\ItemAnggaran::with('kategoriItemAnggaran')->find($line['id_item_anggaran']))
                        <tr>
                            <td class="ea-item table-readable-text"><div class="ea-muted">{{ $frozenLabels ? $names['categories'][$line['id_item_anggaran']] : $currentItem?->kategoriItemAnggaran?->nama_kategori_item_anggaran }}</div><strong>{{ $frozenLabels ? $names['items'][$line['id_item_anggaran']] : $currentItem?->nama_item_anggaran }}</strong>@if(filled($line['keterangan'] ?? null))<div>{{ $line['keterangan'] }}</div>@endif</td>
                            <td class="ea-calculation">
                                <span>Kuantitas: {{ $line['q1_kuantitas'] }} {{ $frozenLabels ? $names['quantities'][$line['id_satuan_kuantitas']] : \App\Models\SatuanKuantitas::find($line['id_satuan_kuantitas'])?->satuan_kuantitas }}</span>
                                <span>Frekuensi: {{ $line['q2_frekuensi'] }} {{ $frozenLabels ? $names['frequencies'][$line['id_satuan_frekuensi']] : \App\Models\SatuanFrekuensi::find($line['id_satuan_frekuensi'])?->satuan_frekuensi }}</span>
                                <span>Volume: {{ $line['q3_volume'] }} {{ $frozenLabels ? $names['volumes'][$line['id_satuan_volume']] : \App\Models\SatuanVolume::find($line['id_satuan_volume'])?->satuan_volume }}</span>
                            </td>
                            <td class="ea-money">{{ $rupiah($line['harga_satuan']) }}</td>
                            <td class="table-readable-text">{{ $frozenLabels ? $names['sources'][$line['id_sumber_dana']] : \App\Models\SumberDana::find($line['id_sumber_dana'])?->sumber_dana }}</td>
                            <td class="ea-money"><strong>{{ $rupiah($line['total_budget_line']) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div class="ea-total"><span>Total budget pengajuan</span><strong>{{ $rupiah($total->toFloat()) }}</strong></div>
    </div>
</div>
