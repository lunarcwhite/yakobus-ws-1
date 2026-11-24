<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
</head>
<body>
    @php
        $cols = 7 + (($showOutcome ?? false) ? 2 : 0) + (($showStatusApproval ?? false) ? 1 : 0);
    @endphp
    <table>
        <thead>
            <!-- Main Title Banner -->
            <tr>
                <th colspan="{{ $cols }}" style="text-align: center; font-weight: bold; font-size: 16pt; color: #1A365D; height: 35px; vertical-align: middle;">
                    YAYASAN SANTO YAKOBUS
                </th>
            </tr>
            <tr>
                <th colspan="{{ $cols }}" style="text-align: center; font-weight: bold; font-size: 12pt; color: #2B6CB0; height: 28px; vertical-align: middle;">
                    REKAPITULASI LATAR BELAKANG &amp; KEBUTUHAN ISU PROJECT
                </th>
            </tr>
            <tr><th colspan="{{ $cols }}"></th></tr>

            <!-- Filter Metadata Card -->
            <tr>
                <td colspan="{{ $cols }}" style="font-weight: bold; background-color: #EBF8FF; border: 1px solid #BEE3F8; color: #2C5282; padding: 6px;">
                    INFORMASI FILTER DITERAPKAN:
                </td>
            </tr>
            <tr>
                <td style="font-weight: bold; background-color: #F7FAFC; border: 1px solid #E2E8F0;">• Unit / Divisi:</td>
                <td colspan="2" style="background-color: #F7FAFC; border: 1px solid #E2E8F0;">{{ $selectedOrganizationName ?? 'Semua Unit/Divisi' }}</td>
                <td style="font-weight: bold; background-color: #F7FAFC; border: 1px solid #E2E8F0;">• Status Approval:</td>
                <td colspan="{{ max(1, $cols - 4) }}" style="background-color: #F7FAFC; border: 1px solid #E2E8F0;">{{ $selectedStatusLabel ?? 'Semua Status' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold; background-color: #F7FAFC; border: 1px solid #E2E8F0;">• Tahun Ajaran:</td>
                <td colspan="2" style="background-color: #F7FAFC; border: 1px solid #E2E8F0;">{{ $tahunAjaran }}</td>
                <td style="font-weight: bold; background-color: #F7FAFC; border: 1px solid #E2E8F0;">• Kategori Outcome:</td>
                <td colspan="{{ max(1, $cols - 4) }}" style="background-color: #F7FAFC; border: 1px solid #E2E8F0;">{{ $selectedKategoriOutcomeLabel ?? 'Semua Kategori Outcome' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold; background-color: #F7FAFC; border: 1px solid #E2E8F0;">• Tanggal Cetak:</td>
                <td colspan="{{ $cols - 1 }}" style="background-color: #F7FAFC; border: 1px solid #E2E8F0;">{{ now()->translatedFormat('d F Y H:i') }}</td>
            </tr>
            <tr><th colspan="{{ $cols }}"></th></tr>

            <!-- Table Header Columns -->
            <tr>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle; height: 28px;">No</th>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Unit / Divisi</th>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Project</th>
                @if($showOutcome ?? false)
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Kategori Outcome</th>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Outcome</th>
                @endif
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Latar Belakang Kebutuhan Isu</th>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Mulai</th>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Selesai</th>
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">PIC Project</th>
                @if($showStatusApproval ?? false)
                <th style="font-weight: bold; border: 1px solid #2B6CB0; background-color: #3182CE; color: #FFFFFF; text-align: center; vertical-align: middle;">Status Approval</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($programKerjas as $index => $programKerja)
            @php
                $isu = $programKerja->latar_belakang_kebutuhan_isu ?? '-';
                $isuClean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $isu);
                $bgColor = ($index % 2 == 0) ? '#FFFFFF' : '#F7FAFC';
                $outcomeText = App\Utils\Formater\OutcomeFormatter::format($programKerja);
                $outcomeClean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $outcomeText);
            @endphp
            <tr>
                <td style="border: 1px solid #CBD5E0; text-align: center; vertical-align: top; background-color: {{ $bgColor }};">{{ $index + 1 }}</td>
                <td style="border: 1px solid #CBD5E0; vertical-align: top; background-color: {{ $bgColor }};">{{ $programKerja->organization->nama_organization ?? '-' }}</td>
                <td style="border: 1px solid #CBD5E0; font-weight: bold; vertical-align: top; background-color: {{ $bgColor }};">{{ $programKerja->nama_program_kerja }}</td>
                @if($showOutcome ?? false)
                <td style="border: 1px solid #CBD5E0; vertical-align: top; background-color: {{ $bgColor }};">{{ $programKerja->kategoriOutcome->kategori_outcome ?? '-' }}</td>
                <td style="border: 1px solid #CBD5E0; vertical-align: top; text-align: left; background-color: {{ $bgColor }};">{!! nl2br(e($outcomeClean)) !!}</td>
                @endif
                <td style="border: 1px solid #CBD5E0; vertical-align: top; text-align: left; background-color: {{ $bgColor }};">{!! nl2br(e($isuClean)) !!}</td>
                <td style="border: 1px solid #CBD5E0; text-align: center; vertical-align: top; background-color: {{ $bgColor }};">{{ $programKerja->tanggal_mulai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_mulai_rentang_program)->format('d M Y') : '-' }}</td>
                <td style="border: 1px solid #CBD5E0; text-align: center; vertical-align: top; background-color: {{ $bgColor }};">{{ $programKerja->tanggal_selesai_rentang_program ? \Carbon\Carbon::parse($programKerja->tanggal_selesai_rentang_program)->format('d M Y') : '-' }}</td>
                <td style="border: 1px solid #CBD5E0; vertical-align: top; background-color: {{ $bgColor }};">{!! nl2br(e(App\Utils\Formater\ProgramKerjaPicPicker::getWithNewline($programKerja) ?? '-')) !!}</td>
                @if($showStatusApproval ?? false)
                <td style="border: 1px solid #CBD5E0; vertical-align: top; text-align: center; background-color: {{ $bgColor }};">{{ $programKerja->status_approval?->getLabel() ?? '-' }}</td>
                @endif
            </tr>
            @empty
            <tr>
                <td colspan="{{ $cols }}" style="border: 1px solid #CBD5E0; text-align: center; color: #A0AEC0;">Tidak ada data untuk ditampilkan</td>
            </tr>
            @endforelse
            <tr><td colspan="{{ $cols }}"></td></tr>
            <tr>
                <td colspan="3" style="border: 1px solid #2B6CB0; background-color: #EBF8FF; font-weight: bold; text-align: right; color: #2C5282;">TOTAL PROJECT:</td>
                <td colspan="{{ $cols - 3 }}" style="border: 1px solid #2B6CB0; background-color: #EBF8FF; font-weight: bold; color: #2C5282;">{{ count($programKerjas) }} Data Project</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
