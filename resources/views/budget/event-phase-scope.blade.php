<p>Sumber dana / tipe: {{ [
    'exclude_all' => 'Non-BOS / non-investasi', 'exclude_bos' => 'Non-BOS',
    'exclude_investasi' => 'Non-investasi', 'show_all' => 'Semua sumber dan tipe',
    'only_bos' => 'BOS / non-investasi', 'only_investasi' => 'Investasi / non-BOS',
    'only_bos_investasi' => 'BOS / investasi',
][$data['filters']['budget_filter']] }}.</p>
@if ($data['phase'] === 'design')
    <p>Snapshot awal per kelompok BOS/non-BOS; kelompok tanpa snapshot mengikuti RAB Design aktif. Termasuk pos snapshot yang sudah dihapus dari Planning.</p>
@elseif ($data['phase'] === 'planning')
    <p>RAB terkini event aktif. Approved Planning: {{ $data['filters']['strict_planning'] ? 'aktif — hanya proposal disetujui' : 'nonaktif — tanpa pembatas approval proposal' }}.</p>
@elseif ($data['phase'] === 'preparation')
    <p>Approved Preparation: {{ $data['filters']['approved_preparation'] ? 'aktif — pencairan Approved Finance' : 'nonaktif — seluruh status pencairan' }}. Cash mengikuti proporsi pengambilan; non-Cash mengikuti rincian pengajuan. Honor mencakup pengajuan selain ditolak Finance. Nominal ini belum dikurangi Cash In dan bukan seluruh dana sudah dibayar.</p>
@else
    <p>Approved Reporting: {{ $data['filters']['approved_reporting'] ? 'aktif — realisasi LPJ melewati Finance dan honor Approved Finance' : 'nonaktif — seluruh status realisasi; honor selain ditolak Finance' }}. Total realisasi LPJ + pengajuan honor; Cash In dan Defisit merupakan rekonsiliasi terpisah.</p>
@endif
