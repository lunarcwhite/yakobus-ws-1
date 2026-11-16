@php
    $event = $snapshot['data_event'];
    $labels = ['nama_kegiatan'=>'Nama event','alasan'=>'Alasan penambahan','tanggal_mulai_kegiatan'=>'Tanggal mulai','tanggal_selesai_kegiatan'=>'Tanggal selesai','jam_mulai'=>'Jam mulai','jam_selesai'=>'Jam selesai','lokasi_kegiatan'=>'Lokasi','hari1'=>'Hari pertama','hari2'=>'Hari kedua'];
    $frozenLabels = array_key_exists('labels', $snapshot);
    $names = $frozenLabels ? $snapshot['labels'] : null;
@endphp
@if($frozenLabels)
    <p>Project saat keputusan: {{ $names['project'] }} · Unit: {{ $names['unit'] }}</p>
@endif
<dl>
    @foreach($labels as $key => $label)
        <div><dt>{{ $label }}</dt><dd>{{ $event[$key] ?? 'Belum diisi' }}</dd></div>
    @endforeach
    @if (isset($event['id_employee']))
    <div><dt>PIC event (pengajuan lama)</dt><dd>{{ $frozenLabels ? $names['pic'] : \App\Models\Employee::find($event['id_employee'])?->nama }}</dd></div>
    @endif
    @if (isset($event['id_status_warna_kegiatan']))
    <div><dt>Klasifikasi kalender (pengajuan lama)</dt><dd>{{ $frozenLabels ? $names['classification'] : \App\Models\StatusWarnaKegiatan::find($event['id_status_warna_kegiatan'])?->status }}</dd></div>
    @endif
    <div><dt>Frekuensi</dt><dd>{{ \App\Enums\StatusFrekuensi::from($event['frekuensi'])->getLabel() }}</dd></div>
    <div><dt>Termasuk akhir pekan</dt><dd>{{ $event['pelaksanaan_termasuk_hari_weekend'] ? 'Ya' : 'Tidak' }}</dd></div>
    <div><dt>Anggaran</dt><dd>{{ $snapshot['tanpa_anggaran'] ? 'Tanpa anggaran' : 'Ada anggaran' }}</dd></div>
</dl>
@foreach($event['peserta'] ?? [] as $participant)
    <p>Target: {{ $frozenLabels ? ($names['grades'][$participant['id_jenjang'] ?? null] ?? '') : \App\Models\Jenjang::find($participant['id_jenjang'] ?? null)?->jenjang }} @if (isset($participant['id_satuan_peserta'])) / {{ $frozenLabels ? $names['groups'][$participant['id_satuan_peserta']] : \App\Models\SatuanPeserta::find($participant['id_satuan_peserta'])?->satuan_peserta }} @endif · {{ $participant['jumlah_peserta'] ?? 'Jumlah belum diketahui' }}</p>
@endforeach
@if(count($snapshot['anggaran']) > 0)
    <div class="ea-scroll">
        <table class="table-readable-headings">
            <thead><tr><th>Item / Keterangan</th><th>Kuantitas</th><th>Frekuensi</th><th>Volume</th><th>Harga (Rp)</th><th>Sumber</th><th>Total (Rp)</th></tr></thead>
            <tbody>
            @foreach($snapshot['anggaran'] as $line)
                @php($currentItem = $frozenLabels ? null : \App\Models\ItemAnggaran::with('kategoriItemAnggaran')->find($line['id_item_anggaran']))
                <tr>
                    <td class="table-readable-text">{{ $frozenLabels ? $names['categories'][$line['id_item_anggaran']] : $currentItem?->kategoriItemAnggaran?->nama_kategori_item_anggaran }}<br>{{ $frozenLabels ? $names['items'][$line['id_item_anggaran']] : $currentItem?->nama_item_anggaran }}<br>{{ $line['keterangan'] ?? '' }}</td>
                    <td>{{ $line['q1_kuantitas'] }} {{ $frozenLabels ? $names['quantities'][$line['id_satuan_kuantitas']] : \App\Models\SatuanKuantitas::find($line['id_satuan_kuantitas'])?->satuan_kuantitas }}</td>
                    <td>{{ $line['q2_frekuensi'] }} {{ $frozenLabels ? $names['frequencies'][$line['id_satuan_frekuensi']] : \App\Models\SatuanFrekuensi::find($line['id_satuan_frekuensi'])?->satuan_frekuensi }}</td>
                    <td>{{ $line['q3_volume'] }} {{ $frozenLabels ? $names['volumes'][$line['id_satuan_volume']] : \App\Models\SatuanVolume::find($line['id_satuan_volume'])?->satuan_volume }}</td>
                    <td>{{ number_format($line['harga_satuan'], 2, ',', '.') }}</td>
                    <td>{{ $frozenLabels ? $names['sources'][$line['id_sumber_dana']] : \App\Models\SumberDana::find($line['id_sumber_dana'])?->sumber_dana }}</td>
                    <td>{{ number_format($line['total_budget_line'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p>Total rincian (Rp): {{ \App\Filament\Actions\EventTambahanAction::previewTotal($snapshot['anggaran']) }}</p>
@endif
