@if(count($guidance))
    <aside class="panduan-role-guidance" aria-label="Petunjuk sesuai peran aktif">
        <style>
            .panduan-role-guidance {
                --guide-bg: #eff6ff; --guide-text: #1e3a8a; --guide-border: #bfdbfe;
                background: var(--guide-bg); color: var(--guide-text);
                border: 1px solid var(--guide-border); border-radius: 10px;
                padding: 16px; margin: 0 0 20px; font-size: 14px; line-height: 1.65;
            }
            .dark .panduan-role-guidance {
                --guide-bg: #172554; --guide-text: #dbeafe; --guide-border: #1e40af;
            }
            .panduan-role-guidance h2 { font-size: 15px; font-weight: 700; margin: 0 0 8px; }
            .panduan-role-guidance p { margin: 6px 0; }
        </style>
        <h2>Petunjuk sesuai peran aktif</h2>
        <p>Mode gabungan menampilkan petunjuk untuk peran terkait yang Anda miliki. Petunjuk ini tidak mengubah hak akses.</p>
        @foreach($guidance as $guideRole => $note)
            <p><strong>{{ \App\Filament\Pages\Panduan\PanduanSistem::roleLabels()[$guideRole] }}:</strong> {{ $note }}</p>
        @endforeach
    </aside>
@endif
