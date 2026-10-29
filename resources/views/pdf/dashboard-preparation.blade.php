<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Dashboard Preparation</title>
<style>
    @page { margin: 24px 26px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #152238; }
    h1 { font-size: 18px; margin: 0 0 8px; } h2 { font-size: 12px; margin: 16px 0 7px; }
    p { line-height: 1.5; margin: 5px 0; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 8px 0; }
    thead { display: table-header-group; } tr { page-break-inside: avoid; }
    th, td { border: 1px solid #c9d3e0; padding: 5px; text-align: left; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
    th { background: #eaf0f8; } .num { text-align: right; } .muted { color: #46566b; } .ref { font-size: 8px; }
</style></head><body>
@php($rupiah = fn ($value) => \App\Utils\Formater\FormatAngkaJadiMataUang::rupiah($value))
<h1>Dashboard Preparation - Planning vs Pengajuan</h1>
<p>Tahun pelajaran: {{ $report['year'] }} | Unit: {{ $report['filters']['organization_id'] ?? 'Seluruh unit yang dapat diakses' }} | Project Approved Executive Director: {{ $report['filters']['only_approved_plh'] ? 'Ya' : 'Tidak' }} | Approved Planning: {{ $report['filters']['strict_planning'] ? 'Ya' : 'Tidak' }}</p>
<p>Pencarian project/unit: {{ $report['filters']['search'] ?: '(tidak dibatasi)' }}. Mencakup seluruh BOS/non-BOS dan investasi/non-investasi. Honor di luar project mengikuti unit dan tahun, bukan approval project.</p>
<p>Preparation = pengajuan operasional + honor (seluruh status). Diterima = cash diambil + transfer bertanggal pembayaran + alokasi honor Dibayarkan ketika Tanggal Dibayarkan terisi. Selisih bukan saldo kas atau seluruhnya belum dipertanggungjawabkan. Penerimaan bruto sebelum pengembalian; realisasi LPJ dan defisit dibahas di Reporting.</p>
<h2>Ringkasan seluruh hasil filter</h2>
<table><thead><tr><th style="width:26%">Project / Sumber Honor / Unit</th><th>Planning</th><th>Operasional</th><th>Honor</th><th>Preparation</th><th>Diterima</th><th>Selisih</th></tr></thead><tbody>
@forelse($report['groups'] as $group)<tr><td>{{ $group['name'] }} @if($group['investment']) [Investasi] @endif<br>{{ $group['unit'] }}</td>@foreach(['planning','operational','honor','preparation','received','difference'] as $key)<td class="num">{{ $rupiah($group[$key]) }}</td>@endforeach</tr>
@empty<tr><td colspan="7">Tidak ada data sesuai cakupan.</td></tr>@endforelse
<tr><th>TOTAL</th>@foreach(['planning','operational','honor','preparation','received','difference'] as $key)<th class="num">{{ $rupiah($report['totals'][$key]) }}</th>@endforeach</tr>
</tbody></table>
<p>Cash diambil: {{ $rupiah($report['totals']['cash']) }} | Transfer bertanggal pembayaran: {{ $rupiah($report['totals']['transfer']) }} | Honor dibayarkan (proporsional): {{ $rupiah($report['totals']['honor_paid']) }}</p>
<p>Disetujui tetapi belum diterima/dibayar: {{ $rupiah($report['totals']['approved_unreceived']) }}.</p>
<p>Disetujui Finance: {{ $rupiah($report['totals']['approved']) }} | Draft / menunggu persetujuan: {{ $rupiah($report['totals']['waiting']) }} | Ditolak: {{ $rupiah($report['totals']['rejected']) }}. Status approval terpisah dari status pembayaran.</p>
@foreach($report['groups'] as $group)
<h2>{{ $group['name'] }} @if($group['investment']) [Investasi] @endif - {{ $group['unit'] }}</h2>
<table><thead><tr><th style="width:44%">Sumber / Event / Rincian</th><th style="width:20%">Jenis / Status Approval</th><th>Diajukan</th><th>Diterima</th></tr></thead><tbody>
@forelse(collect($report['sources'])->where('group_key',$group['key']) as $source)<tr><td>{{ $source['description'] }}<br>{{ $source['event'] }}<br><span class="ref">{{ $source['source'] }}<br>{{ $source['item_refs'] }}<br>{{ $source['payment_refs'] ?: 'Belum ada pencatatan penerimaan.' }}</span></td><td>{{ $source['kind'] }}<br>{{ $source['status'] }}</td><td class="num">{{ $rupiah($source['amount']) }}</td><td class="num">{{ $rupiah($source['received']) }}</td></tr>
@empty<tr><td colspan="4">Belum ada pengajuan.</td></tr>@endforelse
<tr><th colspan="2">Total Preparation / Penerimaan</th><th class="num">{{ $rupiah($group['preparation']) }}</th><th class="num">{{ $rupiah($group['received']) }}</th></tr>
</tbody></table>
<table><thead><tr><th style="width:60%">Sumber Planning / Event / Keterangan</th><th>Nominal Tersimpan</th><th>Dihitung</th></tr></thead><tbody>
@forelse(collect($report['planning_lines'])->where('group_key',$group['key']) as $line)<tr><td>{{ $line['source'] }} / {{ $line['event'] }}<br>{{ $line['description'] }}</td><td class="num">{{ $rupiah($line['amount']) }}</td><td>{{ $line['included'] ? 'Ya' : 'Tidak (proposal belum disetujui)' }}</td></tr>
@empty<tr><td colspan="3">Tidak ada baris Planning.</td></tr>@endforelse
<tr><th>Total Planning yang dihitung</th><th class="num">{{ $rupiah($group['planning']) }}</th><th></th></tr>
</tbody></table>
@endforeach
</body></html>
