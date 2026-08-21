@php
    $properties = $properties ?? $record->properties ?? [];
    $attributes = $properties['attributes'] ?? [];
    $old = $properties['old'] ?? [];
    $allKeys = array_unique(array_merge(array_keys($attributes), array_keys($old)));
    $event = strtolower($record->event ?? 'action');
    $isUpdate = !empty($old);
    $subjectName = $record->subject_type ? \Illuminate\Support\Str::headline(class_basename($record->subject_type)) : '-';
    $categoryName = $record->log_name ? \Illuminate\Support\Str::headline($record->log_name) : '-';
@endphp

<div class="activity-log-detail-container">
    <style>
        .activity-log-detail-container {
            --act-bg: #ffffff;
            --act-card-bg: #f8fafc;
            --act-border: #e2e8f0;
            --act-text-main: #0f172a;
            --act-text-muted: #64748b;
            --act-old-bg: #fff1f2;
            --act-old-text: #e11d48;
            --act-old-border: #fecdd3;
            --act-new-bg: #f0fdf4;
            --act-new-text: #16a34a;
            --act-new-border: #bbf7d0;
            --act-badge-bg: #eff6ff;
            --act-badge-text: #2563eb;
            --act-badge-border: #bfdbfe;
            --act-row-hover: #f8fafc;
            font-family: inherit;
            display: flex;
            flex-direction: column;
            gap: 16px;
            color: var(--act-text-main);
            width: 100%;
            box-sizing: border-box;
        }

        .dark .activity-log-detail-container {
            --act-bg: #0f172a;
            --act-card-bg: #1e293b;
            --act-border: #334155;
            --act-text-main: #f8fafc;
            --act-text-muted: #94a3b8;
            --act-old-bg: rgba(225, 29, 72, 0.15);
            --act-old-text: #fb7185;
            --act-old-border: rgba(225, 29, 72, 0.3);
            --act-new-bg: rgba(22, 163, 74, 0.15);
            --act-new-text: #4ade80;
            --act-new-border: rgba(22, 163, 74, 0.3);
            --act-badge-bg: rgba(37, 99, 235, 0.15);
            --act-badge-text: #60a5fa;
            --act-badge-border: rgba(37, 99, 235, 0.3);
            --act-row-hover: #1e293b;
        }

        .activity-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            width: 100%;
        }

        @media (max-width: 900px) {
            .activity-meta-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 500px) {
            .activity-meta-grid {
                grid-template-columns: 1fr;
            }
        }

        .activity-meta-card {
            background-color: var(--act-card-bg);
            border: 1px solid var(--act-border);
            border-radius: 8px;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 6px;
            min-width: 0;
            overflow: hidden;
            box-sizing: border-box;
        }

        .activity-meta-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--act-text-muted);
            white-space: nowrap;
        }

        .activity-meta-value {
            font-size: 13px;
            font-weight: 600;
            color: var(--act-text-main);
            overflow-wrap: anywhere;
            word-break: break-word;
            line-height: 1.4;
        }

        .activity-badge-group {
            display: flex;
            flex-direction: column;
            gap: 4px;
            align-items: flex-start;
        }

        .activity-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            max-width: 100%;
            white-space: nowrap;
        }

        .activity-badge-created {
            background-color: var(--act-new-bg);
            color: var(--act-new-text);
            border: 1px solid var(--act-new-border);
        }

        .activity-badge-updated {
            background-color: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }
        .dark .activity-badge-updated {
            background-color: rgba(217, 119, 6, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(217, 119, 6, 0.3);
        }

        .activity-badge-deleted {
            background-color: var(--act-old-bg);
            color: var(--act-old-text);
            border: 1px solid var(--act-old-border);
        }

        .activity-badge-auth {
            background-color: var(--act-badge-bg);
            color: var(--act-badge-text);
            border: 1px solid var(--act-badge-border);
        }

        .activity-id-pill {
            display: inline-block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 4px;
            background-color: #e2e8f0;
            color: #475569;
            margin-left: 4px;
        }
        .dark .activity-id-pill {
            background-color: #334155;
            color: #cbd5e1;
        }

        .activity-table-wrapper {
            border: 1px solid var(--act-border);
            border-radius: 8px;
            overflow: hidden;
            background-color: var(--act-bg);
            width: 100%;
            box-sizing: border-box;
        }

        .activity-diff-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }

        .activity-diff-table th {
            background-color: var(--act-card-bg);
            padding: 10px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--act-text-muted);
            border-bottom: 1px solid var(--act-border);
        }

        .activity-diff-table td {
            padding: 10px 14px;
            border-bottom: 1px solid var(--act-border);
            vertical-align: top;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .activity-diff-table tbody tr:last-child td {
            border-bottom: none;
        }

        .activity-diff-table tbody tr:hover {
            background-color: var(--act-row-hover);
        }

        .activity-field-name {
            font-weight: 600;
            color: var(--act-text-main);
            width: 25%;
        }

        .activity-old-val {
            background-color: var(--act-old-bg);
            color: var(--act-old-text);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            border-left: 3px solid var(--act-old-text);
        }

        .activity-new-val {
            background-color: var(--act-new-bg);
            color: var(--act-new-text);
            font-weight: 600;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
            border-left: 3px solid var(--act-new-text);
        }

        .activity-single-val {
            color: var(--act-text-main);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 12px;
        }

        .activity-pre-json {
            margin: 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 11px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .activity-footer-box {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            padding: 10px 14px;
            background-color: var(--act-card-bg);
            border: 1px solid var(--act-border);
            border-radius: 8px;
            font-size: 11px;
            color: var(--act-text-muted);
            box-sizing: border-box;
        }

        .activity-footer-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .activity-footer-item strong {
            color: var(--act-text-main);
            font-weight: 600;
        }
    </style>

    <!-- Meta Information Cards -->
    <div class="activity-meta-grid">
        <!-- Card 1: User -->
        <div class="activity-meta-card">
            <span class="activity-meta-label">Pengguna</span>
            <span class="activity-meta-value">{{ $record->causer?->name ?? 'Sistem / Anonim' }}</span>
        </div>

        <!-- Card 2: Timestamp -->
        <div class="activity-meta-card">
            <span class="activity-meta-label">Waktu</span>
            <span class="activity-meta-value">{{ $record->created_at?->translatedFormat('d F Y H:i:s') ?? '-' }}</span>
        </div>

        <!-- Card 3: Action & Category -->
        <div class="activity-meta-card">
            <span class="activity-meta-label">Aksi & Kategori</span>
            <div class="activity-badge-group">
                @if(in_array($event, ['created', 'tambah']))
                    <span class="activity-badge activity-badge-created">➕ {{ strtoupper($record->event ?? 'Created') }}</span>
                @elseif(in_array($event, ['updated', 'ubah']))
                    <span class="activity-badge activity-badge-updated">✏️ {{ strtoupper($record->event ?? 'Updated') }}</span>
                @elseif(in_array($event, ['deleted', 'hapus', 'forcedeleted']))
                    <span class="activity-badge activity-badge-deleted">🗑️ {{ strtoupper($record->event ?? 'Deleted') }}</span>
                @else
                    <span class="activity-badge activity-badge-auth">🔐 {{ strtoupper($record->event ?? 'Action') }}</span>
                @endif
                <span style="font-size: 11px; font-weight: 600; color: var(--act-text-muted); overflow-wrap: anywhere;">
                    {{ $categoryName }}
                </span>
            </div>
        </div>

        <!-- Card 4: Subject / Model -->
        <div class="activity-meta-card">
            <span class="activity-meta-label">Subjek / Model</span>
            <div class="activity-meta-value">
                <span>{{ $subjectName }}</span>
                @if($record->subject_id)
                    <span class="activity-id-pill">#{{ $record->subject_id }}</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Data Changes Table -->
    @if(!empty($allKeys))
        <div>
            <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--act-text-muted); margin-bottom: 8px;">
                Rincian Perubahan Data
            </div>
            <div class="activity-table-wrapper">
                <table class="activity-diff-table">
                    <thead>
                        <tr>
                            <th style="width: 25%;">Kolom / Field</th>
                            @if($isUpdate)
                                <th style="width: 37.5%; color: var(--act-old-text);">Nilai Sebelumnya (Old)</th>
                            @endif
                            <th style="{{ $isUpdate ? 'width: 37.5%;' : '' }} color: var(--act-new-text);">
                                {{ $isUpdate ? 'Nilai Sesudah (New)' : 'Nilai Data' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allKeys as $key)
                            @php
                                $oldVal = $old[$key] ?? null;
                                $newVal = $attributes[$key] ?? null;
                            @endphp
                            <tr>
                                <td class="activity-field-name">
                                    {{ $key }}
                                </td>

                                @if($isUpdate)
                                    <td class="activity-old-val">
                                        @if(is_array($oldVal))
                                            <pre class="activity-pre-json">{{ json_encode($oldVal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        @else
                                            {{ $oldVal !== null && $oldVal !== '' ? $oldVal : '-' }}
                                        @endif
                                    </td>
                                @endif

                                <td class="{{ $isUpdate ? 'activity-new-val' : 'activity-single-val' }}">
                                    @if(is_array($newVal))
                                        <pre class="activity-pre-json">{{ json_encode($newVal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @else
                                        {{ $newVal !== null && $newVal !== '' ? $newVal : '-' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Metadata Footer (IP & Device) -->
    @if(!empty($properties['ip_address']) || !empty($properties['user_agent']))
        <div class="activity-footer-box">
            @if(!empty($properties['ip_address']))
                <div class="activity-footer-item">
                    <span>IP Address:</span>
                    <strong>{{ $properties['ip_address'] }}</strong>
                </div>
            @endif
            @if(!empty($properties['user_agent']))
                <div class="activity-footer-item" style="flex: 1; min-width: 250px;">
                    <span>Device:</span>
                    <span style="font-family: ui-monospace, monospace; word-break: break-all;">{{ $properties['user_agent'] }}</span>
                </div>
            @endif
        </div>
    @endif
</div>
