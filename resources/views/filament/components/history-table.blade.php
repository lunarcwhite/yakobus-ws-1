<div style="font-family: ui-sans-serif, system-ui, sans-serif; color: #374151; padding: 5px;">
    @forelse($activities as $activity)
    <div style="margin-bottom: 24px; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); background: white;">

        <div style="background-color: #f9fafb; padding: 12px 16px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 32px; height: 32px; background-color: #6366f1; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 12px;">
                    {{ substr($activity->causer?->name ?? 'S', 0, 1) }}
                </div>
                <div>
                    <div style="font-size: 14px; font-weight: 600; color: #111827;">{{ $activity->causer?->name ?? 'System' }}</div>
                    <div style="font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em;">
                        {{ $activity->description }} • {{ $activity->created_at->format('d M Y, H:i') }}
                    </div>
                </div>
            </div>
            <div style="background-color: #e0e7ff; color: #4338ca; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 9999px; text-transform: uppercase;">
                {{ class_basename($activity->subject_type) }}
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table class="table-readable-headings" style="width: 100%; border-collapse: collapse; font-size: 13px; text-align: left;">
                <thead>
                    <tr style="background-color: #ffffff; border-bottom: 1px solid #f3f4f6;">
                        <th style="padding: 12px 16px; color: #9ca3af; font-weight: 600; text-transform: uppercase; font-size: 10px; width: 25%;">Field</th>
                        <th style="padding: 12px 16px; color: #ef4444; font-weight: 600; text-transform: uppercase; font-size: 10px; width: 37.5%;">Sebelumnya</th>
                        <th style="padding: 12px 16px; color: #10b981; font-weight: 600; text-transform: uppercase; font-size: 10px; width: 37.5%;">Menjadi</th>
                    </tr>
                </thead>
                <tbody style="background-color: white;">
                    @php
                    $attributes = $activity->properties['attributes'] ?? [];
                    $old = $activity->properties['old'] ?? [];
                    @endphp

                    @foreach($attributes as $key => $newValue)
                    @if(!in_array($key, ['updated_at', 'id', 'id_user', 'id_program_kerja', 'id_organization', 'id_bidang', 'id_tahun_pelajaran']))
                    <tr style="border-bottom: 1px solid #f9fafb;">
                        <td style="padding: 12px 16px; font-weight: 600; color: #4b5563; background-color: #fcfcfd;" class="table-readable-text">
                            {{ str($key)->replace('_', ' ')->title() }}
                        </td>
                        <td style="padding: 12px 16px; color: #6b7280; background-color: #fffafb; text-decoration: line-through;" class="table-readable-text">
                            {{ is_array($old[$key] ?? null) ? json_encode($old[$key]) : ($old[$key] ?? '-') }}
                        </td>
                        <td style="padding: 12px 16px; color: #111827; background-color: #fafffa; font-weight: 500;" class="table-readable-text">
                            {{ is_array($newValue) ? json_encode($newValue) : $newValue }}
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @empty
    <div style="text-align: center; padding: 40px; color: #9ca3af; border: 2px dashed #e5e7eb; border-radius: 12px;">
        <svg style="width: 48px; height: 48px; margin: 0 auto 12px; color: #d1d5db;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <p style="font-size: 14px;">Belum ada riwayat perubahan yang tercatat.</p>
    </div>
    @endforelse
</div>
