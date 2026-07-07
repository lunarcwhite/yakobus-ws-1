<div style="max-height: 60vh; overflow-y: auto; padding-right: 10px; font-family: sans-serif;">
    @forelse($revisions as $revisi)
    <div style="
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid #fee2e2; /* Border merah muda halus */
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        ">

        <div style="
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                width: 6px;
                background-color: #dc2626; /* Merah lebih gelap */
            "></div>

        <div style="margin-left: 10px; display: flex; flex-direction: column; gap: 10px;">

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                <span style="
                        font-size: 11px;
                        font-weight: 700;
                        text-transform: uppercase;
                        letter-spacing: 0.5px;
                        color: #b91c1c;
                    ">
                    Catatan Pelaksana Harian (ED)
                </span>
                <span style="
                        font-size: 11px;
                        color: #7f1d1d;
                        background: #fecaca;
                        padding: 2px 8px;
                        border-radius: 10px;
                    ">
                    {{ $revisi->created_at->format('d M Y') }}
                </span>
            </div>

            <div>
                <p style="
                        font-size: 15px;
                        font-weight: 500;
                        line-height: 1.6;
                        color: #111827;
                        margin: 0;
                        font-style: italic;
                    ">
                    "{{ $revisi->keterangan_revisi }}"
                </p>
            </div>
        </div>
    </div>
    @empty
    <div style="
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 0;
            text-align: center;
            opacity: 0.7;
        ">
        <svg style="width: 32px; height: 32px; color: #9ca3af; margin-bottom: 10px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span style="font-size: 14px; color: #6b7280;">Tidak ada catatan revisi.</span>
    </div>
    @endforelse
</div>
