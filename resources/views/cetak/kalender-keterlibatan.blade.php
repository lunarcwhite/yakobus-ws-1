<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Keterlibatan Event - {{ $employee->nama ?? $user->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', sans-serif;
            color: #1f2937;
            background-color: #f3f4f6;
            margin: 0;
            padding: 0;
            line-height: 1.5;
        }
        .toolbar {
            position: sticky;
            top: 0;
            background: #ffffff;
            border-bottom: 2px solid #e5e7eb;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 100;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }
        .toolbar h1 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            color: #111827;
        }
        .toolbar .actions {
            display: flex;
            gap: 10px;
        }
        .toolbar button {
            background: #050F54;
            color: white;
            border: 0;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 0.2s;
        }
        .toolbar button:hover {
            background: #0c1c8a;
        }
        .toolbar button.btn-secondary {
            background: #4b5563;
        }
        .toolbar button.btn-secondary:hover {
            background: #374151;
        }
        .wrap {
            max-width: 1000px;
            margin: 20px auto;
            padding: 0 16px 40px;
        }
        .doc-header {
            background: white;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .doc-header .user-info h2 {
            margin: 0 0 6px 0;
            font-size: 20px;
            font-weight: 800;
            color: #050F54;
        }
        .doc-header .user-info p {
            margin: 0;
            font-size: 13px;
            color: #4b5563;
        }
        .doc-header .meta-badge {
            text-align: right;
            font-size: 12px;
            color: #6b7280;
        }
        .doc-header .meta-badge span {
            display: inline-block;
            background: #e0e7ff;
            color: #3730a3;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            margin-top: 4px;
        }
        .kal-grid {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .kal-month {
            background: white;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .kal-head {
            background: #050F54;
            color: white;
            font-size: 15px;
            font-weight: 700;
            padding: 10px 20px;
            letter-spacing: 0.5px;
        }
        .kal-month-content {
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 20px;
            padding: 20px;
        }
        @media (max-width: 768px) {
            .kal-month-content {
                grid-template-columns: 1fr;
            }
        }
        /* Mini Calendar Grid */
        .mini-cal-container {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
            height: fit-content;
        }
        .mini-cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            text-align: center;
        }
        .mini-cal-cell {
            font-size: 11px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #f3f4f6;
            border-bottom: 1px solid #f3f4f6;
            font-weight: 500;
            color: #374151;
            position: relative;
        }
        .mini-cal-cell:nth-child(7n) {
            border-right: none;
        }
        .mini-cal-cell.header {
            font-weight: 700;
            color: white;
            background: #92400e;
            font-size: 11px;
            height: 26px;
            border-radius: 0;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            border-bottom: 1px solid #78350f;
        }
        .mini-cal-cell.header:nth-child(7) {
            border-right: none;
        }
        .mini-cal-cell.muted {
            color: #d1d5db;
            background: #fafafa;
        }
        .mini-cal-cell.sunday {
            color: #dc2626;
            font-weight: 600;
            background: #fff5f5;
        }
        .mini-cal-cell.saturday {
            color: #2563eb;
            font-weight: 600;
        }
        .mini-cal-cell.active-event {
            background-color: #dbeafe !important;
            color: #1e40af !important;
            font-weight: 800;
            border-bottom: 2px solid #3b82f6 !important;
            cursor: pointer;
        }
        .mini-cal-cell.active-event::after {
            content: '';
            position: absolute;
            bottom: 2px;
            width: 4px;
            height: 4px;
            background-color: #1d4ed8;
            border-radius: 50%;
        }
        .mini-cal-tips {
            font-size: 11px;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #4b5563;
        }
        .mini-cal-tip-color {
            width: 10px;
            height: 10px;
            border-radius: 2px;
            background: #dbeafe;
            border: 1px solid #93c5fd;
        }
        /* Events Table */
        .kal-events-list {
            overflow-x: auto;
        }
        .kal-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        .kal-table th {
            background: #f9fafb;
            text-align: left;
            padding: 8px 12px;
            font-weight: 600;
            color: #6b7280;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e5e7eb;
        }
        .kal-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f3f4f6;
            vertical-align: top;
        }
        .kal-table tr:hover td {
            background-color: #f9fafb;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-fase {
            background: #e0f2fe;
            color: #0369a1;
        }
        .role-text {
            color: #374151;
            font-size: 11.5px;
            font-weight: 600;
            line-height: 1.4;
        }

        /* Print Media Overrides */
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            body {
                background: white;
            }
            .toolbar {
                display: none !important;
            }
            .wrap {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .doc-header {
                border: none !important;
                box-shadow: none !important;
                padding: 12px 0 !important;
                border-bottom: 2px solid #111827 !important;
                border-radius: 0 !important;
            }
            .kal-month {
                box-shadow: none !important;
                border: 1px solid #d1d5db !important;
                margin-bottom: 16px !important;
            }
        }
    </style>
</head>
<body>

    <div class="toolbar">
        <h1>📅 Kalender Keterlibatan Event</h1>
        <div class="actions">
            <button onclick="window.print()">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6z"/>
                </svg>
                Print / Save PDF
            </button>
            <button class="btn-secondary" onclick="window.close()">✖ Tutup Window</button>
        </div>
    </div>

    <div class="wrap">
        <div class="doc-header">
            <div class="user-info">
                <h2>Jadwal Keterlibatan Event</h2>
                <p><strong>Nama:</strong> {{ $employee->nama ?? $user->name }} | <strong>Unit:</strong> {{ $employee->unit ?? 'Yayasan Santo Yakobus' }}</p>
                <p><strong>Jabatan:</strong> {{ $employee->job_position ?? '-' }} ({{ $employee->job_level ?? '-' }})</p>
            </div>
            <div class="meta-badge">
                <div>Dicetak: {{ $printedAt }}</div>
                <span>Total Event: {{ $totalEvents }} Event</span>
            </div>
        </div>

        @if(empty($monthsData))
            <div class="kal-month" style="padding: 40px; text-align: center; color: #6b7280;">
                Tidak ada jadwal keterlibatan event yang ditemukan.
            </div>
        @else
            <div class="kal-grid">
                @foreach($monthsData as $m)
                    <div class="kal-month">
                        <div class="kal-head">📅 {{ $m['month_label'] }}</div>
                        <div class="kal-month-content">
                            <!-- Mini Calendar Grid -->
                            <div>
                                <div class="mini-cal-container">
                                    <div class="mini-cal-grid">
                                        @php
                                            $headers = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];
                                        @endphp
                                        @foreach($headers as $h)
                                            <div class="mini-cal-cell header">{{ $h }}</div>
                                        @endforeach

                                        {{-- Leading Days --}}
                                        @for($i = $m['start_day_of_week'] - 1; $i >= 0; $i--)
                                            @php $prevDay = $m['prev_month_days'] - $i; @endphp
                                            <div class="mini-cal-cell muted">{{ $prevDay }}</div>
                                        @endfor

                                        {{-- Current Month Days --}}
                                        @for($d = 1; $d <= $m['days_in_month']; $d++)
                                            @php
                                                $cellDate = \Carbon\Carbon::create($m['year'], $m['month'], $d);
                                                $isSunday = $cellDate->dayOfWeek === 0;
                                                $isSaturday = $cellDate->dayOfWeek === 6;
                                                $hasEvent = isset($m['active_days'][$d]);
                                                $eventTooltip = $hasEvent ? implode(' | ', $m['active_days'][$d]) : '';

                                                $classes = ['mini-cal-cell'];
                                                if ($isSunday) $classes[] = 'sunday';
                                                elseif ($isSaturday) $classes[] = 'saturday';
                                                if ($hasEvent) $classes[] = 'active-event';
                                            @endphp
                                            <div class="{{ implode(' ', $classes) }}" @if($hasEvent) title="{{ $eventTooltip }}" @endif>
                                                {{ $d }}
                                            </div>
                                        @endfor

                                        {{-- Trailing Days --}}
                                        @php
                                            $totalAdded = $m['start_day_of_week'] + $m['days_in_month'];
                                            $remaining = $totalAdded % 7 === 0 ? 0 : 7 - ($totalAdded % 7);
                                        @endphp
                                        @for($d = 1; $d <= $remaining; $d++)
                                            <div class="mini-cal-cell muted">{{ $d }}</div>
                                        @endfor
                                    </div>
                                </div>
                                <div class="mini-cal-tips">
                                    <div class="mini-cal-tip-color"></div>
                                    <span>Tanggal Ada Keterlibatan Event</span>
                                </div>
                            </div>

                            <!-- Events Table -->
                            <div class="kal-events-list">
                                <table class="kal-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 25%;">Tanggal</th>
                                            <th style="width: 35%;">Project & Event</th>
                                            <th style="width: 25%;">Keterlibatan / Peran</th>
                                            <th style="width: 15%;">Fase</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($m['events'] as $ev)
                                            <tr>
                                                <td>
                                                    <strong>{{ $ev['date_formatted'] }}</strong>
                                                </td>
                                                <td>
                                                    <div style="font-weight: 700; color: #111827;">{{ $ev['project_name'] }}</div>
                                                    <div style="color: #4b5563; font-size: 11.5px;">{{ $ev['event_name'] }} @if($ev['sub_event_name']) - {{ $ev['sub_event_name'] }} @endif</div>
                                                </td>
                                                <td>
                                                    <div class="role-text">{{ $ev['role'] }}</div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-fase">{{ $ev['fase'] }}</span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

</body>
</html>
