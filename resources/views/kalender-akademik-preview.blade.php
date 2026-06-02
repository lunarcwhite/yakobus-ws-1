<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kalender Pendidikan {{ $kalender->nama_sekolah }} T.A. {{ $kalender->tahunPelajaran->tahun_pelajaran ?? '' }}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="{{ asset('Kalender/css/preview.css') }}?v={{ time() }}" rel="stylesheet">
</head>
<body>
  <div class="toolbar">
    <h1>📅 Kalender Pendidikan {{ $kalender->nama_sekolah }} T.A. {{ $kalender->tahunPelajaran->tahun_pelajaran ?? '' }}</h1>
    <button onclick="window.print()">🖨️ Print / Save PDF</button>
    <button class="sec-btn" onclick="window.close()">✖ Tutup</button>
  </div>
  <div class="wrap">
    <section class="page cover">
      <div class="cover-frame">
        <div class="cover-stamp">KALENDER PENDIDIKAN</div>
        <h1 class="cover-title">PANDUAN GURU</h1>
        <div class="cover-sub">{{ $kalender->nama_sekolah }}</div>
        <div class="cover-year">TAHUN AJARAN {{ $kalender->tahunPelajaran->tahun_pelajaran ?? '' }}</div>
        <div class="cover-foot">
          <p>{{ $kalender->yayasan }}</p>
        </div>
      </div>
    </section>
    
    <section class="page">
      <h2 class="sec"><span class="sec-no">II.F.</span>Kalender Pendidikan (Tentatif)</h2>
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">
        Ringkasan kategori kegiatan tahun pelajaran <b>{{ $kalender->tahunPelajaran->tahun_pelajaran ?? '' }}</b>.
      </p>

      <div class="kal-stats">
        <div class="kal-stat-box"><div class="kal-stat-num">{{ $kategoriList->count() }}</div><div class="kal-stat-lbl">Kategori Aktif</div></div>
        <div class="kal-stat-box"><div class="kal-stat-num">{{ $totalEvents }}</div><div class="kal-stat-lbl">Total Event</div></div>
        <div class="kal-stat-box"><div class="kal-stat-num" style="font-size:14px;">{{ $groupedEvents->keys()->first() ?? '—' }} — {{ $groupedEvents->keys()->last() ?? '—' }}</div><div class="kal-stat-lbl">Periode</div></div>
      </div>

      <h3 class="sub">Kategori Kegiatan yang Akan Berlangsung</h3>
      <table class="data compact">
        <thead><tr><th style="width:5%;" class="c">No</th><th>Kategori</th><th style="width:12%;" class="c">Jumlah Event</th></tr></thead>
        <tbody>
            @foreach($kategoriList as $index => $kategori)
                @php
                    // Count events matching this kategori id
                    $count = 0;
                    foreach ($groupedEvents as $month => $eventsInMonth) {
                        foreach ($eventsInMonth as $ev) {
                            if ($ev['kategori_id'] == $kategori->id) {
                                $count++;
                            }
                        }
                    }
                @endphp
                <tr>
                    <td class="c">{{ $index + 1 }}</td>
                    <td><b>{{ $kategori->kategori_program_kerja }}</b></td>
                    <td class="c"><span class="badge">{{ $count }} event</span></td>
                </tr>
            @endforeach
        </tbody>
      </table>

      @if($kalender->show_conflicts && !empty($conflicts))
        <h3 class="sub" style="margin-top:18px;">Potensi Bentrok Jadwal</h3>
        
        @if(!empty($conflicts['foundations']) || !empty($conflicts['programs']) || !empty($conflicts['other_activities']) || !empty($conflicts['holidays']))
            <div style="background-color: #fffaf0; border: 1px solid #fbd38d; padding: 12px; border-radius: 8px; margin-bottom: 8px;">
                <span style="font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;">⚠️ Perhatian: Konflik Jadwal Terdeteksi</span>
                <span style="color: #744210; font-size: 13px; margin-bottom: 10px; display: block;">Terdapat bentrok jadwal pada rentang tanggal <strong>{{ $conflicts['range_string'] ?? '' }}</strong>:</span>
                <hr style="border: 0; border-top: 1px solid #fbd38d; margin: 8px 0;">
                
                @if(!empty($conflicts['programs']) && $conflicts['programs']->isNotEmpty())
                <div style="background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px;">
                    <span style="font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;">Project Bentrok:</span>
                    <ul style="list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;">
                        @foreach($conflicts['programs'] as $p)
                            <li style="margin-bottom: 4px;"><span>{{ $p->nama_program_kerja }}</span> <span style="font-size: 0.85em; color: #9CA3AF; margin-left: 6px;">{{ \App\Utils\Formater\FormatRangeTanggal::format($p->real_start_date, $p->real_end_date) }}</span></li>
                        @endforeach
                    </ul>
                </div>
                @endif
                
                @if(!empty($conflicts['other_activities']) && $conflicts['other_activities']->isNotEmpty())
                <div style="background-color: #fefaf2; border: 1px solid #FECACA; padding: 10px; border-radius: 6px; margin-bottom: 10px;">
                    <span style="font-weight: bold; color: #997e1b; margin-bottom: 5px; display: block;">Event Bentrok:</span>
                    <ul style="list-style-type: disc; padding-left: 20px; color: #4B5563; margin: 0; text-align: start;">
                        @foreach($conflicts['other_activities'] as $e)
                            <li style="margin-bottom: 4px;"><span>{{ $e->nama }}</span></li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </div>
        @else
            <p class="muted">Tidak terdeteksi bentrok jadwal.</p>
        @endif
      @endif
    </section>

    <section class="page">
      <h2 class="sec"><span class="sec-no">II.F.</span>Detail Kalender per Bulan</h2>
      <p class="muted" style="font-size:11px;margin:0 0 12px 0;">Hanya menampilkan event dari kategori yang aktif.</p>
      
      <div class="kal-grid">
        @foreach($groupedDetailEvents as $bulan => $eventsInMonth)
          @php
            $parts = explode(' ', trim($bulan));
            $monthName = $parts[0] ?? '';
            $year = (int)($parts[1] ?? 0);
            $indoMonthMap = [
                'Januari' => 1, 'Februari' => 2, 'Maret' => 3, 'April' => 4,
                'Mei' => 5, 'Juni' => 6, 'Juli' => 7, 'Agustus' => 8,
                'September' => 9, 'Oktober' => 10, 'November' => 11, 'Desember' => 12
            ];
            $month = $indoMonthMap[$monthName] ?? 1;

            $firstDay = \Carbon\Carbon::create($year, $month, 1);
            $startDayOfWeek = $firstDay->dayOfWeek; // 0 = Sun, 1 = Mon ...
            
            $totalDays = $firstDay->daysInMonth;
            $prevMonthTotalDays = clone $firstDay;
            $prevMonthTotalDays = $prevMonthTotalDays->subMonth()->daysInMonth;

            // Separate normal events from holidays/foundations
            $normalEvents = collect($eventsInMonth)->filter(function($ev) {
                return !isset($ev['kategori']) || !in_array($ev['kategori'], ['libur', 'pondasi']);
            })->toArray();
            $liburEvents = collect($eventsInMonth)->filter(function($ev) {
                return isset($ev['kategori']) && $ev['kategori'] === 'libur';
            })->toArray();
            $pondasiEvents = collect($eventsInMonth)->filter(function($ev) {
                return isset($ev['kategori']) && $ev['kategori'] === 'pondasi';
            })->toArray();

            $monthEventDates = collect($eventsInMonth)->map(function($ev) {
                return isset($ev['tanggalParsed']) && $ev['tanggalParsed'] ? \Carbon\Carbon::parse($ev['tanggalParsed'])->startOfDay()->format('Y-m-d') : null;
            })->filter()->toArray();

            if (count($normalEvents) === 0) {
                continue;
            }
          @endphp
          <div class="kal-month">
            <div class="kal-head">{{ $bulan }}</div>
            <div class="kal-month-content">
                <div class="kal-mini-calendar">
                    <div class="mini-cal-container">
                        <div class="mini-cal-title">{{ strtoupper($bulan) }}</div>
                        <div class="mini-cal-grid">
                            <div class="mini-cal-cell header">Min</div>
                            <div class="mini-cal-cell header">Sen</div>
                            <div class="mini-cal-cell header">Sel</div>
                            <div class="mini-cal-cell header">Rab</div>
                            <div class="mini-cal-cell header">Kam</div>
                            <div class="mini-cal-cell header">Jum</div>
                            <div class="mini-cal-cell header">Sab</div>
                            @for($i = $startDayOfWeek - 1; $i >= 0; $i--)
                                <div class="mini-cal-cell muted">{{ $prevMonthTotalDays - $i }}</div>
                            @endfor
                            @for($d = 1; $d <= $totalDays; $d++)
                                @php
                                    $cellDate = \Carbon\Carbon::create($year, $month, $d)->startOfDay();
                                    $cellDateStr = $cellDate->format('Y-m-d');
                                    
                                    $isActiveEvent = in_array($cellDateStr, $monthEventDates);

                                    $class = "mini-cal-cell";
                                    $title = "";

                                    if ($isActiveEvent) {
                                        $class .= " active";
                                        $ev = collect($eventsInMonth)->first(function($ev) use ($cellDateStr) {
                                            return isset($ev['tanggalParsed']) && $ev['tanggalParsed'] && \Carbon\Carbon::parse($ev['tanggalParsed'])->startOfDay()->format('Y-m-d') === $cellDateStr;
                                        });
                                        if ($ev) {
                                            $title = $ev['deskripsi'] ?? '';
                                            if (isset($ev['kategori']) && $ev['kategori'] === 'libur') $class .= " libur active-holiday";
                                            if (isset($ev['kategori']) && $ev['kategori'] === 'pondasi') $class .= " pondasi active-foundation";
                                        }
                                    } else {
                                        if ($cellDate->dayOfWeek === 0) $class .= " sunday";
                                        elseif ($cellDate->dayOfWeek === 6) $class .= " saturday";
                                    }
                                @endphp
                                <div class="{{ $class }}" @if($title) title="{{ htmlspecialchars($title) }}" @endif>{{ $d }}</div>
                            @endfor
                            @php
                                $totalCellsAdded = $startDayOfWeek + $totalDays;
                                $remainingCells = $totalCellsAdded % 7 === 0 ? 0 : 7 - ($totalCellsAdded % 7);
                            @endphp
                            @for($d = 1; $d <= $remainingCells; $d++)
                                <div class="mini-cal-cell muted">{{ $d }}</div>
                            @endfor
                        </div>
                        @if(count($liburEvents) > 0 || count($pondasiEvents) > 0)
                        <div class="mini-cal-legends" style="padding: 8px 12px; background: white; border-top: 1px solid #fde68a;">
                            @foreach($liburEvents as $h)
                                <div style="font-size: 9px; margin-bottom: 4px; display: flex; align-items: flex-start; gap: 6px;">
                                    <div style="width: 10px; height: 10px; background: #fee2e2; border: 1px solid #fca5a5; border-radius: 2px; flex-shrink: 0; margin-top: 1px;"></div>
                                    <div style="flex: 1; color: #374151; line-height: 1.2;">
                                        <span style="font-weight: 700; color: #991b1b; display: inline-block; width: 65px;">
                                            {{ $h['tanggal'] }}
                                        </span>
                                        <span>{{ htmlspecialchars($h['deskripsi'] ?? '') }}</span>
                                    </div>
                                </div>
                            @endforeach
                            @foreach($pondasiEvents as $f)
                                <div style="font-size: 9px; margin-bottom: 4px; display: flex; align-items: flex-start; gap: 6px;">
                                    <div style="width: 10px; height: 10px; background: #e0f2fe; border: 1px solid #7dd3fc; border-radius: 2px; flex-shrink: 0; margin-top: 1px;"></div>
                                    <div style="flex: 1; color: #374151; line-height: 1.2;">
                                        <span style="font-weight: 700; color: #0369a1; display: inline-block; width: 65px;">
                                            {{ $f['tanggal'] }}
                                        </span>
                                        <span>{{ htmlspecialchars($f['deskripsi'] ?? '') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
                <div class="kal-events-list">
                    <table class="kal-table">
                        <tbody>
                            @foreach($normalEvents as $ev)
                            <tr>
                              <td class="kal-tgl">{{ $ev['tanggal'] }}</td>
                              <td>• {{ $ev['deskripsi'] }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
          </div>
        @endforeach
      </div>
    </section>
  </div>
</body>
</html>
